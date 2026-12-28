<?php
/**
 * Payment: a list of methods, and a short panel under the chosen one.
 *
 * @var Growfund\Views\Pages\CheckoutPage $page
 * @var \Growfund\Payments\DTO\PaymentGatewayDTO[] $methods
 * @var Growfund\Checkout\CheckoutSections $section
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\PaymentEngine;
use Growfund\Core\AppSettings;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\Payment;

// With WooCommerce as the engine its own checkout takes the payment.
if (growfund_settings(AppSettings::PAYMENT)->get_payment_engine() !== PaymentEngine::NATIVE) {
    return;
}

// A disabled radio is not sent, so the first method that is set up is the one that starts chosen.
$growfund_default_method = null;

foreach ($methods as $growfund_candidate) {
    if (Payment::is_configured_payment_method($growfund_candidate->name)) {
        $growfund_default_method = $growfund_candidate->name;
        break;
    }
}

$growfund_payment_error = CheckoutErrors::for_field('payment_method');
?>
<section class="growfund-co-section" aria-labelledby="growfund-co-pay-title">
    <h2 class="growfund-co-section-title" id="growfund-co-pay-title"><?php esc_html_e('Payment', 'growfund'); ?></h2>
    <p class="growfund-co-section-note"><?php esc_html_e('All transactions are secure and encrypted.', 'growfund'); ?></p>

    <?php if (empty($methods)) : ?>
        <p class="growfund-co-notice"><?php esc_html_e('No payment method is available yet, so this cannot be paid. Please contact the site owner.', 'growfund'); ?></p>
    <?php else : ?>
        <div class="growfund-pay" role="radiogroup" aria-label="<?php esc_attr_e('Payment method', 'growfund'); ?>">
            <?php
            foreach ($methods as $growfund_method) :
                $growfund_configured = Payment::is_configured_payment_method($growfund_method->name);
                $growfund_label      = (string) ($growfund_method->config['label'] ?? $growfund_method->config['title'] ?? $growfund_method->name);
                $growfund_logo       = $growfund_method->config['logo'] ?? '';
                $growfund_logo       = is_string($growfund_logo) ? $growfund_logo : ($growfund_logo['url'] ?? '');
                $growfund_is_online  = $growfund_method->type === \Growfund\Payments\Constants\PaymentGatewayType::ONLINE;
                /* translators: %s: payment method name, added to the pay button */
                $growfund_suffix     = $growfund_is_online ? sprintf(__(' with %s', 'growfund'), $growfund_label) : '';
                $growfund_note       = $growfund_configured ? $section->payment_note($growfund_method) : '';
                ?>
                <div class="growfund-pay-option">
                    <label class="growfund-pay-label">
                        <input
                            type="radio"
                            class="growfund-input"
                            name="payment_method"
                            value="<?php echo esc_attr($growfund_method->name); ?>"
                            data-suffix="<?php echo esc_attr($growfund_suffix); ?>"
                            <?php checked($growfund_method->name === $growfund_default_method); ?>
                            <?php disabled(!$growfund_configured); ?>
                        />
                        <span class="growfund-pay-name"><?php echo esc_html($growfund_label); ?></span>
                        <?php if ($growfund_logo) : ?>
                            <img class="growfund-pay-logo" src="<?php echo esc_url($growfund_logo); ?>" alt="" height="22" />
                        <?php endif; ?>
                    </label>
                    <?php if (!$growfund_configured || $growfund_note !== '') : ?>
                        <div class="growfund-pay-panel">
                            <?php if ($growfund_configured) : ?>
                                <p><?php echo esc_html($growfund_note); ?></p>
                            <?php else : ?>
                                <p class="growfund-pay-warning">
                                    <?php
                                    /* translators: %s: payment method name */
                                    printf(esc_html__('Please contact your administrator to activate %s.', 'growfund'), esc_html($growfund_label));
                                    ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($growfund_payment_error) : ?>
            <p class="growfund-form-error" role="alert"><?php echo esc_html($growfund_payment_error); ?></p>
        <?php endif; ?>
    <?php endif; ?>
</section>
