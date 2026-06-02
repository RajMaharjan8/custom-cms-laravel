<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Resolve a site setting's typed value by key, with an optional default.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::value($key, $default);
    }
}
