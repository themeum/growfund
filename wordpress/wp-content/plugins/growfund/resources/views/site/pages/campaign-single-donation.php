<?php
/**
 * Donation mode: one reading column, with the giving card beside it.
 *
 * @var Growfund\Views\Pages\CampaignSinglePage $campaign_single_page
 */

defined( 'ABSPATH' ) || exit;

use Growfund\App\Settings\CampaignSettings;
use Growfund\Constants\Campaign\GoalType;
use Growfund\Constants\Campaign\FundSelectionType;
use Growfund\Constants\Campaign\ReachingAction;
use Growfund\Constants\Campaign\SuggestedOptionType;
use Growfund\Constants\Campaign\TributeRequirement;
use Growfund\Constants\Status\CampaignStatus;
use Growfund\Constants\DateTimeFormats;
use Growfund\Core\AppSettings;
use Growfund\PostTypes\CampaignPost;
use Growfund\Supports\Date;
use Growfund\Services\FundService;
use Growfund\Supports\Arr;
use Growfund\Supports\CampaignGoal;
use Growfund\Supports\Currency;
use Growfund\Supports\Terms;
use Growfund\Supports\User;
use Growfund\Supports\Utils;
use Growfund\Taxonomies\Tag;
use Growfund\Views\Components\Campaign\CampaignBookmarkButton;
use Growfund\Views\Components\Donors\DonorList;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\UI\Avatar;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\MediaSlider;
use Growfund\Views\Components\UI\Modal;
use Growfund\Views\Components\UI\SocialShare;

$growfund_campaign   = $campaign_single_page->campaign;
$growfund_fundraiser = $campaign_single_page->fundraiser;
$growfund_name       = $growfund_fundraiser->display_name ?? '';
$growfund_location   = $growfund_campaign->location ? growfund_pretty_location($growfund_campaign->location) : '';
$growfund_url        = growfund_campaign_url($growfund_campaign->slug);
$growfund_donations  = (int) ($growfund_campaign->number_of_contributions ?? 0);
$growfund_percent    = min(100, (int) floor(CampaignGoal::goal_achieved_percentage($growfund_campaign)));
$growfund_money_goal = !empty($growfund_campaign->has_goal) && GoalType::RAISED_AMOUNT === $growfund_campaign->goal_type;

// Whole amounts read better without their empty cents.
$growfund_short = function ($amount) {
    return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
};

$growfund_avatar_for = function ($person) {
    $avatar = new Avatar();
    $avatar->avatar_name = $person->display_name ?? '';
    $avatar->use_acronym = true;
    $avatar->src = $person->image['url'] ?? '';
    $avatar->classname = 'growfund-donation-avatar';
    growfund_render($avatar);
};

$growfund_donate_button = null;

if (!$growfund_campaign->is_ended) {
    $growfund_donate_button = new Button();
    $growfund_donate_button->label = __('Donate Now', 'growfund');
    $growfund_donate_button->classname = 'growfund-campaign-single-page-right-content-back-button growfund-campaign-contribution-button growfund-branding-btn';
    $growfund_donate_button->has_link = true;
    $growfund_donate_button->href = Utils::get_checkout_url($growfund_campaign->id);
    $growfund_donate_button->disabled = !$campaign_single_page->is_donation_allowed_for_this_campaign();
}

$growfund_share_button = function () use ($growfund_url, $growfund_campaign) {
    printf(
        '<button type="button" class="growfund-donation-share" data-url="%1$s" data-title="%2$s" data-copied="%3$s">%4$s</button>',
        esc_url($growfund_url),
        esc_attr($growfund_campaign->title),
        esc_attr__('Link copied', 'growfund'),
        esc_html__('Share', 'growfund')
    );
};
?>

