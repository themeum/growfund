<?php
/**
 * @var Growfund\Views\Components\Campaign\CampaignCard $campaign_card
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\GoalType;
use Growfund\Supports\CampaignGoal;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;
use Growfund\Supports\User;
use Growfund\Views\Components\Campaign\CampaignBookmarkButton;
use Growfund\Views\Components\UI\Avatar;

if (empty($campaign_card->campaign)) {
    return;
}   

$growfund_campaign_goal_percentage = CampaignGoal::goal_achieved_percentage($campaign_card->campaign);
$growfund_campaign_goal_info = CampaignGoal::get_goal_info_for_display($campaign_card->campaign);
$growfund_campaign_author_avatar = $campaign_card->campaign->author->image ?? null;


$growfund_campaign_image = $campaign_card->campaign->images[0]['url'] ?? null;
$growfund_campaign_url = growfund_campaign_url($campaign_card->campaign->slug ?? $campaign_card->campaign->id);

$growfund_time = '';

if (!empty($campaign_card->campaign->end_date)) {
    $growfund_time = trim(preg_replace('/\s+/', ' ', Date::human_readable_time_diff($campaign_card->campaign->end_date)));

    if (!Date::is_date_in_future_or_present($campaign_card->campaign->end_date)) {
        $growfund_time = __('Ended', 'growfund');
    }
}

// The growth ring fills as money comes in and turns solid once the goal is met.
$growfund_has_goal = !empty($campaign_card->campaign->has_goal);
$growfund_percent = (int) floor($growfund_campaign_goal_percentage);
$growfund_angle = 2 * M_PI * min(99.9, max(0, $growfund_campaign_goal_percentage)) / 100;
$growfund_arc = sprintf('M24 4 A20 20 0 %d 1 %.2F %.2F', $growfund_angle > M_PI ? 1 : 0, 24 + 20 * sin($growfund_angle), 24 - 20 * cos($growfund_angle));

$growfund_amount = $growfund_campaign_goal_info;
$growfund_amount_note = '';

if ($growfund_has_goal && GoalType::RAISED_AMOUNT === $campaign_card->campaign->goal_type) {
    // Whole amounts read better without their empty cents.
    $growfund_short = function ($amount) {
        return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
    };
    $growfund_amount = $growfund_short($campaign_card->campaign->fund_raised);
    /* translators: %s: goal amount, shown after the amount raised, as in "$90 of $100" */
    $growfund_amount_note = sprintf(__('of %s', 'growfund'), $growfund_short($campaign_card->campaign->goal_amount));
}

// Every campaign card is laid out the same way, whichever mode the site is in.
include __DIR__ . '/campaign-card-reward.php';
