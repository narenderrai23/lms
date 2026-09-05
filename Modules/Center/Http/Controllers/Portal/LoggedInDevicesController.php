<?php

namespace Modules\Center\Http\Controllers\Portal;

use App\Http\Controllers\Concerns\ManagesDeviceSessions;
use Illuminate\Routing\Controller;

/**
 * Logged In Devices for the center portal.
 */
class LoggedInDevicesController extends Controller
{
    use ManagesDeviceSessions;

    protected function deviceGuard(): string
    {
        return 'center';
    }

    protected function devicesIndexRoute(): string
    {
        return 'center.devices.index';
    }

    protected function devicesLogoutOthersRoute(): string
    {
        return 'center.devices.logout-others';
    }

    protected function devicesLogoutAllRoute(): string
    {
        return 'center.devices.logout-all';
    }

    protected function devicesView(): string
    {
        return 'shared.devices';
    }

    protected function devicesSendOtpRoute(): ?string
    {
        return 'center.devices.send-otp';
    }
}
