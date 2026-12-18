<?php

namespace Growfund\Constants\Status;

defined( 'ABSPATH' ) || exit;

use Growfund\Traits\HasConstants;

class DonationStatus
{
    use HasConstants;

    /**
     * An online donation created at checkout that the payment gateway has not confirmed yet.
     */
    const DRAFT = 'draft';
    const PENDING = 'pending';
    const COMPLETED = 'completed';
    const FAILED = 'failed';
    const CANCELLED = 'cancelled';
    const REFUNDED = 'refunded';
    const TRASHED = 'trashed';
}
