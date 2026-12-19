<?php
/**
 * The one checkout page, for both donations and pledges.
 *
 * Each mode adds its own parts through the growfund_checkout_* hooks (see Growfund\Checkout\CheckoutSections):
 * the heading, a top card, the sections of the form, and the summary. Nothing here is specific to a mode.
 *
 * @var Growfund\Views\Pages\DonationCheckoutPage|Growfund\Views\Pages\PledgeCheckoutPage $donation_checkout_page
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\Utils;

$growfund_page = $donation_checkout_page ?? $pledge_checkout_page;
$growfund_mode = $growfund_page->mode();

$growfund_heading = apply_filters(HookNames::CHECKOUT_HEADING, ['title' => '', 'subtitle' => ''], $growfund_page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

$growfund_page_error = growfund_flash_get_message('checkout_error');

foreach (['campaign_id', 'reward_id', 'pledge_option'] as $growfund_error_key) {
    $growfund_page_error = $growfund_page_error ?: CheckoutErrors::for_field($growfund_error_key);
}
?>

<form method="POST" action="<?php echo esc_url(Utils::get_checkout_submit_url()); ?>" class="growfund-co-form growfund-form" novalidate>
    <?php growfund_nonce_field(); ?>
    <input type="hidden" name="campaign_id" value="<?php echo esc_attr($growfund_page->campaign->id); ?>" />
    <?php do_action(HookNames::CHECKOUT_FORM_FIELDS, $growfund_page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>

    <div class="growfund-co growfund-<?php echo esc_attr($growfund_mode); ?>-checkout-page"<?php echo $growfund_page->root_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr in the page class. ?>>

        <div class="growfund-co-head">
            <a class="growfund-co-back" href="<?php echo esc_url(growfund_campaign_url($growfund_page->campaign->slug)); ?>">
                &larr; <?php esc_html_e('Back to campaign', 'growfund'); ?>
            </a>
            <h1 class="growfund-co-title"><?php echo esc_html($growfund_heading['title']); ?></h1>
            <p class="growfund-co-subtitle"><?php echo esc_html($growfund_heading['subtitle']); ?></p>
        </div>

        <?php if ($growfund_page_error) : ?>
            <div class="growfund-co-alert" role="alert"><?php echo esc_html($growfund_page_error); ?></div>
        <?php endif; ?>

        <div class="growfund-co-layout">
            <div class="growfund-co-main">
                <?php do_action(HookNames::CHECKOUT_TOP, $growfund_page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
                <?php do_action(HookNames::CHECKOUT_SECTIONS, $growfund_page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
            </div>

            <aside class="growfund-co-summary" aria-label="<?php esc_attr_e('Order summary', 'growfund'); ?>">
                <div class="growfund-co-summary-card">
                    <?php do_action(HookNames::CHECKOUT_SUMMARY, $growfund_page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
                </div>
            </aside>
        </div>
    </div>
</form>
