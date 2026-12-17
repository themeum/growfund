<?php

namespace Growfund\Supports;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\OptionKeys;
use Growfund\Constants\Status\DonationStatus;
use Growfund\Constants\Status\PledgeStatus;
use Growfund\Constants\Tables;

/**
 * Keeps links and pages from WP Crowdfunding working after a site has migrated to Growfund.
 * Nothing here changes stored content, so a rollback leaves the site as it was.
 */
class LegacyCrowdfunding
{
    /** Old WP Crowdfunding shortcodes, grouped by where they should now lead. */
    const SHORTCODES = [
        'campaigns'    => ['wpcf_listing', 'wpneo_crowdfunding_listing', 'wpcf_search', 'wpneo_search_shortcode', 'wpcf_popular_campaigns', 'wp_crowdfunding_popular_campaigns', 'wpcf_single_campaign', 'wp_crowdfunding_single_campaign', 'wpcf_campaign_box', 'wp_crowdfunding_campaign_box', 'wpcf_donate', 'wp_crowdfunding_donate'],
        'dashboard'    => ['wpcf_dashboard', 'wpneo_crowdfunding_dashboard'],
        'registration' => ['wpcf_registration', 'wpneo_registration'],
        'form'         => ['wpcf_form', 'wpneo_crowdfunding_form'],
    ];

    public static function is_migrated()
    {
        return filter_var(Option::get(OptionKeys::IS_MIGRATED_FROM_CROWDFUNDING), FILTER_VALIDATE_BOOLEAN);
    }

    public static function destination($type)
    {
        $pages = (array) get_option('growfund_page', []);
        $page_url = function ($key) use ($pages) {
            return !empty($pages[$key]) ? get_permalink((int) $pages[$key]) : '';
        };

        switch ($type) {
            case 'dashboard':
                return is_user_logged_in() ? growfund_user_dashboard_url() : $page_url('login_page');
            case 'registration':
                return $page_url('registration_page');
            case 'form':
                if (current_user_can('manage_options')) {
                    return admin_url('admin.php?page=growfund#/campaigns');
                }
                return $page_url('fundraiser_registration_page');
            default:
                return $page_url('campaigns_page');
        }
    }

    /** Register stand-ins so old shortcodes never show up as raw text. */
    public static function register_fallback_shortcodes()
    {
        if (!static::is_migrated()) {
            return;
        }

        add_filter('woocommerce_is_purchasable', [static::class, 'block_old_campaign_purchase'], 20, 2);

        static::answer_old_functions();

        $labels = [
            'campaigns'    => __('View campaigns', 'growfund'),
            'dashboard'    => __('Go to your dashboard', 'growfund'),
            'registration' => __('Create an account', 'growfund'),
            'form'         => __('Start a campaign', 'growfund'),
        ];

        foreach (static::SHORTCODES as $type => $tags) {
            foreach ($tags as $tag) {
                if (shortcode_exists($tag)) {
                    continue;
                }

                add_shortcode($tag, function ($atts) use ($type, $tag, $labels) {
                    if ($type === 'campaigns') {
                        return LegacyCrowdfunding::render_campaigns($tag, (array) $atts);
                    }

                    $url = LegacyCrowdfunding::destination($type) ?: home_url('/');

                    return sprintf('<p><a class="wp-element-button" href="%s">%s</a></p>', esc_url($url), esc_html($labels[$type]));
                });
            }
        }
    }

