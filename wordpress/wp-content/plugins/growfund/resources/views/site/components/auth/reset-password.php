<?php

/** @var Growfund\Views\Components\Auth\ResetPassword $reset_password */

use Growfund\Core\AppSettings;
use Growfund\Supports\Utils;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\Form\PasswordField;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\Image;

use Growfund\Supports\CheckoutField;

defined( 'ABSPATH' ) || exit;

?>


<div class="growfund-reset-password-main-wrapper">
    <div class="growfund-reset-password-main-wrapper-header">
        <?php
            $growfund_image = new Image();
            $growfund_image->src = growfund_settings(AppSettings::BRANDING)->get_logo('url') ?? growfund_site_image_url('logo.svg');
            $growfund_image->alt = !empty($branding_logo_url) ? growfund_site_name() : __('Growfund', 'growfund');
            $growfund_image->style = growfund_settings(AppSettings::BRANDING)->get_logo_height() 
                ? 'height: ' . growfund_settings(AppSettings::BRANDING)->get_logo_height() . 'px' 
                : '';
            
            growfund_render($growfund_image);
		?>
    </div>
    
    <div class="growfund-reset-password-content">
        <h2 class="growfund-reset-password-title">
            <?php echo esc_html__( 'Reset Password', 'growfund' ); ?>
        </h2>
        <p class="growfund-reset-password-description">
            <?php echo esc_html__( 'Enter your new password below.', 'growfund' ); ?>
        </p>
    </div>

    <?php 
    $growfund_badge = new Badge();
    $growfund_badge->variant = 'error';
    $growfund_badge->message = growfund_flash_get_message('reset_password_error');

    growfund_render($growfund_badge);
    ?>

    <form class="growfund-reset-password-form growfund-form" method="POST" action="<?php echo esc_url(Utils::get_site_url('growfund/auth/reset-password')); ?>">
        <?php growfund_nonce_field(); ?>

        <input type="hidden" name="key" value="<?php echo esc_attr($reset_password->token); ?>">
        <input type="hidden" name="login" value="<?php echo esc_attr($reset_password->username); ?>">
        
        <div class="growfund-reset-password-field-wrapper">
            <?php
            CheckoutField::text([
    'name' => 'password',
    'id' => 'growfund_reset_password_new',
    'label' => __( 'New Password', 'growfund' ),
    'placeholder' => __( 'Enter new password', 'growfund' ),
    'error' => growfund_flash_get_message('reset_password_form_errors')['email'][0] ?? '',
    'type' => 'password',
    'autocomplete' => 'current-password',
]);
            ?>
        </div>

        <div class="growfund-reset-password-field-wrapper">
            <?php
            CheckoutField::text([
    'name' => 'password_confirmation',
    'id' => 'growfund_reset_password_confirm',
    'label' => __( 'Confirm New Password', 'growfund' ),
    'placeholder' => __( 'Confirm new password', 'growfund' ),
    'error' => growfund_flash_get_message('reset_password_form_errors')['email'][0] ?? '',
    'type' => 'password',
    'autocomplete' => 'new-password',
]);
            ?>
        </div>

        <div class="growfund-reset-password-button-wrapper">
            <button type="submit" id="growfund_reset_password_final_submit_button" class="growfund-button growfund-reset-password-submit-button growfund-branding-btn"><?php echo esc_html(__( 'Reset Password', 'growfund' )); ?></button>
        </div>

        <div class="growfund-reset-password-footer">
            <div class="growfund-reset-password-login-prompt">
                <span class="growfund-reset-password-login-text">
                    <?php echo esc_html__( 'Remembered your password?', 'growfund' ); ?>
                </span>
                <a href="<?php echo esc_url(growfund_login_url()); ?>" class="growfund-reset-password-login-link">
                    <?php echo esc_html__( 'Log in', 'growfund' ); ?>
                </a>
            </div>
        </div>

    </form>
</div>
