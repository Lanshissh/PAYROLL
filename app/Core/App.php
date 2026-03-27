<?php
namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UsersController;
use App\Controllers\BuildingsController;
use App\Controllers\AgenciesController;
use App\Controllers\EmployeesController;
use App\Controllers\HolidaysController;
use App\Controllers\LeavesController;
use App\Controllers\AttendanceController;
use App\Controllers\PayrollController;
use App\Controllers\AuditLogsController;
use App\Controllers\EmployeePortalController;

final class App {
  private Router $router;

  public function __construct() {
    $this->router = new Router();
    $this->registerRoutes();
  }

  public function run(): void {
    CSRF::verify();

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

    $this->router->dispatch($method, $uri);
  }

  private function registerRoutes(): void {
    $auth = new AuthController();
    $dash = new DashboardController();
    $employeePortal = new EmployeePortalController();
    $users = new UsersController();
    $auditLogs = new AuditLogsController();
    $buildings = new BuildingsController();
    $agencies = new AgenciesController();
    $employees = new EmployeesController();
    $holidays = new HolidaysController();
    $leaves = new LeavesController();
    $attendance = new AttendanceController();
    $payroll = new PayrollController();

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */
    $this->router->get('/', fn() => $dash->home());
    $this->router->get('/login', fn() => $auth->showLogin());
    $this->router->post('/login', fn() => $auth->login());
    $this->router->post('/logout', fn() => $auth->logout());

    /*
    |--------------------------------------------------------------------------
    | Employee Portal
    |--------------------------------------------------------------------------
    */
    $this->router->get('/employee', fn() => $employeePortal->dashboard());
    $this->router->get('/employee/schedule', fn() => $employeePortal->schedule());
    $this->router->get('/employee/attendance', fn() => $employeePortal->attendance());

    $this->router->get('/employee/leaves', fn() => $employeePortal->leaves());
    $this->router->post('/employee/leaves/store', fn() => $employeePortal->storeLeave());

    $this->router->get('/employee/overtime', fn() => $employeePortal->overtime());
    $this->router->post('/employee/overtime/store', fn() => $employeePortal->storeOvertime());

    $this->router->get('/employee/dayoff', fn() => $employeePortal->dayoff());
    $this->router->post('/employee/dayoff/store', fn() => $employeePortal->storeDayoff());

    $this->router->get('/employee/reliever', fn() => $employeePortal->reliever());
    $this->router->post('/employee/reliever/store', fn() => $employeePortal->storeReliever());

    $this->router->get('/employee/payslips', fn() => $employeePortal->payslips());
    $this->router->get('/employee/payslip', fn() => $employeePortal->payslip());

    /*
    |--------------------------------------------------------------------------
    | Audit Logs
    |--------------------------------------------------------------------------
    */
    $this->router->get('/audit-logs', fn() => $auditLogs->index());

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */
    $this->router->get('/users', fn() => $users->index());
    $this->router->post('/users/store', fn() => $users->store());
    $this->router->post('/users/update', fn() => $users->update());
    $this->router->post('/users/delete', fn() => $users->delete());

    /*
    |--------------------------------------------------------------------------
    | Buildings
    |--------------------------------------------------------------------------
    */
    $this->router->get('/buildings', fn() => $buildings->index());
    $this->router->post('/buildings/store', fn() => $buildings->store());
    $this->router->post('/buildings/update', fn() => $buildings->update());
    $this->router->post('/buildings/delete', fn() => $buildings->delete());

    /*
    |--------------------------------------------------------------------------
    | Agencies
    |--------------------------------------------------------------------------
    */
    $this->router->get('/agencies', fn() => $agencies->index());
    $this->router->post('/agencies/store', fn() => $agencies->store());
    $this->router->post('/agencies/update', fn() => $agencies->update());
    $this->router->post('/agencies/delete', fn() => $agencies->delete());

    /*
    |--------------------------------------------------------------------------
    | Employees
    |--------------------------------------------------------------------------
    */
    $this->router->get('/employees', fn() => $employees->index());
    $this->router->post('/employees/store', fn() => $employees->store());
    $this->router->post('/employees/update', fn() => $employees->update());
    $this->router->post('/employees/deactivate', fn() => $employees->deactivate());

    /*
    |--------------------------------------------------------------------------
    | Holidays
    |--------------------------------------------------------------------------
    */
    $this->router->get('/holidays', fn() => $holidays->index());
    $this->router->post('/holidays/store', fn() => $holidays->store());

    /*
    |--------------------------------------------------------------------------
    | Leaves
    |--------------------------------------------------------------------------
    */
    $this->router->get('/leaves', fn() => $leaves->index());
    $this->router->post('/leaves/store', fn() => $leaves->store());

    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    */
    $this->router->get('/attendance', fn() => $attendance->index());
    $this->router->post('/attendance/sync', fn() => $attendance->sync());
    $this->router->post('/attendance/generate-timesheets', fn() => $attendance->generateTimesheets());

    $this->router->get('/attendance/exceptions', fn() => $attendance->exceptions());

    $this->router->get('/attendance/overtime', fn() => $attendance->overtime());
    $this->router->post('/attendance/sync-overtime', fn() => $attendance->syncOvertime());
    $this->router->post('/attendance/review-overtime', fn() => $attendance->reviewOvertime());

    $this->router->get('/attendance/corrections', fn() => $attendance->corrections());
    $this->router->post('/attendance/request-correction', fn() => $attendance->requestCorrection());
    $this->router->post('/attendance/review-correction', fn() => $attendance->reviewCorrection());

    $this->router->get('/attendance/dayoff', fn() => $attendance->dayoff());
    $this->router->post('/attendance/review-dayoff', fn() => $attendance->reviewDayoff());

    $this->router->get('/attendance/reliever', fn() => $attendance->reliever());
    $this->router->post('/attendance/review-reliever', fn() => $attendance->reviewReliever());

    /*
    |--------------------------------------------------------------------------
    | Payroll Workflow
    |--------------------------------------------------------------------------
    | draft -> agency_submitted -> finance_approved
    | -> bu_head_approved -> treasury_released
    |--------------------------------------------------------------------------
    */
    $this->router->get('/payroll', fn() => $payroll->index());
    $this->router->post('/payroll/store', fn() => $payroll->store());
    $this->router->get('/payroll/show', fn() => $payroll->show());
    $this->router->get('/payroll/payslip', fn() => $payroll->payslip());
    $this->router->get('/payroll/export', fn() => $payroll->exportCsv());

    $this->router->post('/payroll/submit', fn() => $payroll->submit());
    $this->router->post('/payroll/finance-approve', fn() => $payroll->financeApprove());
    $this->router->post('/payroll/bu-head-approve', fn() => $payroll->buHeadApprove());
    $this->router->post('/payroll/treasury-release', fn() => $payroll->treasuryRelease());
  }
}