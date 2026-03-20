<?php
namespace App\Services;

final class ExportService {
  public static function csv(array $header, array $rows): string {
    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, $header);
    foreach ($rows as $r) {
      fputcsv($fh, $r);
    }
    rewind($fh);
    return stream_get_contents($fh);
  }
}