<div class="growfund-donation-layout">
    <div class="growfund-donation-intro">
        <h1 class="growfund-campaign-single-page-title"><?php echo esc_html($growfund_campaign->title); ?></h1>
        <p class="growfund-campaign-single-page-description"><?php echo esc_html($growfund_campaign->description); ?></p>
        <?php
        $growfund_media_slider = new MediaSlider();
        $growfund_media_slider->images = $growfund_campaign->images;
        $growfund_media_slider->video = $growfund_campaign->video;
        growfund_render($growfund_media_slider);
        ?>
    </div>

    <aside class="growfund-donation-card">
        <p class="growfund-donation-raised">
            <strong><?php echo esc_html($growfund_short($growfund_campaign->fund_raised)); ?></strong>
            <?php
            /* translators: %s: goal amount */
            echo esc_html($growfund_money_goal ? sprintf(__('of %s goal', 'growfund'), $growfund_short($growfund_campaign->goal_amount)) : __('raised', 'growfund'));
            ?>
        </p>
        <?php if ($growfund_money_goal) : ?>
            <div class="growfund-donation-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr($growfund_percent); ?>">
                <span style="width: <?php echo esc_attr($growfund_percent); ?>%"></span>
            </div>
        <?php endif; ?>
        <p class="growfund-donation-meta">
            <?php
            echo esc_html(sprintf(
                /* translators: %s: number of donations */
                _n('%s donation', '%s donations', $growfund_donations, 'growfund'),
                number_format_i18n($growfund_donations)
            ));
            ?>
        </p>

        <?php if ($growfund_campaign->is_ended) : ?>
            <div class="growfund-donation-actions">
                <?php
                $growfund_badge = new Badge();
                $growfund_badge->message = CampaignStatus::FUNDED === $growfund_campaign->status ? __('Campaign is funded', 'growfund') : __('Campaign is ended', 'growfund');
                $growfund_badge->variant = CampaignStatus::FUNDED === $growfund_campaign->status ? 'success' : 'warning';
                growfund_render($growfund_badge);
                $growfund_share_button();
                ?>
            </div>
        <?php else : ?>
            <?php
            $growfund_checkout = Utils::get_checkout_url($growfund_campaign->id);
            parse_str((string) wp_parse_url($growfund_checkout, PHP_URL_QUERY), $growfund_query);
            $growfund_options = $growfund_campaign->suggested_options ?? [];
            $growfund_custom = $growfund_campaign->allow_custom_donation || empty($growfund_options);
            $growfund_described = SuggestedOptionType::AMOUNT_DESCRIPTION === $growfund_campaign->suggested_option_type;
            ?>
            <form class="growfund-donation-give" method="get" action="<?php echo esc_url(strtok($growfund_checkout, '?')); ?>">
                <?php foreach ($growfund_query as $growfund_key => $growfund_value) : ?>
                    <input type="hidden" name="<?php echo esc_attr($growfund_key); ?>" value="<?php echo esc_attr($growfund_value); ?>">
                <?php endforeach; ?>

                <fieldset>
                    <legend><?php esc_html_e('Choose your donation', 'growfund'); ?></legend>
                    <div class="growfund-donation-amounts">
                        <?php foreach ($growfund_options as $growfund_option) : ?>
                            <label>
                                <input type="radio" name="amount" value="<?php echo esc_attr($growfund_option['amount']); ?>"
                                    data-label="<?php echo esc_attr($growfund_short($growfund_option['amount'])); ?>"
                                    data-description="<?php echo esc_attr($growfund_described ? $growfund_option['description'] : ''); ?>"
                                    <?php checked(!empty($growfund_option['is_default'])); ?>>
                                <span><?php echo esc_html($growfund_short($growfund_option['amount'])); ?></span>
                            </label>
                        <?php endforeach; ?>
                        <?php if ($growfund_custom && !empty($growfund_options)) : ?>
                            <button type="button" class="growfund-donation-other-toggle" aria-label="<?php esc_attr_e('Other amount', 'growfund'); ?>" aria-expanded="false" hidden><?php echo esc_html_x('Other', 'another donation amount', 'growfund'); ?></button>
                        <?php endif; ?>
                    </div>
                    <?php if ($growfund_custom) : ?>
                        <input type="number" class="growfund-donation-other" name="other_amount" step="any"
                            min="<?php echo esc_attr($growfund_campaign->min_donation_amount ? $growfund_campaign->min_donation_amount : 1); ?>"
                            <?php if ($growfund_campaign->max_donation_amount && !empty($growfund_options)) : ?>
                                max="<?php echo esc_attr($growfund_campaign->max_donation_amount); ?>"
                            <?php endif; ?>
                            placeholder="<?php esc_attr_e('Other amount', 'growfund'); ?>" aria-label="<?php esc_attr_e('Other amount', 'growfund'); ?>">
                    <?php endif; ?>
                    <p class="growfund-donation-impact" aria-live="polite" hidden></p>
                </fieldset>

                <?php // A fixed fund is the site's bookkeeping, so it is only shown when the donor has a say. ?>
                <?php if (growfund_settings(AppSettings::CAMPAIGNS)->allow_fund() && FundSelectionType::DONOR_DECIDE === $growfund_campaign->fund_selection_type) : ?>
                    <?php $growfund_funds = (new FundService())->all(); ?>
                    <?php if (!empty($growfund_funds)) : ?>
                        <label class="growfund-donation-fund">
                            <span><?php esc_html_e('Where your donation goes', 'growfund'); ?></span>
                            <select name="fund_id">
                                <?php foreach ($growfund_funds as $growfund_item) : ?>
                                    <option value="<?php echo esc_attr($growfund_item['id']); ?>" <?php selected((int) $growfund_item['id'], (int) $growfund_campaign->default_fund); ?>><?php echo esc_html($growfund_item['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (growfund_settings(AppSettings::CAMPAIGNS)->allow_tribute() && $growfund_campaign->has_tribute && TributeRequirement::OPTIONAL === $growfund_campaign->tribute_requirement) : ?>
                    <label class="growfund-donation-tribute">
                        <input type="checkbox" name="tribute" value="1">
                        <span><?php echo esc_html($growfund_campaign->tribute_title ? $growfund_campaign->tribute_title : __('Give in honor of someone', 'growfund')); ?></span>
                    </label>
                <?php endif; ?>

                <button type="submit" class="growfund-campaign-single-page-right-content-back-button growfund-branding-btn growfund-donation-submit"
                    data-label="<?php esc_attr_e('Donate Now', 'growfund'); ?>"
                    <?php /* translators: %s: chosen amount */ ?>
                    data-give="<?php esc_attr_e('Donate %s', 'growfund'); ?>"
                    data-currency="<?php echo esc_attr(preg_replace('/[\d.,]+/', '%s', $growfund_short(0))); ?>"
                    <?php disabled(!$campaign_single_page->is_donation_allowed_for_this_campaign()); ?>>
                    <?php esc_html_e('Donate Now', 'growfund'); ?>
                </button>

            <?php if ($growfund_campaign->has_goal && !$growfund_campaign->is_ended && !empty($growfund_campaign->end_date)) : ?>
                <p class="growfund-donation-deadline">
                    <?php
                    echo esc_html(
                        ReachingAction::CLOSE === $growfund_campaign->reaching_action
                            ? __('Donations close when the goal is reached, or on', 'growfund')
                            : __('Donations are open until', 'growfund')
                    );
                    ?>
                    <span data-growfund-datetime="<?php echo esc_attr($growfund_campaign->end_date); ?>"></span>
                </p>
            <?php endif; ?>
            </form>

            <div class="growfund-donation-secondary">
                <?php
                $growfund_share_button();

                $growfund_bookmark_button = new CampaignBookmarkButton();
                $growfund_bookmark_button->campaign = $growfund_campaign;
                $growfund_bookmark_button->id = 'growfund_campaign_single_page_bookmark_button';
                $growfund_bookmark_button->classname = 'growfund-campaign-single-page-right-content-bookmark-button';
                growfund_render($growfund_bookmark_button);
                ?>
            </div>
        <?php endif; ?>

        <?php if ((new CampaignSettings())->display_contributor_list_publicly() && $growfund_donations > 0) : ?>
            <div class="growfund-campaign-single-page-right-content-donor-list-container"
                data-campaign-id="<?php echo esc_attr($growfund_campaign->id); ?>">
                <h2 class="growfund-donation-recent"><?php esc_html_e('Recent donations', 'growfund'); ?></h2>
                <?php
                $growfund_donor_list = new DonorList();
                $growfund_donor_list->campaign = $growfund_campaign;
                growfund_render($growfund_donor_list);
                ?>
            </div>
        <?php endif; ?>
    </aside>

    <div class="growfund-donation-body"
        data-reply-placeholder="<?php esc_attr_e('Reply to this update...', 'growfund'); ?>"
        data-reply-label="<?php esc_attr_e('Reply', 'growfund'); ?>"
        <?php /* translators: %s: commenter name */ ?>
        data-reply-placeholder-to="<?php esc_attr_e('Reply to %s', 'growfund'); ?>"
        style="<?php echo esc_attr('--growfund-me: url("' . esc_url_raw(is_user_logged_in() ? (User::get_avatar_image(get_current_user_id())['url'] ?? growfund_user_avatar()) : growfund_user_avatar()) . '")'); ?>">
        <?php if ($growfund_name) : ?>
            <div class="growfund-donation-person">
                <?php $growfund_avatar_for($growfund_fundraiser); ?>
                <p>
                    <?php
                    /* translators: %s: fundraiser name */
                    echo esc_html(sprintf(__('Run by %s', 'growfund'), $growfund_name));
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <?php
        $growfund_tags = empty($growfund_campaign->tags) ? [] : Arr::make(Terms::get_terms((int) $growfund_campaign->id, Tag::NAME) ?? [])->pluck('name')->toArray();
        $growfund_chips = array_filter(array_merge([$growfund_location], $growfund_tags));
        ?>
        <?php if ($growfund_chips) : ?>
            <ul class="growfund-donation-chips">
                <?php foreach ($growfund_chips as $growfund_chip) : ?>
                    <li><?php echo esc_html($growfund_chip); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php foreach ($campaign_single_page->get_tab_contents() as $growfund_section) : ?>
            <section class="growfund-donation-section" id="<?php echo esc_attr($growfund_section['key']); ?>" data-growfund-section="<?php echo esc_attr($growfund_section['key']); ?>">
                <?php if ('campaign' !== $growfund_section['key']) : ?>
                    <?php // A heading over several questions reads better in the plural. ?>
                    <h2><?php $growfund_headings = [
                        'faq'      => __('Frequently asked questions', 'growfund'),
                        'comments' => __('Comments about the campaign', 'growfund'),
                    ];
                    echo esc_html($growfund_headings[$growfund_section['key']] ?? $growfund_section['label']);

                    $growfund_update_count = 'updates' === $growfund_section['key']
                        ? count(get_posts(['post_type' => CampaignPost::NAME, 'post_parent' => (int) $growfund_campaign->id, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']))
                        : 0;
                    if ($growfund_update_count) {
                        echo ' <span class="growfund-donation-count">' . esc_html(number_format_i18n($growfund_update_count)) . '</span>';
                    } ?></h2>
                <?php endif; ?>
                <?php growfund_echo_safe_html($growfund_section['content']); ?>

                <?php if ('updates' === $growfund_section['key']) : ?>
                    <?php // Three are enough to see how things stand; the rest are a click away. ?>
                    <?php if ($growfund_update_count > 3) : ?>
                        <button type="button" class="growfund-updates-earlier">
                            <?php
                            echo esc_html(sprintf(
                                /* translators: %s: number of updates */
                                _n('Show %s earlier update', 'Show %s earlier updates', $growfund_update_count - 3, 'growfund'),
                                number_format_i18n($growfund_update_count - 3)
                            ));
                            ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($growfund_update_count && !empty($growfund_campaign->start_date)) : ?>
                        <p class="growfund-updates-start">
                            <?php esc_html_e('Fundraiser started', 'growfund'); ?>
                            <?php echo esc_html(Date::format($growfund_campaign->start_date, DateTimeFormats::HUMAN_READABLE_DATE)); ?>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <?php if ('campaign' === $growfund_section['key']) : ?>
                <div class="growfund-donation-story-actions">
                    <?php
                    if ($growfund_donate_button) {
                        growfund_render($growfund_donate_button);
                    }
                    $growfund_share_button();
                    ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php // The fundraiser is named under the photos, so this is only for those who work with them. ?>
        <?php if ($growfund_name && $growfund_campaign->show_collaborator_list && !empty($campaign_single_page->collaborators)) : ?>
            <section class="growfund-donation-section">
                <h2><?php esc_html_e('Who runs this', 'growfund'); ?></h2>
                <?php
                $growfund_people = array_merge([$growfund_fundraiser], $campaign_single_page->collaborators ?? []);
                foreach ($growfund_people as $growfund_index => $growfund_person) :
                    ?>
                    <div class="growfund-donation-person">
                        <?php $growfund_avatar_for($growfund_person); ?>
                        <p>
                            <strong><?php echo esc_html($growfund_person->display_name); ?></strong>
                            <span><?php echo esc_html(0 === $growfund_index ? __('Fundraiser', 'growfund') : __('Collaborator', 'growfund')); ?></span>
                        </p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php
$growfund_share = new SocialShare();
$growfund_share->title = $growfund_campaign->title;
$growfund_share->url = $growfund_url;

ob_start();
?>
<div class="growfund-share-sheet">
    <div class="growfund-share-sheet-campaign">
        <?php if (!empty($growfund_campaign->images[0]['url'])) : ?>
            <img src="<?php echo esc_url($growfund_campaign->images[0]['url']); ?>" alt="">
        <?php endif; ?>
        <strong><?php echo esc_html($growfund_campaign->title); ?></strong>
    </div>

    <div class="growfund-share-sheet-link">
        <input type="text" readonly value="<?php echo esc_url($growfund_url); ?>" aria-label="<?php esc_attr_e('Campaign link', 'growfund'); ?>">
        <button type="button" data-copied="<?php esc_attr_e('Copied', 'growfund'); ?>"><?php esc_html_e('Copy link', 'growfund'); ?></button>
    </div>

    <ul class="growfund-share-sheet-networks">
        <?php foreach ($growfund_share->get_share_platforms() as $growfund_platform) : ?>
            <li>
                <a href="<?php echo esc_url($growfund_platform['share_link']); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr($growfund_platform['aria_label']); ?>">
                    <span><?php growfund_echo_safe_html($growfund_platform['icon']); ?></span>
                    <?php echo esc_html(['linkedin' => 'LinkedIn', 'whatsapp' => 'WhatsApp'][$growfund_platform['key']] ?? $growfund_platform['name']); ?>
                </a>
            </li>
        <?php endforeach; ?>
        <?php // Direct ways that need no network, so they are always offered. ?>
        <li>
            <a href="<?php echo esc_url('mailto:?subject=' . rawurlencode($growfund_campaign->title) . '&body=' . rawurlencode($growfund_url)); ?>">
                <span><?php growfund_echo_safe_html($campaign_single_page->get_svg_icon('assets/site/icon/mail.svg')); ?></span>
                <?php esc_html_e('Email', 'growfund'); ?>
            </a>
        </li>
        <li>
            <a href="<?php echo esc_url('sms:?&body=' . rawurlencode($growfund_campaign->title . ' ' . $growfund_url)); ?>">
                <span><?php growfund_echo_safe_html($campaign_single_page->get_svg_icon('assets/site/icon/comment.svg')); ?></span>
                <?php esc_html_e('Message', 'growfund'); ?>
            </a>
        </li>
        <li class="growfund-share-sheet-more" hidden>
            <button type="button" data-url="<?php echo esc_url($growfund_url); ?>" data-title="<?php echo esc_attr($growfund_campaign->title); ?>">
                <span><?php growfund_echo_safe_html($campaign_single_page->get_svg_icon('assets/site/icon/share.svg')); ?></span>
                <?php esc_html_e('More', 'growfund'); ?>
            </button>
        </li>
    </ul>
</div>
<?php
$growfund_share_modal = new Modal();
$growfund_share_modal->id = 'growfund_share_modal';
$growfund_share_modal->classname = 'growfund-share-modal';
$growfund_share_modal->title = __('Share this campaign', 'growfund');
$growfund_share_modal->show_header_icon = false;
$growfund_share_modal->body_content = ob_get_clean();
growfund_render($growfund_share_modal);
