<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class IntegrationSetting extends Model
{
    protected $fillable = ['group', 'key', 'value'];

    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn(?string $value) => blank($value) ? null : Crypt::decryptString($value),
            set: fn(?string $value) => blank($value) ? null : Crypt::encryptString($value),
        );
    }

    public static function group(string $group): array
    {
        return static::where('group', $group)
            ->get()
            ->mapWithKeys(fn($setting) => [$setting->key => $setting->value])
            ->all();
    }

    public static function put(string $group, string $key, ?string $value): void
    {
        static::updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value]
        );
    }
}
