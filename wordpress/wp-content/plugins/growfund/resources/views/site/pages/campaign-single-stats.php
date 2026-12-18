<?php
/**
 * In the funding card on every campaign page: the number of people who gave, then the time left,
 * each a big figure over a small label. Both modes include this, so the cards match.
 *
 * Expects $growfund_campaign, $growfund_stat_count, $growfund_stat_singular and $growfund_stat_plural
 * (the noun for the people counted, e.g. 'backer' and 'backers') from the page that includes it.
 */

defined( 'ABSPATH' ) || exit;

$growfund_time_figure = null;

if (!empty($growfund_campaign->end_date) && !$growfund_campaign->is_ended) {
    $growfund_seconds_left = max(0, (new DateTime($growfund_campaign->end_date, wp_timezone()))->getTimestamp() - time());
    $growfund_time_figure = $growfund_seconds_left >= DAY_IN_SECONDS ? (int) floor($growfund_seconds_left / DAY_IN_SECONDS) : (int) ceil($growfund_seconds_left / HOUR_IN_SECONDS);
    $growfund_time_label = $growfund_seconds_left >= DAY_IN_SECONDS
        ? _n('day to go', 'days to go', $growfund_time_figure, 'growfund')
        : _n('hour to go', 'hours to go', $growfund_time_figure, 'growfund');
}
?>
<dl class="growfund-reward-stats">
    <div>
        <dt><?php echo esc_html(1 === (int) $growfund_stat_count ? $growfund_stat_singular : $growfund_stat_plural); ?></dt>
        <dd><?php echo esc_html(number_format_i18n((int) $growfund_stat_count)); ?></dd>
    </div>
    <?php if (null !== $growfund_time_figure) : ?>
        <div>
            <dt><?php echo esc_html($growfund_time_label); ?></dt>
            <dd><?php echo esc_html(number_format_i18n($growfund_time_figure)); ?></dd>
        </div>
    <?php endif; ?>
</dl>
