<?php

namespace Growfund\Supports;

defined( 'ABSPATH' ) || exit;

/**
 * Renders one of the checkout's partial templates from resources/views/site/checkout.
 *
 * A theme can replace any of them by adding the same file under growfund/checkout in the active theme.
 *
 * @since 1.2.0
 */
class CheckoutPartial
{
    /**
     * @param string $name Path below the checkout folder, without .php (for example "parts/payment").
     * @param array  $vars Variables made available to the partial.
     */
    public static function render($name, array $vars = [])
    {
        $name = ltrim(str_replace('..', '', (string) $name), '/');

        $theme_file = get_stylesheet_directory() . '/growfund/checkout/' . $name . '.php';
        $file       = file_exists($theme_file) ? $theme_file : GROWFUND_RESOURCE_PATH . 'views/site/checkout/' . $name . '.php';

        if (!file_exists($file)) {
            return;
        }

        (static function ($growfund_partial_file, $growfund_partial_vars) {
            extract($growfund_partial_vars, EXTR_SKIP); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
            include $growfund_partial_file;
        })($file, $vars);
    }
}
