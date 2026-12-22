<?php
/**
 * The summary beside the form: what is being backed, the lines that add up, and the total.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\Currency;
use Growfund\Views\Components\UI\Image;

$growfund_image = $s->has_reward ? ($s->reward->image['url'] ?? '') : ($s->campaign->images[0]['url'] ?? '');
?>
<details class="growfund-co-summary-details" open>
    <summary>
        <span><?php esc_html_e('Order summary', 'growfund'); ?></span>
        <strong data-mirror="checkout_total_amount"><?php echo esc_html(Currency::format($s->total)); ?></strong>
    </summary>

    <div class="growfund-co-campaign">
        <?php if ($growfund_image) : ?>
            <div class="growfund-co-campaign-image">
                <?php growfund_render(new Image(['src' => $growfund_image, 'alt' => $s->has_reward ? $s->reward->title : $s->campaign->title])); ?>
            </div>
        <?php endif; ?>
        <div class="growfund-co-campaign-text">
            <span class="growfund-co-campaign-kicker"><?php esc_html_e('You are backing', 'growfund'); ?></span>
            <strong class="growfund-co-campaign-title"><?php echo esc_html($s->campaign->title); ?></strong>
        </div>
    </div>

    <dl class="growfund-co-lines">
        <?php if ($s->has_reward) : ?>
            <div class="growfund-co-line">
                <dt><?php echo esc_html($s->reward->title); ?></dt>
                <dd><?php echo esc_html(Currency::format($s->reward->amount)); ?></dd>
            </div>
        <?php endif; ?>
        <?php if ($s->has_physical_goods) : ?>
            <div class="growfund-co-line" id="checkout_shipping_section" data-shipping-costs="<?php echo esc_attr(wp_json_encode($s->reward->shipping_costs ?? [])); ?>">
                <dt><?php esc_html_e('Shipping', 'growfund'); ?></dt>
                <dd id="checkout_shipping_amount" data-shipping-amount="<?php echo esc_attr($s->shipping_amount); ?>"><?php echo esc_html(Currency::format($s->shipping_amount)); ?></dd>
            </div>
        <?php endif; ?>
    </dl>

    <div class="growfund-co-total">
        <div class="growfund-co-total-row">
            <span><?php esc_html_e('Pledge total', 'growfund'); ?></span>
            <strong id="checkout_total_amount"><?php echo esc_html(Currency::format($s->total)); ?></strong>
        </div>
        <span class="growfund-co-total-note"><?php esc_html_e('Reward plus shipping. Charged once.', 'growfund'); ?></span>
    </div>
</details>
