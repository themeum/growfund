<?php
/**
 * @var Growfund\Views\Components\CampaignUpdate\UpdateCard $update_card
 */

defined('ABSPATH') || exit;

use Growfund\Constants\DateTimeFormats;
use Growfund\PostTypes\CampaignPost;
use Growfund\Supports\Date;
use Growfund\Views\Components\Form\Button;

if (empty($update_card->update)) {
    return;
}
?>

<div class="growfund-update-tab-content-card" data-campaign-update-date="<?php echo esc_attr($update_card->update->created_at); ?>"> 
    <div class="growfund-update-tab-content-header">
        <span class="growfund-update-tab-content-date" data-growfund-datetime="<?php echo esc_attr($update_card->update->created_at); ?>">
            <?php 
                echo esc_html(Date::format($update_card->update->created_at, DateTimeFormats::HUMAN_READABLE_DAY_OF_MONTH)); 
            ?>
        </span>
        <?php if (growfund_app()->is_donation_mode()) : ?>
            <span class="growfund-update-ago"><?php echo esc_html(Date::human_readable_time_diff($update_card->update->created_at)); ?></span>
        <?php endif; ?>
        <h2 class="growfund-update-tab-content-title">
            <?php echo esc_html($update_card->update->title); ?>
        </h2>
    </div>

    <?php if (!empty($update_card->update->image['url'])) : ?>
        <div class="growfund-update-tab-content-image">
            <img src="<?php echo esc_url($update_card->update->image['url']); ?>" alt="<?php echo esc_attr($update_card->update->title); ?>">
        </div>
    <?php endif; ?>

    <div class="growfund-update-tab-content-content">
        <p>
            <?php
            echo(esc_html($update_card->update->description)); 
            ?>
        </p>
    </div>

    <div class="growfund-update-tab-content-footer">
        <div class="growfund-update-tab-content-author">
            <div class="growfund-update-tab-content-avatar">
                <?php 
                $growfund_avatar_data = $update_card->update->created_by_image;
                $growfund_avatar = growfund_user_avatar();

                if (is_array($growfund_avatar_data) && !empty($growfund_avatar_data['url'])) {
                    $growfund_avatar = $growfund_avatar_data['url'];
                } elseif (is_string($growfund_avatar_data) && !empty($growfund_avatar_data)) {
                    $growfund_avatar = $growfund_avatar_data;
                }

    			?>
                <img src="<?php echo esc_url($growfund_avatar); ?>" alt="avatar">
            </div>
            <span><?php echo esc_html($update_card->update->created_by_name); ?></span>
        </div>

        <?php if (growfund_app()->is_donation_mode()) : ?>
            <?php
            // The card already holds the whole update, so all there is to open is its replies.
            $growfund_reply_count = (int) get_comments([
                'post_id' => (int) $update_card->update->id,
                'type'    => CampaignPost::COMMENT_TYPE,
                'status'  => 'approve',
                'count'   => true,
            ]);
            ?>
            <button type="button" class="growfund-update-replies-toggle" aria-expanded="false" data-update="<?php echo esc_attr($update_card->update->id); ?>">
                <?php
                echo esc_html($growfund_reply_count
                    /* translators: %s: number of replies */
                    ? sprintf(_n('%s reply', '%s replies', $growfund_reply_count, 'growfund'), number_format_i18n($growfund_reply_count))
                    : __('Reply', 'growfund'));
                ?>
            </button>
        <?php else : ?>
            <?php
            $growfund_button = new Button();
            $growfund_button->label = __('Read more', 'growfund');
            $growfund_button->classname = 'growfund-update-card-read-more';
            $growfund_button->id =  esc_attr($update_card->update->id);

            growfund_render($growfund_button);
            ?>
        <?php endif; ?>
    </div>

    <div class="growfund-update-replies" hidden></div>

</div>