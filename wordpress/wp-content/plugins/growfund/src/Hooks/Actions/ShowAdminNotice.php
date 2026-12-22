<?php

namespace Growfund\Hooks\Actions;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Constants\HookTypes;
use Growfund\Hooks\BaseHook;
use Growfund\Supports\Option;

class ShowAdminNotice extends BaseHook
{
    public function get_name()
    {
        return HookNames::ADMIN_NOTICES;
    }

    public function get_type()
    {
        return HookTypes::ACTION;
    }

    public function handle(...$args)
    {
        if (Option::get('permalink_structure') === '') {
            $permalink_url = esc_url(admin_url('options-permalink.php'));
            $permalink_text = __('Settings → Permalinks', 'growfund');

            $message = sprintf(
                /* translators: %s: link to the Permalink Settings page */
                __('⚠️ Your site is using Plain permalinks. Growfund plugin routes require Pretty Permalinks. Please update your permalink settings here: %s.', 'growfund'),
                '<a href="' . $permalink_url . '">' . $permalink_text . '</a>'
            );

            growfund_echo_safe_html(sprintf('<div class="notice notice-error is-dismissible"><p>%s</p></div>', $message));
        }
    }
}
