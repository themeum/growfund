<?php
/**
 * @var Growfund\Views\Components\Campaign\CampaignFilter $campaign_filter
 */

use Growfund\Supports\Arr;

defined( 'ABSPATH' ) || exit;


$growfund_categories = Arr::make($campaign_filter->categories)
    ->map(function ($category) {
        return [
            'label' => $category['name'],
            'value' => $category['slug']
        ];
	})->toArray();

$growfund_selected_order = !empty($campaign_filter->orderby)
    ? $campaign_filter->orderby . ':' . ($campaign_filter->order === 'asc' ? 'asc' : 'desc')
    : null;

$growfund_campaign_sort_options = [
    ['value' => 'created_date:desc', 'label' => __('Newest first', 'growfund')],
    ['value' => 'created_date:asc', 'label' => __('Oldest first', 'growfund')],
    ['value' => 'start_date:desc', 'label' => __('Start date: latest first', 'growfund')],
    ['value' => 'start_date:asc', 'label' => __('Start date: earliest first', 'growfund')],
    ['value' => 'end_date:asc', 'label' => __('End date: earliest first', 'growfund')],
    ['value' => 'end_date:desc', 'label' => __('End date: latest first', 'growfund')],
];

?>

<form class="growfund-campaign-filter growfund-form" role="search" aria-label="<?php esc_attr_e('Filter campaigns', 'growfund'); ?>">
    <input
        type="search"
        class="growfund-input growfund-campaign-filter-search"
        id="growfund_campaign_filter_search_input"
        name="search"
        value="<?php echo esc_attr($campaign_filter->search); ?>"
        placeholder="<?php esc_attr_e('Search campaigns', 'growfund'); ?>"
        aria-label="<?php esc_attr_e('Search campaigns', 'growfund'); ?>"
    />

    <select class="growfund-input growfund-campaign-filter-select" id="growfund_campaign_filter_category_slug" name="category_slug" aria-label="<?php esc_attr_e('Category', 'growfund'); ?>">
        <option value=""><?php esc_html_e('All categories', 'growfund'); ?></option>
        <?php foreach ($growfund_categories as $growfund_category) : ?>
            <option value="<?php echo esc_attr($growfund_category['value']); ?>" <?php selected($campaign_filter->category_slug, $growfund_category['value']); ?>>
                <?php echo esc_html($growfund_category['label']); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select class="growfund-input growfund-campaign-filter-select" id="growfund_campaign_filter_sortby" name="orderby" aria-label="<?php esc_attr_e('Sort by', 'growfund'); ?>">
        <option value=""><?php esc_html_e('Sort by', 'growfund'); ?></option>
        <?php foreach ($growfund_campaign_sort_options as $growfund_sort_option) : ?>
            <option value="<?php echo esc_attr($growfund_sort_option['value']); ?>" <?php selected($growfund_selected_order, $growfund_sort_option['value']); ?>>
                <?php echo esc_html($growfund_sort_option['label']); ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>
