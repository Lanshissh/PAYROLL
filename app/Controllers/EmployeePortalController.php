<?php
namespace App\Controllers;

final class EmployeePortalController extends BaseController {

  private function portalDisabled(): void {
    flash_set('error', 'Employee portal has been removed. Employee requests are now handled by agency users.');
    $this->redirect('/');
    exit;
  }

  public function dashboard(): void {
    $this->portalDisabled();
  }

  public function schedule(): void {
    $this->portalDisabled();
  }

  public function attendance(): void {
    $this->portalDisabled();
  }

  public function leaves(): void {
    $this->portalDisabled();
  }

  public function storeLeave(): void {
    $this->portalDisabled();
  }

  public function overtime(): void {
    $this->portalDisabled();
  }

  public function storeOvertime(): void {
    $this->portalDisabled();
  }

  public function dayoff(): void {
    $this->portalDisabled();
  }

  public function storeDayoff(): void {
    $this->portalDisabled();
  }

  public function reliever(): void {
    $this->portalDisabled();
  }

  public function storeReliever(): void {
    $this->portalDisabled();
  }

  public function payslips(): void {
    $this->portalDisabled();
  }

  public function payslip(): void {
    $this->portalDisabled();
  }
}