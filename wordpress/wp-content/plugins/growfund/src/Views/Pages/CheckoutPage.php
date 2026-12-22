<?php

namespace Growfund\Views\Pages;

defined( 'ABSPATH' ) || exit;

use Growfund\Checkout\CheckoutSections;
use Growfund\DTO\Campaign\CampaignDTO;
use Growfund\Payments\DTO\PaymentGatewayDTO;
use Growfund\Supports\CheckoutErrors;
use Growfund\Supports\Location;
use Growfund\View;

/**
 * The one checkout page. Donation and pledge extend it; the template and the shared parts (payment, the
 * pay button, the summary) are common, and each mode adds only its own sections through hooks.
 *
 * @since 1.2.0
 */
abstract class CheckoutPage extends View
{
    protected $template = 'checkout-page';

    /** @var CampaignDTO */
    public $campaign;

    /** @var \Growfund\Payments\DTO\PaymentGatewayDTO[] */
    public $payment_methods;

    public $casts = [
        'campaign'          => CampaignDTO::class,
        'payment_methods.*' => PaymentGatewayDTO::class,
    ];

    /**
     * The mode this page is for: "donation" or "pledge".
     *
     * @return string
     */
    abstract public function mode();

    /**
     * The object that plugs this mode's sections into the shared page.
     *
     * @return CheckoutSections
     */
    abstract protected function sections();

    /**
     * Inputs the checkout script must see filled in.
     *
     * @return string[]
     */
    abstract protected function required_fields();

    /**
     * The script that belongs to this mode, if any (a path below resources/assets/site/scripts/pages).
     *
     * @return string
     */
    abstract protected function mode_script();

    /**
     * Attributes for the page's root element, as an HTML string. Modes use it to pass data to their script.
     *
     * @return string
     */
    public function root_attributes()
    {
        return '';
    }

    protected function get_template_dir()
    {
        return 'site/pages';
    }

    /**
     * Builds the page with this mode's sections hooked in, then takes them out again.
     *
     * @return string
     */
    public function get_html()
    {
        // Values are turned into their display form (money, dates) the first time they are read, so do that
        // before the sections work anything out from them.
        $this->get_values();

        $sections = $this->sections();
        $sections->register();

        $html = parent::get_html();

        $sections->unregister();

        return $html;
    }

    protected function enqueue_scripts()
    {
        wp_enqueue_script(
            'growfund-checkout-form-script',
            GROWFUND_DIR_URL . 'resources/assets/site/scripts/pages/checkout-form.js',
            ['growfund-core'],
            GROWFUND_VERSION,
            true
        );

        wp_localize_script('growfund-checkout-form-script', 'growfundCheckout', [
            'messages' => CheckoutErrors::messages_for_script(),
            'strings'  => [
                'terms'    => __('Agree to the privacy policy to continue', 'growfund'),
                'email'    => __('Enter a valid email address', 'growfund'),
                'amount'   => __('Enter an amount', 'growfund'),
                'required' => __('This field is required', 'growfund'),
            ],
            'fields'   => $this->required_fields(),
        ]);

        wp_localize_script('growfund-core', 'growfundCountries', (array) Location::get_countries());

        wp_enqueue_script(
            'growfund-' . $this->mode() . '-checkout-page-script',
            GROWFUND_DIR_URL . 'resources/assets/site/scripts/pages/' . $this->mode_script(),
            ['growfund-core', 'growfund-checkout-form-script'],
            GROWFUND_VERSION,
            true
        );
    }

    protected function enqueue_styles()
    {
        wp_enqueue_style(
            'growfund-checkout-styles',
            GROWFUND_DIR_URL . 'resources/assets/site/styles/pages/checkout-page.css',
            ['growfund-main-styles'],
            GROWFUND_VERSION
        );
    }
}
