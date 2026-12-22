<?php
/**
 * The summary beside the form: who the gift goes to, and the total.
 *
 * @var Growfund\Checkout\DonationSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\Currency;
use Growfund\Views\Components\UI\Image;
?>
<details class="growfund-co-summary-details" open>
    <summary>
        <span><?php esc_html_e('Order summary', 'growfund'); ?></span>
        <strong data-mirror="total_due_amount"><?php echo esc_html(Currency::format($s->default_amount)); ?></strong>
    </summary>

    <div class="growfund-co-campaign">
        <?php $growfund_image = $s->campaign->images[0]['url'] ?? ''; ?>
        <?php if ($growfund_image) : ?>
            <div class="growfund-co-campaign-image">
                <?php growfund_render(new Image(['src' => $growfund_image, 'alt' => $s->campaign->title])); ?>
            </div>
        <?php endif; ?>
        <div class="growfund-co-campaign-text">
            <span class="growfund-co-campaign-kicker"><?php esc_html_e('You are giving to', 'growfund'); ?></span>
            <strong class="growfund-co-campaign-title"><?php echo esc_html($s->campaign->title); ?></strong>
        </div>
    </div>


    <div class="growfund-co-total">
        <div class="growfund-co-total-row">
            <span><?php esc_html_e('Total today', 'growfund'); ?></span>
            <strong id="total_due_amount"><?php echo esc_html(Currency::format($s->default_amount)); ?></strong>
        </div>
        <span class="growfund-co-total-note"><?php esc_html_e('Charged once. No recurring payment.', 'growfund'); ?></span>
    </div>
</details>
