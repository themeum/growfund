<?php
/**
 * @var Growfund\Views\Components\Comments\CommentContainer $comment_container
 */

use Growfund\Views\Components\Comments\CommentBox;

defined('ABSPATH') || exit;

?>

<div 
    class="growfund-comment-container"
    <?php echo $comment_container->id ? 'id="' . esc_attr($comment_container->id) . '"' : ''; ?>
>
    <?php if ($comment_container->has_comment_box && !is_user_logged_in()) : ?>
        <p class="growfund-comment-login">
            <span><?php esc_html_e('Log in to join the conversation.', 'growfund'); ?></span>
            <a href="<?php echo esc_url(growfund_login_url(get_permalink((int) $comment_container->post_id) . '#comments')); ?>"><?php esc_html_e('Log in', 'growfund'); ?></a>
        </p>
    <?php endif; ?>
    <?php 
    if ($comment_container->has_comment_box) :
    $growfund_comment_box = new CommentBox();
    $growfund_comment_box->placeholder = __('Share your thoughts, ask questions or show your support...', 'growfund');
    $growfund_comment_box->button_label = __("Post Comment", 'growfund');
    $growfund_comment_box->post_id = $comment_container->post_id;
    $growfund_comment_box->comment_type = $comment_container->comment_type;

    growfund_render($growfund_comment_box);
    endif;
    ?>

    <div class="growfund-comment-content-list-wrapper">
        <div 
            class="growfund-comment-content-list" 
            data-post-id="<?php echo esc_attr($comment_container->post_id); ?>"
            data-comment-type="<?php echo esc_attr($comment_container->comment_type); ?>"
            data-current-page="0" 
            data-has-more="true"
        ></div>
        <div class="growfund-comment-load-more growfund-hidden"><?php esc_html_e('Load more comments...', 'growfund'); ?></div>
       
    </div>
</div>