    /**
     * Show real Growfund campaigns where an old WP Crowdfunding shortcode used to list them.
     */
    public static function render_campaigns($tag, array $atts)
    {
        $archive = static::destination('campaigns') ?: home_url('/');

        if (strpos($tag, 'search') !== false) {
            return sprintf(
                '<form role="search" method="get" action="%1$s" style="display:flex;gap:8px;max-width:520px"><input type="search" name="search" placeholder="%2$s" aria-label="%2$s" style="flex:1;min-width:0;padding:10px 14px;border:1px solid currentColor;border-radius:4px;font:inherit"><button class="wp-element-button" type="submit">%3$s</button></form>',
                esc_url($archive),
                esc_attr__('Search campaigns', 'growfund'),
                esc_html__('Search', 'growfund')
            );
        }

        // Every published campaign, ended ones included, as WP Crowdfunding listed them.
        // Drafts and campaigns awaiting review stay hidden.
        // "published" alone means still running; ended ones have moved on to "completed" or "funded".
        $args = ['status' => 'published,completed,funded'];
        $single = (bool) preg_match('/single_campaign|campaign_box|donate/', $tag);

        if ($single) {
            $id = absint($atts['campaign_id'] ?? ($atts['id'] ?? 0));

            if (!$id) {
                return static::campaigns_link($archive);
            }

            // The shortcode was written with the old product's id; the campaign has its own.
            $args['included_ids'] = static::campaign_for_product($id) ?: $id;
            $args['limit'] = 1;
        } else {
            $args['limit'] = absint($atts['number'] ?? 0) ?: 12;

            $category = sanitize_title(explode(',', (string) ($atts['cat'] ?? ''))[0]);

            if ($category) {
                $args['category_slug'] = $category;
            }
        }

        // The "popular" shortcode listed only backed campaigns, the most backed first.
        if (strpos($tag, 'popular') !== false) {
            $args['included_ids'] = implode(',', static::most_backed_campaign_ids() ?: [0]);
            $args['orderby'] = 'post__in';
        }

        $attributes = '';

        foreach ($args as $key => $value) {
            $attributes .= sprintf(' %s="%s"', $key, esc_attr($value));
        }

        $list = do_shortcode('[growfund_campaign_list' . $attributes . ']');

        return $single ? $list : $list . static::campaigns_link($archive);
    }

