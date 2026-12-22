
<?php

/** @var Growfund\Views\Components\Auth\Signup $signup */

use Growfund\Core\AppSettings;
use Growfund\Supports\Utils;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\Form\PasswordField;
use Growfund\Views\Components\Form\TextField;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\Image;

use Growfund\Supports\CheckoutField;

defined( 'ABSPATH' ) || exit;


?>


<div class="growfund-signup-main-wrapper">
    <div class="growfund-signup-main-wrapper-header">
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

    <?php 
    $growfund_badge = new Badge();
    $growfund_badge->variant = 'error';
    $growfund_badge->message = growfund_flash_get_message('registration_error');

    growfund_render($growfund_badge);
    ?>

    <form class="growfund-signup-form growfund-form" method="POST" action="<?php echo esc_url(Utils::get_site_url('growfund/auth/register')); ?>">

        <?php growfund_nonce_field(); ?>

        <input type="hidden" name="user_type" value="<?php echo esc_attr($signup->user_type); ?>" />
        
        <div class="growfund-signup-name-row">
            <?php
            CheckoutField::text([
    'name' => 'first_name',
    'id' => 'growfund_signup_first_name',
    'label' => __('First name', 'growfund'),
    'placeholder' => __('e.g. John', 'growfund'),
    'value' => growfund_flash_get_message('registration_form_old')['first_name'] ?? '',
    'error' => growfund_flash_get_message('registration_form_errors')['first_name'][0] ?? '',
    'autocomplete' => 'given-name',
]);
            ?>
        
        
            <?php
            CheckoutField::text([
    'name' => 'last_name',
    'id' => 'growfund_signup_last_name',
    'label' => __('Last name', 'growfund'),
    'placeholder' => __('e.g. Smith', 'growfund'),
    'value' => growfund_flash_get_message('registration_form_old')['last_name'] ?? '',
    'error' => growfund_flash_get_message('registration_form_errors')['last_name'][0] ?? '',
    'autocomplete' => 'family-name',
]);
            ?>
        </div>
        <?php
            CheckoutField::text([
    'name' => 'email',
    'id' => 'growfund_signup_email',
    'label' => __('Email address', 'growfund'),
    'placeholder' => __('e.g. johnsmith@yourmail.com', 'growfund'),
    'value' => growfund_flash_get_message('registration_form_old')['email'] ?? '',
    'error' => growfund_flash_get_message('registration_form_errors')['email'][0] ?? '',
    'autocomplete' => 'email',
]);
        ?>

        <?php
            CheckoutField::text([
    'name' => 'username',
    'id' => 'growfund_signup_username',
    'label' => __('Username', 'growfund'),
    'placeholder' => __('e.g. johnsmith', 'growfund'),
    'value' => growfund_flash_get_message('registration_form_old')['username'] ?? '',
    'error' => growfund_flash_get_message('registration_form_errors')['username'][0] ?? '',
    'autocomplete' => 'username',
]);
        ?>
       
        <?php
            CheckoutField::text([
    'name' => 'password',
    'id' => 'growfund_signup_password',
    'label' => __('Password', 'growfund'),
    'placeholder' => '******',
    'error' => growfund_flash_get_message('registration_form_errors')['password'][0] ?? '',
    'type' => 'password',
    'autocomplete' => 'new-password',
]);
        ?>

        <?php
            CheckoutField::text([
    'name' => 'password_confirmation',
    'id' => 'growfund_signup_password_confirmation',
    'label' => __('Confirm password', 'growfund'),
    'placeholder' => '******',
    'error' => growfund_flash_get_message('registration_form_errors')['password_confirmation'][0] ?? '',
    'type' => 'password',
    'autocomplete' => 'new-password',
]);
        ?>
      
        <button type="submit" id="growfund_signup_submit_button" class="growfund-button growfund-signup-submit-button growfund-branding-btn"><?php esc_html_e('Sign up', 'growfund'); ?></button>
        <div class="growfund-signup-footer">
            <?php if (growfund_privacy_policy_url() !== '') : ?>
                <p class="growfund-signup-terms-text">
                    <?php
                    printf(
                        /* translators: %s: link to the privacy policy */
                        esc_html__('By continuing, you agree to the %s.', 'growfund'),
                        '<a href="' . esc_url(growfund_privacy_policy_url()) . '" class="growfund-signup-link">' . esc_html__('Privacy Policy', 'growfund') . '</a>'
                    );
                    ?>
                </p>
            <?php endif; ?>

            <div class="growfund-signup-login-prompt">
                <span class="growfund-signup-login-text">
                    <?php echo esc_html__( 'Have an account?', 'growfund' ); ?>
                </span>
                <a href="<?php echo esc_url(growfund_login_url()); ?>" class="growfund-signup-login-link">
                    <?php echo esc_html__( 'Log in', 'growfund' ); ?>
                </a>
            </div>
        </div>

    </form>
</div>
