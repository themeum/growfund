<?php

namespace Growfund\Supports;

defined( 'ABSPATH' ) || exit;

use Exception;
use Growfund\PostTypes\Campaign;
use Growfund\View;
use Growfund\Services\CampaignService;
use Growfund\Services\PledgeService;

/**
 * Stands in for wpcf_function() on a site that has moved over, so that themes and custom code
 * written for WP Crowdfunding keep showing real figures. Ids may be the old product's or the
 * campaign's. Only what such code reads for display is answered; anything else returns null.
 */
class LegacyFunctions
{
    /** @var array<int, object|null> */
    protected $campaigns = [];

    public function get_total_fund($campaign_id = 0)
    {
        $campaign = $this->campaign($campaign_id);

        if (!$campaign) {
            return 0;
        }

        // Growfund keeps amounts in cents.
        return (float) ($campaign->fund_raised ?? 0) / 100;
    }

    public function is_campaign_started($post_id = 0)
    {
        $campaign = $this->campaign($post_id);

        return !$campaign || empty($campaign->start_date) || strtotime($campaign->start_date . ' UTC') <= time();
    }

    public function is_campaign_valid($campaign_id = '', $donate_total = null)
    {
        $campaign = $this->campaign($campaign_id);

        if (!$campaign || !$this->is_campaign_started($campaign_id)) {
            return false;
        }

        return (new PledgeService())->check_campaign_constraints($campaign, false);
    }

    /** Whole days, at least one while any time is left, as WP Crowdfunding counted them. */
    public function get_date_remaining($post_id = 0)
    {
        $campaign = $this->campaign($post_id);

        if (!$campaign || !empty($campaign->is_ended)) {
            return 0;
        }

        if (!empty($campaign->end_date)) {
            return $this->days_until($campaign->end_date);
        }

        // Goal-based and never-ending campaigns have no end date in Growfund, but WP Crowdfunding
        // still counted down to the one they had. Read it while the old product is there.
        $old_end = get_post_meta((int) get_post_meta($campaign->id, '_wpcf_source_id', true), '_nf_duration_end', true);

        return $old_end ? $this->days_until(gmdate('Y-m-d H:i:s', strtotime($old_end))) : 0;
    }

    public function days_until_launch($post_id = 0)
    {
        $campaign = $this->campaign($post_id);

        return $campaign && !empty($campaign->start_date) ? $this->days_until($campaign->start_date) : 0;
    }

    public function campaign_location($campaign_id = 0)
    {
        $campaign = $this->campaign($campaign_id);

        if (!$campaign) {
            return '';
        }

        // The old product holds the exact text and country that used to be shown.
        $product_id = (int) get_post_meta($campaign->id, '_wpcf_source_id', true);
        $location = (string) get_post_meta($product_id, '_nf_location', true);
        $country = (string) get_post_meta($product_id, 'wpneo_country', true);
        $countries = $country && function_exists('WC') ? WC()->countries->get_countries() : [];

        if (isset($countries[$country])) {
            return $location . ', ' . $countries[$country];
        }

        if ($location) {
            return $location;
        }

        return !empty($campaign->location) ? growfund_pretty_location($campaign->location) : '';
    }

    public function get_author_name($user_id = '')
    {
        $author = get_userdata((int) ($user_id ? $user_id : get_post_field('post_author')));

        if (!$author) {
            return '';
        }

        return $author->first_name ? trim($author->first_name . ' ' . $author->last_name) : $author->display_name;
    }

    public function allowed_html()
    {
        return View::get_allowed_html_tags();
    }

    /** Anything not listed above must not take the page down. */
    public function __call($name, $arguments)
    {
        return null;
    }

    protected function days_until($date)
    {
        $seconds = strtotime($date . ' UTC') - time();

        return $seconds > 0 ? max(1, (int) floor($seconds / DAY_IN_SECONDS)) : 0;
    }

    protected function campaign($id)
    {
        $id = (int) ($id ? $id : get_the_ID());

        if (!array_key_exists($id, $this->campaigns)) {
            $this->campaigns[$id] = $this->find($id);
        }

        return $this->campaigns[$id];
    }

    protected function find($id)
    {
        $campaign_id = $id;

        if (get_post_type($id) !== Campaign::NAME) {
            $found = get_posts([
                'post_type'   => Campaign::NAME,
                'post_status' => 'any',
                'numberposts' => 1,
                'fields'      => 'ids',
                'meta_key'    => '_wpcf_source_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'meta_value'  => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
            ]);
            $campaign_id = $found[0] ?? 0;
        }

        if (!$campaign_id) {
            return null;
        }

        try {
            return (new CampaignService())->get_by_id($campaign_id);
        } catch (Exception $error) {
            return null;
        }
    }
}
