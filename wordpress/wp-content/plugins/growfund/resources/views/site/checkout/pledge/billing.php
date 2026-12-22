<?php
/**
 * Billing address. Hidden while it is the same as the shipping address.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\CheckoutPartial;
?>
<section id="checkout_billing_address_section" class="growfund-co-section <?php echo $s->has_physical_goods && $s->billing_same ? 'growfund-hidden' : ''; ?>" aria-labelledby="growfund-co-bill-title">
    <h2 class="growfund-co-section-title" id="growfund-co-bill-title"><?php esc_html_e('Billing address', 'growfund'); ?></h2>
    <?php
    CheckoutPartial::render('parts/address', [
        'name'                 => 'billing_address',
        'id_prefix'            => 'billing',
        'values'               => $s->billing_address,
        'countries'            => $s->countries,
        'autocomplete_section' => 'billing',
        'compact'              => false,
    ]);
    ?>
</section>
