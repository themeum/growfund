<?php
/**
 * The top card: the reward that was chosen (or the amount, for a pledge without one), and extra support.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
use Growfund\Supports\Currency;
?>
<section class="growfund-co-card growfund-pledge-reward-card" aria-labelledby="growfund-co-reward-title">
    <div class="growfund-co-card-row">
        <div class="growfund-co-card-text">
            <span class="growfund-co-card-label" id="growfund-co-reward-title">
                <?php echo $s->has_reward ? esc_html__('Your reward', 'growfund') : esc_html__('Your pledge', 'growfund'); ?>
            </span>
            <?php if ($s->has_reward) : ?>
                <strong class="growfund-co-card-value"><?php echo esc_html($s->reward->title); ?></strong>
                <?php if (!empty($s->reward->description)) : ?>
                    <span class="growfund-co-card-desc"><?php echo esc_html(wp_strip_all_tags($s->reward->description)); ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="growfund-co-card-side">
            <?php if ($s->has_reward) : ?>
                <strong class="growfund-co-card-price"><?php echo esc_html(Currency::format($s->reward->amount)); ?></strong>
                <a class="growfund-co-card-action" href="<?php echo esc_url(growfund_campaign_url($s->campaign->slug)); ?>"><?php esc_html_e('Change', 'growfund'); ?></a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($s->has_reward && !empty($s->reward->items)) : ?>
        <ul class="growfund-co-included">
            <?php foreach ($s->reward->items as $growfund_item) : ?>
                <li>
                    <span><?php echo esc_html($growfund_item->title); ?></span>
                    <span class="growfund-co-included-qty">&times; <?php echo esc_html($growfund_item->quantity ?? 0); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php
    CheckoutField::text([
        'name'      => $s->has_reward ? 'bonus_support_amount' : 'amount',
        'id'        => 'growfund_pledge_amount_input',
        'label'     => $s->has_reward ? __('Add extra support (optional)', 'growfund') : __('Pledge amount', 'growfund'),
        'value'     => $s->has_reward ? 0 : $s->input_amount,
        'inputmode' => 'decimal',
        'error'     => CheckoutErrors::for_field('amount'),
    ]);
    ?>
</section>
