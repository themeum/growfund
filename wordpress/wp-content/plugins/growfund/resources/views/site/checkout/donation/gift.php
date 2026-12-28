<?php
/**
 * The gift: the amount that was chosen, with a way to change it, and the fund if the donor picks one.
 *
 * @var Growfund\Checkout\DonationSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\SuggestedOptionType;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
use Growfund\Supports\Arr;

// Picked on the campaign page: say so instead of asking again, unless the amount was rejected.
$growfund_collapsed = $s->chosen_amount && !$s->amount_error;

// The same amount rules the server applies, so the script can say what is wrong before sending.
$growfund_min = (float) ($s->campaign->min_donation_amount ?? 0);
$growfund_max = (float) ($s->campaign->max_donation_amount ?? 0);
$growfund_suggested = array_map(function ($option) {
    return (float) ($option['amount'] ?? 0);
}, $s->campaign->suggested_options ?? []);
?>
<section class="growfund-co-card growfund-donation-checkout-page-donation-wrapper<?php echo $growfund_collapsed ? ' is-collapsed' : ''; ?>" aria-labelledby="growfund-co-gift-title">
    <div class="growfund-donation-checkout-page-chosen">
        <div class="growfund-co-card-text">
            <span class="growfund-co-card-label" id="growfund-co-gift-title"><?php esc_html_e('Your donation', 'growfund'); ?></span>
            <strong class="growfund-co-card-value" id="growfund_chosen_amount"><?php echo $growfund_collapsed ? esc_html($s->short_money($s->chosen_amount)) : ''; ?></strong>
        </div>
        <?php if ($growfund_collapsed) : ?>
            <a href="#" class="growfund-co-card-action" id="growfund_change_amount"><?php esc_html_e('Change', 'growfund'); ?></a>
        <?php endif; ?>
    </div>

    <div class="growfund-co-amounts"
        data-amount-rules="<?php echo esc_attr(wp_json_encode([
            'custom'    => (bool) $s->custom_allowed,
            'suggested' => $growfund_suggested,
            'min'       => $growfund_min,
            'max'       => $growfund_max,
            /* translators: %s: minimum donation amount */
            'minError'  => sprintf(__('Minimum donation amount is %s', 'growfund'), $s->short_money($growfund_min)),
            /* translators: %s: maximum donation amount */
            'maxError'  => sprintf(__('Cannot donate more than %s', 'growfund'), $s->short_money($growfund_max)),
            'notAllowed' => __('Choose one of the amounts above', 'growfund'),
        ])); ?>">
        <div class="growfund-donation-checkout-page-donation-amount-wrapper">
            <?php foreach ($s->campaign->suggested_options ?? [] as $growfund_suggestion) : ?>
                <?php
                $growfund_is_default = $s->chosen_amount
                    ? (float) $growfund_suggestion['amount'] === $s->chosen_amount
                    : (bool) ($growfund_suggestion['is_default'] ?? false);
                $growfund_option_title = $s->campaign->suggested_option_type === SuggestedOptionType::AMOUNT_DESCRIPTION ? ($growfund_suggestion['description'] ?? '') : '';
                ?>
                <label class="growfund-donation-checkout-page-donation-radio-wrapper"<?php echo $growfund_option_title ? ' title="' . esc_attr($growfund_option_title) . '"' : ''; ?>>
                    <input type="radio" name="amount" class="growfund-input growfund-donation-checkout-page-donation-amount" value="<?php echo esc_attr($growfund_suggestion['amount'] ?? 0); ?>" <?php checked($growfund_is_default); ?> />
                    <span><?php echo esc_html($s->short_money($growfund_suggestion['amount'] ?? 0)); ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <?php if ($s->custom_allowed) : ?>
            <div class="growfund-donation-checkout-page-donation-input-wrapper">
                <?php
                CheckoutField::text([
                    'name'      => 'amount',
                    'id'        => 'growfund_donation_custom_amount',
                    'label'     => __('Other amount', 'growfund'),
                    'value'     => $s->default_amount ? $s->default_amount : '',
                    'inputmode' => 'decimal',
                ]);
                ?>
            </div>
        <?php endif; ?>
        <p class="growfund-form-error" data-error-for="amount"><?php echo esc_html($s->amount_error); ?></p>
    </div>

    <?php if ($s->has_fund_choice) : ?>
        <?php
        CheckoutField::select([
            'name'        => 'fund_id',
            'id'          => 'growfund_fund_id',
            'label'       => __('Where your gift goes', 'growfund'),
            'placeholder' => __('Choose a fund', 'growfund'),
            'value'       => $s->chosen_fund ?: '',
            'error'       => CheckoutErrors::for_field('fund_id'),
            'options'     => Arr::make($page->funds ?? [])->map(function ($fund) {
                return ['label' => $fund['title'], 'value' => $fund['id']];
            })->toArray(),
        ]);
        ?>
    <?php else : ?>
        <input type="hidden" name="fund_id" value="<?php echo esc_attr($s->campaign->default_fund); ?>">
    <?php endif; ?>
</section>
