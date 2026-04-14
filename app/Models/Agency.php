<?php
namespace App\Models;

final class Agency extends BaseModel {
  public static function all(): array {
    return self::pdo()->query("SELECT a.*, b.name AS building_name FROM agencies a LEFT JOIN buildings b ON b.id=a.building_id ORDER BY a.id DESC")->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT * FROM agencies WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    $st = self::pdo()->prepare("INSERT INTO agencies (agency_code, building_id, name, contact_person, contact_number, agency_rate, created_at) VALUES (?,?,?,?,?,?,NOW())");
    $st->execute([
      $data['agency_code'],
      $data['building_id'],
      $data['name'],
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate']
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    $st = self::pdo()->prepare("UPDATE agencies SET agency_code=?, building_id=?, name=?, contact_person=?, contact_number=?, agency_rate=? WHERE id=?");
    $st->execute([
      $data['agency_code'],
      $data['building_id'],
      $data['name'],
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate'],
      $id
    ]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM agencies WHERE id=?");
    $st->execute([$id]);
  }

  public static function nextAgencyCode(): string {
    $rows = self::pdo()->query("
      SELECT agency_code
      FROM agencies
      WHERE agency_code LIKE 'AGY-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['agency_code'] ?? '');
      if (preg_match('/^AGY-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('AGY-%03d', $nextNumber);
  }
}
