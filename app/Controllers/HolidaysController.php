<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Holiday;
use App\Services\HolidayPayrollSyncService;

final class HolidaysController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin');
    $holidayGroups = Holiday::groups();
    $selectedHolidayGroupId = (int)($_GET['holiday_group_id'] ?? 0);
    if ($selectedHolidayGroupId <= 0 || !Holiday::findGroup($selectedHolidayGroupId)) {
      $selectedHolidayGroupId = Holiday::defaultGroupId();
    }

    $seedSummary = Holiday::seedPhilippineRegularDefaults((int)date('Y'), $selectedHolidayGroupId);
    if ((int)($seedSummary['created'] ?? 0) > 0 || (int)($seedSummary['reactivated'] ?? 0) > 0) {
      HolidayPayrollSyncService::syncHolidayGroup(
        $selectedHolidayGroupId,
        (string)((int)$seedSummary['year']) . '-01-01',
        (string)((int)$seedSummary['year']) . '-12-31',
        Auth::id() !== null ? (int)Auth::id() : null,
        'Regular holidays seeded'
      );
    }

    $this->view('holidays/index', [
      'title' => 'Holidays',
      'holidays' => Holiday::all($selectedHolidayGroupId),
      'holidayGroups' => $holidayGroups,
      'selectedHolidayGroupId' => $selectedHolidayGroupId,
    ]);
  }

  // MODAL-BASED UX: no separate create page anymore
  public function create(): void {
    Auth::requireRole('admin');
    $this->redirect('/holidays');
  }

  public function store(): void {
    Auth::requireRole('admin');

    $holiday_date = $_POST['holiday_date'] ?? ($_POST['date'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'regular';
    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);

    if ($holiday_date === '' || $name === '') {
      flash_set('error', 'Date and Name are required.');
      $this->redirect($this->holidayRedirectUrl($holidayGroupId));
      return;
    }

    $id = Holiday::create([
      'holiday_group_id' => $holidayGroupId,
      'holiday_code' => Holiday::nextHolidayCode(),
      'holiday_date' => $holiday_date,
      'name' => $name,
      'type' => $type,
    ]);

    $holiday = Holiday::find($id);
    $sync = $holiday
      ? HolidayPayrollSyncService::syncHolidayDate(
        (int)($holiday['holiday_group_id'] ?? $holidayGroupId),
        (string)($holiday['holiday_date'] ?? $holiday_date),
        Auth::id() !== null ? (int)Auth::id() : null,
        'Holiday added'
      )
      : [];

    flash_set('success','Holiday added.' . HolidayPayrollSyncService::flashMessage($sync));
    $this->redirect($this->holidayRedirectUrl($holidayGroupId));
  }

  // MODAL-BASED UX: no separate edit page anymore
  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/holidays');
  }

  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);
    if ($id <= 0) {
      flash_set('error','Invalid holiday.');
      $this->redirect($this->holidayRedirectUrl($holidayGroupId));
      return;
    }

    $holiday_date = $_POST['holiday_date'] ?? ($_POST['date'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'regular';

    if ($holiday_date === '' || $name === '') {
      flash_set('error', 'Date and Name are required.');
      $this->redirect($this->holidayRedirectUrl($holidayGroupId));
      return;
    }

    $holiday = Holiday::find($id);
    if (!$holiday) {
      flash_set('error','Holiday not found.');
      $this->redirect($this->holidayRedirectUrl($holidayGroupId));
      return;
    }

    $holidayCode = (string)($holiday['holiday_code'] ?? '');
    if ($holidayCode === '') {
      $holidayCode = Holiday::nextHolidayCode();
    }

    $oldHolidayGroupId = (int)($holiday['holiday_group_id'] ?? 0);
    $oldHolidayDate = (string)($holiday['holiday_date'] ?? '');

    Holiday::update($id,[
      'holiday_group_id' => $holidayGroupId,
      'holiday_code' => $holidayCode,
      'holiday_date' => $holiday_date,
      'name' => $name,
      'type' => $type,
    ]);

    $updatedHoliday = Holiday::find($id);
    $sync = HolidayPayrollSyncService::syncHolidayDatePairs([
      [
        'holiday_group_id' => $oldHolidayGroupId,
        'holiday_date' => $oldHolidayDate,
      ],
      [
        'holiday_group_id' => (int)($updatedHoliday['holiday_group_id'] ?? $holidayGroupId),
        'holiday_date' => (string)($updatedHoliday['holiday_date'] ?? $holiday_date),
      ],
    ], Auth::id() !== null ? (int)Auth::id() : null, 'Holiday updated');

    flash_set('success','Updated.' . HolidayPayrollSyncService::flashMessage($sync));
    $this->redirect($this->holidayRedirectUrl($holidayGroupId));
  }

  public function seedPhilippineRegularDefaults(): void {
    Auth::requireRole('admin');

    $year = (int)($_POST['year'] ?? date('Y'));
    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $summary = Holiday::seedPhilippineRegularDefaults($year, $holidayGroupId);
    $syncGroupId = $holidayGroupId > 0 && Holiday::findGroup($holidayGroupId)
      ? $holidayGroupId
      : Holiday::defaultGroupId();
    $sync = ((int)($summary['created'] ?? 0) > 0 || (int)($summary['reactivated'] ?? 0) > 0)
      ? HolidayPayrollSyncService::syncHolidayGroup(
        $syncGroupId,
        sprintf('%04d-01-01', (int)$summary['year']),
        sprintf('%04d-12-31', (int)$summary['year']),
        Auth::id() !== null ? (int)Auth::id() : null,
        'Regular holidays seeded'
      )
      : [];
    flash_set(
      'success',
      'Philippine regular holidays for ' . (string)$summary['year'] . ' checked. Added ' .
      (string)$summary['created'] . ', reactivated ' . (string)$summary['reactivated'] .
      ', skipped ' . (string)$summary['skipped'] .
      '. Add Maundy Thursday, Good Friday, Eidul Fitr, and Eidul Adha manually once their dates are confirmed.' .
      HolidayPayrollSyncService::flashMessage($sync)
    );

    $this->redirect($this->holidayRedirectUrl($holidayGroupId));
  }

  public function delete(): void {
    Auth::requireRole('admin');

    $id=(int)($_POST['id']??0);
    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);
    $holiday = $id ? Holiday::find($id) : null;
    if($id) Holiday::deactivate($id);

    $sync = $holiday
      ? HolidayPayrollSyncService::syncHolidayDate(
        (int)($holiday['holiday_group_id'] ?? $holidayGroupId),
        (string)($holiday['holiday_date'] ?? ''),
        Auth::id() !== null ? (int)Auth::id() : null,
        'Holiday removed'
      )
      : [];

    flash_set('success','Holiday marked inactive.' . HolidayPayrollSyncService::flashMessage($sync));
    $this->redirect($this->holidayRedirectUrl($holidayGroupId));
  }

  public function storeGroup(): void {
    Auth::requireRole('admin');

    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') {
      flash_set('error', 'Holiday set name is required.');
      $this->redirect('/holidays');
      return;
    }

    $id = Holiday::createGroup($name);
    Holiday::seedPhilippineRegularDefaults((int)date('Y'), $id);
    flash_set('success', 'Holiday set added.');
    $this->redirect('/holidays?holiday_group_id=' . $id);
  }

  public function updateGroup(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    if ($id <= 0 || $name === '') {
      flash_set('error', 'Invalid holiday set.');
      $this->redirect('/holidays');
      return;
    }

    Holiday::updateGroup($id, $name);
    flash_set('success', 'Holiday set updated.');
    $this->redirect('/holidays?holiday_group_id=' . $id);
  }

  public function deleteGroup(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $buildingIds = $id > 0 ? HolidayPayrollSyncService::buildingIdsForHolidayGroup($id) : [];
    if ($id > 0) {
      Holiday::deactivateGroup($id);
    }

    $sync = $buildingIds !== []
      ? HolidayPayrollSyncService::syncBuildings(
        $buildingIds,
        null,
        null,
        Auth::id() !== null ? (int)Auth::id() : null,
        'Holiday set deactivated'
      )
      : [];

    flash_set('success', 'Holiday set marked inactive.' . HolidayPayrollSyncService::flashMessage($sync));
    $this->redirect('/holidays');
  }

  private function holidayRedirectUrl(int $holidayGroupId): string {
    if ($holidayGroupId > 0 && Holiday::findGroup($holidayGroupId)) {
      return '/holidays?holiday_group_id=' . $holidayGroupId;
    }

    return '/holidays';
  }
}
