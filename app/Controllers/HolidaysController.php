<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Holiday;

final class HolidaysController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin');
    $this->view('holidays/index', [
      'title' => 'Holidays',
      'holidays' => Holiday::all(),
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

    if ($holiday_date === '' || $name === '') {
      flash_set('error', 'Date and Name are required.');
      $this->redirect('/holidays');
    }

    Holiday::create([
      'holiday_code' => Holiday::nextHolidayCode(),
      'holiday_date' => $holiday_date,
      'name' => $name,
      'type' => $type,
    ]);

    flash_set('success','Holiday added.');
    $this->redirect('/holidays');
  }

  // MODAL-BASED UX: no separate edit page anymore
  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/holidays');
  }

  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error','Invalid holiday.');
      $this->redirect('/holidays');
    }

    $holiday_date = $_POST['holiday_date'] ?? ($_POST['date'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'regular';

    if ($holiday_date === '' || $name === '') {
      flash_set('error', 'Date and Name are required.');
      $this->redirect('/holidays');
    }

    $holiday = Holiday::find($id);
    if (!$holiday) {
      flash_set('error','Holiday not found.');
      $this->redirect('/holidays');
    }

    $holidayCode = (string)($holiday['holiday_code'] ?? '');
    if ($holidayCode === '') {
      $holidayCode = Holiday::nextHolidayCode();
    }

    Holiday::update($id,[
      'holiday_code' => $holidayCode,
      'holiday_date' => $holiday_date,
      'name' => $name,
      'type' => $type,
    ]);

    flash_set('success','Updated.');
    $this->redirect('/holidays');
  }

  public function seedPhilippineRegularDefaults(): void {
    Auth::requireRole('admin');

    $year = (int)($_POST['year'] ?? date('Y'));
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $summary = Holiday::seedPhilippineRegularDefaults($year);
    flash_set(
      'success',
      'Philippine regular holidays for ' . (string)$summary['year'] . ' checked. Added ' .
      (string)$summary['created'] . ', reactivated ' . (string)$summary['reactivated'] .
      ', skipped ' . (string)$summary['skipped'] .
      '. Add Eidul Fitr and Eidul Adha manually once their dates are proclaimed.'
    );

    $this->redirect('/holidays');
  }

  public function delete(): void {
    Auth::requireRole('admin');

    $id=(int)($_POST['id']??0);
    if($id) Holiday::deactivate($id);

    flash_set('success','Holiday marked inactive.');
    $this->redirect('/holidays');
  }
}
