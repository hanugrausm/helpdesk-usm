<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSettings
{
    public static function defaults(): array
    {
        return [
            'site_name' => config('helpdesk.default_site_name'),
            'session_lifetime' => config('helpdesk.default_session_lifetime'),
            'expire_on_close' => config('helpdesk.default_expire_on_close'),
            'sla_high' => 8, 'sla_medium' => 24, 'sla_low' => 72,
            'announcement' => null,
        ];
    }

    public static function current(): array
    {
        $defaults = self::defaults();
        if (! Schema::hasTable('system_settings')) {
            return $defaults;
        }

        $row = DB::table('system_settings')->where('id', 1)->first();

        return $row ? array_replace($defaults, array_intersect_key((array) $row, $defaults)) : $defaults;
    }

    public static function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:70'],
            'session_lifetime' => ['required', 'integer', 'between:5,10080'],
            'expire_on_close' => ['required', 'boolean'],
            'sla_high' => ['required', 'integer', 'between:1,720'],
            'sla_medium' => ['required', 'integer', 'between:1,720', 'gte:sla_high'],
            'sla_low' => ['required', 'integer', 'between:1,720', 'gte:sla_medium'],
            'announcement' => ['nullable', 'string', 'max:250'],
        ];
    }
}
