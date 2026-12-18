<?php
/**
 * In the card column on every campaign page: who runs the campaign.
 *
 * Expects $growfund_fundraiser, $growfund_name and $growfund_avatar_for from the page that includes it.
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ($growfund_name) : ?>
    <div class="growfund-donation-person growfund-card-fundraiser">
        <?php $growfund_avatar_for($growfund_fundraiser); ?>
        <p>
            <?php
            /* translators: %s: fundraiser name */
            echo esc_html(sprintf(__('Run by %s', 'growfund'), $growfund_name));
            ?>
        </p>
    </div>
<?php endif; ?>
