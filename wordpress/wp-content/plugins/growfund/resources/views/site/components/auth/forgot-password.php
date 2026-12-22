<?php

/** @var Growfund\Views\Components\Auth\ForgotPassword $forgot_password */

use Growfund\Core\AppSettings;
use Growfund\Supports\Utils;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\Form\TextField;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\Image;

use Growfund\Supports\CheckoutField;

defined( 'ABSPATH' ) || exit;

?>


<div class="growfund-forgot-password-main-wrapper">
    <div class="growfund-forgot-password-main-wrapper-header">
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
    
    <div class="growfund-forgot-password-content">
        <h2 class="growfund-forgot-password-title">
            <?php echo esc_html__( 'Enter your email address', 'growfund' ); ?>
        </h2>
        <p class="growfund-forgot-password-description">
            <?php echo esc_html__( 'No worries! Enter your email address and we\'ll send you a link to reset your password.', 'growfund' ); ?>
        </p>
    </div>

    <?php 
    $growfund_badge = new Badge();
    $growfund_badge->variant = 'error';
    $growfund_badge->message = growfund_flash_get_message('forgot_password_error');

    growfund_render($growfund_badge);
    ?>

    <form class="growfund-forgot-password-form growfund-form" method="POST" action="<?php echo esc_url(Utils::get_site_url('growfund/auth/forgot-password')); ?>">
        <?php growfund_nonce_field(); ?>
        
        <div class="growfund-forgot-password-field-wrapper">
            <?php
            CheckoutField::text([
    'name' => 'email',
    'id' => 'growfund_forgot_password_input',
    'label' => __('Email address', 'growfund'),
    'placeholder' => __('e.g. johnsmith@yourmail.com', 'growfund'),
    'value' => growfund_flash_get_message('forgot_password_form_old')['email'] ?? '',
    'error' => growfund_flash_get_message('forgot_password_form_errors')['email'][0] ?? '',
    'autocomplete' => 'email',
]);
            ?>
        </div>

      
            <button type="submit" id="growfund_forgot_password_submit_button" class="growfund-button growfund-forgot-password-submit-button growfund-branding-btn"><?php esc_html_e('Send Reset Link', 'growfund'); ?></button>
        

        <div class="growfund-forgot-password-footer">
            
                <span class="growfund-forgot-password-login-text">
                    <?php echo esc_html__('Remembered your password?', 'growfund'); ?>
                </span>
                <a href="<?php echo esc_url(growfund_login_url()); ?>" class="growfund-forgot-password-login-link">
                    <?php echo esc_html__('Log in', 'growfund'); ?>
                </a>
           
        </div>

    </form>
</div>
