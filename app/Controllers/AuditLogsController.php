<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;

final class AuditLogsController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('admin');

        // Filters
        $q = trim($_GET['q'] ?? '');
        $action = trim($_GET['action'] ?? '');
        $from = trim($_GET['from'] ?? ''); // YYYY-MM-DD
        $to = trim($_GET['to'] ?? '');     // YYYY-MM-DD

        // Pagination
        $perPage = 50;
        $page = (int)($_GET['page'] ?? 1);
        if ($page < 1) $page = 1;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'q' => $q !== '' ? $q : null,
            'action' => $action !== '' ? $action : null,
            'from' => $from !== '' ? $from : null,
            'to' => $to !== '' ? $to : null,
        ];
        $auditFilterCount =
            (($filters['q'] ?? null) !== null ? 1 : 0) +
            (($filters['action'] ?? null) !== null ? 1 : 0) +
            (($filters['from'] ?? null) !== null ? 1 : 0) +
            (($filters['to'] ?? null) !== null ? 1 : 0);

        $actionOptions = AuditLog::actionOptions();
        $total = AuditLog::count($filters);
        $logs = AuditLog::search($filters, $perPage, $offset);

        $totalPages = (int)ceil(($total > 0 ? $total : 1) / $perPage);
        if ($totalPages < 1) $totalPages = 1;
        if ($page > $totalPages) $page = $totalPages;

        $this->view('audit_logs/index', [
            'title' => 'Audit Logs',
            'headerFilter' => [
                'modal' => 'auditLogFilterModal',
                'label' => 'Filter',
                'active' => $auditFilterCount > 0,
                'count' => $auditFilterCount,
            ],
            'logs' => $logs,
            'filters' => $filters,
            'actionOptions' => $actionOptions,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
        ]);
    }
}
