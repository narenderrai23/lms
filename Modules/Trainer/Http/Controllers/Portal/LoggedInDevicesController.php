<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Concerns\ManagesDeviceSessions;
use Illuminate\Routing\Controller;

/**
 * Logged In Devices for the trainer portal.
 */
class LoggedInDevicesController extends Controller
{
    use ManagesDeviceSessions;

    protected function deviceGuard(): string
    {
        return 'trainer';
    }

    protected function devicesIndexRoute(): string
    {
        return 'trainer.devices.index';
    }

    protected function devicesLogoutOthersRoute(): string
    {
        return 'trainer.devices.logout-others';
    }

    protected function devicesLogoutAllRoute(): string
    {
        return 'trainer.devices.logout-all';
    }

    protected function devicesView(): string
    {
        return 'shared.devices';
    }

    protected function devicesSendOtpRoute(): ?string
    {
        return 'trainer.devices.send-otp';
    }
}
