<?php

namespace Modules\System\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $guarded = [];

    /**
     * Get a setting value, with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = self::find($key);

        return $setting?->value ?? $default;
    }

    /**
     * Set (create or update) a setting value.
     */
    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Get all settings as a key → value array.
     */
    public static function all_mapped(): array
    {
        return self::query()->pluck('value', 'key')->all();
    }
}