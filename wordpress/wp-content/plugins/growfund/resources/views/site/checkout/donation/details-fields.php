<?php
/**
 * The donor's country and postal code, and an optional full address behind a toggle.
 *
 * @var Growfund\Checkout\DonationSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\CheckoutPartial;
use Growfund\Supports\Location;

CheckoutPartial::render('parts/address', [
    'name'                 => 'billing_address',
    'id_prefix'            => 'billing',
    'values'               => $s->billing_address,
    'countries'            => Location::get_countries_for_dropdown(false),
    'autocomplete_section' => '',
    'compact'              => true,
    'street_required'      => $s->require_full_address,
]);
