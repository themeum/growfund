<?php
/**
 * Short reassurances under the total. None by default; add them with the growfund_checkout_assurances filter.
 */

defined( 'ABSPATH' ) || exit;

// Empty unless a site adds lines of its own, for example "Tax-deductible receipt".
$growfund_assurances = (array) apply_filters('growfund_checkout_assurances', []); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

if (empty($growfund_assurances)) {
    return;
}
?>
<ul class="growfund-co-assurances">
    <?php foreach ($growfund_assurances as $growfund_assurance) : ?>
        <li>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
            <span><?php echo esc_html($growfund_assurance); ?></span>
        </li>
    <?php endforeach; ?>
</ul>
