<?php
/**
 * @var Growfund\Views\Components\PaymentMethodCard $payment_method_card
 */

use Growfund\Supports\Payment;
use Growfund\Views\Components\Form\RadioField;
use Growfund\Views\Components\UI\Image;

defined( 'ABSPATH' ) || exit;


?>

<div class="growfund-payment-method-card">
    <div class="growfund-payment-method-card-title-wrapper">
    <span class="growfund-payment-method-card-title">
        <?php esc_html_e('Payment method', 'growfund'); ?>
    </span>

    <?php if ($payment_method_card->error_msg) : ?>
        <span class="growfund-form-error"><?php echo esc_html($payment_method_card->error_msg); ?></span>
    <?php endif; ?>
    </div>
    <?php if (empty($payment_method_card->payment_methods)) : ?>
        <p class="growfund-payment-method-card-empty">
            <?php esc_html_e('No payment method is available yet, so pledges cannot be made. Please contact the site owner.', 'growfund'); ?>
        </p>
    <?php endif; ?>
    <div class="growfund-payment-method-card-wrapper">
        <?php
        // A disabled radio is not submitted, so pre-select the first method that is configured, not simply the first one.
        $growfund_default_method = null;

        foreach ($payment_method_card->payment_methods as $growfund_candidate) {
            if (Payment::is_configured_payment_method($growfund_candidate->name)) {
                $growfund_default_method = $growfund_candidate->name;
                break;
            }
        }

        foreach ($payment_method_card->payment_methods as $growfund_payment_method) :
            $growfund_payment_gateway_is_configured = Payment::is_configured_payment_method($growfund_payment_method->name);
            $growfund_payment_label = $growfund_payment_method->config['label'] ?? $growfund_payment_method->config['title'];
            $growfund_payment_logo  = $growfund_payment_method->config['logo'] ?? '';
            $growfund_payment_logo  = is_string($growfund_payment_logo) ? $growfund_payment_logo : ($growfund_payment_logo['url'] ?? '');
            ?>
            <div class="growfund-payment-method-card-option-item">
                <label>
                    <input
                        type="radio"
                        class="growfund-input"
                        name="payment_method"
                        value="<?php echo esc_attr($growfund_payment_method->name); ?>"
                        <?php checked($growfund_payment_method->name === $growfund_default_method); ?>
                        <?php disabled(!$growfund_payment_gateway_is_configured); ?>
                    />
                    <?php if ($growfund_payment_logo) : ?>
                        <img src="<?php echo esc_url($growfund_payment_logo); ?>" alt="" height="20" />
                    <?php endif; ?>
                    <span><?php echo esc_html($growfund_payment_label); ?></span>
                </label>
                <?php if (!$growfund_payment_gateway_is_configured) : ?>
                    <div class="growfund-payment-method-card-item-warning-info">
                        <?php
                        /* translators: %s: payment method name */
                        printf(esc_html__('Please contact your administrator to active %s.', 'growfund'), esc_html($growfund_payment_label));
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
