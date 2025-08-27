<?php
use Illuminate\Support\Facades\Route as RouteFacade;

if (!function_exists('current_route')) {
    /** Get current route name safely */
    function current_route() {
        return RouteFacade::currentRouteName();
    }
}

if (!function_exists('canvastack_memory')) {
    /** Optionally increase memory/time limits (no-op by default) */
    function canvastack_memory($enable = false) {
        if ($enable) {
            @ini_set('memory_limit', '512M');
            @set_time_limit(120);
        }
    }
}