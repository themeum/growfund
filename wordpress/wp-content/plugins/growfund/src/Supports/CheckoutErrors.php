<?php

namespace Growfund\Supports;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the validator's raw messages into wording a donor or backer can act on.
 *
 * @since 1.2.0
 */
class CheckoutErrors
{
    /**
     * Messages for the fields on the checkout pages, keyed by the field name the validator reports.
     *
     * @return array<string, string>
     */
    protected static function required_messages()
    {
        return [
            'amount'                                  => __('Enter an amount', 'growfund'),
            'bonus_support_amount'                    => __('Enter a valid amount', 'growfund'),
            'fund_id'                                 => __('Select a fund', 'growfund'),
            'contact_info.first_name'                 => __('Enter a first name', 'growfund'),
            'contact_info.last_name'                  => __('Enter a last name', 'growfund'),
            'contact_info.email'                      => __('Enter an email address', 'growfund'),
            'billing_address.country'                 => __('Select a country', 'growfund'),
            'billing_address.address'                 => __('Enter an address', 'growfund'),
            'billing_address.city'                    => __('Enter a city', 'growfund'),
            'billing_address.state'                   => __('Select a state', 'growfund'),
            'billing_address.zip_code'                => __('Enter a ZIP or postal code', 'growfund'),
            'shipping_address.country'                => __('Select a country to ship to', 'growfund'),
            'shipping_address.address'                => __('Enter an address', 'growfund'),
            'shipping_address.city'                   => __('Enter a city', 'growfund'),
            'shipping_address.state'                  => __('Select a state', 'growfund'),
            'shipping_address.zip_code'               => __('Enter a ZIP or postal code', 'growfund'),
            'delivery_option'                         => __('Select a delivery option', 'growfund'),
            'payment_method'                          => __('Select a payment method', 'growfund'),
            'tribute_type'                            => __('Select a dedication type', 'growfund'),
            'tribute_salutation'                      => __('Enter a title, like Mr or Mrs', 'growfund'),
            'tribute_to'                              => __('Enter the name of the person', 'growfund'),
            'tribute_notification_recipient_name'     => __('Enter a recipient name', 'growfund'),
            'tribute_notification_recipient_email'    => __('Enter a recipient email address', 'growfund'),
            'tribute_notification_recipient_phone'    => __('Enter a recipient phone number', 'growfund'),
            'tribute_notification_type'               => __('Select how to notify the recipient', 'growfund'),
        ];
    }

    /**
     * The same messages for the checkout script, keyed by input name (billing_address[country]).
     *
     * @return array<string, string>
     */
    public static function messages_for_script()
    {
        $messages = [];

        foreach (static::required_messages() as $key => $message) {
            $messages[preg_replace('/\.([^.]+)/', '[$1]', $key)] = $message;
        }

        return $messages;
    }

    /**
     * Wording for one field. Messages that are already plain pass through unchanged.
     *
     * @param string $key     The field name the validator reported.
     * @param string $message The validator's own message.
     *
     * @return string
     */
    public static function humanize($key, $message)
    {
        $message = (string) $message;

        if ($message === '') {
            return '';
        }

        $required = static::required_messages();

        if (isset($required[$key]) && preg_match('/\b(is required|is not valid|must be of type)\b/i', $message)) {
            if ($key === 'contact_info.email' && stripos($message, 'valid') !== false) {
                return __('Enter a valid email address', 'growfund');
            }

            return $required[$key];
        }

        return $message;
    }

    /**
     * The message to show under a field, or an empty string.
     *
     * @param string $key The field name the validator reports.
     *
     * @return string
     */
    public static function for_field($key)
    {
        $errors = growfund_flash_get_message('checkout_form_errors');

        if (!is_array($errors) || empty($errors[$key][0])) {
            return '';
        }

        return static::humanize($key, $errors[$key][0]);
    }
}
