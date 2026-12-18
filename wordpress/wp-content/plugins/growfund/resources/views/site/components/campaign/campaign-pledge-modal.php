<?php
/**
 * Choose what you are backing, then continue: one list, one button.
 *
 * @var Growfund\Views\Components\Campaign\CampaignPledgeModal $campaign_pledge_modal
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\AppreciationType;
use Growfund\Constants\DateTimeFormats;
use Growfund\Constants\Reward\QuantityType;
use Growfund\Services\PledgeService;
use Growfund\Supports\Arr;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;
use Growfund\Supports\Location;
use Growfund\Supports\Utils;

$growfund_campaign = $campaign_pledge_modal->campaign;
$growfund_rewards = AppreciationType::GOODIES === $growfund_campaign->appreciation_type ? ($campaign_pledge_modal->rewards ?? []) : [];
$growfund_without_reward = AppreciationType::GIVING_THANKS === $growfund_campaign->appreciation_type
    || $growfund_campaign->allow_pledge_without_reward;
$growfund_pledges = new PledgeService();
$growfund_open = $growfund_pledges->check_campaign_constraints($growfund_campaign, false);

// Whole amounts read better without their empty cents.
$growfund_short = function ($amount) {
    return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
};

$growfund_checkout = Utils::get_checkout_url($growfund_campaign->id);
parse_str((string) wp_parse_url($growfund_checkout, PHP_URL_QUERY), $growfund_query);
$growfund_chosen = false;
?>

<form class="growfund-pledge-choose" method="get" action="<?php echo esc_url(strtok($growfund_checkout, '?')); ?>">
    <?php foreach (array_merge($growfund_query, ['campaign_id' => $growfund_campaign->id]) as $growfund_key => $growfund_value) : ?>
        <input type="hidden" name="<?php echo esc_attr($growfund_key); ?>" value="<?php echo esc_attr($growfund_value); ?>">
    <?php endforeach; ?>
    <input type="hidden" name="reward_id" value="" disabled>
    <input type="hidden" name="amount" value="" disabled>

    <div class="growfund-pledge-choose-list">
        <?php foreach ($growfund_rewards as $growfund_reward) : ?>
            <?php
            $growfund_available = $growfund_open && $growfund_pledges->check_reward_constraints($growfund_reward, false);
            $growfund_checked = $growfund_available && !$growfund_chosen;
            $growfund_chosen = $growfund_chosen || $growfund_checked;

            $growfund_facts = [];
            if (!empty($growfund_reward->estimated_delivery_date)) {
                /* translators: %s: date */
                $growfund_facts[] = sprintf(__('Delivery %s', 'growfund'), Date::format($growfund_reward->estimated_delivery_date, DateTimeFormats::HUMAN_READABLE_DATE));
            }

            $growfund_places = array_column($growfund_reward->shipping_costs ?? [], 'location');
            if (in_array(Location::REST_OF_THE_WORLD, $growfund_places, true)) {
                $growfund_facts[] = __('Ships worldwide', 'growfund');
            } elseif ($growfund_places) {
                /* translators: %s: list of countries */
                $growfund_facts[] = sprintf(__('Ships to %s', 'growfund'), Arr::make(Location::get_countries())->filter(function ($country) use ($growfund_places) {
                    return in_array($country['value'], $growfund_places, true);
                })->pluck('label')->join(', '));
            }

            $growfund_backers = (int) ($growfund_reward->number_of_contributors ?? 0);
            /* translators: %s: number of backers */
            $growfund_facts[] = sprintf(_n('%s backer', '%s backers', $growfund_backers, 'growfund'), number_format_i18n($growfund_backers));

            if (QuantityType::LIMITED === $growfund_reward->quantity_type) {
                /* translators: 1: number left, 2: how many were offered */
                $growfund_facts[] = sprintf(__('%1$s of %2$s left', 'growfund'), number_format_i18n((int) $growfund_reward->reward_left), number_format_i18n((int) $growfund_reward->quantity_limit));
            }
            ?>
            <label class="growfund-pledge-option">
                <input type="radio" form="growfund_choice_only" name="growfund_choice" value="<?php echo esc_attr($growfund_reward->id); ?>"
                    data-amount="<?php echo esc_attr($growfund_reward->amount); ?>"
                    data-label="<?php echo esc_attr($growfund_short($growfund_reward->amount)); ?>"
                    <?php checked($growfund_checked); ?> <?php disabled(!$growfund_available); ?>>
                <img src="<?php echo esc_url($growfund_reward->image['url'] ?? growfund_placeholder_image_url()); ?>" alt="">
                <span class="growfund-pledge-option-text">
                    <strong><?php echo esc_html($growfund_short($growfund_reward->amount)); ?></strong>
                    <b><?php echo esc_html($growfund_reward->title); ?></b>
                    <?php if (!empty($growfund_reward->description)) : ?>
                        <span><?php echo esc_html(wp_strip_all_tags($growfund_reward->description)); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($growfund_reward->items)) : ?>
                        <span class="growfund-pledge-option-items">
                            <?php foreach ($growfund_reward->items as $growfund_item) : ?>
                                <em><?php echo esc_html($growfund_item->title . ' ×' . (int) ($growfund_item->quantity ?? 1)); ?></em>
                            <?php endforeach; ?>
                        </span>
                    <?php endif; ?>
                    <small><?php echo esc_html($growfund_available ? implode(' · ', $growfund_facts) : __('Not available', 'growfund')); ?></small>
                </span>
            </label>
        <?php endforeach; ?>

        <?php if ($growfund_without_reward) : ?>
            <label class="growfund-pledge-option growfund-pledge-option-free">
                <input type="radio" form="growfund_choice_only" name="growfund_choice" value="" <?php checked($growfund_open && !$growfund_chosen); ?> <?php disabled(!$growfund_open); ?>>
                <span class="growfund-pledge-option-text">
                    <b><?php esc_html_e('Pledge without a reward', 'growfund'); ?></b>
                    <span><?php esc_html_e('Give any amount to help the campaign along.', 'growfund'); ?></span>
                    <input type="number" class="growfund-pledge-option-amount" name="amount" min="1" step="any" disabled
                        placeholder="<?php esc_attr_e('Amount', 'growfund'); ?>" aria-label="<?php esc_attr_e('Pledge amount', 'growfund'); ?>">
                </span>
            </label>
        <?php endif; ?>
    </div>

    <div class="growfund-pledge-choose-foot">
        <button type="submit" class="growfund-button growfund-branding-btn"
            data-label="<?php esc_attr_e('Continue', 'growfund'); ?>"
            <?php /* translators: %s: chosen amount */ ?>
            data-pledge="<?php esc_attr_e('Pledge %s', 'growfund'); ?>"
            data-currency="<?php echo esc_attr(preg_replace('/[\d.,]+/', '%s', $growfund_short(0))); ?>"
            <?php disabled(!$growfund_open); ?>>
            <?php esc_html_e('Continue', 'growfund'); ?>
        </button>
    </div>
</form>
