<?php
/**
 * The share pop-up: the campaign, its link, then the networks.
 *
 * @var Growfund\Views\Pages\CampaignSinglePage $campaign_single_page
 * @var object $growfund_campaign
 * @var string $growfund_url
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Views\Components\UI\Modal;
use Growfund\Views\Components\UI\SocialShare;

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
