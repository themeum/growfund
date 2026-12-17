<?php
/**
 * Reward mode: one reading column, with the pledge card beside it.
 *
 * @var Growfund\Views\Pages\CampaignSinglePage $campaign_single_page
 */

defined( 'ABSPATH' ) || exit;

use Growfund\App\Settings\CampaignSettings;
use Growfund\Constants\Campaign\AppreciationType;
use Growfund\Constants\Campaign\GoalType;
use Growfund\Constants\Campaign\ReachingAction;
use Growfund\Constants\DateTimeFormats;
use Growfund\Constants\Status\CampaignStatus;
use Growfund\PostTypes\CampaignPost;
use Growfund\Supports\Arr;
use Growfund\Supports\CampaignGoal;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;
use Growfund\Supports\Terms;
use Growfund\Supports\User;
use Growfund\Supports\Utils;
use Growfund\Taxonomies\Tag;
use Growfund\Views\Components\Campaign\CampaignBookmarkButton;
use Growfund\Views\Components\Campaign\CampaignCreatorCard;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\UI\Avatar;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\Countdown;
use Growfund\Views\Components\UI\MediaSlider;

$growfund_campaign   = $campaign_single_page->campaign;
$growfund_url        = growfund_campaign_url($growfund_campaign->slug);

// Whole amounts read better without their empty cents.
$growfund_short = function ($amount) {
    return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
};

$growfund_can_back = !$growfund_campaign->is_ended
    && $campaign_single_page->is_pledge_allowed_for_this_campaign()
    && $campaign_single_page->is_pledge_allowed_without_reward();

$growfund_rewards = AppreciationType::GOODIES === $growfund_campaign->appreciation_type ? array_values($campaign_single_page->rewards ?? []) : [];

$growfund_campaign_goal_percentage = CampaignGoal::goal_achieved_percentage($campaign_single_page->campaign);
$growfund_campaign_goal_info = CampaignGoal::get_goal_info_for_display($campaign_single_page->campaign);

$growfund_campaign_collaborator_count = count($campaign_single_page->collaborators);
$growfund_avatars_in_view = 1 + min($growfund_campaign_collaborator_count, 2);
$growfund_dynamic_stack_width = 51 + (($growfund_avatars_in_view - 1) * 20);

$campaign_settings = new CampaignSettings();

$growfund_share_button = function () use ($growfund_url, $growfund_campaign) {
    printf(
        '<button type="button" class="growfund-donation-share" data-url="%1$s" data-title="%2$s" data-copied="%3$s">%4$s</button>',
        esc_url($growfund_url),
        esc_attr($growfund_campaign->title),
        esc_attr__('Link copied', 'growfund'),
        esc_html__('Share', 'growfund')
    );
};

$growfund_bookmark = function () use ($growfund_campaign) {
    $button = new CampaignBookmarkButton();
    $button->campaign = $growfund_campaign;
    $button->id = 'growfund_campaign_single_page_bookmark_button';
    $button->classname = 'growfund-campaign-single-page-right-content-bookmark-button';
    growfund_render($button);
};
?>

