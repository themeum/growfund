<?php
/**
 * Delivery: home delivery or local pickup, and the shipping address.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Pledge\DeliveryOption;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
use Growfund\Supports\CheckoutPartial;
?>
<section class="growfund-co-section" aria-labelledby="growfund-co-ship-title">
    <h2 class="growfund-co-section-title" id="growfund-co-ship-title"><?php esc_html_e('Shipping address', 'growfund'); ?></h2>
    <p class="growfund-co-section-note"><?php esc_html_e('Where your reward gets delivered.', 'growfund'); ?></p>

    <?php if ($s->reward->allow_local_pickup) : ?>
        <?php
        CheckoutField::select([
            'name'    => 'delivery_option',
            'id'      => 'delivery_option',
            'label'   => __('How would you like to receive your reward?', 'growfund'),
            'value'   => DeliveryOption::HOME_DELIVERY,
            'options' => [
                ['label' => __('Home delivery', 'growfund'), 'value' => DeliveryOption::HOME_DELIVERY],
                ['label' => __('Local pickup', 'growfund'), 'value' => DeliveryOption::LOCAL_PICKUP],
            ],
            'error'   => CheckoutErrors::for_field('delivery_option'),
        ]);
        ?>
        <div id="local_pickup_instructions" class="growfund-co-note-box growfund-rich-text-content growfund-hidden">
            <?php growfund_echo_safe_html($s->reward->local_pickup_instructions); ?>
        </div>
    <?php else : ?>
        <input type="hidden" id="delivery_option" name="delivery_option" value="<?php echo esc_attr(DeliveryOption::HOME_DELIVERY); ?>" />
    <?php endif; ?>

    <div class="growfund-co-fields" id="shipping_address_section">
        <?php
        CheckoutPartial::render('parts/address', [
            'name'                 => 'shipping_address',
            'id_prefix'            => 'shipping',
            'values'               => $s->shipping_address,
            'countries'            => $s->countries,
            'autocomplete_section' => 'shipping',
            'compact'              => false,
        ]);

        CheckoutField::checkbox([
            'name'    => 'is_billing_address_same',
            'id'      => 'is_billing_address_same',
            'label'   => __('Billing address is the same as shipping', 'growfund'),
            'checked' => $s->billing_same,
            'error'   => CheckoutErrors::for_field('is_billing_address_same'),
        ]);
        ?>
    </div>
</section>
