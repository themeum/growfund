<?php

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\LegacyFunctions;

if (!function_exists('wpcf_function')) {
    function wpcf_function() // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP Crowdfunding's own name, on purpose.
    {
        static $functions = null;

        if (null === $functions) {
            $functions = new LegacyFunctions();
        }

        return $functions;
    }
}
