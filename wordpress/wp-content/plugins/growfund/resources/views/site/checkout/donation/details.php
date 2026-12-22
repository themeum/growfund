<?php
/**
 * Your details: who is giving, where the receipt goes, and the optional address.
 *
 * Modes and themes add to it through the growfund_checkout_details_fields action.
 *
 * @var Growfund\Checkout\DonationSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Core\AppSettings;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
?>
<section class="growfund-co-section" aria-labelledby="growfund-co-you-title">
    <h2 class="growfund-co-section-title" id="growfund-co-you-title"><?php esc_html_e('Your details', 'growfund'); ?></h2>

    <?php if ($s->account->ID) : ?>
        <p class="growfund-co-section-note">
            <?php
            /* translators: %s: the signed-in user's name */
            printf(esc_html__('Signed in as %s.', 'growfund'), '<strong>' . esc_html($s->account->display_name) . '</strong>');
            ?>
        </p>
    <?php endif; ?>

    <div class="growfund-co-grid">
        <?php
        CheckoutField::text([
            'name'         => 'contact_info[first_name]',
            'id'           => 'contact_first_name',
            'label'        => __('First name', 'growfund'),
            'value'        => $s->account->first_name,
            'autocomplete' => 'given-name',
            'error'        => CheckoutErrors::for_field('contact_info.first_name'),
        ]);
        CheckoutField::text([
            'name'         => 'contact_info[last_name]',
            'id'           => 'contact_last_name',
            'label'        => __('Last name', 'growfund'),
            'value'        => $s->account->last_name,
            'autocomplete' => 'family-name',
            'error'        => CheckoutErrors::for_field('contact_info.last_name'),
        ]);
        ?>
    </div>

    <?php
    CheckoutField::text([
        'name'         => 'contact_info[email]',
        'id'           => 'contact_email',
        'type'         => 'email',
        'label'        => __('Email for your receipt', 'growfund'),
        'value'        => $s->account->user_email,
        'autocomplete' => 'email',
        'error'        => CheckoutErrors::for_field('contact_info.email'),
    ]);

    do_action(HookNames::CHECKOUT_DETAILS_FIELDS, $page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

    if (growfund_settings(AppSettings::PERMISSIONS)->allow_anonymous_donation()) {
        CheckoutField::checkbox([
            'name'  => 'is_anonymous',
            'id'    => 'is_anonymous',
            'label' => __('Hide my name on the public donor list', 'growfund'),
        ]);
    }
    ?>
</section>
