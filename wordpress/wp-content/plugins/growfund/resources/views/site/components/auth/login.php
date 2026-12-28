<?php

/** @var Growfund\Views\Components\Auth\Login $login */

use Growfund\Core\AppSettings;
use Growfund\Sanitizer;
use Growfund\Supports\Utils;
use Growfund\Views\Components\Auth\SignupVerificationMail;
use Growfund\Views\Components\Form\Button;
use Growfund\Views\Components\Form\PasswordField;
use Growfund\Views\Components\Form\TextField;
use Growfund\Views\Components\UI\Badge;
use Growfund\Views\Components\UI\Image;
use Growfund\Views\Components\UI\Modal;

use Growfund\Supports\CheckoutField;

defined( 'ABSPATH' ) || exit;

?>


<div class="growfund-login-main-wrapper">
    <div class="growfund-login-main-wrapper-header">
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
    $growfund_badge->message = growfund_flash_get_message('login_error');

    growfund_render($growfund_badge);
    ?>
    
    <form class="growfund-login-form growfund-form" method="POST" action="<?php echo esc_url(Utils::get_site_url('growfund/auth/login')); ?>">
        <?php growfund_nonce_field(); ?>
        <?php
        // Where the visitor was headed, so signing in from a checkout brings them back to it.
        $growfund_redirect_to = growfund_input_get('redirect_to', null, Sanitizer::URL);
        if ($growfund_redirect_to) :
            ?>
            <input type="hidden" name="redirect_to" value="<?php echo esc_url($growfund_redirect_to); ?>" />
        <?php endif; ?>
        <?php
            CheckoutField::text([
                'name' => 'user_login',
                'id' => 'growfund_login_email',
                'label' => __('Username/Email address', 'growfund'),
                'placeholder' => __('e.g. johnsmith@yourmail.com', 'growfund'),
                'value' => growfund_flash_get_message('login_form_old')['user_login'] ?? '',
                'error' => growfund_flash_get_message('login_form_errors')['user_login'][0] ?? '',
                'autocomplete' => 'username',
            ]);
		?>

        <?php
            CheckoutField::text([
    'name' => 'password',
    'id' => 'growfund_login_password',
    'label' => __('Password', 'growfund'),
    'placeholder' => '********',
    'error' => growfund_flash_get_message('login_form_errors')['password'][0] ?? '',
    'type' => 'password',
    'autocomplete' => 'current-password',
]);
		?>
        <a class="growfund-login-forgot-password-link" href="<?php echo esc_url(Utils::get_site_url('auth/forgot-password')); ?>"><?php esc_html_e('Forgot password?', 'growfund'); ?></a>
        <div class="growfund-login-button-wrapper">
            <button type="submit" id="growfund_login_submit_button" class="growfund-button growfund-login-submit-button growfund-branding-btn"><?php esc_html_e('Log in', 'growfund'); ?></button>
        </div>

        <div class="growfund-login-footer">
            <?php if (growfund_privacy_policy_url() !== '') : ?>
                <p class="growfund-login-terms-text">
                    <?php
                    printf(
                        /* translators: %s: link to the privacy policy */
                        esc_html__('By continuing, you agree to the %s.', 'growfund'),
                        '<a href="' . esc_url(growfund_privacy_policy_url()) . '" class="growfund-signup-link">' . esc_html__('Privacy Policy', 'growfund') . '</a>'
                    );
                    ?>
                </p>
            <?php endif; ?>

            <div class="growfund-login-prompt">
                <span class="growfund-login-text">
                    <?php echo esc_html__( 'Don\'t have an account?', 'growfund' ); ?>
                </span>
                <a href="<?php echo esc_url(growfund_register_url()); ?>" class="growfund-login-sign-link">
                    <?php echo esc_html__( 'Sign up', 'growfund' ); ?>
                </a>
            </div>
        </div>

    </form>
</div>

<?php 
if ($login->is_verfication_mail_sent) {
    $growfund_signup_verification_mail = new SignupVerificationMail();
    $growfund_signup_verification_mail->email = $login->verification_email;

	$growfund_signup_verification_toaster = new Modal();
	$growfund_signup_verification_toaster->classname = 'is-active';
	$growfund_signup_verification_toaster->id = "growfund-signup-verification-modal";
	$growfund_signup_verification_toaster->show_footer = false;
	$growfund_signup_verification_toaster->show_header = false;
    $growfund_signup_verification_toaster->show_header_icon = true;
    $growfund_signup_verification_toaster->header_icon = 'assets/site/icon/cross.svg';

	$growfund_signup_verification_toaster->body_content = growfund_get_html($growfund_signup_verification_mail);
	growfund_render($growfund_signup_verification_toaster);
}
?>