<?php

namespace Growfund\Checkout;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Supports\CheckoutPartial;
use Growfund\Supports\Payment;
use Growfund\Views\Pages\CheckoutPage;

/**
 * What every checkout shares, and the way a mode plugs into it.
 *
 * The shared page asks for its parts through hooks (heading, top card, sections, summary). A mode extends
 * this class and adds only what is its own in `hooks()`; payment, the pay button and the assurances come from
 * here for every mode. Hooks live only for the render of one page, so two modes never see each other's parts.
 *
 * @since 1.2.0
 */
abstract class CheckoutSections
{
    /** @var CheckoutPage */
    protected $page;

    /** @var array<int, array{0: string, 1: callable, 2: int, 3: string}> */
    private $registered = [];

    public function __construct(CheckoutPage $page)
    {
        $this->page = $page;
    }

    /**
     * The heading and the line under it.
     *
     * @return array{title: string, subtitle: string}
     */
    abstract protected function heading();

    /**
     * The label on the pay button before the payment method adds its suffix.
     *
     * @return string
     */
    abstract protected function submit_label();

    /**
     * The word for what the person is doing, used in "By ___, you agree to…".
     *
     * @return string
     */
    abstract protected function consent_verb();

    /**
     * What the payment panel says for an online method, before the filter.
     *
     * @param string $method_label
     *
     * @return string
     */
    abstract protected function online_payment_note($method_label);

    /**
     * Add this mode's own hooks with $this->action() and $this->filter().
     *
     * @return void
     */
    abstract protected function hooks();

    /**
     * The summary card's header: who or what the person is supporting.
     *
     * @return void
     */
    abstract public function render_summary();

    public function register()
    {
        $this->filter(HookNames::CHECKOUT_HEADING, 'filter_heading', 10, 2);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_payment', 80);
        $this->action(HookNames::CHECKOUT_SECTIONS, 'render_submit', 85);
        $this->action(HookNames::CHECKOUT_SUMMARY, 'render_summary', 10);
        $this->action(HookNames::CHECKOUT_SUMMARY, 'render_assurances', 90);

        $this->hooks();
    }

    public function unregister()
    {
        foreach ($this->registered as [$type, $callback, $priority, $hook]) {
            if ($type === 'filter') {
                remove_filter($hook, $callback, $priority);
            } else {
                remove_action($hook, $callback, $priority);
            }
        }

        $this->registered = [];
    }

    protected function action($hook, $method, $priority = 10, $args = 1)
    {
        $callback = [$this, $method];
        add_action($hook, $callback, $priority, $args);
        $this->registered[] = ['action', $callback, $priority, $hook];
    }

    protected function filter($hook, $method, $priority = 10, $args = 1)
    {
        $callback = [$this, $method];
        add_filter($hook, $callback, $priority, $args);
        $this->registered[] = ['filter', $callback, $priority, $hook];
    }

    public function filter_heading($heading)
    {
        return array_merge((array) $heading, $this->heading());
    }

    public function render_payment()
    {
        CheckoutPartial::render('parts/payment', [
            'page'    => $this->page,
            'methods' => $this->page->payment_methods ?? [],
            'section' => $this,
        ]);
    }

    public function render_submit()
    {
        CheckoutPartial::render('parts/submit', [
            'page'  => $this->page,
            'label' => apply_filters(HookNames::CHECKOUT_SUBMIT_LABEL, $this->submit_label(), $this->page), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            'verb'  => $this->consent_verb(),
            'mode'  => $this->page->mode(),
        ]);
    }

    public function render_assurances()
    {
        CheckoutPartial::render('parts/assurances');
    }

    /**
     * The text in the panel that opens under the chosen payment method.
     *
     * @param \Growfund\Payments\DTO\PaymentGatewayDTO $method
     *
     * @return string
     */
    public function payment_note($method)
    {
        $label = (string) ($method->config['label'] ?? $method->config['title'] ?? '');
        $note  = (string) ($method->config['instruction'] ?? '');

        // A manual method without instructions has no note; the online one would be wrong for it.
        if (!Payment::is_manual_payment_method($method->name)) {
            $note = $this->online_payment_note($label);
        }

        return (string) apply_filters(HookNames::CHECKOUT_PAYMENT_NOTE, $note, $method, $this->page); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    }
}
