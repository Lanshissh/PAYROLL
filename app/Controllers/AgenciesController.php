<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\Building;
use App\Models\Employee;
use App\Models\EmployeeBiometric;
use App\Models\TaxSetting;
use App\Services\AgencyContractNotificationService;

final class AgenciesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin');

    $agencySearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($agencySearch) > 120) {
      $agencySearch = substr($agencySearch, 0, 120);
    }

    $selectedBuildingId = (int)($_GET['building_id'] ?? 0);
    $hasAgencyFilter = $agencySearch !== '' || $selectedBuildingId > 0;
    $agencyFilterCount = ($agencySearch !== '' ? 1 : 0) + ($selectedBuildingId > 0 ? 1 : 0);

    $agencies = Agency::all();
    $buildings = Building::all();
    $taxSettings = TaxSetting::all();

    $visibleAgencies = $this->filterAgencies($agencies, $agencySearch, $selectedBuildingId);

    $this->view('agencies/index', [
      'title' => 'Agencies',
      'headerFilter' => [
        'modal' => 'agencyFilterModal',
        'label' => 'Filter',
        'active' => $hasAgencyFilter,
        'count' => $agencyFilterCount,
      ],
      'agencies' => $visibleAgencies,
      'contractFilesByAgency' => $this->agencyContractFilesByAgencyIds(array_map(
        static fn(array $agency): int => (int)($agency['id'] ?? 0),
        $visibleAgencies
      )),
      'buildings' => $buildings, // REQUIRED for modal dropdown
      'taxSettings' => $taxSettings,
      'agencySearch' => $agencySearch,
      'selectedBuildingId' => $selectedBuildingId,
      'hasAgencyFilter' => $hasAgencyFilter,
    ]);
  }

  // MODAL-BASED UX: we no longer need separate pages
  public function create(): void {
    Auth::requireRole('admin');
    $this->redirect('/agencies');
  }

  public function store(): void {
    Auth::requireRole('admin');

    $buildingIds = $this->normalizeBuildingIds($_POST['building_ids'] ?? []);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');
    $taxSettingId = (int)($_POST['tax_setting_id'] ?? 0);
    $taxIncludeSubtotal = !empty($_POST['tax_include_subtotal']);
    $contractEndDate = $this->normalizeContractEndDate($_POST['contract_end_date'] ?? null);

    if (empty($buildingIds)) {
      flash_set('error', 'At least one building is required.');
      $this->redirect('/agencies');
    }

    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/agencies');
    }

    if (!in_array($category, ['housekeeping', 'security'], true)) {
      flash_set('error', 'Category must be Housekeeping or Security.');
      $this->redirect('/agencies');
    }

    if ($agency_rate === '' || !is_numeric($agency_rate)) {
      flash_set('error', 'Agency rate is required.');
      $this->redirect('/agencies');
    }

    if (!$this->taxSettingExists($taxSettingId)) {
      flash_set('error', 'Please select a valid tax.');
      $this->redirect('/agencies');
    }

    if ($contractEndDate === false) {
      flash_set('error', 'Contract end date must be a valid date.');
      $this->redirect('/agencies');
    }

    $uploadError = null;
    $contractUpload = $this->validatedAgencyContractUpload($_FILES['contract_file'] ?? null, $uploadError);
    if ($uploadError !== null) {
      flash_set('error', $uploadError);
      $this->redirect('/agencies');
    }

    $agencyId = Agency::create([
      'agency_code'     => Agency::nextAgencyCode(),
      'building_ids'    => $buildingIds,
      'name'            => $name,
      'category'        => $category,
      'contact_person'  => trim($_POST['contact_person'] ?? ''),
      'contact_number'  => trim($_POST['contact_number'] ?? ''),
      'agency_rate'     => (float)$agency_rate,
      'tax_setting_id'  => $taxSettingId,
      'tax_include_subtotal' => $taxIncludeSubtotal,
      'contract_end_date' => $contractEndDate,
      'contract_path' => null,
      'contract_original_name' => null,
    ]);

    if ($contractUpload !== null) {
      try {
        $stored = $this->storeAgencyContractUpload($agencyId, $contractUpload);
        Agency::updateContract($agencyId, $stored['path'], $stored['original_name'], $contractEndDate);
        $this->createAgencyContractFileRecords($agencyId, $stored, $contractEndDate);
      } catch (\Throwable $e) {
        flash_set('error', 'Agency was added, but the contract file could not be saved.');
        $this->redirect('/agencies');
      }
    }

    flash_set('success', 'Agency added.');
    $this->notifyAgencyContractIfNeeded($agencyId);
    $this->redirect('/agencies');
  }

  // MODAL-BASED UX: we no longer need separate pages
  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/agencies');
  }

  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid agency.');
      $this->redirect('/agencies');
    }

    $buildingIds = $this->normalizeBuildingIds($_POST['building_ids'] ?? []);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');
    $taxSettingId = (int)($_POST['tax_setting_id'] ?? 0);
    $taxIncludeSubtotal = !empty($_POST['tax_include_subtotal']);
    $contractEndDate = $this->normalizeContractEndDate($_POST['contract_end_date'] ?? null);

    if (empty($buildingIds)) {
      flash_set('error', 'At least one building is required.');
      $this->redirect('/agencies');
    }

    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/agencies');
    }

    if (!in_array($category, ['housekeeping', 'security'], true)) {
      flash_set('error', 'Category must be Housekeeping or Security.');
      $this->redirect('/agencies');
    }

    if ($agency_rate === '' || !is_numeric($agency_rate)) {
      flash_set('error', 'Agency rate is required.');
      $this->redirect('/agencies');
    }

    if (!$this->taxSettingExists($taxSettingId)) {
      flash_set('error', 'Please select a valid tax.');
      $this->redirect('/agencies');
    }

    if ($contractEndDate === false) {
      flash_set('error', 'Contract end date must be a valid date.');
      $this->redirect('/agencies');
    }

    $agency = Agency::find($id);
    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect('/agencies');
    }

    $agencyCode = (string)($agency['agency_code'] ?? '');
    if ($agencyCode === '') {
      $agencyCode = Agency::nextAgencyCode();
    }

    $contractPath = (string)($agency['contract_path'] ?? '');
    $contractOriginalName = (string)($agency['contract_original_name'] ?? '');
    $uploadError = null;
    $contractUpload = $this->validatedAgencyContractUpload($_FILES['contract_file'] ?? null, $uploadError);
    if ($uploadError !== null) {
      flash_set('error', $uploadError);
      $this->redirect('/agencies');
    }

    if ($contractUpload !== null) {
      try {
        $stored = $this->storeAgencyContractUpload($id, $contractUpload);
        $contractPath = $stored['path'];
        $contractOriginalName = $stored['original_name'];
        $this->createAgencyContractFileRecords($id, $stored, $contractEndDate);
      } catch (\Throwable $e) {
        flash_set('error', 'Contract file could not be saved.');
        $this->redirect('/agencies');
      }
    }

    Agency::update($id, [
      'agency_code'     => $agencyCode,
      'building_ids'    => $buildingIds,
      'name'            => $name,
      'category'        => $category,
      'contact_person'  => trim($_POST['contact_person'] ?? ''),
      'contact_number'  => trim($_POST['contact_number'] ?? ''),
      'agency_rate'     => (float)$agency_rate,
      'tax_setting_id'  => $taxSettingId,
      'tax_include_subtotal' => $taxIncludeSubtotal,
      'contract_end_date' => $contractEndDate,
      'contract_path' => $contractPath !== '' ? $contractPath : null,
      'contract_original_name' => $contractOriginalName !== '' ? $contractOriginalName : null,
    ]);
    $this->syncAgencyEmployeeBiometrics($id);

    flash_set('success', 'Updated.');
    $this->notifyAgencyContractIfNeeded($id);
    $this->redirect('/agencies');
  }

  public function storeContract(): void {
    Auth::requireRole('admin');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    if ($agencyId <= 0) {
      flash_set('error', 'Invalid agency.');
      $this->redirect('/agencies');
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect('/agencies');
    }

    $contractEndDate = $this->normalizeContractEndDate($_POST['contract_end_date'] ?? null);
    if ($contractEndDate === false) {
      flash_set('error', 'Contract end date must be a valid date.');
      $this->redirect('/agencies');
    }

    $uploadError = null;
    $contractUpload = $this->validatedAgencyContractUpload($_FILES['contract_file'] ?? null, $uploadError);
    if ($uploadError !== null) {
      flash_set('error', $uploadError);
      $this->redirect('/agencies');
    }

    if ($contractUpload === null) {
      flash_set('error', 'Please choose a contract file to upload.');
      $this->redirect('/agencies');
    }

    try {
      $stored = $this->storeAgencyContractUpload($agencyId, $contractUpload);
      Agency::updateContract($agencyId, $stored['path'], $stored['original_name'], $contractEndDate);
      $this->createAgencyContractFileRecords($agencyId, $stored, $contractEndDate);
    } catch (\Throwable $e) {
      flash_set('error', 'Contract file could not be saved.');
      $this->redirect('/agencies');
    }

    flash_set('success', 'Contract updated. Previous contracts were kept in history.');
    $this->notifyAgencyContractIfNeeded($agencyId);
    $this->redirect('/agencies');
  }

  public function deleteContract(): void {
    Auth::requireRole('admin');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $contractFileId = (int)($_POST['contract_file_id'] ?? 0);
    $contractPath = trim((string)($_POST['contract_path'] ?? ''));

    if ($agencyId <= 0 || ($contractFileId <= 0 && $contractPath === '')) {
      flash_set('error', 'Invalid contract file.');
      $this->redirect('/agencies');
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect('/agencies');
    }

    $this->ensureAgencyContractFilesTable();

    if ($contractFileId > 0) {
      $st = DB::pdo()->prepare("
        SELECT file_path
        FROM agency_contract_files
        WHERE id = ? AND agency_id = ?
        LIMIT 1
      ");
      $st->execute([$contractFileId, $agencyId]);
      $storedPath = trim((string)($st->fetchColumn() ?: ''));
      if ($storedPath !== '') {
        $contractPath = $storedPath;
      }
    }

    if ($contractPath === '') {
      flash_set('error', 'Contract file could not be found.');
      $this->redirect('/agencies');
    }

    if ($contractFileId > 0) {
      $delete = DB::pdo()->prepare("DELETE FROM agency_contract_files WHERE id = ? AND agency_id = ?");
      $delete->execute([$contractFileId, $agencyId]);
    } else {
      $delete = DB::pdo()->prepare("DELETE FROM agency_contract_files WHERE agency_id = ? AND file_path = ?");
      $delete->execute([$agencyId, $contractPath]);
    }

    $this->deleteAgencyContractFile($contractPath);
    $this->refreshCurrentAgencyContractAfterDelete($agencyId, $agency, $contractPath);

    flash_set('success', 'Contract file removed.');
    $this->redirect('/agencies');
  }

  public function delete(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      Agency::deactivate($id);
    }

    flash_set('success', 'Agency marked inactive.');
    $this->redirect('/agencies');
  }

  private function filterAgencies(array $agencies, string $search, int $buildingId): array {
    $search = trim($search);

    return array_values(array_filter($agencies, static function (array $agency) use ($search, $buildingId): bool {
      if ($buildingId > 0 && !Agency::usesBuilding($agency, $buildingId)) {
        return false;
      }

      if ($search === '') {
        return true;
      }

      $haystack = [
        (string)($agency['agency_code'] ?? ''),
        (string)($agency['name'] ?? ''),
        (string)($agency['building_name'] ?? ''),
        (string)($agency['contact_person'] ?? ''),
        (string)($agency['contact_number'] ?? ''),
        (string)($agency['contract_original_name'] ?? ''),
        (string)($agency['contract_end_date'] ?? ''),
      ];

      foreach ($haystack as $value) {
        if (stripos($value, $search) !== false) {
          return true;
        }
      }

      return false;
    }));
  }

  private function notifyAgencyContractIfNeeded(int $agencyId): void {
    try {
      AgencyContractNotificationService::notifyAdminsForAgencyIfNeeded($agencyId);
    } catch (\Throwable $e) {
      // Contract notifications should not block agency maintenance.
    }
  }

  private function normalizeBuildingIds($buildingIds): array {
    if (!is_array($buildingIds)) {
      return [];
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static function ($id): bool {
      return $id > 0;
    })));
    sort($buildingIds);

    return $buildingIds;
  }

  private function taxSettingExists(int $taxSettingId): bool {
    if ($taxSettingId <= 0) {
      return false;
    }

    $tax = TaxSetting::find($taxSettingId);
    return !empty($tax['id']);
  }

  private function normalizeContractEndDate($value) {
    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return false;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $value));
    return checkdate($month, $day, $year) ? $value : false;
  }

  private function validatedAgencyContractUpload($file, ?string &$error = null): ?array {
    $error = null;

    $files = $this->normalizeContractUploadFiles($file);
    if (empty($files)) {
      return null;
    }

    if (count($files) > 2) {
      $error = 'Upload only one document file, or up to 2 contract images.';
      return null;
    }

    $imageFiles = [];
    $documentFiles = [];

    foreach ($files as $item) {
      $uploadError = (int)($item['error'] ?? UPLOAD_ERR_NO_FILE);
      if ($uploadError !== UPLOAD_ERR_OK) {
        $error = match ($uploadError) {
          UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The contract exceeds the server upload limit. Upload a file no larger than 15 MB.',
          UPLOAD_ERR_PARTIAL => 'The contract was only partially uploaded. Please try again.',
          UPLOAD_ERR_NO_TMP_DIR => 'Contract upload is unavailable because the server temporary directory is missing.',
          UPLOAD_ERR_CANT_WRITE => 'Contract upload failed because the server could not write the temporary file.',
          UPLOAD_ERR_EXTENSION => 'Contract upload was stopped by a server extension.',
          default => 'Contract upload failed. Please try again.',
        };
        return null;
      }

      $tmpName = trim((string)($item['tmp_name'] ?? ''));
      $originalName = trim((string)($item['name'] ?? 'agency_contract'));
      $size = (int)($item['size'] ?? 0);

      if ($tmpName === '' || (!is_uploaded_file($tmpName) && !is_file($tmpName))) {
        $error = 'Contract upload failed because the temporary file is missing.';
        return null;
      }

      if ($size <= 0) {
        $error = 'Contract upload is empty.';
        return null;
      }

      if ($size > (15 * 1024 * 1024)) {
        $error = 'Each contract upload must be 15 MB or smaller.';
        return null;
      }

      $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
      $mime = $this->detectUploadMime($tmpName);
      $safeName = $this->safeOriginalContractName($originalName);

      if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        if ($mime !== '' && !in_array(strtolower($mime), ['image/jpeg', 'image/pjpeg', 'image/png'], true)) {
          $error = 'Contract images must be JPG or PNG files.';
          return null;
        }

        $imageFiles[] = [
          'tmp_name' => $tmpName,
          'extension' => $ext === 'png' ? 'png' : 'jpg',
          'original_name' => $safeName,
        ];
        continue;
      }

      if (in_array($ext, ['pdf', 'doc', 'docx'], true)) {
        $allowedDocumentMimes = [
          'application/pdf',
          'application/msword',
          'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
          'application/octet-stream',
        ];

        if ($mime !== '' && !in_array(strtolower($mime), $allowedDocumentMimes, true)) {
          $error = 'The uploaded contract document is not a supported file type.';
          return null;
        }

        $documentFiles[] = [
          'tmp_name' => $tmpName,
          'extension' => $ext,
          'original_name' => $safeName,
        ];
        continue;
      }

      $error = 'Supported contract formats are PDF, DOC, DOCX, JPG, and PNG.';
      return null;
    }

    if (!empty($documentFiles) && count($files) > 1) {
      $error = 'Upload only one PDF, DOC, or DOCX contract file. Multiple uploads are allowed only for up to 2 images.';
      return null;
    }

    if (!empty($documentFiles) && !empty($imageFiles)) {
      $error = 'Upload either one document file or up to 2 images, not both.';
      return null;
    }

    if (!empty($imageFiles) && !extension_loaded('gd')) {
      $error = 'Image compression is not available on this server.';
      return null;
    }

    return [
      'mode' => !empty($imageFiles) ? 'images' : 'document',
      'files' => !empty($imageFiles) ? $imageFiles : $documentFiles,
    ];
  }

  private function storeAgencyContractUpload(int $agencyId, array $upload, ?string $existingContractPath = null): array {
    $agencyId = (int)$agencyId;
    if ($agencyId <= 0) {
      throw new \RuntimeException('Contract cannot be saved without a valid agency ID.');
    }

    $mode = (string)($upload['mode'] ?? '');
    $files = is_array($upload['files'] ?? null) ? $upload['files'] : [];
    if ($mode === '' || empty($files)) {
      throw new \RuntimeException('Contract upload data is incomplete.');
    }

    $dir = $this->agencyContractUploadDir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      throw new \RuntimeException('Contract directory could not be created.');
    }

    $storedFiles = [];
    try {
      if ($mode === 'images') {
        foreach ($files as $index => $file) {
          $storedFiles[] = $this->storeCompressedContractImage($agencyId, $file, $index + 1, $dir);
        }
      } else {
        $storedFiles[] = $this->storeContractDocument($agencyId, $files[0], $dir);
      }
    } catch (\Throwable $e) {
      foreach ($storedFiles as $storedFile) {
        $this->deleteAgencyContractFile($storedFile['path'] ?? '');
      }
      throw $e;
    }

    if ($storedFiles === []) {
      throw new \RuntimeException('Contract upload data is incomplete.');
    }

    if ($existingContractPath !== null && trim($existingContractPath) !== '') {
      $this->deleteAgencyContractFile($existingContractPath);
    }

    return [
      'path' => $this->storedContractValue($storedFiles, 'path'),
      'original_name' => $this->storedContractValue($storedFiles, 'original_name'),
    ];
  }

  private function normalizeContractUploadFiles($file): array {
    if (!is_array($file)) {
      return [];
    }

    $names = $file['name'] ?? null;
    if (is_array($names)) {
      $items = [];
      foreach ($names as $index => $name) {
        $error = (int)($file['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
          continue;
        }

        $items[] = [
          'name' => $name,
          'tmp_name' => $file['tmp_name'][$index] ?? '',
          'size' => $file['size'][$index] ?? 0,
          'error' => $error,
        ];
      }

      return $items;
    }

    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
      return [];
    }

    return [[
      'name' => $file['name'] ?? '',
      'tmp_name' => $file['tmp_name'] ?? '',
      'size' => $file['size'] ?? 0,
      'error' => $error,
    ]];
  }

  private function detectUploadMime(string $tmpName): string {
    if (!function_exists('finfo_open')) {
      return '';
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
      return '';
    }

    $mime = (string)finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    return strtolower($mime);
  }

  private function storeContractDocument(int $agencyId, array $file, string $dir): array {
    $tmpName = trim((string)($file['tmp_name'] ?? ''));
    $extension = trim((string)($file['extension'] ?? ''));
    if ($tmpName === '' || $extension === '') {
      throw new \RuntimeException('Contract upload data is incomplete.');
    }

    $filename = 'agency_' . $agencyId . '_contract_' . str_replace('.', '', uniqid('', true)) . '.' . $extension;
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    $moved = is_uploaded_file($tmpName)
      ? @move_uploaded_file($tmpName, $destination)
      : @rename($tmpName, $destination);

    if (!$moved) {
      throw new \RuntimeException('Contract could not be moved to storage.');
    }

    @chmod($destination, 0666);

    return [
      'path' => '/assets/uploads/agencies/' . $filename,
      'original_name' => (string)($file['original_name'] ?? $filename),
    ];
  }

  private function storeCompressedContractImage(int $agencyId, array $file, int $index, string $dir): array {
    $tmpName = trim((string)($file['tmp_name'] ?? ''));
    $extension = trim((string)($file['extension'] ?? ''));
    if ($tmpName === '' || !is_file($tmpName)) {
      throw new \RuntimeException('Contract image upload data is incomplete.');
    }

    $source = $extension === 'png'
      ? @imagecreatefrompng($tmpName)
      : @imagecreatefromjpeg($tmpName);

    if (!$source) {
      throw new \RuntimeException('Contract image could not be processed.');
    }

    $sourceWidth = imagesx($source);
    $sourceHeight = imagesy($source);
    $maxDimension = 1800;
    $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
    $targetWidth = max(1, (int)round($sourceWidth * $scale));
    $targetHeight = max(1, (int)round($sourceHeight * $scale));

    $target = imagecreatetruecolor($targetWidth, $targetHeight);
    if (!$target) {
      imagedestroy($source);
      throw new \RuntimeException('Contract image could not be compressed.');
    }

    $white = imagecolorallocate($target, 255, 255, 255);
    imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $white);
    imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
    imageinterlace($target, true);

    $filename = 'agency_' . $agencyId . '_contract_' . str_replace('.', '', uniqid('', true)) . '_' . $index . '.jpg';
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    $saved = @imagejpeg($target, $destination, 76);

    imagedestroy($source);
    imagedestroy($target);

    if (!$saved) {
      throw new \RuntimeException('Contract image could not be saved.');
    }

    @chmod($destination, 0666);

    return [
      'path' => '/assets/uploads/agencies/' . $filename,
      'original_name' => (string)($file['original_name'] ?? $filename),
    ];
  }

  private function storedContractValue(array $storedFiles, string $key): string {
    $values = array_values(array_filter(array_map(
      static fn(array $file): string => trim((string)($file[$key] ?? '')),
      $storedFiles
    ), static fn(string $value): bool => $value !== ''));

    if (count($values) <= 1) {
      return $values[0] ?? '';
    }

    return json_encode($values, JSON_UNESCAPED_SLASHES) ?: '';
  }

  private function agencyContractUploadDir(): string {
    return dirname(__DIR__, 2)
      . DIRECTORY_SEPARATOR . 'public'
      . DIRECTORY_SEPARATOR . 'assets'
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'agencies';
  }

  private function deleteAgencyContractFile($contractPath): void {
    foreach ($this->agencyContractPaths($contractPath) as $contractItemPath) {
      $path = $this->agencyContractFilePath($contractItemPath);
      if ($path !== null && is_file($path)) {
        @unlink($path);
      }
    }
  }

  private function agencyContractPaths($contractPath): array {
    $contractPath = trim((string)$contractPath);
    if ($contractPath === '') {
      return [];
    }

    $decoded = json_decode($contractPath, true);
    if (is_array($decoded)) {
      return array_values(array_filter(array_map(
        static fn($value): string => trim((string)$value),
        $decoded
      ), static fn(string $value): bool => $value !== ''));
    }

    return [$contractPath];
  }

  private function agencyContractFilePath($contractPath): ?string {
    $contractPath = trim((string)$contractPath);
    if ($contractPath === '') {
      return null;
    }

    $normalized = str_replace('\\', '/', $contractPath);
    $prefix = '/assets/uploads/agencies/';
    if (!str_starts_with($normalized, $prefix)) {
      return null;
    }

    $fileName = basename($normalized);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
      return null;
    }

    return $this->agencyContractUploadDir() . DIRECTORY_SEPARATOR . $fileName;
  }

  private function safeOriginalContractName(string $name): string {
    $name = basename(str_replace('\\', '/', trim($name)));
    $name = preg_replace('/[^\w.\- ()]/', '_', $name);
    $name = is_string($name) ? trim($name, " .\t\n\r\0\x0B") : '';
    if (strlen($name) > 90) {
      $extension = pathinfo($name, PATHINFO_EXTENSION);
      $stem = pathinfo($name, PATHINFO_FILENAME);
      $stem = substr($stem, 0, max(1, 86 - strlen($extension)));
      $name = $extension !== '' ? $stem . '.' . $extension : substr($name, 0, 90);
    }

    return $name !== '' ? $name : 'agency_contract';
  }

  private function ensureAgencyContractFilesTable(): void {
    DB::pdo()->exec("
      CREATE TABLE IF NOT EXISTS agency_contract_files (
        id INT NOT NULL AUTO_INCREMENT,
        agency_id INT NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) DEFAULT NULL,
        file_type VARCHAR(50) DEFAULT NULL,
        contract_end_date DATE DEFAULT NULL,
        uploaded_by INT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_agency_contract_files_agency (agency_id),
        KEY idx_agency_contract_files_uploaded_by (uploaded_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
  }

  private function agencyContractFilesByAgencyIds(array $agencyIds): array {
    $agencyIds = array_values(array_unique(array_filter(array_map('intval', $agencyIds), static fn(int $id): bool => $id > 0)));
    if (empty($agencyIds)) {
      return [];
    }

    $this->ensureAgencyContractFilesTable();

    $placeholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT id, agency_id, file_path, original_name, file_type, contract_end_date, uploaded_by, created_at
      FROM agency_contract_files
      WHERE agency_id IN ({$placeholders})
      ORDER BY created_at DESC, id DESC
    ");
    $st->execute($agencyIds);

    $grouped = [];
    foreach ($st->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        continue;
      }
      if (!isset($grouped[$agencyId])) {
        $grouped[$agencyId] = [];
      }
      $grouped[$agencyId][] = $row;
    }

    return $grouped;
  }

  private function createAgencyContractFileRecords(int $agencyId, array $stored, ?string $contractEndDate): void {
    $this->ensureAgencyContractFilesTable();

    $paths = $this->agencyContractPaths($stored['path'] ?? '');
    $names = $this->agencyContractPaths($stored['original_name'] ?? '');
    if (empty($paths)) {
      return;
    }

    $st = DB::pdo()->prepare("
      INSERT INTO agency_contract_files (agency_id, file_path, original_name, file_type, contract_end_date, uploaded_by, created_at)
      VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");

    foreach ($paths as $index => $path) {
      $name = trim((string)($names[$index] ?? ''));
      $fileName = $name !== '' ? $name : basename(str_replace('\\', '/', $path));
      $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));

      $st->execute([
        $agencyId,
        $path,
        $fileName,
        $extension !== '' ? $extension : null,
        $contractEndDate,
        Auth::id() ? (int)Auth::id() : null,
      ]);
    }
  }

  private function refreshCurrentAgencyContractAfterDelete(int $agencyId, array $agency, string $deletedPath): void {
    $currentPaths = $this->agencyContractPaths($agency['contract_path'] ?? '');
    if (empty($currentPaths) || !in_array($deletedPath, $currentPaths, true)) {
      return;
    }

    $currentNames = $this->agencyContractPaths($agency['contract_original_name'] ?? '');
    $remainingPaths = [];
    $remainingNames = [];

    foreach ($currentPaths as $index => $path) {
      if ($path === $deletedPath) {
        continue;
      }

      $remainingPaths[] = $path;
      $remainingNames[] = trim((string)($currentNames[$index] ?? ''));
    }

    if (!empty($remainingPaths)) {
      Agency::updateContract(
        $agencyId,
        $this->contractValueFromStrings($remainingPaths),
        $this->contractValueFromStrings($remainingNames),
        $agency['contract_end_date'] ?? null
      );
      return;
    }

    $replacement = $this->latestAgencyContractFile($agencyId);
    if ($replacement !== null) {
      Agency::updateContract(
        $agencyId,
        (string)($replacement['file_path'] ?? ''),
        (string)($replacement['original_name'] ?? ''),
        !empty($replacement['contract_end_date']) ? (string)$replacement['contract_end_date'] : null
      );
      return;
    }

    Agency::updateContract($agencyId, null, null, null);
  }

  private function latestAgencyContractFile(int $agencyId): ?array {
    $this->ensureAgencyContractFilesTable();

    $st = DB::pdo()->prepare("
      SELECT file_path, original_name, contract_end_date
      FROM agency_contract_files
      WHERE agency_id = ?
      ORDER BY created_at DESC, id DESC
      LIMIT 1
    ");
    $st->execute([$agencyId]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  private function contractValueFromStrings(array $values): ?string {
    $values = array_values(array_filter(array_map(
      static fn($value): string => trim((string)$value),
      $values
    ), static fn(string $value): bool => $value !== ''));

    if (empty($values)) {
      return null;
    }

    if (count($values) === 1) {
      return $values[0];
    }

    return json_encode($values, JSON_UNESCAPED_SLASHES) ?: null;
  }

  private function syncAgencyEmployeeBiometrics(int $agencyId): void {
    foreach (Employee::active($agencyId) as $employee) {
      $employeeId = (int)($employee['id'] ?? 0);
      if ($employeeId <= 0) {
        continue;
      }

      EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);
    }
  }
}
