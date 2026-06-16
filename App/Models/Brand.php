<?php
namespace App\Models;

use App\Core\Database;

class Brand
{
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM brands WHERE is_active = 1 ORDER BY display_order ASC');
    }

    public static function map(): array
    {
        $out = [];
        foreach (self::all() as $b) $out[$b['code']] = $b;
        return $out;
    }
}
