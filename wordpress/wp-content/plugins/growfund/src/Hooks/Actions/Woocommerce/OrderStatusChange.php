<?php

namespace Growfund\Hooks\Actions\Woocommerce;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Constants\HookTypes;
use Growfund\Constants\Status\DonationStatus;
use Growfund\Constants\Status\PledgeStatus;
use Growfund\Constants\Tables;
use Growfund\Services\DonationService;
use Growfund\Services\PledgeService;
use Growfund\Hooks\BaseHook;
use Growfund\QueryBuilder;
use Growfund\Supports\Woocommerce;
use Growfund\Supports\WoocommerceToNative;
use Override;

class OrderStatusChange extends BaseHook
{
    public function get_name()
    {
        return HookNames::WC_ORDER_STATUS_CHANGED;
    }

    public function get_type()
    {
        return HookTypes::ACTION;
    }

    public function get_args_count()
    {
        return 4;
    }

    public function get_priority()
    {
        return 40;
    }

    public function handle(...$args)
    {
        list($order_id, $previous_status, $next_status, $order) = $args;

        if (!Woocommerce::has_growfund_product_in_order($order)) {
            return;
        }

        $this->sync_contribution_status($order, $next_status);
    }

    protected function sync_contribution_status($order, $new_status)
    {
        if ($this->sync_draft_contribution($order, $new_status)) {
            return;
        }

        $is_donation_mode = growfund_app()->is_donation_mode();

        $contribution = QueryBuilder::query()->table($is_donation_mode ? Tables::DONATIONS : Tables::PLEDGES)
            ->where('transaction_id', Woocommerce::get_transaction_id_from_order($order))
            ->first();

        if (empty($contribution)) {
            return;
        }

        $service = $is_donation_mode ? new DonationService() : new PledgeService();

        // Updating through the service fires the status update event, so the status emails are sent.
        $service->partial_update((int) $contribution->ID, [
            'status' => WoocommerceToNative::contribution_status($new_status),
            'payment_status' => WoocommerceToNative::payment_status($new_status),
        ]);
    }

    /**
     * A pledge or donation of the WooCommerce engine is a draft until its order is placed and paid (or put on hold).
     * - An unpaid order keeps it a draft.
     * - A cancelled order cancels the draft, and a failed order fails it, both silently as it was never announced.
     * - Any other status confirms it, which fires the events skipped at creation.
     *
     * @param \WC_Order $order
     * @param string $new_status
     * @return bool True if the contribution was a draft and has been handled.
     */
    protected function sync_draft_contribution($order, $new_status)
    {
        $is_donation_mode = growfund_app()->is_donation_mode();

        $contribution = QueryBuilder::query()->table($is_donation_mode ? Tables::DONATIONS : Tables::PLEDGES)
            ->where('transaction_id', Woocommerce::get_transaction_id_from_order($order))
            ->first();

        $draft_status = $is_donation_mode ? DonationStatus::DRAFT : PledgeStatus::DRAFT;

        if (empty($contribution) || $contribution->status !== $draft_status) {
            return false;
        }

        $service = $is_donation_mode ? new DonationService() : new PledgeService();
        $status = str_replace('wc-', '', (string) $new_status);

        if (in_array($status, ['pending', 'checkout-draft'], true)) {
            return true;
        }

        if ($status === 'cancelled') {
            $service->cancel_draft((int) $contribution->ID);

            return true;
        }

        if ($status === 'failed') {
            $service->fail_draft((int) $contribution->ID);

            return true;
        }

        $service->confirm_draft((int) $contribution->ID, [
            'status' => WoocommerceToNative::contribution_status($new_status),
            'payment_status' => WoocommerceToNative::payment_status($new_status),
        ]);

        return true;
    }
}