    /**
     * Campaigns that have at least one pledge or donation, most first. WP Crowdfunding ranked by the
     * number of sales, and this is the same count.
     */
    protected static function most_backed_campaign_ids()
    {
        global $wpdb;

        $donation = growfund_app()->is_donation_mode();
        $table = $wpdb->prefix . ($donation ? Tables::DONATIONS : Tables::PLEDGES);
        $statuses = $donation
            ? [DonationStatus::PENDING, DonationStatus::COMPLETED]
            : [PledgeStatus::PENDING, PledgeStatus::IN_PROGRESS, PledgeStatus::BACKED, PledgeStatus::COMPLETED];
        $placeholders = implode(',', array_fill(0, count($statuses), '%s'));

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Table name and placeholders are built above.
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT campaign_id FROM {$table} WHERE status IN ({$placeholders}) GROUP BY campaign_id ORDER BY COUNT(*) DESC, campaign_id DESC",
            $statuses
        ));
        // phpcs:enable

        return array_map('intval', $ids);
    }

    protected static function campaigns_link($url)
    {
        return sprintf('<p><a class="wp-element-button" href="%s">%s</a></p>', esc_url($url), esc_html__('View all campaigns', 'growfund'));
    }

    public static function redirect()
    {
        if (!static::is_migrated()) {
            return;
        }

        if (is_404()) {
            static::redirect_old_campaign_link();
            static::redirect_removed_page();
        } elseif (is_page()) {
            static::redirect_old_page();
        } elseif (is_singular('product')) {
            static::redirect_old_product();
        }
    }

    /**
     * The campaign a WP Crowdfunding product was copied to, once that plugin is off. While it is on,
     * it still runs those pages and anything added there is picked up by the sync.
     */
    protected static function replacement_for($product_id)
    {
        if (static::old_plugin_is_running() || empty($product_id)) {
            return null;
        }

        static $found = [];

        if (!array_key_exists($product_id, $found)) {
            $campaigns = get_posts([
                'post_type'      => \Growfund\PostTypes\Campaign::NAME,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'meta_key'       => '_wpcf_source_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'meta_value'     => $product_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
            ]);

            $found[$product_id] = $campaigns[0] ?? null;
        }

        return $found[$product_id];
    }

    /** Without WP Crowdfunding the old page is a plain product, so send visitors to the campaign. */
    protected static function redirect_old_product()
    {
        $campaign = static::replacement_for(get_queried_object_id());

        if ($campaign) {
            // Temporary: reactivating WP Crowdfunding brings the old page back.
            wp_safe_redirect(get_permalink($campaign), 302);
            exit;
        }
    }

    /** The campaign an old product was copied to, or 0 where there is none. */
    protected static function campaign_for_product($product_id)
    {
        $found = get_posts([
            'post_type'   => \Growfund\PostTypes\Campaign::NAME,
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields'      => 'ids',
            'meta_key'    => '_wpcf_source_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'meta_value'  => $product_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        ]);

        return (int) ($found[0] ?? 0);
    }

    /** Its main class, not its function, which may be Growfund's stand-in. */
    protected static function old_plugin_is_running()
    {
        return class_exists('WPCF\\Crowdfunding', false);
    }

    /**
     * Themes and custom code call wpcf_function() for amounts, days left and so on. Answer them on the
     * front end. Admin screens are left alone, as WordPress loads a plugin there while activating it.
     */
    protected static function answer_old_functions()
    {
        if (static::old_plugin_is_running() || (is_admin() && !wp_doing_ajax()) || (defined('WP_CLI') && WP_CLI)) {
            return;
        }

        require_once __DIR__ . '/legacy-wpcf-function.php';
    }

    /** Money paid for the old product would not count towards the campaign, so it cannot be bought. */
    public static function block_old_campaign_purchase($purchasable, $product)
    {
        return $purchasable && !static::replacement_for($product->get_id());
    }

    /** /product/{slug}/ (or any custom product base) now lives at the campaign's own address. */
    protected static function redirect_old_campaign_link()
    {
        $slug = get_query_var('product');

        if (empty($slug)) {
            return;
        }

        $campaign = get_page_by_path(basename($slug), OBJECT, \Growfund\PostTypes\Campaign::NAME);

        if (!$campaign) {
            return;
        }

        // Temporary while a rollback is still possible: browsers remember permanent redirects.
        $status = get_option('wpcf_growfund_snapshot_taken') ? 302 : 301;

        wp_safe_redirect(get_permalink($campaign), $status);
        exit;
    }

    /**
     * Cleaning up after the migration moves WP Crowdfunding's own pages to the trash. Menus and
     * bookmarks still point at them, so send those addresses to the page that replaced each one.
     */
    protected static function redirect_removed_page()
    {
        // With "post name" permalinks WordPress reads an unknown address as a post name, not a page name.
        $slug = basename((string) (get_query_var('pagename') ?: get_query_var('name')));

        if (empty($slug)) {
            return;
        }

        $trashed = get_posts([
            'post_type'      => 'page',
            'post_status'    => 'trash',
            'posts_per_page' => 1,
            'meta_key'       => '_wp_desired_post_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        ]);

        if (empty($trashed)) {
            return;
        }

        foreach (static::SHORTCODES as $type => $tags) {
            if (!preg_match('/\[(' . implode('|', $tags) . ')[\s\]]/', $trashed[0]->post_content)) {
                continue;
            }

            $url = static::destination($type);

            if ($url) {
                // Temporary: the page can still be restored from the trash.
                wp_safe_redirect($url, 302);
                exit;
            }
        }
    }

    /** A page that holds nothing but an old shortcode is sent to its replacement. */
    protected static function redirect_old_page()
    {
        $post = get_queried_object();

        if (empty($post->post_content)) {
            return;
        }

        $content = trim(preg_replace('/<!--.*?-->/s', '', $post->post_content));

        foreach (static::SHORTCODES as $type => $tags) {
            // Embeds such as a single campaign box keep their page and show a link instead.
            $whole_page = array_intersect($tags, ['wpcf_dashboard', 'wpneo_crowdfunding_dashboard', 'wpcf_registration', 'wpneo_registration', 'wpcf_form', 'wpneo_crowdfunding_form']);

            if (empty($whole_page) || !preg_match('/^\[(' . implode('|', $whole_page) . ')(\s[^\]]*)?\]$/', $content)) {
                continue;
            }

            // While WP Crowdfunding still renders the shortcode, leave the page alone.
            if (class_exists('WPCF\\Crowdfunding')) {
                return;
            }

            $url = static::destination($type);

            if ($url && untrailingslashit($url) !== untrailingslashit(get_permalink($post))) {
                wp_safe_redirect($url, 302);
                exit;
            }

            return;
        }
    }
}
