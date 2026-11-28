<?php

namespace Modules\Attendance\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The module has no events yet. The generator's placeholder entry named an
     * event and a listener that were never written, and `event:list` crashed
     * on the missing class.
     */
    protected $listen = [];
}
