<?php
/**
 * Shown after a donation: what was given, a short receipt, and where to go next.
 *
 * @var Growfund\Views\Components\PaymentSuccessToaster $payment_success_toaster
 */

use Growfund\Constants\DateTimeFormats;
use Growfund\Payments\Constants\PaymentGatewayType;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;

defined( 'ABSPATH' ) || exit;

$growfund_donation  = $payment_success_toaster->donation;
$growfund_is_online = ($growfund_donation->payment_method->type ?? '') === PaymentGatewayType::ONLINE;
$growfund_donor     = trim(($growfund_donation->donor->first_name ?? '') . ' ' . ($growfund_donation->donor->last_name ?? ''));

if ($growfund_is_online) {
    $growfund_title   = $payment_success_toaster->confirmation_title ?: __('Thank you for your donation', 'growfund');
    $growfund_message = $payment_success_toaster->confirmation_description ?: __('Your payment went through. Your receipt is ready to download below.', 'growfund');
} else {
    $growfund_title   = __('Thank you for your donation', 'growfund');
    $growfund_message = __('Your donation is recorded and your receipt is ready to download below.', 'growfund');
}

$growfund_rows = array_filter([
    __('Campaign', 'growfund')       => $growfund_donation->campaign->title ?? '',
    __('Date', 'growfund')           => !empty($growfund_donation->created_at) ? Date::format($growfund_donation->created_at, DateTimeFormats::HUMAN_READABLE_DATE) : '',
    __('Payment method', 'growfund') => $growfund_donation->payment_method->label ?? '',
    __('Donor', 'growfund')          => $growfund_donor,
    __('Email', 'growfund') => $growfund_donation->donor->email ?? '',
    __('Reference', 'growfund')      => !empty($growfund_donation->id) ? '#' . $growfund_donation->id : '',
], static function ($value) {
    return $value !== '' && $value !== null;
});

$growfund_campaign_slug = $growfund_donation->campaign->slug ?? '';
?>

<div class="growfund-payment-success-toaster-container" role="status">
    <div class="growfund-payment-success-toaster-icon-wrapper">
        <div class="growfund-payment-success-toaster-icon">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
        </div>
    </div>

    <div class="growfund-payment-success-toaster-title-wrapper">
        <h2 class="growfund-payment-success-toaster-title"><?php echo esc_html($growfund_title); ?></h2>
        <p class="growfund-payment-success-toaster-subtitle"><?php echo esc_html($growfund_message); ?></p>
    </div>

    <div class="growfund-payment-success-toaster-amount-group">
        <span class="growfund-payment-success-toaster-amount-label"><?php esc_html_e('You donated', 'growfund'); ?></span>
        <strong class="growfund-payment-success-toaster-amount-value"><?php echo esc_html(Currency::format($growfund_donation->amount ?? 0)); ?></strong>
    </div>

    <dl class="growfund-payment-success-toaster-receipt">
        <?php foreach ($growfund_rows as $growfund_label => $growfund_value) : ?>
            <div class="growfund-payment-success-toaster-row">
                <dt><?php echo esc_html($growfund_label); ?></dt>
                <dd><?php echo esc_html($growfund_value); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <div class="growfund-payment-success-toaster-actions">
        <a class="growfund-button growfund-branding-btn growfund-payment-success-toaster-primary" href="<?php echo esc_url(growfund_donation_receipt_download_url($growfund_donation->uid)); ?>"><?php esc_html_e('Download PDF receipt', 'growfund'); ?></a>
        <?php if ($growfund_campaign_slug) : ?>
            <a class="growfund-payment-success-toaster-secondary" href="<?php echo esc_url(growfund_campaign_url($growfund_campaign_slug)); ?>"><?php esc_html_e('Back to campaign', 'growfund'); ?></a>
        <?php endif; ?>
    </div>
</div>
