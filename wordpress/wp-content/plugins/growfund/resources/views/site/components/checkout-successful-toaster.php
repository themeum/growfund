<?php
/**
 * Shown after a pledge goes through: what was pledged, a short receipt, and where to go next.
 *
 * @var Growfund\Views\Components\CheckoutSuccessfulToaster $checkout_successful_toaster
 */

use Growfund\Supports\Currency;

defined( 'ABSPATH' ) || exit;

$growfund_pledge   = $checkout_successful_toaster->pledge;
$growfund_payment  = $growfund_pledge->payment ?? null;
$growfund_backer   = trim(($growfund_pledge->backer->first_name ?? '') . ' ' . ($growfund_pledge->backer->last_name ?? ''));
$growfund_method   = $growfund_payment->payment_method ?? null;
$growfund_title    = $checkout_successful_toaster->confirmation_title ?: __('Thank you for backing this campaign', 'growfund');
$growfund_message  = $checkout_successful_toaster->confirmation_description ?: __('Your pledge is confirmed. A confirmation email with the details is on its way.', 'growfund');

$growfund_rows = array_filter([
    __('Campaign', 'growfund')       => $growfund_pledge->campaign->title ?? '',
    __('Reward', 'growfund')         => !empty($growfund_pledge->reward) ? ($growfund_pledge->reward->title ?? __('With rewards', 'growfund')) : __('No reward', 'growfund'),
    __('Payment method', 'growfund') => $growfund_method->label ?? '',
    __('Backer', 'growfund')         => $growfund_backer,
    __('Email', 'growfund') => $growfund_pledge->backer->email ?? '',
    __('Reference', 'growfund')      => '#' . ($growfund_pledge->id ?? ''),
], static function ($value) {
    return $value !== '' && $value !== '#';
});
?>

<div class="growfund-checkout-successful-toaster-container" role="status">
    <div class="growfund-checkout-successful-toaster-icon-wrapper">
        <div class="growfund-checkout-successful-toaster-icon">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
        </div>
    </div>

    <div class="growfund-checkout-successful-toaster-title-wrapper">
        <h2 class="growfund-checkout-successful-toaster-title"><?php echo esc_html($growfund_title); ?></h2>
        <p class="growfund-checkout-successful-toaster-subtitle"><?php echo esc_html($growfund_message); ?></p>
    </div>

    <div class="growfund-checkout-successful-toaster-amount-group">
        <span class="growfund-checkout-successful-toaster-amount-label"><?php esc_html_e('You pledged', 'growfund'); ?></span>
        <strong class="growfund-checkout-successful-toaster-amount-value"><?php echo esc_html(Currency::format($growfund_payment->total ?? 0)); ?></strong>
    </div>

    <dl class="growfund-checkout-successful-toaster-receipt">
        <?php foreach ($growfund_rows as $growfund_label => $growfund_value) : ?>
            <div class="growfund-checkout-successful-toaster-row">
                <dt><?php echo esc_html($growfund_label); ?></dt>
                <dd><?php echo esc_html($growfund_value); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <?php if (growfund_is_support_future_payment($growfund_method->name ?? '')) : ?>
        <p class="growfund-checkout-successful-toaster-funding-note">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
            <span><?php esc_html_e("You'll be charged only if the campaign is successfully funded.", 'growfund'); ?></span>
        </p>
    <?php endif; ?>

    <div class="growfund-checkout-successful-toaster-actions">
        <a class="growfund-button growfund-branding-btn growfund-checkout-successful-toaster-primary" href="<?php echo esc_url(growfund_user_dashboard_url()); ?>"><?php esc_html_e('View my pledges', 'growfund'); ?></a>
        <a class="growfund-checkout-successful-toaster-secondary" href="<?php echo esc_url(growfund_campaign_url($growfund_pledge->campaign->slug ?? '')); ?>"><?php esc_html_e('Back to campaign', 'growfund'); ?></a>
    </div>
</div>
