<?php
namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UsersController;
use App\Controllers\BuildingsController;
use App\Controllers\CompaniesController;
use App\Controllers\AgenciesController;
use App\Controllers\EmployeesController;
use App\Controllers\HolidaysController;
use App\Controllers\AttendanceController;
use App\Controllers\PayrollController;
use App\Controllers\AuditLogsController;
use App\Controllers\PositionController;
use App\Controllers\CalendarController;
use App\Controllers\InboxController;
use App\Controllers\TaxesController;
use App\Controllers\RealtimeController;
use App\Services\AgencyContractNotificationService;
use App\Models\User;

final class App {
  private Router $router;

  public function __construct() {
    $this->router = new Router();
    $this->registerRoutes();
  }

  public function run(): void {
    CSRF::verify();
    User::ensurePasswordPolicyColumns();
    AttendanceController::ensureAttendanceApprovalColumns();

    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) {
      $uri = substr($uri, strlen($base));
      if ($uri === '') {
        $uri = '/';
      }
    }

    if ($uri === '/index.php') {
      $uri = '/';
    }

    if ($uri !== '/' && str_ends_with($uri, '/')) {
      $uri = rtrim($uri, '/');
    }

    $this->enforcePasswordChange($method, $uri);
    $this->runPeriodicMaintenance($method, $uri);
    $this->router->dispatch($method, $uri);
  }

  private function enforcePasswordChange(string $method, string $uri): void {
    if (!Auth::check() || !Auth::mustChangePassword()) {
      return;
    }

    $method = strtoupper($method);
    $allowed = [
      'GET' => ['/change-password', '/logout'],
      'POST' => ['/change-password', '/logout'],
    ];

    if (in_array($uri, $allowed[$method] ?? [], true)) {
      return;
    }

    Response::redirect('/change-password');
  }

  private function runPeriodicMaintenance(string $method, string $uri): void {
    if (strtoupper($method) !== 'GET' || !Auth::hasRole('admin') || Auth::mustChangePassword()) {
      return;
    }

    $livePaths = [
      '/realtime/state',
      '/realtime/stream',
      '/inbox/live',
      '/inbox/stream',
    ];

    if (in_array($uri, $livePaths, true)) {
      return;
    }

    $today = date('Y-m-d');
    if (($_SESSION['_agency_contract_notices_checked'] ?? '') === $today) {
      return;
    }

    $_SESSION['_agency_contract_notices_checked'] = $today;

    try {
      AgencyContractNotificationService::notifyAdminsForExpiringContracts();
    } catch (\Throwable $e) {
      // Notification maintenance must never block the requested page.
    }
  }

  private function registerRoutes(): void {
    $auth = new AuthController();
    $dash = new DashboardController();
    $users = new UsersController();
    $auditLogs = new AuditLogsController();
    $inbox = new InboxController();
    $buildings = new BuildingsController();
    $companies = new CompaniesController();
    $agencies = new AgenciesController();
    $employees = new EmployeesController();
    $holidays = new HolidaysController();
    $attendance = new AttendanceController();
    $payroll = new PayrollController();
    $position = new PositionController();
    $calendar = new CalendarController();
    $taxes = new TaxesController();
    $realtime = new RealtimeController();

    $this->router->get('/', fn() => $dash->home());
    $this->router->get('/login', fn() => $auth->showLogin());
    $this->router->post('/login', fn() => $auth->login());
    $this->router->get('/change-password', fn() => $auth->showChangePassword());
    $this->router->post('/change-password', fn() => $auth->changePassword());
    $this->router->get('/logout', fn() => $auth->logout());
    $this->router->post('/logout', fn() => $auth->logout());

    $this->router->get('/realtime/state', fn() => $realtime->state());
    $this->router->get('/realtime/stream', fn() => $realtime->stream());

    $this->router->get('/audit-logs', fn() => $auditLogs->index());

    $this->router->get('/users', fn() => $users->index());
    $this->router->post('/users/store', fn() => $users->store());
    $this->router->post('/users/update', fn() => $users->update());
    $this->router->post('/users/inactive', fn() => $users->delete());
    $this->router->post('/users/delete', fn() => $users->delete());

    $this->router->get('/buildings', fn() => $buildings->index());
    $this->router->get('/biometrics', fn() => $buildings->biometrics());
    $this->router->get('/biometrics/live', fn() => $buildings->biometricsLive());
    $this->router->get('/biometrics/users', fn() => $buildings->biometricsUsers());
    $this->router->post('/biometrics/realtime-heartbeat', fn() => $buildings->biometricsRealtimeHeartbeat());
    $this->router->post('/biometrics/auto-sync', fn() => $buildings->biometricsAutoSync());
    $this->router->post('/buildings/store', fn() => $buildings->store());
    $this->router->post('/buildings/update', fn() => $buildings->update());
    $this->router->post('/buildings/inactive', fn() => $buildings->delete());
    $this->router->post('/buildings/delete', fn() => $buildings->delete());
    $this->router->post('/buildings/biometrics/store', fn() => $buildings->storeBiometrics());
    $this->router->post('/buildings/biometrics/update', fn() => $buildings->updateBiometrics());
    $this->router->post('/buildings/biometrics/switch-wan', fn() => $buildings->switchBiometricsWan());
    $this->router->post('/buildings/biometrics/inactive', fn() => $buildings->deleteBiometrics());
    $this->router->post('/buildings/biometrics/delete', fn() => $buildings->deleteBiometrics());
    $this->router->post('/buildings/biometrics/sync-employees', fn() => $buildings->syncBiometricsEmployees());
    $this->router->post('/buildings/biometrics/push-enrollments', fn() => $buildings->pushBiometricsEnrollments());
    $this->router->post('/buildings/biometrics/start-enrollment', fn() => $buildings->startBiometricsEnrollment());
    $this->router->post('/buildings/biometrics/update-name', fn() => $buildings->updateBiometricsEmployeeName());
    $this->router->post('/buildings/biometrics/unlock-admin', fn() => $buildings->unlockBiometricsAdmin());
    $this->router->post('/buildings/biometrics/lock-admin', fn() => $buildings->lockBiometricsAdmin());

    $this->router->get('/companies', fn() => $companies->index());
    $this->router->post('/companies/store', fn() => $companies->store());
    $this->router->post('/companies/update', fn() => $companies->update());
    $this->router->post('/companies/inactive', fn() => $companies->delete());
    $this->router->post('/companies/delete', fn() => $companies->delete());

    $this->router->get('/agencies', fn() => $agencies->index());
    $this->router->post('/agencies/store', fn() => $agencies->store());
    $this->router->post('/agencies/update', fn() => $agencies->update());
    $this->router->post('/agencies/contracts/store', fn() => $agencies->storeContract());
    $this->router->post('/agencies/contracts/delete', fn() => $agencies->deleteContract());
    $this->router->post('/agencies/inactive', fn() => $agencies->delete());
    $this->router->post('/agencies/delete', fn() => $agencies->delete());

    $this->router->get('/employees', fn() => $employees->index());
    $this->router->get('/employees/biometrics/next-available', fn() => $employees->biometricsUidAvailability());
    $this->router->get('/employees/bulk-template', fn() => $employees->downloadBulkTemplate());
    $this->router->post('/employees/bulk-import', fn() => $employees->bulkImport());
    $this->router->post('/employees/store', fn() => $employees->store());
    $this->router->post('/employees/update', fn() => $employees->update());
    $this->router->post('/employees/update-rates', fn() => $employees->updateRates());
    $this->router->post('/employees/photos/bulk-upload', fn() => $employees->bulkPhotoUpload());
    $this->router->post('/employees/files/store', fn() => $employees->storeEmployeeFile());
    $this->router->post('/employees/deactivate', fn() => $employees->deactivate());

    $this->router->post('/employees/proposals/store', fn() => $employees->storeScheduleProposal());
    $this->router->post('/employees/proposals/submit', fn() => $employees->submitScheduleProposal());
    $this->router->post('/employees/proposals/approve', fn() => $employees->approveScheduleProposal());
    $this->router->post('/employees/proposals/final-approve', fn() => $employees->finalApproveScheduleProposal());
    $this->router->post('/employees/proposals/reject', fn() => $employees->rejectScheduleProposal());
    $this->router->post('/employees/postings/operation-approve', fn() => $employees->approvePostingByOperation());
    $this->router->post('/employees/postings/bu-head-approve', fn() => $employees->approvePostingByBuHead());
    $this->router->post('/employees/postings/security-head-approve', fn() => $employees->approvePostingBySecurityHead());
    $this->router->post('/employees/postings/reject', fn() => $employees->rejectPosting());

    $this->router->get('/manpower', fn() => $employees->index());
    $this->router->get('/manpower/bulk-template', fn() => $employees->downloadBulkTemplate());
    $this->router->post('/manpower/bulk-import', fn() => $employees->bulkImport());
    $this->router->post('/manpower/store', fn() => $employees->store());
    $this->router->post('/manpower/update', fn() => $employees->update());
    $this->router->post('/manpower/update-rates', fn() => $employees->updateRates());
    $this->router->post('/manpower/photos/bulk-upload', fn() => $employees->bulkPhotoUpload());
    $this->router->post('/manpower/files/store', fn() => $employees->storeEmployeeFile());
    $this->router->post('/manpower/deactivate', fn() => $employees->deactivate());

    $this->router->post('/manpower/proposals/store', fn() => $employees->storeScheduleProposal());
    $this->router->post('/manpower/proposals/submit', fn() => $employees->submitScheduleProposal());
    $this->router->post('/manpower/proposals/approve', fn() => $employees->approveScheduleProposal());
    $this->router->post('/manpower/proposals/final-approve', fn() => $employees->finalApproveScheduleProposal());
    $this->router->post('/manpower/proposals/reject', fn() => $employees->rejectScheduleProposal());

    $this->router->get('/calendar', fn() => $calendar->index());
    $this->router->get('/inbox', fn() => $inbox->index());
    $this->router->get('/inbox/live', fn() => $inbox->live());
    $this->router->get('/inbox/stream', fn() => $inbox->stream());
    $this->router->post('/inbox/read', fn() => $inbox->markRead());
    $this->router->post('/inbox/read-all', fn() => $inbox->markAllRead());
    $this->router->post('/inbox/archive', fn() => $inbox->archive());
    $this->router->post('/inbox/restore', fn() => $inbox->restore());
    $this->router->post('/inbox/delete', fn() => $inbox->delete());

    $this->router->get('/holidays', fn() => $holidays->index());
    $this->router->post('/holidays/store', fn() => $holidays->store());
    $this->router->post('/holidays/update', fn() => $holidays->update());
    $this->router->post('/holidays/defaults/philippines', fn() => $holidays->seedPhilippineRegularDefaults());
    $this->router->post('/holidays/inactive', fn() => $holidays->delete());
    $this->router->post('/holidays/delete', fn() => $holidays->delete());
    $this->router->post('/holidays/groups/store', fn() => $holidays->storeGroup());
    $this->router->post('/holidays/groups/update', fn() => $holidays->updateGroup());
    $this->router->post('/holidays/groups/inactive', fn() => $holidays->deleteGroup());

    $this->router->get('/attendance', fn() => $attendance->index());
    $this->router->get('/attendance/logs', fn() => $attendance->logs());
    $this->router->get('/attendance/personnel-deployment', fn() => $attendance->personnelDeployment());
    $this->router->get('/attendance/personnel-deployment/export-excel', fn() => $attendance->exportPersonnelDeploymentExcel());
    $this->router->get('/attendance/live', fn() => $attendance->live());
    $this->router->post('/attendance/realtime-heartbeat', fn() => $attendance->realtimeHeartbeat());
    $this->router->post('/attendance/auto-sync', fn() => $attendance->autoSync());
    $this->router->post('/attendance/sync', fn() => $attendance->sync());
    $this->router->post('/attendance/generate-timesheets', fn() => $attendance->generateTimesheets());
    $this->router->post('/attendance/submit', fn() => $attendance->submitAttendance());
    $this->router->post('/attendance/bu-head-approve', fn() => $attendance->approveAttendanceByBuHead());
    $this->router->post('/attendance/bu-head-reject', fn() => $attendance->rejectAttendance());
    $this->router->post('/attendance/operation-approve', fn() => $attendance->approveAttendanceByOperation());

    $this->router->get('/attendance/overtime', fn() => $attendance->overtime());
    $this->router->post('/attendance/overtime-live', fn() => $attendance->overtimeLive());
    $this->router->get('/attendance/overtime-stream', fn() => $attendance->overtimeStream());
    $this->router->post('/attendance/sync-overtime', fn() => $attendance->syncOvertime());
    $this->router->post('/attendance/submit-overtime', fn() => $attendance->submitOvertime());
    $this->router->post('/attendance/review-overtime', fn() => $attendance->reviewOvertime());

    $this->router->get('/attendance/dayoff', fn() => $attendance->dayoff());
    $this->router->post('/attendance/dayoff-live', fn() => $attendance->dayoffLive());
    $this->router->get('/attendance/dayoff-stream', fn() => $attendance->dayoffStream());
    $this->router->post('/attendance/submit-dayoff', fn() => $attendance->submitDayoff());
    $this->router->post('/attendance/review-dayoff', fn() => $attendance->reviewDayoff());

    $this->router->get('/attendance/reliever', fn() => $attendance->reliever());
    $this->router->post('/attendance/reliever-live', fn() => $attendance->relieverLive());
    $this->router->get('/attendance/reliever-stream', fn() => $attendance->relieverStream());
    $this->router->post('/attendance/submit-reliever', fn() => $attendance->submitReliever());
    $this->router->post('/attendance/review-reliever', fn() => $attendance->reviewReliever());

    $this->router->get('/timekeeping', fn() => $attendance->scheduling());
    $this->router->get('/timekeeping/stream', fn() => $attendance->schedulingStream());
    $this->router->get('/timekeeping/template', fn() => $attendance->downloadSchedulingTemplate());
    $this->router->post('/timekeeping/store', fn() => $attendance->storeScheduling());
    $this->router->post('/timekeeping/import', fn() => $attendance->importScheduling());
    $this->router->post('/timekeeping/update', fn() => $attendance->updateScheduling());
    $this->router->post('/timekeeping/update-pc-period', fn() => $attendance->updateSchedulePcPeriod());
    $this->router->post('/timekeeping/remove', fn() => $attendance->deleteScheduling());
    $this->router->post('/timekeeping/delete', fn() => $attendance->deleteScheduling());

    $this->router->get('/timekeeping/overtime', fn() => $attendance->overtime());
    $this->router->post('/timekeeping/overtime-live', fn() => $attendance->overtimeLive());
    $this->router->get('/timekeeping/overtime-stream', fn() => $attendance->overtimeStream());
    $this->router->post('/timekeeping/sync-overtime', fn() => $attendance->syncOvertime());
    $this->router->post('/timekeeping/submit-overtime', fn() => $attendance->submitOvertime());
    $this->router->post('/timekeeping/review-overtime', fn() => $attendance->reviewOvertime());

    $this->router->get('/scheduling', fn() => $attendance->scheduling());
    $this->router->get('/scheduling/stream', fn() => $attendance->schedulingStream());
    $this->router->post('/scheduling/store', fn() => $attendance->storeScheduling());
    $this->router->post('/scheduling/import', fn() => $attendance->importScheduling());
    $this->router->post('/scheduling/update', fn() => $attendance->updateScheduling());
    $this->router->post('/scheduling/remove', fn() => $attendance->deleteScheduling());
    $this->router->post('/scheduling/delete', fn() => $attendance->deleteScheduling());

    $this->router->get('/payroll', fn() => $payroll->index());
    $this->router->get('/payroll/analytics', fn() => $payroll->analytics());
    $this->router->get('/payroll/analytics/export-excel', fn() => $payroll->exportAnalyticsExcel());
    $this->router->get('/payroll/analytics/export-pdf', fn() => $payroll->exportAnalyticsPdf());
    $this->router->post('/payroll/store', fn() => $payroll->store());

    $this->router->get('/payroll/show', fn() => $payroll->show());
    $this->router->get('/payroll/voucher', fn() => $payroll->show());
    $this->router->get('/payroll/export-pdf', fn() => $payroll->exportPdf());
    $this->router->get('/payroll/export', fn() => $payroll->exportCsv());

    $this->router->post('/payroll/submit', fn() => $payroll->submit());
    $this->router->post('/payroll/operation-approve', fn() => $payroll->operationApprove());
    $this->router->post('/payroll/finance-approve', fn() => $payroll->financeApprove());
    $this->router->post('/payroll/bu-head-approve', fn() => $payroll->buHeadApprove());
    $this->router->post('/payroll/upload-invoice', fn() => $payroll->uploadInvoice());
    $this->router->post('/payroll/treasury-release', fn() => $payroll->treasuryRelease());

    $this->router->get('/position', fn() => $position->index());
    $this->router->post('/position/save', fn() => $position->save());
    $this->router->post('/position/inactive', fn() => $position->delete());
    $this->router->post('/position/delete', fn() => $position->delete());
    $this->router->post('/position/approve', fn() => $position->approve());
    $this->router->post('/position/reject', fn() => $position->reject());

    $this->router->get('/rates', fn() => $payroll->rates());
    $this->router->post('/rates/save', fn() => $payroll->saveRates());
    $this->router->post('/rates/inactive', fn() => $payroll->deleteRate());
    $this->router->post('/rates/delete', fn() => $payroll->deleteRate());
    $this->router->post('/rates/approve', fn() => $payroll->approveRate());
    $this->router->post('/rates/reject', fn() => $payroll->rejectRate());

    $this->router->get('/taxes', fn() => $taxes->index());
    $this->router->post('/taxes/save', fn() => $taxes->save());
    $this->router->post('/taxes/inactive', fn() => $taxes->delete());
    $this->router->post('/taxes/delete', fn() => $taxes->delete());
    $this->router->post('/taxes/approve', fn() => $taxes->approve());
    $this->router->post('/taxes/reject', fn() => $taxes->reject());
  }
}
