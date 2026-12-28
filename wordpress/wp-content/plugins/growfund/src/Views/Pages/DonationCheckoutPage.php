<?php

namespace Growfund\Views\Pages;

defined( 'ABSPATH' ) || exit;

use Growfund\Checkout\DonationSections;
use Growfund\Constants\Campaign\FundSelectionType;
use Growfund\Core\AppSettings;

class DonationCheckoutPage extends CheckoutPage
{
    /** @var array */
    public $funds;

    public function mode()
    {
        return 'donation';
    }

    protected function sections()
    {
        return new DonationSections($this);
    }

    protected function mode_script()
    {
        return 'donation-checkout-page.js';
    }

    public function root_attributes()
    {
        return sprintf(
            ' data-donate="%1$s" data-donate-empty="%2$s"',
            /* translators: %s: donation amount */
            esc_attr__('Donate %s', 'growfund'),
            esc_attr__('Donate now', 'growfund')
        );
    }

    protected function required_fields()
    {
        $fields = [
            'contact_info[first_name]',
            'contact_info[last_name]',
            'contact_info[email]',
            'billing_address[country]',
            'billing_address[zip_code]',
            'payment_method',
            'tribute_type',
            'tribute_salutation',
            'tribute_to',
            'tribute_notification_recipient_name',
            'tribute_notification_recipient_email',
            'tribute_notification_recipient_phone',
            'tribute_notification_type',
        ];

        // A fund is only asked for when the donor picks one; otherwise the server assigns it.
        if (
            growfund_settings(AppSettings::CAMPAIGNS)->allow_fund()
            && ($this->campaign->fund_selection_type ?? null) === FundSelectionType::DONOR_DECIDE
        ) {
            $fields[] = 'fund_id';
        }

        if (apply_filters('growfund_checkout_require_full_address', false)) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            $fields[] = 'billing_address[address]';
            $fields[] = 'billing_address[city]';
        }

        return $fields;
    }
}
