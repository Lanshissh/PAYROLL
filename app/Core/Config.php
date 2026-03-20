<?php
namespace App\Core;

final class Config {
  private static array $items = [];

  public static function load(string $configDir): void {
    foreach (glob($configDir . '/*.php') as $file) {
      $key = basename($file, '.php');
      self::$items[$key] = require $file;
    }
  }

  public static function get(string $path, $default=null) {
    $parts = explode('.', $path);
    $value = self::$items;
    foreach ($parts as $p) {
      if (!is_array($value) || !array_key_exists($p, $value)) return $default;
      $value = $value[$p];
    }
    return $value;
  }
}
