<?php

namespace Growfund\Hooks\Actions;

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\HookNames;
use Growfund\Constants\HookTypes;
use Growfund\Hooks\BaseHook;
use Growfund\Supports\LegacyCrowdfunding;

class RedirectLegacyCrowdfunding extends BaseHook
{
    public function get_name()
    {
        return 'template_redirect';
    }

    public function get_type()
    {
        return HookTypes::ACTION;
    }

    public function get_priority()
    {
        return 5;
    }

    public function handle(...$args)
    {
        LegacyCrowdfunding::redirect();
    }
}
