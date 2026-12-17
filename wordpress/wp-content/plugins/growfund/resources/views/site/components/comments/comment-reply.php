<?php
/**
 * @var Growfund\Views\Components\Comments\CommentReply $comment_reply
 */

defined('ABSPATH') || exit;

use Growfund\Supports\Date;
use Growfund\Supports\User;

?>

<div class="growfund-comment-item growfund-is-reply" data-comment-id="<?php echo esc_attr($comment_reply->comment->id); ?>">
    <?php
    // The commenter's current picture, or the one saved with the comment; initials if neither.
    $growfund_picture = !empty($comment_reply->comment->author_id) ? (User::get_avatar_image((int) $comment_reply->comment->author_id)['url'] ?? '') : '';
    $growfund_picture = $growfund_picture ?: ($comment_reply->comment->author_image ?? '');
    ?>
    <div class="growfund-comment-avatar">
        <?php if ($growfund_picture) : ?>
            <img src="<?php echo esc_url($growfund_picture); ?>" alt="">
        <?php else : ?>
            <?php echo esc_html(ucfirst(substr($comment_reply->comment->author_name ?? '', 0, 1))); ?>
        <?php endif; ?>
    </div>
    <div class="growfund-comment-details">
        <div class="growfund-comment-author-header">
            <span class="growfund-comment-author"><?php echo esc_html($comment_reply->comment->author_name ?? ''); ?></span>
            <span class="growfund-comment-time"><?php echo esc_html(Date::human_readable_time_diff($comment_reply->comment->created_at)); ?></span>
            <?php
            $growfund_about = (int) $comment_reply->comment->post_id;
            $growfund_about = wp_get_post_parent_id($growfund_about) ?: $growfund_about;
            ?>
            <?php if (growfund_app()->is_donation_mode() && !empty($comment_reply->comment->author_id) && (int) get_post_meta($growfund_about, 'growfund_fundraiser_id', true) === (int) $comment_reply->comment->author_id) : ?>
                <span class="growfund-comment-is-author"><?php esc_html_e('Author', 'growfund'); ?></span>
            <?php endif; ?>
        </div>
        <p class="growfund-comment-text"><?php echo esc_html($comment_reply->comment->content); ?></p>
    </div>
    <div class="growfund-reply-hook"></div>
</div>
