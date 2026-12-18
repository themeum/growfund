<?php

namespace Growfund\Hooks\Filters\Woocommerce;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Constants\HookTypes;
use Growfund\Hooks\BaseHook;
use Growfund\Supports\Woocommerce;

/**
 * WooCommerce treats a product with an empty price ('') as not purchasable,
 * so add_to_cart() fails with "Sorry, this product cannot be purchased."
 * The Growfund internal product's price is only a placeholder: the real
 * amount is set in BeforeCalculateTotal, so it must stay purchasable
 * whatever price is stored.
 */
class MakeGrowfundProductPurchasable extends BaseHook
{
    public function get_name()
    {
        return HookNames::WC_IS_PURCHASABLE;
    }

    public function get_type()
    {
        return HookTypes::FILTER;
    }

    public function get_args_count()
    {
        return 2;
    }

    public function handle(...$args)
    {
        list($purchasable, $product) = $args;

        if (
            Woocommerce::is_growfund_product($product)
            && $product->exists()
            && $product->get_status() === 'publish'
        ) {
            return true;
        }

        return $purchasable;
    }
}
