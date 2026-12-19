<?php

namespace Growfund\Views\Pages;

defined( 'ABSPATH' ) || exit;

use Growfund\Checkout\PledgeSections;
use Growfund\DTO\Campaign\CampaignDTO;
use Growfund\DTO\RewardDTO;
use Growfund\Payments\DTO\PaymentGatewayDTO;

class PledgeCheckoutPage extends CheckoutPage
{
    /** @var RewardDTO|null */
    public $reward;

    public $casts = [
        'campaign'          => CampaignDTO::class,
        'reward'            => RewardDTO::class,
        'payment_methods.*' => PaymentGatewayDTO::class,
    ];

    public function mode()
    {
        return 'pledge';
    }

    protected function sections()
    {
        return new PledgeSections($this);
    }

    public function root_attributes()
    {
        /* translators: %s: pledge total */
        return ' data-pledge="' . esc_attr__('Pledge %s', 'growfund') . '"';
    }

    protected function mode_script()
    {
        return 'pledge-checkout-page.js';
    }

    protected function required_fields()
    {
        return [
            'delivery_option',
            'shipping_address[country]',
            'shipping_address[address]',
            'shipping_address[city]',
            'shipping_address[zip_code]',
            'billing_address[country]',
            'billing_address[address]',
            'billing_address[city]',
            'billing_address[zip_code]',
            'payment_method',
        ];
    }
}
