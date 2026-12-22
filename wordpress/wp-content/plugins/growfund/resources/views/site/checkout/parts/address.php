<?php
/**
 * A postal address as plain fields, for billing and for shipping.
 *
 * @var string $name        Field name, "billing_address" or "shipping_address".
 * @var string $id_prefix   Prefix for the field ids and what the state list follows ("billing", "shipping").
 * @var array  $values      The saved address, if any.
 * @var array  $countries   Options for the country list.
 * @var string $autocomplete_section "billing", "shipping" or "" for the browser's autofill.
 * @var bool   $compact     Country and postal code first, the rest behind "Add your full address".
 * @var bool   $street_required In compact mode, whether the street address and city must be given.
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\CheckoutField;
use Growfund\Supports\Location;

$growfund_values  = (array) ($values ?? []);
$growfund_section = !empty($autocomplete_section) ? $autocomplete_section . ' ' : '';
$growfund_compact = !empty($compact);
$growfund_country = $growfund_values['country'] ?? '';
$growfund_error   = static function ($key) use ($name) {
    return CheckoutErrors::for_field($name . '.' . $key);
};

$growfund_country_field = static function () use ($name, $id_prefix, $countries, $growfund_values, $growfund_section, $growfund_country, $growfund_error) {
    CheckoutField::select([
        'name'         => $name . '[country]',
        'id'           => $id_prefix . '_country',
        'label'        => __('Country', 'growfund'),
        'placeholder'  => __('Choose a country', 'growfund'),
        'value'        => $growfund_country,
        'autocomplete' => $growfund_section . 'country',
        'options'      => $countries,
        'data'         => ['state-select' => $id_prefix . '_state'],
        'error'        => $growfund_error('country'),
    ]);
};

$growfund_postal_field = static function () use ($name, $id_prefix, $growfund_values, $growfund_section, $growfund_error) {
    CheckoutField::text([
        'name'         => $name . '[zip_code]',
        'id'           => $id_prefix . '_postal_code',
        'label'        => __('ZIP or postal code', 'growfund'),
        'value'        => $growfund_values['zip_code'] ?? '',
        'autocomplete' => $growfund_section . 'postal-code',
        'error'        => $growfund_error('zip_code'),
    ]);
};

$growfund_street_fields = static function () use ($name, $id_prefix, $growfund_values, $growfund_section, $growfund_country, $growfund_error) {
    CheckoutField::text([
        'name'         => $name . '[address]',
        'id'           => $id_prefix . '_address_1',
        'label'        => __('Street address', 'growfund'),
        'value'        => $growfund_values['address'] ?? '',
        'autocomplete' => $growfund_section . 'address-line1',
        'error'        => $growfund_error('address'),
    ]);
    CheckoutField::text([
        'name'         => $name . '[address_2]',
        'id'           => $id_prefix . '_address_2',
        'label'        => __('Apartment, suite, unit (optional)', 'growfund'),
        'value'        => $growfund_values['address_2'] ?? '',
        'autocomplete' => $growfund_section . 'address-line2',
    ]);
    ?>
    <div class="growfund-co-grid">
        <?php
        CheckoutField::text([
            'name'         => $name . '[city]',
            'id'           => $id_prefix . '_city',
            'label'        => __('City', 'growfund'),
            'value'        => $growfund_values['city'] ?? '',
            'autocomplete' => $growfund_section . 'address-level2',
            'error'        => $growfund_error('city'),
        ]);
        CheckoutField::select([
            'name'         => $name . '[state]',
            'id'           => $id_prefix . '_state',
            'label'        => __('State or region', 'growfund'),
            'placeholder'  => __('Choose a state', 'growfund'),
            'value'        => $growfund_values['state'] ?? '',
            'autocomplete' => $growfund_section . 'address-level1',
            'options'      => Location::get_states_for_dropdown($growfund_country ?: null, false),
            'error'        => $growfund_error('state'),
        ]);
        ?>
    </div>
    <?php
};

if ($growfund_compact) :
    $growfund_open = !empty($street_required)
        || !empty($growfund_values['address'])
        || $growfund_error('address') || $growfund_error('city') || $growfund_error('state');
    ?>
    <div class="growfund-co-grid">
        <?php $growfund_country_field(); ?>
        <?php $growfund_postal_field(); ?>
    </div>
    <details class="growfund-co-more" <?php echo $growfund_open ? 'open' : ''; ?>>
        <summary><?php echo !empty($street_required) ? esc_html__('Street address', 'growfund') : esc_html__('Add your full address (optional)', 'growfund'); ?></summary>
        <div class="growfund-co-more-body">
            <?php $growfund_street_fields(); ?>
        </div>
    </details>
<?php else : ?>
    <?php $growfund_country_field(); ?>
    <?php $growfund_street_fields(); ?>
    <?php $growfund_postal_field(); ?>
<?php endif; ?>
