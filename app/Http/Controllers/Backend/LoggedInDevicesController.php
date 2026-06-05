<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Concerns\ManagesDeviceSessions;
use App\Http\Controllers\Controller;

/**
 * Logged In Devices for the admin (web guard) backend.
 */
class LoggedInDevicesController extends Controller
{
    use ManagesDeviceSessions;

    protected function deviceGuard(): string
    {
        return 'web';
    }

    protected function devicesIndexRoute(): string
    {
        return 'backend.devices.index';
    }

    protected function devicesLogoutOthersRoute(): string
    {
        return 'backend.devices.logout-others';
    }

    protected function devicesLogoutAllRoute(): string
    {
        return 'backend.devices.logout-all';
    }

    protected function devicesView(): string
    {
        return 'shared.devices';
    }
}