<div class="growfund-donation-layout growfund-reward-layout">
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

    <?php // The rewards move in under the card where there is a second column. ?>
    <div class="growfund-reward-side">
        <div class="growfund-campaign-single-page-right-content-wrapper">
            <div class="growfund-campaign-single-page-right-content-raised-header">
                <?php
                // Whole amounts read better without their empty cents.
                $growfund_short = function ($amount) {
                    return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
                };
                $growfund_money_goal = !empty($campaign_single_page->campaign->has_goal) && GoalType::RAISED_AMOUNT === $campaign_single_page->campaign->goal_type;
                ?>
                <h2 class="growfund-campaign-single-page-right-content-raised-amount"><?php echo esc_html($growfund_short($campaign_single_page->campaign->fund_raised)); ?></h2>
                <?php if ($growfund_money_goal) : ?>
                    <p class="growfund-campaign-single-page-right-content-goal">
                        <?php
                        /* translators: 1: goal amount, 2: share of the goal raised */
                        echo esc_html(sprintf(__('raised of %1$s · %2$s%% funded', 'growfund'), $growfund_short($campaign_single_page->campaign->goal_amount), number_format_i18n(floor(CampaignGoal::goal_achieved_percentage($campaign_single_page->campaign)))));
                        ?>
                    </p>
                <?php endif; ?>
                <div class="growfund-campaign-single-page-right-content-raised-amount-progress-bar">
                    <div 
                        class="growfund-campaign-single-page-right-content-raised-amount-progress-fill" 
                        style="width: <?php echo esc_attr($growfund_campaign_goal_percentage); ?>%;"
                    ></div>
                </div>
                <p class="growfund-campaign-single-page-right-content-backer-count">
                    <strong><?php echo esc_html($campaign_single_page->campaign->number_of_contributors ?? 0); ?></strong>
                    <?php
                    echo growfund_app()->is_donation_mode() 
                        ? esc_html(_n('donor has contributed', 'donors have contributed', $campaign_single_page->campaign->number_of_contributors, 'growfund'))
                        : esc_html(_n('backer has contributed', 'backers have contributed', $campaign_single_page->campaign->number_of_contributors, 'growfund'))
                    ?>
                </p>
            </div>

            <?php // Nothing is left to count once the campaign has ended. ?>
            <?php if (!empty($campaign_single_page->campaign->end_date) && !$campaign_single_page->campaign->is_ended) : ?>
                <div class="growfund-campaign-single-page-right-content-countdown-container">
                    <?php
                    $growfund_countdown = new Countdown();
                    $growfund_countdown->end_date = $campaign_single_page->campaign->end_date;

                    growfund_render($growfund_countdown);
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="growfund-campaign-single-page-right-content-back-button-wrapper">
                <?php if ($campaign_single_page->campaign->is_ended) : ?>
                    <?php 
                        $growfund_badge = new Badge();
                        $growfund_badge->message = $campaign_single_page->campaign->status === CampaignStatus::FUNDED 
                            ? __('This campaign is funded', 'growfund') 
                            : __('This campaign has ended', 'growfund');
                        $growfund_badge->variant = $campaign_single_page->campaign->status === CampaignStatus::FUNDED ? "success" : "warning";

                        growfund_render($growfund_badge);
                        $growfund_share_button();
                    ?>
					<?php
                    else :

                        if (
                            $campaign_single_page->campaign->reaching_action === ReachingAction::CONTINUE 
                            && $campaign_single_page->campaign->status === CampaignStatus::FUNDED
                        ) {
                            $growfund_badge = new Badge();
                            $growfund_badge->message = __('This campaign is funded', 'growfund');
                            $growfund_badge->variant = "info";

                            growfund_render($growfund_badge);
                        }

                        $growfund_campaign_checkout_button = new Button();
                        $growfund_campaign_checkout_button->classname = 'growfund-campaign-single-page-right-content-back-button growfund-campaign-contribution-button growfund-branding-btn';

                        if (growfund_app()->is_donation_mode()) {
                            $growfund_campaign_checkout_button->label = __('Donate Now', 'growfund');
                            $growfund_campaign_checkout_button->has_link = true;
                            $growfund_campaign_checkout_button->href = Utils::get_checkout_url($campaign_single_page->campaign->id);
                            $growfund_campaign_checkout_button->disabled = !$campaign_single_page->is_donation_allowed_for_this_campaign();
                        } else {
                            $growfund_campaign_checkout_button->label = __('Back this campaign', 'growfund');

                            $growfund_campaign_checkout_button->disabled = !$campaign_single_page->is_pledge_allowed_for_this_campaign()
                            || !$campaign_single_page->is_pledge_allowed_without_reward();
                        }

                        growfund_render($growfund_campaign_checkout_button);

                        ?>
                        <div class="growfund-donation-secondary">
                            <?php
                            $growfund_share_button();
                            $growfund_bookmark();
                            ?>
                        </div>
                        <?php
                    endif;
                    ?>
            </div>

            <div class="growfund-campaign-single-page-right-content-info">
                <?php if ($campaign_single_page->campaign->has_goal && !$campaign_single_page->campaign->is_ended && !empty($campaign_single_page->campaign->end_date)) : ?>
                    <?php if (growfund_app()->is_donation_mode()) : ?>
                    <p class="growfund-campaign-single-page-right-content-funding-type" id="growfund_single_page_notice">
                        <?php // Gifts are not all or nothing, so only say when giving closes. ?>
                        <span>
                            <?php
                            echo esc_html(
                                $campaign_single_page->campaign->reaching_action === ReachingAction::CLOSE
                                    ? __('Donations close when the goal is reached, or on', 'growfund')
                                    : __('Donations are open until', 'growfund')
                                );
                            ?>
                        </span>
                        <span data-growfund-datetime="<?php echo esc_attr($campaign_single_page->campaign->end_date); ?>"></span>
                    </p>
                    <?php else : ?>
                    <p class="growfund-campaign-single-page-right-content-funding-type" id="growfund_single_page_notice">
                        <span class="growfund-campaign-single-page-right-content-info-bold">
                            <?php echo esc_html__('All or nothing.', 'growfund'); ?>
                        </span> 
                        <span>
                            <?php
                            echo esc_html(
                                $campaign_single_page->campaign->reaching_action === ReachingAction::CLOSE 
                                    ? __('This campaign will only be funded if it reaches its goal by', 'growfund') 
                                    : __('This campaign will be ended by', 'growfund')
                                );
							?>
                        </span>
                        <span data-growfund-datetime="<?php echo esc_attr($campaign_single_page->campaign->end_date); ?>"></span>
                    </p>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="growfund-campaign-single-page-right-content-location-wrapper">
                    <span class="growfund-campaign-single-page-right-content-location-icon">
                        
                    <?php growfund_echo_safe_html( $campaign_single_page->get_svg_icon('assets/site/icon/location.svg') ); ?>
                
                    </span>
                    <span class="growfund-campaign-single-page-right-content-location-text">
                        <?php
                        echo esc_html(
                            $campaign_single_page->campaign->location 
                                ? growfund_pretty_location($campaign_single_page->campaign->location)
                                : __('Not specified', 'growfund')
                            )
						?>
                    </span>
                </div>
            </div>
            <div class="growfund-campaign-single-page-right-content-creator-list-container">
                <div class="growfund-campaign-single-page-right-content-creator-list-collapsed<?php echo 0 === $growfund_campaign_collaborator_count ? ' is-single' : ''; ?>">
                    <div class="growfund-campaign-single-page-right-content-creator-list-image-stack" style="width: <?php echo esc_attr($growfund_dynamic_stack_width); ?>px;">
                        <?php if (!empty($campaign_single_page->fundraiser)) : ?>
                            <div
                                class="growfund-campaign-single-page-right-content-creator-list-stack-item"
                                style=" z-index:<?php echo esc_attr($growfund_campaign_collaborator_count); ?>;"
                            >
                                    <?php
                                    $growfund_avatar = new Avatar();
                                
                                    $growfund_avatar->avatar_name = $campaign_single_page->fundraiser->display_name ?? ''; 
                                    $growfund_avatar->use_acronym = true; 
                                    $growfund_avatar->src = $campaign_single_page->fundraiser->image['url'] ?? '';
                                    $growfund_avatar->classname = 'growfund-single-page-creator-avatar';

                                    growfund_render($growfund_avatar);
                                    ?>
                            
                            </div>
                        <?php endif; ?>
                        <?php foreach (array_slice($campaign_single_page->collaborators, 0, 2) as $growfund_index => $growfund_collaborator) : ?>
                            <div
                                class="growfund-campaign-single-page-right-content-creator-list-stack-item"
                                style="left:<?php echo esc_attr(($growfund_index + 1) * 20); ?>px; z-index:<?php echo esc_attr($growfund_campaign_collaborator_count - ($growfund_index + 1)); ?>;"
                            >
                                <?php
                                $growfund_avatar = new Avatar();
                            
                                $growfund_avatar->avatar_name = $growfund_collaborator->display_name; 
                                $growfund_avatar->use_acronym = true; 
                                $growfund_avatar->src = $growfund_collaborator->image['url'] ?? '';
                                $growfund_avatar->classname = 'growfund-single-page-creator-avatar';

                                growfund_render($growfund_avatar);
                                ?>
                        
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="growfund-campaign-single-page-right-content-creator-list-info">
                        <p class="growfund-campaign-single-page-right-content-creator-list-names">
                            <?php
                            if ($growfund_campaign_collaborator_count > 0) {
                                if ($growfund_campaign_collaborator_count > 1) {
                                    printf(
                                    /* translators: 1: creator name, 2: collaborator display name, 3: number of extra collaborators */
                                    esc_html__('%1$s, %2$s & +%3$d more', 'growfund'),
                                    esc_html($campaign_single_page->fundraiser->display_name ?? ''), 
                                    esc_html($campaign_single_page->collaborators[0]->display_name ?? ''), 
                                    esc_html($growfund_campaign_collaborator_count - 1)
									);
                                } else {
                                    printf(
                                    /* translators: 1: creator name, 2: number of extra collaborators */
                                    esc_html__('%1$s & +%2$d more', 'growfund'),
                                    esc_html($campaign_single_page->fundraiser->display_name ?? ''), 
                                    esc_html($growfund_campaign_collaborator_count)
                                    );
                                }
								
                            } else {
                                echo esc_html($campaign_single_page->fundraiser->display_name ?? '');
                            }
                                
							?>
                        </p>

                        <?php if ($campaign_single_page->campaign->show_collaborator_list && $growfund_campaign_collaborator_count > 0) : ?>
                            <button
                                type="button"
                                class="growfund-campaign-single-page-right-content-creator-list-show-all-toggle-btn"
                                data-action="show-all"
                            >
                                <?php echo esc_html__('Show all creators', 'growfund'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="growfund-campaign-single-page-right-content-creator-list">
                    <div class="growfund-campaign-single-page-right-content-creator-list-expanded">
                        <?php  
                        if (!empty($campaign_single_page->fundraiser)) {
                            $growfund_creator = new CampaignCreatorCard();
                            $growfund_creator->display_name = $campaign_single_page->fundraiser->display_name ?? '';
                            $growfund_creator->avatar_class = 'growfund-single-page-creator-avatar';
                            $growfund_creator->avatar_src = $campaign_single_page->fundraiser->image['url'] ?? '';
    
                            growfund_render($growfund_creator);
                        }

                        if ($growfund_campaign_collaborator_count > 0) {
                            foreach ($campaign_single_page->collaborators as $growfund_collaborator) {
                                $growfund_creator = new CampaignCreatorCard();
								$growfund_creator->display_name = $growfund_collaborator->display_name;
								$growfund_creator->avatar_class = 'growfund-single-page-creator-avatar';
								$growfund_creator->avatar_src = $growfund_collaborator->image['url'] ?? '';
                                
								growfund_render($growfund_creator);
                            }
                            
                        }
                        ?>

                        <?php if ($campaign_single_page->campaign->show_collaborator_list) : ?>
                            <button type="button" class="growfund-campaign-single-page-right-content-creator-list-show-less-toggle-btn" data-action="show-less">
                                <?php echo esc_html__('Show less', 'growfund'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="growfund-donation-body"
        data-reply-placeholder="<?php esc_attr_e('Reply to this update...', 'growfund'); ?>"
        data-reply-label="<?php esc_attr_e('Reply', 'growfund'); ?>"
        <?php /* translators: %s: commenter name */ ?>
        data-reply-placeholder-to="<?php esc_attr_e('Reply to %s', 'growfund'); ?>"
        style="<?php echo esc_attr('--growfund-me: url("' . esc_url_raw(is_user_logged_in() ? (User::get_avatar_image(get_current_user_id())['url'] ?? growfund_user_avatar()) : growfund_user_avatar()) . '")'); ?>">
        <?php
        $growfund_tags = empty($growfund_campaign->tags) ? [] : Arr::make(Terms::get_terms((int) $growfund_campaign->id, Tag::NAME) ?? [])->pluck('name')->toArray();
        $growfund_chips = array_filter($growfund_tags);
        ?>
        <?php if ($growfund_chips) : ?>
            <ul class="growfund-donation-chips">
                <?php foreach ($growfund_chips as $growfund_chip) : ?>
                    <li><?php echo esc_html($growfund_chip); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php
        // The story, what you get for backing it, then how it is going.
        $growfund_sections = [];
        foreach ($campaign_single_page->get_tab_contents() as $growfund_section) {
            $growfund_sections[$growfund_section['key']] = $growfund_section;
        }
        $growfund_sections = array_filter(array_map(function ($key) use ($growfund_sections) {
            return $growfund_sections[$key] ?? null;
        }, ['campaign', 'rewards', 'updates', 'faq', 'comments']));
        ?>

        <?php foreach ($growfund_sections as $growfund_section) : ?>
            <section class="growfund-donation-section" id="<?php echo esc_attr($growfund_section['key']); ?>" data-growfund-section="<?php echo esc_attr($growfund_section['key']); ?>">
                <?php
                $growfund_update_count = 'updates' === $growfund_section['key']
                    ? count(get_posts(['post_type' => CampaignPost::NAME, 'post_parent' => (int) $growfund_campaign->id, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']))
                    : 0;
                ?>
                <?php if ('campaign' === $growfund_section['key']) : ?>
                    <?php // The tab version of the story carries the rewards beside it, which have their own section here. ?>
                    <div class="growfund-campaign-tab-content-campaign-container">
                        <div class="growfund-campaign-tab-content-campaign-container-layout">
                            <h2 class="growfund-campaign-tab-content-title"><?php esc_html_e('Story', 'growfund'); ?></h2>
                            <div class="growfund-campaign-tab-content-rich-text growfund-rich-text-content">
                                <?php growfund_echo_safe_html($growfund_campaign->story ?? ''); ?>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <h2><?php $growfund_headings = [
                        'faq'      => __('Frequently asked questions', 'growfund'),
                        'comments' => __('Comments about the campaign', 'growfund'),
                    ];
                    echo esc_html($growfund_headings[$growfund_section['key']] ?? $growfund_section['label']);

                    $growfund_count = 'rewards' === $growfund_section['key'] ? count($growfund_rewards) : $growfund_update_count;
                    if ($growfund_count) {
                        echo ' <span class="growfund-donation-count">' . esc_html(number_format_i18n($growfund_count)) . '</span>';
                    } ?></h2>
                    <?php growfund_echo_safe_html($growfund_section['content']); ?>
                <?php endif; ?>

                <?php if ('rewards' === $growfund_section['key']) : ?>
                    <?php // Three are enough beside the story; a long list would run far past it. ?>
                    <?php if (count($growfund_rewards) > 3) : ?>
                        <button type="button" class="growfund-rewards-more">
                            <?php
                            /* translators: %s: number of rewards */
                            echo esc_html(sprintf(__('Show all %s rewards', 'growfund'), number_format_i18n(count($growfund_rewards))));
                            ?>
                        </button>
                    <?php endif; ?>

                    <?php if ($growfund_can_back && $growfund_campaign->allow_pledge_without_reward) : ?>
                        <?php
                        $growfund_checkout = Utils::get_checkout_url($growfund_campaign->id);
                        parse_str((string) wp_parse_url($growfund_checkout, PHP_URL_QUERY), $growfund_query);
                        ?>
                        <form class="growfund-pledge-free" method="get" action="<?php echo esc_url(strtok($growfund_checkout, '?')); ?>">
                            <?php foreach (array_merge($growfund_query, ['campaign_id' => $growfund_campaign->id]) as $growfund_key => $growfund_value) : ?>
                                <input type="hidden" name="<?php echo esc_attr($growfund_key); ?>" value="<?php echo esc_attr($growfund_value); ?>">
                            <?php endforeach; ?>
                            <label for="growfund_pledge_free_amount"><?php esc_html_e('Pledge without a reward', 'growfund'); ?></label>
                            <div>
                                <input type="number" id="growfund_pledge_free_amount" name="amount" min="1" step="any" required placeholder="<?php esc_attr_e('Amount', 'growfund'); ?>">
                                <button type="submit" class="growfund-button growfund-branding-btn"><?php esc_html_e('Pledge', 'growfund'); ?></button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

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
                            <?php esc_html_e('Campaign started', 'growfund'); ?>
                            <?php echo esc_html(Date::format($growfund_campaign->start_date, DateTimeFormats::HUMAN_READABLE_DATE)); ?>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <?php if ('campaign' === $growfund_section['key']) : ?>
                <div class="growfund-donation-story-actions">
                    <?php
                    if ($growfund_can_back) {
                        $growfund_back_button = new Button();
                        $growfund_back_button->label = __('Back this campaign', 'growfund');
                        $growfund_back_button->classname = 'growfund-campaign-single-page-right-content-back-button growfund-campaign-contribution-button growfund-branding-btn';
                        growfund_render($growfund_back_button);
                    }
                    $growfund_share_button();
                    ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<?php // Follows the reader once the funding card is out of sight. ?>
<div class="growfund-pledge-bar<?php echo $growfund_can_back ? '' : ' is-closed'; ?>" hidden>
    <div class="growfund-pledge-bar-inner">
        <nav aria-label="<?php esc_attr_e('Campaign sections', 'growfund'); ?>">
            <?php
            $growfund_links = ['campaign' => __('Story', 'growfund'), 'faq' => __('FAQs', 'growfund')];
            foreach ($growfund_sections as $growfund_section) :
                ?>
                <a href="#<?php echo esc_attr($growfund_section['key']); ?>"><?php echo esc_html($growfund_links[$growfund_section['key']] ?? $growfund_section['label']); ?></a>
            <?php endforeach; ?>
        </nav>
        <p>
            <strong><?php echo esc_html($growfund_short($growfund_campaign->fund_raised)); ?></strong>
            <?php esc_html_e('raised', 'growfund'); ?>
        </p>
        <?php
        if ($growfund_can_back) {
            $growfund_back_button = new Button();
            $growfund_back_button->label = __('Back this campaign', 'growfund');
            $growfund_back_button->classname = 'growfund-pledge-bar-button growfund-campaign-contribution-button growfund-branding-btn';
            growfund_render($growfund_back_button);
        }
        ?>
    </div>
</div>

<?php
include __DIR__ . '/campaign-single-share.php';
