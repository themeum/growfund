<?php

namespace Growfund\Hooks\Actions;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Constants\HookTypes;
use Growfund\Hooks\BaseHook;
use Growfund\Supports\LegacyCrowdfunding;

class LegacyCrowdfundingShortcodes extends BaseHook
{
    public function get_name()
    {
        return HookNames::INIT;
    }

    public function get_type()
    {
        return HookTypes::ACTION;
    }

    public function get_priority()
    {
        return 20;
    }

    public function handle(...$args)
    {
        LegacyCrowdfunding::register_fallback_shortcodes();
    }
}
