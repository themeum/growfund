<?php
/**
 * @var Growfund\Views\Components\Campaign\CampaignRewardContent $campaign_reward_content
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\DateTimeFormats;
use Growfund\Constants\Reward\QuantityType;
use Growfund\Supports\Arr;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;
use Growfund\Supports\Location;

$growfund_countries = Arr::make(Location::get_countries());
$growfund_reward_shipping_costs = Arr::make($campaign_reward_content->reward->shipping_costs ?? []);

$growfund_reward_has_shipping_rest_of_world = !empty($growfund_reward_shipping_costs->find(function ($shipping) {
    return $shipping['location'] === Location::REST_OF_THE_WORLD;
}));

$growfund_reward_shipping_countries = $growfund_countries->filter(function ($country) use ($growfund_reward_shipping_costs)  {
    return $growfund_reward_shipping_costs->some(function($shipping) use ($country) {
        return $country['value'] === $shipping['location'];
	});
})->map(function ($country) { return $country['label'];
})->join(', ');



?>

<?php
// Whole amounts read better without their empty cents.
$growfund_price = preg_replace('/[.,]00(?!\d)/', '', Currency::format($campaign_reward_content->reward->amount ?? 0));

// One short line for each thing worth knowing, so the icon sits level with its text.
$growfund_facts = [];
$growfund_backers = (int) ($campaign_reward_content->reward->number_of_contributors ?? 0);
/* translators: %s: number of backers */
$growfund_facts['users'] = sprintf(_n('%s backer', '%s backers', $growfund_backers, 'growfund'), number_format_i18n($growfund_backers));

if ($growfund_reward_has_shipping_rest_of_world) {
    $growfund_facts['location'] = __('Ships anywhere in the world', 'growfund');
} elseif ($growfund_reward_shipping_countries) {
    /* translators: %s: list of countries */
    $growfund_facts['location'] = sprintf(__('Ships to %s', 'growfund'), $growfund_reward_shipping_countries);
}

if (!empty($campaign_reward_content->reward->estimated_delivery_date)) {
    /* translators: %s: date */
    $growfund_facts['shipping'] = sprintf(__('Estimated delivery %s', 'growfund'), Date::format($campaign_reward_content->reward->estimated_delivery_date, DateTimeFormats::HUMAN_READABLE_DATE));
}

if ($campaign_reward_content->reward->quantity_type === QuantityType::LIMITED) {
    /* translators: %s: quantity */
    $growfund_facts['shopping'] = sprintf(__('Limited to %s', 'growfund'), number_format_i18n((int) ($campaign_reward_content->reward->quantity_limit ?? 0)));
}
?>

<div class="growfund-campaign-reward-content <?php echo esc_attr($campaign_reward_content->classname); ?>">
    <div class="growfund-campaign-reward-content-header">
        <h4 class="growfund-campaign-reward-content-title"><?php echo esc_html($campaign_reward_content->reward->title); ?></h4>
        <span class="growfund-campaign-reward-content-price"><?php echo esc_html($growfund_price); ?></span>
    </div>

    <p class="growfund-campaign-reward-content-description">
        <?php echo wp_kses_post($campaign_reward_content->reward->description ?? ''); ?>
    </p>

    <ul class="growfund-campaign-reward-content-facts">
        <?php foreach ($growfund_facts as $growfund_icon => $growfund_fact) : ?>
            <li>
                <?php growfund_echo_safe_html($campaign_reward_content->get_svg_icon('assets/site/icon/' . $growfund_icon . '.svg')); ?>
                <span><?php echo esc_html($growfund_fact); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if (!empty($campaign_reward_content->reward->items)) : ?>
    <div class="growfund-campaign-reward-content-included-section">
        <h3 class="growfund-campaign-reward-content-included-title"><?php esc_html_e('Includes', 'growfund'); ?></h3>

        <?php foreach ($campaign_reward_content->reward->items as $growfund_reward_item) : ?>
            <div class="growfund-campaign-reward-content-item-pill">
                <img src="<?php echo esc_url($growfund_reward_item->image['url'] ?? growfund_placeholder_image_url()); ?>" alt="">
                <span class="growfund-campaign-reward-content-item-name"><?php echo esc_html($growfund_reward_item->title); ?></span>
                <span class="growfund-campaign-reward-content-item-quantity">&times;<?php echo esc_html($growfund_reward_item->quantity ?? 1); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
