<?php

namespace Growfund\Checkout;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Core\AppSettings;
use Growfund\Supports\Arr;
use Growfund\Supports\CheckoutPartial;
use Growfund\Supports\Currency;
use Growfund\Views\Pages\DonationCheckoutPage;

/**
 * The donation checkout's own parts: the gift, the donor's details, a dedication.
 *
 * Everything the partials read is a public property here, worked out once when the page is built.
 *
 * @since 1.2.0
 */
class DonationSections extends CheckoutSections
{
    /** @var DonationCheckoutPage */
    protected $page;

    public $campaign;
    public $account;
    public $billing_address;
    public $custom_allowed;
    public $chosen_amount = 0;
    public $chosen_fund = 0;
    public $chosen_tribute = false;
    public $default_amount = 0;
    public $require_full_address = false;
    public $has_fund_choice = false;
    public $has_tribute = false;
    public $amount_error = '';

    public function __construct(DonationCheckoutPage $page)
    {
        parent::__construct($page);

        $this->campaign        = $page->campaign;
        $this->account         = wp_get_current_user();
        $this->billing_address = growfund_user()->get_meta('billing_address') ?: [];

        // A campaign with no suggested amounts still needs somewhere to type one.
        $this->custom_allowed = $this->campaign->allow_custom_donation || empty($this->campaign->suggested_options);

        // Choices already made on the campaign page. They only preset the form; the server checks what is sent.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        foreach (['other_amount', 'amount'] as $key) {
            if (!$this->chosen_amount && isset($_GET[$key]) && is_numeric($_GET[$key])) {
                $this->chosen_amount = max(0, (float) sanitize_text_field(wp_unslash($_GET[$key])));
            }
        }

        $this->chosen_fund    = isset($_GET['fund_id']) ? absint($_GET['fund_id']) : 0;
        $this->chosen_tribute = !empty($_GET['tribute']);
        // phpcs:enable

        $is_suggested = Arr::make($this->campaign->suggested_options ?? [])->some(function ($option) {
            return (float) $option['amount'] === $this->chosen_amount;
        });

        if ($this->chosen_amount && !$is_suggested && !$this->custom_allowed) {
            $this->chosen_amount = 0;
        }

        $this->default_amount = $this->chosen_amount;

        foreach ($this->campaign->suggested_options ?? [] as $option) {
            $is_default = $this->chosen_amount
                ? (float) $option['amount'] === $this->chosen_amount
                : (bool) ($option['is_default'] ?? false);

            if ($is_default) {
                $this->default_amount = $option['amount'] ?? 0;
            }
        }

        $this->require_full_address = (bool) apply_filters('growfund_checkout_require_full_address', false); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $this->amount_error         = \Growfund\Supports\CheckoutErrors::for_field('amount');
        $this->has_fund_choice      = $this->campaign->fund_selection_type === \Growfund\Constants\Campaign\FundSelectionType::DONOR_DECIDE
            && growfund_settings(AppSettings::CAMPAIGNS)->allow_fund();
        $this->has_tribute          = growfund_settings(AppSettings::CAMPAIGNS)->allow_tribute() && $this->campaign->has_tribute;
    }

    protected function heading()
    {
        return [
            'title'    => __('Complete your donation', 'growfund'),
            'subtitle' => __('Your amount is set. Add your details and pay.', 'growfund'),
        ];
    }

    protected function submit_label()
    {
        return $this->default_amount
            /* translators: %s: donation amount */
            ? sprintf(__('Donate %s', 'growfund'), $this->short_money($this->default_amount))
            : __('Donate now', 'growfund');
    }

    protected function consent_verb()
    {
        return __('donating', 'growfund');
    }

    protected function online_payment_note($method_label)
    {
        /* translators: %s: payment method name */
        return sprintf(__('After you press the button below, you finish your donation securely with %s.', 'growfund'), $method_label);
    }

    protected function hooks()
    {
        $this->action(HookNames::CHECKOUT_TOP, 'render_gift', 10);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_details', 20);
        $this->action(HookNames::CHECKOUT_DETAILS_FIELDS, 'render_details_fields', 10);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_dedication', 30);
    }

    public function short_money($amount)
    {
        return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount));
    }

    public function render_gift()
    {
        CheckoutPartial::render('donation/gift', ['s' => $this, 'page' => $this->page]);
    }

    public function render_details()
    {
        CheckoutPartial::render('donation/details', ['s' => $this, 'page' => $this->page]);
    }

    public function render_details_fields()
    {
        CheckoutPartial::render('donation/details-fields', ['s' => $this, 'page' => $this->page]);
    }

    public function render_dedication()
    {
        if ($this->has_tribute) {
            CheckoutPartial::render('donation/dedication', ['s' => $this, 'page' => $this->page]);
        }
    }

    public function render_summary()
    {
        CheckoutPartial::render('donation/summary', ['s' => $this, 'page' => $this->page]);
    }
}
