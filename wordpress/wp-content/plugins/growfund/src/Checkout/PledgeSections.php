<?php

namespace Growfund\Checkout;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\AppreciationType;
use Growfund\Constants\HookNames;
use Growfund\Constants\Reward\RewardType;
use Growfund\Sanitizer;
use Growfund\Supports\CheckoutPartial;
use Growfund\Supports\Currency;
use Growfund\Supports\Location;
use Growfund\Supports\PriceCalculator;
use Growfund\Views\Pages\PledgeCheckoutPage;

/**
 * The pledge checkout's own parts: the reward, delivery and shipping, billing, and the notes about rewards.
 *
 * @since 1.2.0
 */
class PledgeSections extends CheckoutSections
{
    /** @var PledgeCheckoutPage */
    protected $page;

    public $campaign;
    public $reward;
    public $has_reward;
    public $has_physical_goods;
    public $shipping_address;
    public $billing_address;
    public $billing_same;
    public $input_amount;
    public $shipping_amount = 0;
    public $pledge_amount = 0;
    public $total = 0;
    public $countries = [];

    public function __construct(PledgeCheckoutPage $page)
    {
        parent::__construct($page);

        $this->campaign           = $page->campaign;
        $this->reward             = $page->reward;
        $this->has_reward         = $this->campaign->appreciation_type === AppreciationType::GOODIES && !empty($this->reward);
        $this->has_physical_goods = $this->has_reward && $this->reward->reward_type !== RewardType::DIGITAL_GOODS;

        $user                   = growfund_user();
        $this->shipping_address = $user->get_meta('shipping_address') ?: [];
        $this->billing_address  = $user->get_meta('billing_address') ?: [];

        // Most people bill to the address they ship to, so start there unless they have chosen otherwise.
        $saved              = $user->get_meta('is_billing_address_same');
        $this->billing_same = ($saved === null || $saved === '') ? true : (bool) $saved;

        $this->input_amount = growfund_input_get('amount', 0, Sanitizer::FLOAT);
        $this->countries    = Location::get_countries_for_dropdown(false);

        if ($this->has_physical_goods) {
            $this->shipping_amount = PriceCalculator::calculate_shipping_cost($this->shipping_address, $this->reward);
        }

        $this->pledge_amount = $this->has_reward ? $this->reward->amount : $this->input_amount;
        $this->total         = PriceCalculator::calculate_pledge_total_amount($this->pledge_amount, 0, $this->shipping_amount);
    }

    protected function heading()
    {
        return [
            'title'    => __('Complete your pledge', 'growfund'),
            'subtitle' => $this->has_reward
                ? __('Your reward is set. Add your details and pay.', 'growfund')
                : __('Your pledge is set. Add your details and pay.', 'growfund'),
        ];
    }

    protected function submit_label()
    {
        /* translators: %s: pledge total */
        return sprintf(__('Pledge %s', 'growfund'), Currency::format($this->total));
    }

    protected function consent_verb()
    {
        return __('pledging', 'growfund');
    }

    protected function online_payment_note($method_label)
    {
        /* translators: %s: payment method name */
        return sprintf(__('After you press the button below, you finish your pledge securely with %s.', 'growfund'), $method_label);
    }

    protected function hooks()
    {
        $this->action(HookNames::CHECKOUT_FORM_FIELDS, 'render_hidden_fields', 10);
        $this->action(HookNames::CHECKOUT_TOP, 'render_reward', 10);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_shipping', 20);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_billing', 30);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_notes', 90);
    }

    public function render_hidden_fields()
    {
        CheckoutPartial::render('pledge/hidden-fields', ['s' => $this, 'page' => $this->page]);
    }

    public function render_reward()
    {
        CheckoutPartial::render('pledge/reward', ['s' => $this, 'page' => $this->page]);
    }

    public function render_shipping()
    {
        if ($this->has_physical_goods) {
            CheckoutPartial::render('pledge/shipping', ['s' => $this, 'page' => $this->page]);
        }
    }

    public function render_billing()
    {
        CheckoutPartial::render('pledge/billing', ['s' => $this, 'page' => $this->page]);
    }

    public function render_notes()
    {
        CheckoutPartial::render('pledge/notes', ['s' => $this, 'page' => $this->page]);
    }

    public function render_summary()
    {
        CheckoutPartial::render('pledge/summary', ['s' => $this, 'page' => $this->page]);
    }
}
