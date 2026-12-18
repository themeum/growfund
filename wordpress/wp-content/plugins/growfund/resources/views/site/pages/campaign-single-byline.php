<?php
/**
 * Under the photos: where the campaign is and what it is about.
 * Both modes include this, so the page reads in the same order whichever one is on.
 *
 * Expects $campaign_single_page, $growfund_campaign, $growfund_fundraiser, $growfund_name,
 * $growfund_location and $growfund_avatar_for from the page that includes it.
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\Arr;
use Growfund\Supports\Terms;
use Growfund\Taxonomies\Tag;
?>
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
