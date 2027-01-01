<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Small key-value store for things the site learns at run time (Trakt tokens, last sync times).
 * Values are stored encrypted with the app key.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);

        return $row && $row->value !== null ? json_decode(Crypt::decryptString($row->value), true) : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => Crypt::encryptString(json_encode($value))]);
    }

    public static function forget(string $key): void
    {
        static::whereKey($key)->delete();
    }
}
