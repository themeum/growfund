<?php

namespace Growfund\Controllers\Site;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Status\DonationStatus;
use Growfund\Constants\Status\PaymentStatus;
use Growfund\Constants\Status\PledgeStatus;
use Growfund\Contracts\Request;
use Growfund\Payments\Constants\PaymentEventStatus;
use Growfund\Payments\Constants\WebhookType;
use Growfund\Payments\DTO\WebhookResponseDTO;
use Growfund\Services\DonationService;
use Growfund\Services\PledgeService;
use Growfund\Supports\UserMeta;
use Growfund\Supports\Utils;

class WebhookController
{
    protected $pledge_service;
    protected $donation_service;

    public function __construct()
    {
        $this->pledge_service = new PledgeService();
        $this->donation_service = new DonationService();
    }

    public function handle(Request $request)
    {
        $gateway = growfund_payment_gateway($request->get_string('gateway'));
        // phpcs:ignore -- to handle webhook raw request body we need to use. php://input 
        $body = file_get_contents('php://input');
        $headers = getallheaders();

        $webhook_response = $gateway->handle_webhook($body, $headers);

        if ($webhook_response->type === WebhookType::PAYMENT) {
            $this->handle_payment_webhook($webhook_response);
        }

        if ($webhook_response->type === WebhookType::SETUP) {
            $this->handle_setup_webhook($webhook_response);
        }

        if ($webhook_response->type === WebhookType::REFUND) {
            $this->handle_refund_webhook($webhook_response);
        }

        return [
            'status' => 'success',
        ];
    }

    public function handle_payment_webhook(WebhookResponseDTO $webhook_response)
    {
        if (Utils::is_donation_mode()) {
            $id = $webhook_response->order_id ?? null;

            // An expired checkout session has no payment intent, so its donation is found by the session id.
            if (!$id && $webhook_response->status === PaymentEventStatus::CANCELLED && !empty($webhook_response->transaction_id)) {
                try {
                    $id = $this->donation_service->get_by_transaction_id($webhook_response->transaction_id)->id;
                } catch (\Exception $error) {
                    return false;
                }
            }

            if (!$id) {
                return false;
            }

            // A draft donation is cancelled silently, as the donor was never told about it.
            if ($webhook_response->status === PaymentEventStatus::CANCELLED && $this->donation_service->cancel_draft((int) $id)) {
                return true;
            }

            $is_success = $webhook_response->status === PaymentEventStatus::SUCCESS;

            $data = [
                'transaction_id' => $webhook_response->transaction_id ?? null,
                'processing_fee' => $webhook_response->fee ?? 0,
                'status' => $is_success ? DonationStatus::COMPLETED : DonationStatus::FAILED,
                'payment_status' => $is_success ? PaymentStatus::PAID : PaymentStatus::FAILED
            ];

            if ($this->is_draft_donation($id)) {
                // A failed attempt can be retried in the same checkout session, so the draft stays until it is paid or expires.
                if (!$is_success) {
                    return true;
                }

                // Confirming also fires the events skipped at creation. Repeated webhooks do nothing.
                $this->donation_service->confirm_draft((int) $id, $data);

                return true;
            }

            $this->donation_service->partial_update($id, $data);

            return true;
        }

        $id = $webhook_response->order_id ?? null;

        if (!$id) {
            return false;
        }

        $this->pledge_service->partial_update(
            $id,
            [
                'transaction_id' => $webhook_response->transaction_id ?? null,
                'processing_fee' => $webhook_response->fee ?? 0,
                'status' => $webhook_response->status === PaymentEventStatus::SUCCESS
                    ? PledgeStatus::BACKED
                    : PledgeStatus::FAILED,
                'payment_status' => $webhook_response->status === PaymentEventStatus::SUCCESS
                    ? PaymentStatus::PAID
                    : PaymentStatus::FAILED
            ]
        );

        return true;
    }

    /**
     * @param int|string $id
     * @return bool
     */
    protected function is_draft_donation($id)
    {
        try {
            return $this->donation_service->get_by_id((int) $id)->status === DonationStatus::DRAFT;
        } catch (\Exception $error) {
            return false;
        }
    }

    public function handle_setup_webhook(WebhookResponseDTO $webhook_response)
    {
        $id = $webhook_response->order_id ?? null;

        if (empty($id) && empty($webhook_response->transaction_id)) {
            return false;
        }

        if (empty($id) && !empty($webhook_response->transaction_id)) {
            // The pledge may not hold this transaction id yet (PayPal confirms the pledge itself when the backer
            // returns, which can finish after this webhook). That path confirms the draft, so there is nothing to do here.
            try {
                $pledge = $this->pledge_service->get_by_transaction_id($webhook_response->transaction_id);
            } catch (\Exception $error) {
                return false;
            }

            if (!$pledge) {
                return false;
            }

            $id = $pledge->id;
        }

        // The checkout session was abandoned or expired, so the card was never saved.
        if ($webhook_response->status === PaymentEventStatus::CANCELLED) {
            return $this->pledge_service->cancel_draft((int) $id);
        }

        $data = [
            'transaction_id' => $webhook_response->transaction_id ?? null,
            'status' => $webhook_response->status === PaymentEventStatus::SUCCESS ? PledgeStatus::PENDING : PledgeStatus::FAILED,
            'payment_status' => $webhook_response->status === PaymentEventStatus::SUCCESS ? PaymentStatus::UNPAID : PaymentStatus::PENDING
        ];

        if (!empty($webhook_response->customer_id)) {
            $pledge = $this->pledge_service->get_by_id($id);

            if ($pledge && !empty($pledge->backer->id)) {
                UserMeta::update($pledge->backer->id, $webhook_response->payment_gateway . '_customer_id', $webhook_response->customer_id);
            }
        }

        // A draft pledge is confirmed here, which also fires the events skipped at creation.
        // Repeated setup webhooks for the same pledge do nothing.
        if ($webhook_response->status === PaymentEventStatus::SUCCESS && $this->pledge_service->confirm_draft((int) $id, $data)) {
            return true;
        }

        $this->pledge_service->partial_update($id, $data);

        return true;
    }

    public function handle_refund_webhook(WebhookResponseDTO $webhook_response)
    {
        $id = $webhook_response->order_id ?? null;

        if (!$id) {
            return false;
        }

        if (Utils::is_donation_mode()) {
            if ($webhook_response->status !== PaymentEventStatus::SUCCESS) {
                return false;
            }

            $this->donation_service->partial_update($id, [
                'status' => DonationStatus::REFUNDED,
                'payment_status' => PaymentStatus::REFUNDED
            ]);

            return true;
        }


        if ($webhook_response->status !== PaymentEventStatus::SUCCESS) {
            return false;
        }

        $this->pledge_service->partial_update($id, [
            'status' => PledgeStatus::REFUNDED,
            'payment_status' => PaymentStatus::REFUNDED
        ]);

        return true;
    }
}
