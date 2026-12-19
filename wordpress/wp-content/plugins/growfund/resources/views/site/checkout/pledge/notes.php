<?php
/**
 * Notes under the payment: rewards are not guaranteed. The campaign's FAQs stay on the campaign page.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

?>
<section class="growfund-co-note-box growfund-pledge-risk">
    <strong><?php esc_html_e('Rewards aren\'t guaranteed.', 'growfund'); ?></strong>
    <p>
        <?php
        /* translators: %s: site name */
        echo esc_html(sprintf(__("Your pledge will support an ambitious creative project that has yet to be developed. There's a risk that, despite a creator's efforts, your reward may not be fulfilled. We urge you to consider this risk prior to pledging. %s is not responsible for reward fulfillment or refunds.", 'growfund'), growfund_site_name()));
        ?>
    </p>
</section>
