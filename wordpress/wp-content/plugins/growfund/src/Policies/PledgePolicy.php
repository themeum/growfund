<?php

namespace Growfund\Policies;

defined( 'ABSPATH' ) || exit;

use Growfund\Capabilities\BackerCapabilities;
use Growfund\Capabilities\PledgeCapabilities;
use Growfund\Constants\Pledge\DeliveryOption;
use Growfund\Constants\Status\PledgeStatus;
use Growfund\Exceptions\AuthorizationException;
use Growfund\Exceptions\InvalidValidationRuleException;
use Growfund\Services\CampaignService;
use Growfund\Services\PledgeService;

/**
 * @method void authorize_paginated(int|null $user_id = null)
 * @method void authorize_backer_pledges(int $backer_id, int|null $user_id = null)
 * @method void authorize_get_by_id(int $pledge_id, int|null $user_id = null)
 * @method void authorize_create(int $campaign_id, int|null $user_id = null)
 * @method void authorize_update_status(int $pledge_id, int|null $user_id = null)
 * @method void authorize_change_status(int $pledge_id, string $status, int|null $user_id = null)
 * @method void authorize_create_with_status(string $status, int|null $user_id = null)
 * @method void authorize_delete(int $pledge_id, int|null $user_id = null)
 * @method void authorize_empty_trash(int|null $user_id = null)
 * @method void authorize_bulk_actions(string $action, int[] $pledge_ids, int|null $user_id = null)
 * @method void authorize_mark_as_ready_for_pickup(int $pledge_id, int|null $user_id = null)
 * @method void authorize_admin_only(int|null $user_id = null)
 */
class PledgePolicy extends BasePolicy
{
    protected $pledge_service;

    public function __construct()
    {
        $this->pledge_service = new PledgeService();
    }

    public function paginated($user_id = null)
    {
        if (!growfund_user($user_id)->can(PledgeCapabilities::READ)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function backer_pledges(int $backer_id, $user_id = null)
    {
        $user = growfund_user($user_id);

        if (!$user->can(PledgeCapabilities::READ)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }

        if ((int) $user->get_id() !== $backer_id && !$user->can(BackerCapabilities::READ_OTHERS)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function get_by_id(int $pledge_id, $user_id = null)
    {
        if (!growfund_user($user_id)->can(PledgeCapabilities::READ, $pledge_id)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function create(int $campaign_id, $user_id = null)
    {
        if (!growfund_user($user_id)->can(PledgeCapabilities::CREATE, $campaign_id)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function update_status(int $pledge_id, $user_id = null)
    {
        $pledge = $this->pledge_service->get_by_id($pledge_id);

        if (PledgeStatus::COMPLETED === $pledge->status) {
            throw new InvalidValidationRuleException(esc_html__('Completed pledges can not be updated', 'growfund'));
        }

        if (!growfund_user($user_id)->can(PledgeCapabilities::EDIT_STATUS, $pledge_id)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    /**
     * Only admins (allowed by BasePolicy) may confirm a payment or revive a pledge:
     * everyone else can only cancel one which is still open.
     */
    public function change_status(int $pledge_id, string $status, $user_id = null)
    {
        $this->update_status($pledge_id, $user_id);

        $pledge = $this->pledge_service->get_by_id($pledge_id);
        $open_statuses = [PledgeStatus::PENDING, PledgeStatus::FAILED, PledgeStatus::IN_PROGRESS];

        if ($status !== PledgeStatus::CANCELLED || !in_array($pledge->status, $open_statuses, true)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    /**
     * A manual pledge created by a non-admin always waits for an admin to confirm the payment.
     */
    public function create_with_status(string $status, $user_id = null)
    {
        if ($status !== '' && $status !== PledgeStatus::PENDING) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function delete(int $pledge_id, $user_id = null)
    {
        $pledge = $this->pledge_service->get_by_id($pledge_id);

        if (PledgeStatus::COMPLETED === $pledge->status || PledgeStatus::BACKED === $pledge->status) {
            throw new InvalidValidationRuleException(esc_html__('Completed pledges can not be deleted', 'growfund'));
        }

        if (!growfund_user($user_id)->can(PledgeCapabilities::DELETE, $pledge_id)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function empty_trash($user_id = null)
    {
        if (!growfund_user($user_id)->can(PledgeCapabilities::DELETE)) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function bulk_actions(string $action, array $pledge_ids, $user_id = null)
    {
        if ($action === 'restore') {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }

        foreach ($pledge_ids as $pledge_id) {
            $this->authorize_delete($pledge_id, $user_id = null);
        }
    }

    /**
     * Authorize admin only activities.
     * Admins are already allowed by BasePolicy, so everyone reaching this is denied.
     *
     * @param int|null $user_id
     * @return void
     */
    public function admin_only($user_id = null)
    {
        if (!growfund_user($user_id)->is_admin()) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }
    }

    public function mark_as_ready_for_pickup(int $pledge_id, $user_id = null)
    {
        $user_id = (int) growfund_user($user_id)->get_id();
        $pledge = $this->pledge_service->get_by_id($pledge_id);

        // The edit capability also covers the backer's own pledge, so check for the campaign's team instead.
        if (
            !$pledge
            || (
                (int) ($pledge->campaign->author->id ?? 0) !== $user_id
                && (int) ($pledge->campaign->fundraiser->id ?? 0) !== $user_id
                && !(new CampaignService())->is_collaborator($user_id, (int) $pledge->campaign->id)
            )
        ) {
            throw new AuthorizationException(esc_html__('You do not have permission for this action', 'growfund'));
        }

        if (
            $pledge->status !== PledgeStatus::BACKED 
            || $pledge->delivery_option !== DeliveryOption::LOCAL_PICKUP 
            || empty($pledge->reward)
        ) {
            throw new InvalidValidationRuleException(esc_html__('Cannot mark as ready for pickup', 'growfund'));
        }
    }
}
