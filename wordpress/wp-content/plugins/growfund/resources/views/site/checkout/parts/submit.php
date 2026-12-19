<?php
/**
 * The privacy consent, the pay button.
 *
 * The consent is only asked for when WordPress has a privacy policy page (Settings > Privacy). Without
 * one there is nothing to link to, so there is no checkbox and the form sends the agreement itself.
 *
 * @var Growfund\Views\Pages\CheckoutPage $page
 * @var string $label  The button text before the payment method adds its suffix.
 * @var string $verb   Unused here; kept for themes that override this partial.
 * @var string $mode   "donation" or "pledge".
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\CheckoutField;

$growfund_privacy_url = growfund_privacy_policy_url();
?>
<div class="growfund-co-submit-block">
    <?php if ($growfund_privacy_url !== '') : ?>
        <?php
        CheckoutField::checkbox([
            'name'  => 'terms_agreement',
            'id'    => 'terms_agreement_checkbox',
            'label' => sprintf(
                /* translators: %s: link to the privacy policy, with the words "Privacy Policy" */
                __('I agree to how my details are used, as described in the %s.', 'growfund'),
                '<a href="' . esc_url($growfund_privacy_url) . '" target="_blank" rel="noopener">' . esc_html__('Privacy Policy', 'growfund') . '</a>'
            ),
        ]);
        ?>
    <?php else : ?>
        <input type="hidden" name="terms_agreement" value="1">
    <?php endif; ?>

    <button type="submit" id="growfund_checkout_page_<?php echo esc_attr($mode); ?>_button" class="growfund-button growfund-branding-btn growfund-co-submit" data-base-label="<?php echo esc_attr($label); ?>">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
        <span class="growfund-co-submit-label"><?php echo esc_html($label); ?></span>
    </button>
</div>
