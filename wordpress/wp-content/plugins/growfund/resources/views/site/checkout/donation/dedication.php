<?php
/**
 * Dedication: give the gift in honour or memory of someone, and say how to tell them.
 *
 * @var Growfund\Checkout\DonationSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\TributeNotificationPreference;
use Growfund\Constants\Campaign\TributeNotificationType;
use Growfund\Constants\Campaign\TributeRequirement;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
use Growfund\Supports\Location;
?>
<section class="growfund-co-section growfund-donation-checkout-page-tribute-wrapper" aria-labelledby="growfund-co-tribute-title">
    <h2 class="growfund-co-section-title" id="growfund-co-tribute-title"><?php esc_html_e('Dedication', 'growfund'); ?></h2>
    <?php
    if ($s->campaign->tribute_requirement === TributeRequirement::OPTIONAL) {
        CheckoutField::checkbox([
            'name'    => 'dedicate_donation',
            'id'      => 'growfund_tribute_checkbox',
            'label'   => $s->campaign->tribute_title ?? __('Dedicate this gift to someone', 'growfund'),
            'checked' => $s->chosen_tribute,
            'error'   => CheckoutErrors::for_field('dedicate_donation'),
        ]);
    } else {
        ?>
        <input type="hidden" name="dedicate_donation" value="1">
        <?php
    }
    ?>
    <div class="growfund-donation-checkout-page-tribute-content <?php echo esc_attr($s->campaign->tribute_requirement === TributeRequirement::OPTIONAL && !$s->chosen_tribute ? 'growfund-hidden' : ''); ?>" id="growfund_tribute_content">
        <div class="growfund-donation-checkout-page-tribute-dedication-type-section">
            <span class="growfund-field-label"><?php esc_html_e('Dedication type', 'growfund'); ?></span>
            <div class="growfund-donation-checkout-page-tribute-dedication-type-options">
                <?php foreach ($s->campaign->tribute_options as $growfund_tribute_option) : ?>
                    <label class="growfund-field-radio">
                        <input type="radio" class="growfund-input" name="tribute_type" value="<?php echo esc_attr($growfund_tribute_option['message']); ?>" <?php checked((bool) ($growfund_tribute_option['is_default'] ?? false)); ?> />
                        <span><?php echo esc_html($growfund_tribute_option['message']); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="growfund-form-error"><?php echo esc_html(CheckoutErrors::for_field('tribute_type')); ?></p>
        </div>

        <div class="growfund-co-grid">
            <?php
            CheckoutField::text(['name' => 'tribute_salutation', 'label' => __('Title', 'growfund'), 'placeholder' => __('Mr, Mrs, Dr', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_salutation')]);
            CheckoutField::text(['name' => 'tribute_to', 'label' => __('Name of the person', 'growfund'), 'placeholder' => __('Full name', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_to')]);
            CheckoutField::text(['name' => 'tribute_notification_recipient_name', 'label' => __('Who should we tell?', 'growfund'), 'placeholder' => __('Recipient\'s name', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_name')]);
            CheckoutField::text(['name' => 'tribute_notification_recipient_email', 'type' => 'email', 'label' => __('Recipient\'s email', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_email')]);
            ?>
        </div>
        <?php
        CheckoutField::text(['name' => 'tribute_notification_recipient_phone', 'type' => 'tel', 'label' => __('Recipient\'s phone', 'growfund'), 'placeholder' => __('+1 555 123 4567', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_phone')]);
        ?>

        <div class="growfund-donation-checkout-page-tribute-notification">
            <?php
            if (
                empty($s->campaign->tribute_notification_preference)
                || $s->campaign->tribute_notification_preference === TributeNotificationPreference::LET_DONOR_DECIDE
            ) {
                CheckoutField::select([
                    'name'        => 'tribute_notification_type',
                    'id'          => 'tribute_notification_type',
                    'label'       => __('How should we tell them?', 'growfund'),
                    'placeholder' => __('Choose an option', 'growfund'),
                    'options'     => [
                        ['value' => TributeNotificationType::ECARD, 'label' => __('Send an eCard', 'growfund')],
                        ['value' => TributeNotificationType::POST_MAIL, 'label' => __('Send a card by post', 'growfund')],
                        ['value' => TributeNotificationType::BOTH, 'label' => __('Send both', 'growfund')],
                    ],
                    'error'       => CheckoutErrors::for_field('tribute_notification_type'),
                ]);
            } else {
                ?>
                <input type="hidden" name="tribute_notification_type" value="<?php echo esc_attr($s->campaign->tribute_notification_preference); ?>">
                <?php
            }
            ?>

            <?php if ($s->campaign->tribute_notification_preference !== TributeNotificationPreference::ECARD) : ?>
                <div class="growfund-donation-checkout-page-tribute-recipient-address growfund-hidden">
                    <?php
                    CheckoutField::select(['name' => 'tribute_notification_recipient_address[country]', 'id' => 'recipient_country', 'label' => __('Recipient\'s country', 'growfund'), 'placeholder' => __('Choose a country', 'growfund'), 'options' => Location::get_countries_for_dropdown(false), 'data' => ['state-select' => 'recipient_state'], 'error' => CheckoutErrors::for_field('tribute_notification_recipient_address.country')]);
                    CheckoutField::text(['name' => 'tribute_notification_recipient_address[address]', 'id' => 'recipient_address_1', 'label' => __('Street address', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_address.address')]);
                    CheckoutField::text(['name' => 'tribute_notification_recipient_address[address_2]', 'id' => 'recipient_address_2', 'label' => __('Address line 2', 'growfund'), 'placeholder' => __('Apartment, suite, unit (optional)', 'growfund')]);
                    ?>
                    <div class="growfund-co-grid">
                        <?php
                        CheckoutField::select(['name' => 'tribute_notification_recipient_address[state]', 'id' => 'recipient_state', 'label' => __('State or region', 'growfund'), 'placeholder' => __('Choose a state', 'growfund'), 'options' => [], 'error' => CheckoutErrors::for_field('tribute_notification_recipient_address.state')]);
                        CheckoutField::text(['name' => 'tribute_notification_recipient_address[city]', 'id' => 'recipient_city', 'label' => __('City', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_address.city')]);
                        ?>
                    </div>
                    <?php CheckoutField::text(['name' => 'tribute_notification_recipient_address[zip_code]', 'id' => 'recipient_postal_code', 'label' => __('ZIP or postal code', 'growfund'), 'error' => CheckoutErrors::for_field('tribute_notification_recipient_address.zip_code')]); ?>
                </div>
            <?php endif; ?>

            <?php
            CheckoutField::textarea(['name' => 'notes', 'label' => __('Personal message (optional)', 'growfund'), 'placeholder' => __('Say a few words about them', 'growfund'), 'error' => CheckoutErrors::for_field('notes')]);
            ?>
        </div>
    </div>
</section>
