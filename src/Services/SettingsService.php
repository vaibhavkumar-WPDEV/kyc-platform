<?php
declare(strict_types=1);
namespace KYC\Services;

use KYC\Models\Database;

class SettingsService
{
    private static ?array $cache = null;
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $cache = self::loadCache();
        if (!array_key_exists($key, $cache)) return $default;
        $val = $cache[$key]['value'];
        $type = $cache[$key]['type'] ?? 'text';
        return match($type) {
            'boolean' => (bool)(int)$val,
            'number'  => is_numeric($val) ? (strpos($val,'.') !== false ? (float)$val : (int)$val) : $default,
            'json'    => $val ? json_decode($val, true) : $default,
            default   => $val,
        };
    }

    public static function set(string $key, mixed $value): void
    {
        $db = Database::getInstance();
        $strVal = is_array($value) ? json_encode($value) : (string)$value;
        $db->query("UPDATE settings SET `value` = ? WHERE `key` = ?", [$strVal, $key]);
        self::$cache = null;
    }

    public static function setMany(array $data): void
    {
        $db = Database::getInstance();
        foreach ($data as $key => $value) {
            $strVal = is_array($value) ? json_encode($value) : (string)$value;
            $db->query("UPDATE settings SET `value` = ? WHERE `key` = ?", [$strVal, $key]);
        }
        self::$cache = null;
    }

    public static function getByCategory(string $category): array
    {
        $db  = Database::getInstance();
        return $db->fetchAll("SELECT * FROM settings WHERE category = ? ORDER BY id", [$category]);
    }

    public static function getAllCategories(): array
    {
        $db = Database::getInstance();
        return $db->fetchAll("SELECT DISTINCT category FROM settings ORDER BY category");
    }

    public static function getAll(): array
    {
        return self::loadCache();
    }

    private static function loadCache(): array
    {
        if (self::$cache === null) {
            $db = Database::getInstance();
            $rows = $db->fetchAll("SELECT `key`, `value`, `type` FROM settings");
            self::$cache = [];
            foreach ($rows as $r) {
                self::$cache[$r['key']] = ['value' => $r['value'], 'type' => $r['type']];
            }
        }
        return self::$cache;
    }
}
