<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();
$currentRole = strtolower(trim((string)($u['role'] ?? '')));
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employeeId = $employeeId ?? null;
$selectedScheduleBuildingId = (int)($selectedScheduleBuildingId ?? 0);
$selectedEmployeeName = $selectedEmployeeName ?? 'All employees';
$from = trim((string)($from ?? ''));
$to = trim((string)($to ?? ''));
$hasScheduleDateRange = (bool)($hasScheduleDateRange ?? ($from !== '' && $to !== ''));
$employees = $employees ?? [];
$schedulePositionProfiles = is_array($schedulePositionProfiles ?? null) ? $schedulePositionProfiles : [];
$schedules = $schedules ?? [];
$viewerSchedules = $viewerSchedules ?? [];
$viewerWorkflowStages = $viewerWorkflowStages ?? [];
$viewerWorkflowLabels = $viewerWorkflowLabels ?? [];
$pendingScheduleApprovals = $pendingScheduleApprovals ?? [];
/** @var array<int, array<string, mixed>> $scheduleApprovalPeriods */
$scheduleApprovalPeriods = $scheduleApprovalPeriods ?? [];
$scheduleApprovalPeriods = is_array($scheduleApprovalPeriods) ? $scheduleApprovalPeriods : [];
$scheduleApprovalScopeKey = static function (int $agencyId, int $buildingId, string $from, string $to): string {
  return $agencyId . '|' . $buildingId . '|' . $from . '|' . $to;
};
$scheduleApprovalStageByScope = [];
foreach ($scheduleApprovalPeriods as $approvalPeriod) {
  $approvalAgencyId = (int)($approvalPeriod['agency_id'] ?? 0);
  $approvalBuildingId = (int)($approvalPeriod['building_id'] ?? 0);
  $approvalFrom = trim((string)($approvalPeriod['period_start'] ?? ''));
  $approvalTo = trim((string)($approvalPeriod['period_end'] ?? ''));
  $approvalStage = strtolower(trim((string)($approvalPeriod['workflow_stage'] ?? 'draft')));
  if ($approvalAgencyId <= 0 || $approvalFrom === '' || $approvalTo === '') {
    continue;
  }

  $scheduleApprovalStageByScope[$scheduleApprovalScopeKey($approvalAgencyId, $approvalBuildingId, $approvalFrom, $approvalTo)] = $approvalStage;
}

$autoSelectedPendingApproval = (bool)($autoSelectedPendingApproval ?? false);
$autoSelectedSchedulePeriod = (bool)($autoSelectedSchedulePeriod ?? false);
$autoSelectedSchedulePeriodMessage = trim((string)($autoSelectedSchedulePeriodMessage ?? ''));
$scheduleSummary = $scheduleSummary ?? [
  'total_rows' => 0,
  'total_employees' => 0,
];
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
$attendanceSummary = $attendanceSummary ?? [
  'rows_count' => 0,
  'employees_count' => 0,
  'total_minutes_worked' => 0,
  'total_minutes_late' => 0,
  'total_minutes_ut' => 0,
  'total_minutes_ot' => 0,
  'total_minutes_nd' => 0,
];

$isAgency = false;
if (function_exists('is_role')) {
  $isAgency = is_role('agency');
} else {
  $isAgency = (strtolower((string)($u['role'] ?? '')) === 'agency');
}

$isOperation = false;
if (function_exists('is_role')) {
  $isOperation = is_role('operation');
} else {
  $isOperation = in_array(strtolower((string)($u['role'] ?? '')), ['operation'], true);
}

$isBuHead = false;
if (function_exists('is_role')) {
  $isBuHead = is_role('bu_head', 'security_head');
} else {
  $isBuHead = in_array(strtolower((string)($u['role'] ?? '')), ['bu_head', 'security_head'], true);
}

$isScheduleReviewer = $isOperation || $isBuHead;

$canManageSchedules = false;
if (function_exists('is_role')) {
  $canManageSchedules = is_role('agency');
} else {
  $canManageSchedules = in_array(strtolower((string)($u['role'] ?? '')), ['agency'], true);
}
$scheduleLockedStages = ['agency_submitted', 'operation_approved', 'bu_head_approved'];

$selectedAgencyName = '-';
$selectedAgencyCategory = '';
foreach ($agencies as $a) {
  if ((string)$agencyId === (string)($a['id'] ?? '')) {
    $selectedAgencyName = (string)($a['name'] ?? '-');
    $selectedAgencyCategory = strtolower(trim((string)($a['category'] ?? '')));
    if (!empty($a['building_name'])) {
      $selectedAgencyName .= ' (' . (string)($a['building_name'] ?? '') . ')';
    }
    break;
  }
}

$fromTs = strtotime($from);
$toTs = strtotime($to);
if ($fromTs !== false && $toTs !== false) {
  $periodLabel = date('M d, Y', $fromTs) . ' to ' . date('M d, Y', $toTs);
} elseif ($fromTs !== false) {
  $periodLabel = 'From ' . date('M d, Y', $fromTs);
} elseif ($toTs !== false) {
  $periodLabel = 'Until ' . date('M d, Y', $toTs);
} else {
  $periodLabel = 'All dates';
}

$fmtTime = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$fmtDate = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y', $ts) : $value;
};

$fmtPcPeriod = static function (?string $pcFrom, ?string $pcTo) use ($fmtDate): string {
  $pcFrom = trim((string)$pcFrom);
  $pcTo = trim((string)$pcTo);

  if ($pcFrom === '' && $pcTo === '') {
    return 'No PC period yet';
  }

  if ($pcFrom !== '' && $pcTo !== '' && $pcFrom === $pcTo) {
    return $fmtDate($pcFrom);
  }

  if ($pcFrom !== '' && $pcTo !== '') {
    return $fmtDate($pcFrom) . ' to ' . $fmtDate($pcTo);
  }

  return $fmtDate($pcFrom !== '' ? $pcFrom : $pcTo);
};

$employeeInitials = static function (?string $label): string {
  $label = trim((string)$label);
  if ($label === '') {
    return 'NA';
  }

  $parts = preg_split('/[\s,]+/', $label) ?: [];
  $initials = '';

  foreach ($parts as $part) {
    $part = trim((string)$part);
    if ($part === '') {
      continue;
    }

    $initials .= strtoupper(substr($part, 0, 1));
    if (strlen($initials) >= 2) {
      break;
    }
  }

  return $initials !== '' ? $initials : 'NA';
};

$employeeAvatarDataUri = static function (?string $label, ?string $seed = null) use ($employeeInitials): string {
  $seedValue = trim((string)$seed) !== '' ? (string)$seed : (string)$label;
  $palette = [
    ['#0f766e', '#14b8a6'],
    ['#1d4ed8', '#60a5fa'],
    ['#b45309', '#f59e0b'],
    ['#be123c', '#fb7185'],
    ['#4338ca', '#818cf8'],
    ['#15803d', '#4ade80'],
  ];

  $colorPair = $palette[abs((int)crc32($seedValue)) % count($palette)];
  $initials = $employeeInitials($label);
  $svg = sprintf(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" role="img" aria-label="%1$s"><defs><linearGradient id="g" x1="0%%" y1="0%%" x2="100%%" y2="100%%"><stop offset="0%%" stop-color="%2$s"/><stop offset="100%%" stop-color="%3$s"/></linearGradient></defs><rect width="96" height="96" rx="28" fill="url(#g)"/><circle cx="48" cy="36" r="18" fill="rgba(255,255,255,.2)"/><path d="M22 80c6-12 16-18 26-18s20 6 26 18" fill="rgba(255,255,255,.16)"/><text x="48" y="56" text-anchor="middle" font-size="28" font-family="Arial, sans-serif" font-weight="700" fill="#fff">%4$s</text></svg>',
    htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'),
    $colorPair[0],
    $colorPair[1],
    htmlspecialchars($initials, ENT_QUOTES, 'UTF-8')
  );

  return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
};

$employeePhotoUrl = static function (?string $photoPath, ?string $label, ?string $seed = null) use ($employeeAvatarDataUri): string {
  $photoPath = trim((string)$photoPath);
  if ($photoPath !== '') {
    return Response::url($photoPath);
  }

  return $employeeAvatarDataUri($label, $seed);
};

$buildingNamesById = [];
$rememberBuildingName = static function ($id, $name) use (&$buildingNamesById): void {
  $buildingId = (int)$id;
  $buildingName = trim((string)$name);
  if ($buildingId > 0 && $buildingName !== '') {
    $buildingNamesById[$buildingId] = $buildingName;
  }
};

foreach (array_merge((array)$schedules, (array)$viewerSchedules, (array)$scheduleApprovalPeriods) as $buildingSourceRow) {
  $rememberBuildingName($buildingSourceRow['building_id'] ?? 0, $buildingSourceRow['building_name'] ?? '');
}

$schedulePcFromValues = [];
$schedulePcToValues = [];
$displayedScheduleEmployeeIds = [];
foreach ($schedules as $scheduleRow) {
  $pcFromValue = trim((string)($scheduleRow['pc_from'] ?? ''));
  $pcToValue = trim((string)($scheduleRow['pc_to'] ?? ''));
  $scheduleEmployeeId = trim((string)($scheduleRow['employee_id'] ?? ''));
  $schedulePcFromValues[$pcFromValue] = true;
  $schedulePcToValues[$pcToValue] = true;
  if ($scheduleEmployeeId !== '') {
    $displayedScheduleEmployeeIds[$scheduleEmployeeId] = true;
  }
}
$schedulePcFromKeys = array_keys($schedulePcFromValues);
$schedulePcToKeys = array_keys($schedulePcToValues);
$hasMixedSchedulePcPeriod = count($schedulePcFromKeys) > 1 || count($schedulePcToKeys) > 1;
$displayedSchedulePcPeriodLabel = count($schedules) <= 0
  ? 'No PC period yet'
  : ($hasMixedSchedulePcPeriod
    ? 'Multiple PC periods'
    : $fmtPcPeriod($schedulePcFromKeys[0] ?? '', $schedulePcToKeys[0] ?? ''));
$displayedScheduleSummary = [
  'total_rows' => count($schedules),
  'total_employees' => count($displayedScheduleEmployeeIds),
];

$scheduleAgencyGroups = [];
foreach ($agencies as $agencyRow) {
  $groupAgencyId = (int)($agencyRow['id'] ?? 0);
  if ($groupAgencyId <= 0) {
    continue;
  }

  $groupBuildingName = trim((string)($agencyRow['building_name'] ?? ''));
  $groupBuildingId = (int)($agencyRow['building_id'] ?? 0);
  if (!empty($agencyId) && $groupAgencyId === (int)$agencyId && $selectedScheduleBuildingId > 0) {
    $groupBuildingId = $selectedScheduleBuildingId;
    $groupBuildingName = (string)($buildingNamesById[$selectedScheduleBuildingId] ?? $groupBuildingName);
  }
  $groupAgencyName = (string)($agencyRow['name'] ?? 'Agency');
  if ($groupBuildingName !== '') {
    $groupAgencyName .= ' (' . $groupBuildingName . ')';
  }

  $scheduleAgencyGroups[$groupAgencyId] = [
    'agency_id' => $groupAgencyId,
    'building_id' => $groupBuildingId,
    'agency_name' => $groupAgencyName,
    'building_name' => $groupBuildingName,
    'rows' => [],
    'employee_groups' => [],
    'row_building_ids' => [],
    'row_building_names' => [],
    'row_building_counts' => [],
    'summary' => [
      'total_rows' => 0,
      'total_employees' => 0,
      'total_positions' => 0,
      'position_names' => [],
      'position_breakdown' => [],
    ],
    'workflow_stage' => (string)($viewerWorkflowStages[$groupAgencyId] ?? 'draft'),
    'workflow_label' => (string)($viewerWorkflowLabels[$groupAgencyId] ?? 'Draft'),
  ];
}

foreach ($viewerSchedules as $scheduleRow) {
  $groupAgencyId = (int)($scheduleRow['agency_id'] ?? 0);
  if ($groupAgencyId <= 0) {
    continue;
  }

  if (!isset($scheduleAgencyGroups[$groupAgencyId])) {
    $groupBuildingName = trim((string)($scheduleRow['building_name'] ?? ''));
    $groupBuildingId = (int)($scheduleRow['building_id'] ?? 0);
    if (!empty($agencyId) && $groupAgencyId === (int)$agencyId && $selectedScheduleBuildingId > 0) {
      $groupBuildingId = $selectedScheduleBuildingId;
      $groupBuildingName = (string)($buildingNamesById[$selectedScheduleBuildingId] ?? $groupBuildingName);
    }
    $groupAgencyName = (string)($scheduleRow['agency_name'] ?? 'Agency');
    if ($groupBuildingName !== '') {
      $groupAgencyName .= ' (' . $groupBuildingName . ')';
    }

    $scheduleAgencyGroups[$groupAgencyId] = [
      'agency_id' => $groupAgencyId,
      'building_id' => $groupBuildingId,
      'agency_name' => $groupAgencyName,
      'building_name' => $groupBuildingName,
      'rows' => [],
      'employee_groups' => [],
      'row_building_ids' => [],
      'row_building_names' => [],
      'row_building_counts' => [],
      'summary' => [
        'total_rows' => 0,
        'total_employees' => 0,
        'total_positions' => 0,
        'position_names' => [],
        'position_breakdown' => [],
      ],
      'workflow_stage' => (string)($viewerWorkflowStages[$groupAgencyId] ?? 'draft'),
      'workflow_label' => (string)($viewerWorkflowLabels[$groupAgencyId] ?? 'Draft'),
    ];
  }

  $rowBuildingId = (int)($scheduleRow['building_id'] ?? 0);
  $rowBuildingName = trim((string)($scheduleRow['building_name'] ?? ''));
  if ($rowBuildingId > 0) {
    $scheduleAgencyGroups[$groupAgencyId]['row_building_ids'][$rowBuildingId] = true;
    $scheduleAgencyGroups[$groupAgencyId]['row_building_counts'][$rowBuildingId] =
      (int)($scheduleAgencyGroups[$groupAgencyId]['row_building_counts'][$rowBuildingId] ?? 0) + 1;
    if ($rowBuildingName !== '') {
      $scheduleAgencyGroups[$groupAgencyId]['row_building_names'][$rowBuildingId] = $rowBuildingName;
    }
  }

  if ((int)($scheduleAgencyGroups[$groupAgencyId]['building_id'] ?? 0) <= 0 && $rowBuildingId > 0) {
    $scheduleAgencyGroups[$groupAgencyId]['building_id'] = $rowBuildingId;
  }

  $scheduleAgencyGroups[$groupAgencyId]['rows'][] = $scheduleRow;

  $groupEmployeeId = trim((string)($scheduleRow['employee_id'] ?? ''));
  $groupKey = $groupEmployeeId !== ''
    ? $groupEmployeeId
    : ('row-' . (string)($scheduleRow['id'] ?? uniqid('sched_', false)));
  $groupEmployeeName = trim((string)($scheduleRow['last_name'] ?? '') . ', ' . (string)($scheduleRow['first_name'] ?? ''));
  $groupEmployeeName = $groupEmployeeName !== ',' ? $groupEmployeeName : 'Unknown employee';
  $groupWorkDate = trim((string)($scheduleRow['work_date'] ?? ''));

  if (!isset($scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey])) {
    $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey] = [
      'employee_id' => $groupEmployeeId,
      'employee_name' => $groupEmployeeName,
      'employee_no' => (string)($scheduleRow['employee_no'] ?? ''),
      'position' => (string)($scheduleRow['position'] ?? ''),
      'position_name' => (string)($scheduleRow['position_name'] ?? $scheduleRow['position'] ?? ''),
      'photo_path' => (string)($scheduleRow['photo_path'] ?? ''),
      'building_name' => (string)($scheduleRow['building_name'] ?? ''),
      'date_from' => $groupWorkDate,
      'date_to' => $groupWorkDate,
      'pc_from_values' => [],
      'pc_to_values' => [],
      'rows' => [],
    ];
  }

  if ($groupWorkDate !== '') {
    if ($scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_from'] === '' || $groupWorkDate < $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_from']) {
      $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_from'] = $groupWorkDate;
    }
    if ($scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_to'] === '' || $groupWorkDate > $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_to']) {
      $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['date_to'] = $groupWorkDate;
    }
  }

  $groupPcFromValue = trim((string)($scheduleRow['pc_from'] ?? ''));
  $groupPcToValue = trim((string)($scheduleRow['pc_to'] ?? ''));
  $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['pc_from_values'][$groupPcFromValue] = true;
  $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['pc_to_values'][$groupPcToValue] = true;

  $scheduleAgencyGroups[$groupAgencyId]['employee_groups'][$groupKey]['rows'][] = $scheduleRow;
}

foreach ($scheduleAgencyGroups as &$agencyGroup) {
  $employeeIds = [];
  $positionNames = [];
  $positionEmployees = [];
  $pcFromValues = [];
  $pcToValues = [];

  foreach ($agencyGroup['rows'] as $agencyRow) {
    $pcFromValue = trim((string)($agencyRow['pc_from'] ?? ''));
    $pcToValue = trim((string)($agencyRow['pc_to'] ?? ''));
    $pcFromValues[$pcFromValue] = true;
    $pcToValues[$pcToValue] = true;
    $positionName = trim((string)($agencyRow['position_name'] ?? $agencyRow['position'] ?? ''));
    if ($positionName !== '') {
      $positionKey = strtolower($positionName);
      $positionNames[$positionKey] = $positionName;
      $positionEmployeeKey = trim((string)($agencyRow['employee_id'] ?? ''));
      if ($positionEmployeeKey === '') {
        $positionEmployeeKey = strtolower(trim(
          (string)($agencyRow['last_name'] ?? '') . ', ' . (string)($agencyRow['first_name'] ?? '')
        ));
      }
      if ($positionEmployeeKey !== '') {
        $positionEmployees[$positionKey][$positionEmployeeKey] = true;
      }
    }
  }

  foreach ($agencyGroup['employee_groups'] as $employeeGroup) {
    $employeeIdValue = trim((string)($employeeGroup['employee_id'] ?? ''));
    if ($employeeIdValue !== '') {
      $employeeIds[$employeeIdValue] = true;
    }
  }

  uasort($agencyGroup['employee_groups'], static function (array $a, array $b): int {
    return strcasecmp((string)($a['employee_name'] ?? ''), (string)($b['employee_name'] ?? ''));
  });

  foreach ($agencyGroup['employee_groups'] as &$employeeGroup) {
    usort($employeeGroup['rows'], static function (array $a, array $b): int {
      $dateCompare = strcmp((string)($a['work_date'] ?? ''), (string)($b['work_date'] ?? ''));
      if ($dateCompare !== 0) {
        return $dateCompare;
      }

      return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
    });

    $employeePcFromKeys = array_keys((array)($employeeGroup['pc_from_values'] ?? []));
    $employeePcToKeys = array_keys((array)($employeeGroup['pc_to_values'] ?? []));
    $employeeHasMixedPcPeriod = count($employeePcFromKeys) > 1 || count($employeePcToKeys) > 1;

    $employeeGroup['pc_from_label'] = count($employeePcFromKeys) === 1 ? $fmtDate($employeePcFromKeys[0]) : 'Multiple values';
    $employeeGroup['pc_to_label'] = count($employeePcToKeys) === 1 ? $fmtDate($employeePcToKeys[0]) : 'Multiple values';
    $employeeGroup['pc_period_label'] = ((int)count((array)($employeeGroup['rows'] ?? [])) <= 0)
      ? 'No PC period yet'
      : ($employeeHasMixedPcPeriod
        ? 'Multiple PC periods'
        : $fmtPcPeriod($employeePcFromKeys[0] ?? '', $employeePcToKeys[0] ?? ''));
  }
  unset($employeeGroup);

  $positionLabels = array_values($positionNames);
  natcasesort($positionLabels);
  $positionLabels = array_values($positionLabels);
  $positionBreakdown = [];
  foreach ($positionLabels as $positionLabel) {
    $positionKey = strtolower($positionLabel);
    $positionBreakdown[] = $positionLabel . ': ' . count((array)($positionEmployees[$positionKey] ?? []));
  }
  $agencyGroup['summary'] = [
    'total_rows' => count($agencyGroup['rows']),
    'total_employees' => count($employeeIds),
    'total_positions' => count($positionNames),
    'position_names' => $positionLabels,
    'position_breakdown' => $positionBreakdown,
  ];
  $pcFromKeys = array_keys($pcFromValues);
  $pcToKeys = array_keys($pcToValues);
  $agencyGroup['pc_from_value'] = count($pcFromKeys) === 1 ? (string)$pcFromKeys[0] : '';
  $agencyGroup['pc_to_value'] = count($pcToKeys) === 1 ? (string)$pcToKeys[0] : '';
  $agencyGroup['pc_from_label'] = count($pcFromKeys) === 1 ? $fmtDate($pcFromKeys[0]) : 'Multiple values';
  $agencyGroup['pc_to_label'] = count($pcToKeys) === 1 ? $fmtDate($pcToKeys[0]) : 'Multiple values';
  $agencyGroup['pc_period_label'] = ((int)($agencyGroup['summary']['total_rows'] ?? 0) <= 0)
    ? 'No PC period yet'
    : ((count($pcFromKeys) > 1 || count($pcToKeys) > 1)
      ? 'Multiple PC periods'
      : $fmtPcPeriod($pcFromKeys[0] ?? '', $pcToKeys[0] ?? ''));

  $groupAgencyId = (int)($agencyGroup['agency_id'] ?? 0);
  $rowBuildingIds = array_keys((array)($agencyGroup['row_building_ids'] ?? []));
  $rowBuildingIds = array_values(array_filter(array_map('intval', $rowBuildingIds), static fn(int $id): bool => $id > 0));
  if (!empty($agencyId) && $groupAgencyId === (int)$agencyId && $selectedScheduleBuildingId > 0) {
    $agencyGroup['building_id'] = $selectedScheduleBuildingId;
    $agencyGroup['building_name'] = (string)(
      $buildingNamesById[$selectedScheduleBuildingId]
      ?? ($agencyGroup['row_building_names'][$selectedScheduleBuildingId] ?? ($agencyGroup['building_name'] ?? ''))
    );
  } elseif (count($rowBuildingIds) === 1) {
    $onlyRowBuildingId = (int)$rowBuildingIds[0];
    $agencyGroup['building_id'] = $onlyRowBuildingId;
    $agencyGroup['building_name'] = (string)(
      $agencyGroup['row_building_names'][$onlyRowBuildingId]
      ?? ($buildingNamesById[$onlyRowBuildingId] ?? ($agencyGroup['building_name'] ?? ''))
    );
  } elseif (count($rowBuildingIds) > 1) {
    $agencyGroup['building_id'] = 0;
    $agencyGroup['building_name'] = 'Multiple buildings';
  }

  if ((int)($agencyGroup['summary']['total_rows'] ?? 0) <= 0) {
    $agencyGroup['workflow_label'] = 'No Schedules';
    $agencyGroup['pc_from_label'] = '-';
    $agencyGroup['pc_to_label'] = '-';
  }
}
unset($agencyGroup);

$needsAgencySelection = !$isAgency && (empty($agencyId) || (int)$agencyId <= 0);
$canSubmitApprovalRole = function_exists('is_role')
  ? is_role('agency')
  : in_array(strtolower((string)($u['role'] ?? '')), ['agency'], true);
$canOperationApprovalRole = function_exists('is_role')
  ? is_role('operation')
  : in_array(strtolower((string)($u['role'] ?? '')), ['operation'], true);
$canBuHeadFinalApprovalRole = function_exists('is_role')
  ? is_role('bu_head')
  : in_array($currentRole, ['bu_head'], true);
$canSecurityHeadFinalApprovalRole = function_exists('is_role')
  ? is_role('security_head')
  : $currentRole === 'security_head';
$canViewFinalApprovalRemarks = $isAgency || $currentRole === 'bu_head';
$scheduleFinalApprovalLabel = $canSecurityHeadFinalApprovalRole ? 'Security Head' : 'BU Head';
$isSelectedSecuritySchedule = $selectedAgencyCategory === 'security' || $currentRole === 'security_head';
$canSubmitApproval = $canSubmitApprovalRole
  && !empty($agencyId)
  && $hasScheduleDateRange
  && $attendanceWorkflowStage === 'draft'
  && (((int)($attendanceSummary['rows_count'] ?? 0) > 0) || ((int)($scheduleSummary['total_rows'] ?? 0) > 0));
$canApproveApproval = $canOperationApprovalRole
  && !empty($agencyId)
  && $hasScheduleDateRange
  && $attendanceWorkflowStage === 'agency_submitted';
$canFinalApproveApproval = ($canBuHeadFinalApprovalRole || $canSecurityHeadFinalApprovalRole)
  && !empty($agencyId)
  && $hasScheduleDateRange
  && (
    ($canBuHeadFinalApprovalRole && $attendanceWorkflowStage === 'operation_approved') ||
    ($canSecurityHeadFinalApprovalRole && $attendanceWorkflowStage === 'agency_submitted')
  );
$canRejectApproval =
  !empty($agencyId)
  && $hasScheduleDateRange
  && (
    ($canOperationApprovalRole && $attendanceWorkflowStage === 'agency_submitted') ||
    ($canBuHeadFinalApprovalRole && $attendanceWorkflowStage === 'operation_approved') ||
    ($canSecurityHeadFinalApprovalRole && $attendanceWorkflowStage === 'agency_submitted')
  );
$scheduleRejectionRemarks = trim((string)($attendanceApproval['remarks'] ?? ''));
$scheduleRejectedBy = trim((string)($attendanceApproval['reviewed_by_name'] ?? ''));
$showScheduleRejectionNotice =
  $attendanceWorkflowStage !== 'bu_head_approved'
  && trim((string)($attendanceApproval['reviewed_at'] ?? '')) !== ''
  && $scheduleRejectionRemarks !== '';
$scheduleFinalApprovalRemarks = trim((string)($attendanceApproval['final_approval_remarks'] ?? ''));
$scheduleFinalApprovedBy = trim((string)($attendanceApproval['bu_head_approved_by_name'] ?? ''));
$showScheduleFinalApprovalNotice =
  $canViewFinalApprovalRemarks
  && $attendanceWorkflowStage === 'bu_head_approved'
  && trim((string)($attendanceApproval['bu_head_approved_at'] ?? '')) !== ''
  && $scheduleFinalApprovalRemarks !== '';
$scheduleFirstApprovalRemarks = trim((string)($attendanceApproval['operation_approval_remarks'] ?? ''));
$scheduleFirstApprovedBy = trim((string)($attendanceApproval['operation_approved_by_name'] ?? ''));
$showScheduleFirstApprovalNotice =
  $canViewFinalApprovalRemarks
  && in_array($attendanceWorkflowStage, ['operation_approved', 'bu_head_approved'], true)
  && trim((string)($attendanceApproval['operation_approved_at'] ?? '')) !== ''
  && $scheduleFirstApprovalRemarks !== '';
$approvalUnavailableMessage = 'No approval action is available for your role at this stage.';

if (!$canSubmitApproval && !$canApproveApproval && !$canFinalApproveApproval && !$canRejectApproval) {
  $hasWorkflowRows =
    ((int)($attendanceSummary['rows_count'] ?? 0) > 0)
    || ((int)($scheduleSummary['total_rows'] ?? 0) > 0);

  if (!empty($agencyId) && !$hasScheduleDateRange) {
    $approvalUnavailableMessage = 'Select a date range first to use scheduling approval actions.';
  } elseif ($isOperation && !empty($agencyId)) {
    if ($attendanceWorkflowStage === 'draft') {
      $approvalUnavailableMessage = $hasWorkflowRows
        ? 'Waiting for Agency submission before BU Operation can review this schedule period.'
        : 'Nothing has been submitted for BU Operation review for this agency and period yet.';
    } elseif ($attendanceWorkflowStage === 'operation_approved') {
      $approvalUnavailableMessage = 'BU Operation already approved this schedule period and it is now waiting for BU Head final approval.';
    } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
      $approvalUnavailableMessage = 'This schedule period was already fully approved.';
    }
  } elseif ($currentRole === 'security_head' && !empty($agencyId)) {
    if ($attendanceWorkflowStage === 'draft') {
      $approvalUnavailableMessage = 'Waiting for Agency submission before Security Head review.';
    } elseif ($attendanceWorkflowStage === 'operation_approved') {
      $approvalUnavailableMessage = 'Security Head already approved this schedule period. It is now waiting for BU Head final approval.';
    } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
      $approvalUnavailableMessage = 'This schedule period was already fully approved by BU Head.';
    }
  } elseif ($isBuHead && !empty($agencyId)) {
    if ($attendanceWorkflowStage === 'draft' || $attendanceWorkflowStage === 'agency_submitted') {
      $approvalUnavailableMessage = $isSelectedSecuritySchedule
        ? 'Waiting for Security Head approval before BU Head can give final approval.'
        : 'Waiting for BU Operation approval before BU Head can give final approval.';
    } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
      $approvalUnavailableMessage = 'This schedule period was already fully approved.';
    }
  } elseif ($canSubmitApprovalRole && !empty($agencyId)) {
    if ($attendanceWorkflowStage === 'agency_submitted') {
      $approvalUnavailableMessage = 'This schedule period is already waiting for BU Operation review.';
    } elseif ($attendanceWorkflowStage === 'operation_approved') {
      $approvalUnavailableMessage = 'This schedule period is now waiting for BU Head final approval.';
    } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
      $approvalUnavailableMessage = 'This schedule period was already fully approved.';
    }
  }
}

$scheduleViewerStatusCounts = [
  'draft' => 0,
  'submitted' => 0,
  'operation_approved' => 0,
  'approved' => 0,
];

$scheduleBrowserPeriods = [];
foreach ($scheduleApprovalPeriods as $approvalPeriod) {
  if ((int)($approvalPeriod['schedule_rows'] ?? 0) <= 0) {
    continue;
  }

  $periodStart = trim((string)($approvalPeriod['period_start'] ?? ''));
  $periodEnd = trim((string)($approvalPeriod['period_end'] ?? ''));
  if ($periodStart === '' || $periodEnd === '') {
    continue;
  }
  if ($periodStart > $periodEnd) {
    [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
  }

  if ($hasScheduleDateRange && ($periodStart > $to || $periodEnd < $from)) {
    continue;
  }

  $approvalPeriod['period_start'] = $periodStart;
  $approvalPeriod['period_end'] = $periodEnd;
  $scheduleBrowserPeriods[] = $approvalPeriod;
}

$scheduleBrowserScopedPeriodKeys = [];
foreach ($scheduleBrowserPeriods as $approvalPeriod) {
  if ((int)($approvalPeriod['building_id'] ?? 0) <= 0) {
    continue;
  }

  $scheduleBrowserScopedPeriodKeys[
    (int)($approvalPeriod['agency_id'] ?? 0)
    . '|'
    . (string)($approvalPeriod['period_start'] ?? '')
    . '|'
    . (string)($approvalPeriod['period_end'] ?? '')
  ] = true;
}

if (!empty($scheduleBrowserScopedPeriodKeys)) {
  $scheduleBrowserPeriods = array_values(array_filter($scheduleBrowserPeriods, static function (array $approvalPeriod) use ($scheduleBrowserScopedPeriodKeys): bool {
    if ((int)($approvalPeriod['building_id'] ?? 0) > 0) {
      return true;
    }

    $key = (int)($approvalPeriod['agency_id'] ?? 0)
      . '|'
      . (string)($approvalPeriod['period_start'] ?? '')
      . '|'
      . (string)($approvalPeriod['period_end'] ?? '');

    return !isset($scheduleBrowserScopedPeriodKeys[$key]);
  }));
}

$addScheduleViewerStatusCount = static function (array $source, int $count = 1) use (&$scheduleViewerStatusCounts): void {
  $count = max(1, $count);
  $workflowStageKey = strtolower(trim((string)($source['workflow_stage'] ?? 'draft')));

  if ($workflowStageKey === 'draft') {
    $scheduleViewerStatusCounts['draft'] += $count;
    return;
  }

  if ($workflowStageKey === 'agency_submitted') {
    $scheduleViewerStatusCounts['submitted'] += $count;
    return;
  }

  if ($workflowStageKey === 'operation_approved') {
    $scheduleViewerStatusCounts['operation_approved'] += $count;
    return;
  }

  if ($workflowStageKey === 'bu_head_approved') {
    $scheduleViewerStatusCounts['approved'] += $count;
  }
};

if (!empty($scheduleBrowserPeriods)) {
  foreach ($scheduleBrowserPeriods as $approvalPeriod) {
    $addScheduleViewerStatusCount($approvalPeriod);
  }
} elseif ($hasScheduleDateRange) {
  foreach ($scheduleAgencyGroups as $agencyGroup) {
    if ((int)($agencyGroup['summary']['total_rows'] ?? 0) <= 0) {
      continue;
    }

    $rowBuildingIds = array_keys((array)($agencyGroup['row_building_ids'] ?? []));
    $rowBuildingCount = count(array_values(array_filter(array_map('intval', $rowBuildingIds), static fn(int $id): bool => $id > 0)));
    $addScheduleViewerStatusCount($agencyGroup, $rowBuildingCount > 0 ? $rowBuildingCount : 1);
  }
}

$scheduleViewerReminder = null;
if (!$hasScheduleDateRange && !$needsAgencySelection && !empty($agencyId) && (int)($displayedScheduleSummary['total_rows'] ?? 0) > 0) {
  $scheduleViewerReminder = [
    'tone' => 'draft',
    'title' => 'Viewing all schedule dates',
    'body' => 'Choose a From and To date to review one schedule period and unlock workflow status and approval actions.',
  ];
} elseif (!$needsAgencySelection && !empty($agencyId) && (int)($displayedScheduleSummary['total_rows'] ?? 0) > 0) {
  if ($attendanceWorkflowStage === 'draft') {
    $scheduleViewerReminder = [
      'tone' => 'draft',
      'title' => 'New upload is still in draft',
      'body' => $isSelectedSecuritySchedule
        ? 'This selected schedule period already has uploaded rows, but it still needs Agency submission before Security Head can review it.'
        : 'This selected schedule period already has uploaded rows, but it still needs Agency submission before BU Operation can review it.',
    ];
  } elseif ($attendanceWorkflowStage === 'agency_submitted') {
    $scheduleViewerReminder = [
      'tone' => 'submitted',
      'title' => $isSelectedSecuritySchedule ? 'Waiting for Security Head review' : 'Waiting for BU Operation review',
      'body' => $isSelectedSecuritySchedule
        ? 'This selected schedule period was already submitted by Agency and is now queued for Security Head approval.'
        : 'This selected schedule period was already submitted by Agency and is now queued for BU Operation approval.',
    ];
  } elseif ($attendanceWorkflowStage === 'operation_approved') {
    $scheduleViewerReminder = [
      'tone' => 'operation_approved',
      'title' => 'Waiting for BU Head final approval',
      'body' => $isSelectedSecuritySchedule
        ? 'Security Head already approved this schedule period. The next step is BU Head final approval.'
        : 'BU Operation already approved this schedule period. The next step is BU Head final approval.',
    ];
  } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
    $scheduleViewerReminder = [
      'tone' => 'approved',
      'title' => 'Schedule period is already approved',
      'body' => 'This selected schedule period is fully approved and ready to move forward for payroll preparation.',
    ];
  }
} elseif ($scheduleViewerStatusCounts['draft'] > 0) {
  $scheduleViewerReminder = [
    'tone' => 'draft',
    'title' => 'Draft schedule periods need attention',
    'body' => $scheduleViewerStatusCounts['draft'] . ' schedule period(s) in this viewer still look like new uploads or drafts and are waiting for Agency submission.',
  ];
} elseif ($scheduleViewerStatusCounts['submitted'] > 0) {
  $scheduleViewerReminder = [
    'tone' => 'submitted',
    'title' => 'Schedule periods are waiting for first review',
    'body' => $scheduleViewerStatusCounts['submitted'] . ' schedule period(s) are submitted and waiting for BU Operation or Security Head review.',
  ];
} elseif ($scheduleViewerStatusCounts['operation_approved'] > 0) {
  $scheduleViewerReminder = [
    'tone' => 'operation_approved',
    'title' => 'Schedule periods are waiting for BU Head',
    'body' => $scheduleViewerStatusCounts['operation_approved'] . ' schedule period(s) already passed BU Operation or Security Head review and now need BU Head final approval.',
  ];
} elseif ($scheduleViewerStatusCounts['approved'] > 0) {
  $scheduleViewerReminder = [
    'tone' => 'approved',
    'title' => 'Approved schedule periods are available',
    'body' => $scheduleViewerStatusCounts['approved'] . ' schedule period(s) are already approved in this viewer' . ($hasScheduleDateRange ? ' for the selected date range.' : '.'),
  ];
}

$scheduleFilterPath = Response::requestPath();
$scheduleFilterPath = in_array($scheduleFilterPath, ['/timekeeping', '/scheduling'], true) ? $scheduleFilterPath : '/scheduling';
?>

<style>
  .timekeeping-page{
    display:grid;
    gap:14px;
  }

  .timekeeping-hero{
    display:grid;
    grid-template-columns:1.35fr .95fr;
    gap:14px;
  }

  .timekeeping-kicker{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:6px 10px;
    border-radius:999px;
    background:#eff6ff;
    color:#1d4ed8;
    border:1px solid #dbeafe;
    font-size:12px;
    font-weight:800;
    margin-bottom:10px;
  }

  .timekeeping-process-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:10px;
  }

  .timekeeping-process-step{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-process-step-num{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:28px;
    height:28px;
    border-radius:999px;
    background:#e2e8f0;
    color:#0f172a;
    font-size:12px;
    font-weight:800;
    margin-bottom:10px;
  }

  .timekeeping-summary-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
  }

  .timekeeping-mini-stat{
    padding:12px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-mini-stat-value{
    font-size:20px;
    font-weight:800;
    color:#0f172a;
    margin-top:4px;
  }

  .timekeeping-metric-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
  }

  .timekeeping-metric-card{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
  }

  .timekeeping-metric-card strong{
    display:block;
    font-size:24px;
    line-height:1.1;
    margin-top:6px;
    color:#0f172a;
  }

  .timekeeping-section-title{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    margin-bottom:10px;
  }

  .timekeeping-guide{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
    margin-bottom:12px;
  }

  .timekeeping-guide-grid{
    display:grid;
    gap:8px;
  }

  .schedule-browser-card{
    display:grid;
    gap:14px;
  }

  .approval-review-note{
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:14px;
    color:#475569;
    background:#f8fafc;
    line-height:1.55;
    overflow-wrap:anywhere;
  }

  .approval-review-note.is-approved{
    border-color:#86efac;
    color:#166534;
    background:#f0fdf4;
  }

  .approval-review-note.is-forwarded{
    border-color:#93c5fd;
    color:#1e40af;
    background:#eff6ff;
  }

  .schedule-browser-surface{
    display:grid;
    grid-template-columns:minmax(0, 1.25fr) auto;
    gap:16px;
    align-items:center;
    padding:18px;
    border:1px solid var(--line);
    border-radius:18px;
    background:linear-gradient(135deg, #f8fbff 0%, #f3f9f2 100%);
  }

  .schedule-browser-copy{
    display:grid;
    gap:12px;
  }

  .schedule-browser-meta{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
  }

  .schedule-browser-open{
    min-width:220px;
    min-height:54px;
    padding:0 22px;
    border:none;
    border-radius:16px;
    background:linear-gradient(135deg, #0f766e 0%, #65a30d 100%);
    color:#fff;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    box-shadow:0 18px 40px rgba(15, 118, 110, 0.22);
  }

  .schedule-browser-open:disabled{
    cursor:not-allowed;
    opacity:.6;
    box-shadow:none;
  }

  .schedule-browser-dashboard{
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));
    gap:10px;
  }

  .schedule-browser-dashboard-card{
    position:relative;
    display:grid;
    gap:6px;
    width:100%;
    padding:14px 16px;
    border:1px solid var(--line);
    border-radius:16px;
    background:#ffffff;
    box-shadow:0 10px 24px rgba(15, 23, 42, 0.05);
    color:inherit;
    cursor:pointer;
    font:inherit;
    text-align:left;
    transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
  }

  .schedule-browser-dashboard-card.has-alert{
    padding-right:48px;
  }

  .schedule-browser-dashboard-card.has-alert::after{
    content:"!";
    position:absolute;
    top:10px;
    right:12px;
    width:24px;
    height:24px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color:#ffffff;
    border:2px solid #ffffff;
    font-size:14px;
    font-weight:900;
    line-height:1;
    box-shadow:0 10px 22px rgba(37, 99, 235, 0.24);
  }

  .schedule-browser-dashboard-card:hover{
    transform:translateY(-1px);
    box-shadow:0 16px 34px rgba(15, 23, 42, 0.09);
  }

  .schedule-browser-dashboard-card:focus-visible{
    outline:3px solid rgba(37,99,235,.28);
    outline-offset:3px;
  }

  .schedule-browser-filter-state{
    display:none;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    margin:0 0 12px;
    padding:12px 14px;
    border:1px solid #bfdbfe;
    border-radius:12px;
    background:#eff6ff;
  }

  .schedule-browser-filter-state strong{
    display:block;
    margin-bottom:3px;
  }

  .schedule-browser-empty-filter{
    display:none;
    padding:18px;
    text-align:center;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    background:#f8fafc;
  }

  .schedule-browser-dashboard-card.is-draft{
    background:linear-gradient(135deg, #fff9ed 0%, #fffbf2 100%);
    border-color:#fcd9a6;
  }

  .schedule-browser-dashboard-card.is-submitted{
    background:linear-gradient(135deg, #eef6ff 0%, #f7fbff 100%);
    border-color:#bfdbfe;
  }

  .schedule-browser-dashboard-card.is-operation{
    background:linear-gradient(135deg, #f4f0ff 0%, #fbf8ff 100%);
    border-color:#d8b4fe;
  }

  .schedule-browser-dashboard-card.is-approved{
    background:linear-gradient(135deg, #eefbf4 0%, #f5fff9 100%);
    border-color:#a7f3d0;
  }

  .schedule-browser-dashboard-value{
    font-size:22px;
    line-height:1;
    font-weight:900;
    color:#0f172a;
  }

  .schedule-browser-reminder{
    display:grid;
    gap:6px;
    padding:14px 16px;
    border:1px solid var(--line);
    border-radius:16px;
    background:#f8fafc;
  }

  .schedule-browser-reminder.is-draft{
    background:linear-gradient(135deg, #fff7e6 0%, #fffbf2 100%);
    border-color:#f7c56c;
  }

  .schedule-browser-reminder.is-submitted{
    background:linear-gradient(135deg, #edf5ff 0%, #f8fbff 100%);
    border-color:#93c5fd;
  }

  .schedule-browser-reminder.is-operation_approved{
    background:linear-gradient(135deg, #f5f0ff 0%, #fbf8ff 100%);
    border-color:#c4b5fd;
  }

  .schedule-browser-reminder.is-approved{
    background:linear-gradient(135deg, #ecfdf3 0%, #f5fff9 100%);
    border-color:#86efac;
  }

  .schedule-browser-list{
    display:grid;
    gap:12px;
  }

  .schedule-browser-period-list{
    display:none;
    gap:12px;
    margin:0 0 12px;
  }

  .schedule-browser-period-list.is-visible{
    display:grid;
  }

  .schedule-browser-period-item{
    display:grid;
    grid-template-columns:minmax(0, 1fr) auto;
    gap:14px;
    align-items:center;
    padding:16px;
    border:1px solid #bbf7d0;
    border-radius:16px;
    background:linear-gradient(135deg, #ecfdf3 0%, #ffffff 100%);
    box-shadow:0 12px 28px rgba(15, 23, 42, 0.05);
  }

  .schedule-browser-period-item .schedule-browser-item-actions{
    align-self:stretch;
    align-content:center;
  }

  .schedule-browser-item{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    padding:20px;
    border:1px solid var(--line);
    border-radius:18px;
    background:linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    box-shadow:0 14px 32px rgba(15, 23, 42, 0.06);
  }

  .schedule-browser-item-head{
    display:grid;
    gap:8px;
    min-width:0;
  }

  .schedule-browser-item-title{
    font-size:17px;
    font-weight:900;
    line-height:1.35;
    color:#0f172a;
  }

  .schedule-browser-item-meta{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
  }

  .schedule-browser-item-actions{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:8px;
    flex-wrap:wrap;
    min-width:0;
    padding-top:14px;
    border-top:1px solid var(--line);
  }

  .schedule-browser-item-actions form{
    margin:0;
    display:flex;
    min-width:0;
  }

  .schedule-browser-item-actions .btn{
    min-height:40px;
    min-width:auto;
    max-width:100%;
    padding:0 14px;
    font-size:13px;
    line-height:1.15;
    white-space:normal;
  }

  .schedule-browser-building-picker{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:8px;
    flex-wrap:wrap;
    min-width:0;
  }

  .schedule-browser-review{
    margin-top:16px;
    padding-top:16px;
    border-top:1px solid var(--line);
    display:grid;
    gap:12px;
  }

  .schedule-browser-review-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
  }

  .schedule-browser-review-form{
    display:grid;
    gap:8px;
    min-width:260px;
  }

  .schedule-detail-shell{
    display:grid;
    gap:14px;
  }

  .schedule-detail-summary{
    display:grid;
    grid-template-columns:repeat(6, minmax(0, 1fr));
    gap:10px;
  }

  .employee-avatar{
    width:52px;
    height:52px;
    flex:0 0 auto;
    border-radius:16px;
    border:1px solid #dbe5f2;
    object-fit:cover;
    background:#e2e8f0;
    box-shadow:0 12px 24px rgba(15, 23, 42, 0.08);
  }

  .employee-avatar.lg{
    width:60px;
    height:60px;
    border-radius:18px;
  }

  .employee-detail-head{
    display:flex;
    align-items:center;
    gap:14px;
    flex-wrap:wrap;
  }

  .employee-detail-copy{
    display:grid;
    gap:4px;
    min-width:0;
  }

  .employee-detail-name{
    font-size:16px;
    font-weight:800;
    color:#0f172a;
    line-height:1.3;
  }

  .employee-detail-copy .small{
    line-height:1.5;
  }

  .schedule-employee-picker{
    display:grid;
    gap:12px;
  }

  .schedule-employee-picker-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    gap:12px;
    flex-wrap:wrap;
  }

  .schedule-employee-picker-title{
    font-size:17px;
    font-weight:900;
    color:#0f172a;
    line-height:1.3;
  }

  .schedule-employee-list{
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));
    gap:10px;
  }

  .schedule-employee-choice{
    width:100%;
    min-height:84px;
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px;
    border:1px solid #dbe5f2;
    border-radius:16px;
    background:#fff;
    color:#0f172a;
    text-align:left;
    cursor:pointer;
    box-shadow:0 12px 26px rgba(15, 23, 42, 0.05);
    transition:transform .15s ease, border-color .15s ease, box-shadow .15s ease;
  }

  .schedule-employee-choice:hover,
  .schedule-employee-choice:focus-visible{
    border-color:#93c5fd;
    box-shadow:0 18px 32px rgba(37, 99, 235, 0.12);
    transform:translateY(-1px);
    outline:none;
  }

  .schedule-employee-choice.is-selected{
    border-color:#0f3cc9;
    background:#eff6ff;
  }

  .schedule-employee-choice-copy{
    display:grid;
    gap:4px;
    min-width:0;
  }

  .schedule-employee-choice-name{
    font-weight:900;
    line-height:1.25;
  }

  .schedule-employee-choice-meta{
    font-size:12px;
    line-height:1.35;
    color:#465b78;
  }

  .employee-preview-card{
    display:none;
    align-items:center;
    gap:14px;
    flex-wrap:wrap;
    margin-top:12px;
    padding:12px 14px;
    border:1px solid #dbe5f2;
    border-radius:16px;
    background:linear-gradient(135deg, #f8fbff 0%, #eff6ff 100%);
  }

  .employee-preview-card.is-visible{
    display:flex;
  }

  .employee-preview-copy{
    display:grid;
    gap:4px;
    min-width:0;
  }

  .employee-preview-copy strong{
    font-size:15px;
    line-height:1.3;
    color:#0f172a;
  }

  .schedule-detail-header-actions{
    display:flex;
    align-items:center;
    gap:10px;
  }

  .schedule-filter-trigger{
    display:inline-flex;
    align-items:center;
    gap:10px;
    padding:10px 14px;
    border-radius:14px;
    border:1px solid #dbe5f2;
    background:#f8fbff;
    color:#10213d;
    font-weight:800;
    cursor:pointer;
  }

  .schedule-filter-trigger-badge{
    min-width:24px;
    height:24px;
    padding:0 7px;
    border-radius:999px;
    background:#0f3cc9;
    color:#ffffff;
    font-size:11px;
    font-weight:800;
    line-height:1;
    display:inline-flex;
    align-items:center;
    justify-content:center;
  }

  .schedule-detail-filter-state{
    display:none;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:12px 14px;
    border:1px solid #dbe5f2;
    border-radius:14px;
    background:#f8fbff;
    margin-bottom:14px;
  }

  .schedule-detail-filter-state-copy{
    display:grid;
    gap:4px;
  }

  .schedule-filter-form{
    display:grid;
    gap:14px;
  }

  .schedule-filter-grid{
    display:grid;
    gap:12px;
  }

  .schedule-detail-table-wrap{
    border:1px solid var(--line);
    border-radius:16px;
    overflow:auto;
    background:#fff;
  }

  #scheduleAgencyDetailModal{
    padding:4px;
  }

  #scheduleAgencyDetailModal .modal{
    width:calc(100vw - 8px);
    max-width:none;
  }

  #scheduleAgencyDetailModal .modal-body{
    padding:16px 14px;
  }

  #scheduleAgencyDetailModal .modal-actions{
    padding-top:18px;
    padding-bottom:34px;
  }

  #scheduleAgencyDetailModal .schedule-detail-table-wrap{
    overflow-x:hidden;
  }

  #scheduleAgencyDetailModal .schedule-detail-table-wrap .table{
    width:100%;
    table-layout:fixed;
  }

  #scheduleAgencyDetailModal .schedule-detail-table-wrap .table th,
  #scheduleAgencyDetailModal .schedule-detail-table-wrap .table td{
    white-space:normal;
    word-break:break-word;
    vertical-align:top;
  }

  #scheduleAgencyDetailModal .schedule-detail-table-wrap .tk-badge{
    max-width:100%;
    white-space:normal;
    text-align:center;
    line-height:1.3;
    padding:4px 8px;
  }

  #scheduleAgencyDetailModal .timekeeping-action-col{
    width:120px;
    min-width:120px;
  }

  #scheduleAgencyDetailModal .timekeeping-actions{
    flex-direction:column;
    align-items:stretch;
    justify-content:flex-start;
    gap:8px;
    width:100%;
  }

  #scheduleAgencyDetailModal .schedule-detail-table-wrap .table td.timekeeping-action-cell{
    vertical-align:middle;
  }

  #scheduleAgencyDetailModal .timekeeping-actions > .btn,
  #scheduleAgencyDetailModal .timekeeping-actions > form,
  #scheduleAgencyDetailModal .timekeeping-actions > form .btn,
  #scheduleAgencyDetailModal .timekeeping-actions > .tk-badge{
    width:100%;
    box-sizing:border-box;
  }

  #scheduleAgencyDetailModal .timekeeping-actions > .tk-badge{
    min-height:34px;
  }

  #scheduleAgencyFilterModal{
    z-index:1015;
    padding:20px;
  }

  #scheduleAgencyFilterModal .modal{
    width:min(560px, calc(100vw - 24px));
    max-width:560px;
  }

  .schedule-detail-group{
    display:grid;
    gap:12px;
  }

  .schedule-detail-group[hidden],
  .schedule-employee-picker[hidden]{
    display:none !important;
  }

  .schedule-detail-no-match{
    display:none;
    padding:12px 14px;
    border:1px dashed var(--line);
    border-radius:12px;
    background:#f8fafc;
    color:#64748b;
    font-size:12px;
  }

  .timekeeping-empty{
    padding:22px 16px;
    text-align:center;
    border:1px dashed var(--line);
    border-radius:14px;
    background:#fafafa;
  }

  .timekeeping-table-wrap{
    border:1px solid var(--line);
    border-radius:14px;
    overflow:auto;
    background:#ffffff;
    box-shadow:none;
  }

  .timekeeping-period-summary{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
    margin-bottom:12px;
  }

  .timekeeping-period-card{
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-period-card strong{
    display:block;
    margin-top:4px;
    font-size:16px;
    color:#0f172a;
  }

  .timekeeping-action-col{
    width:190px;
    min-width:190px;
  }

  .timekeeping-table-wrap .table thead th.timekeeping-action-col{
    padding-left:85px !important;
  }

  .timekeeping-actions{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:nowrap;
    white-space:nowrap;
  }

  .timekeeping-actions form{
    margin:0;
  }

  .tk-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #e5e7eb;
    background:#f8fafc;
    color:#0f172a;
    white-space:nowrap;
  }

  .tk-badge.primary{
    border-color:#dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .tk-badge.success{
    border-color:#bbf7d0;
    background:#ecfdf5;
    color:#166534;
  }

  .tk-badge.muted{
    color:#64748b;
  }

  .schedule-reliever-note{
    display:flex;
    align-items:center;
    gap:6px;
    flex-wrap:wrap;
    margin-top:8px;
    color:#334155;
  }

  .tk-note{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:12px;
    color:#334155;
    font-size:13px;
    line-height:1.55;
  }

  .tk-warning{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #fde68a;
    background:#fffbeb;
    border-radius:12px;
    color:#92400e;
    font-size:13px;
    line-height:1.55;
  }

  .field-hint{
    margin-top:6px;
    font-size:12px;
    line-height:1.45;
    color:#64748b;
  }

  .import-box{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .import-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
  }

  .timekeeping-toolbar{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
  }

  .schedule-entry-choice-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:14px;
  }

  .schedule-entry-choice-btn{
    width:100%;
    display:grid;
    gap:8px;
    padding:18px;
    border-radius:18px;
    border:1px solid #dbe5f2;
    background:linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
    color:#10213d;
    text-align:left;
    cursor:pointer;
    transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease;
  }

  .schedule-entry-choice-btn:hover{
    transform:translateY(-1px);
    border-color:#93c5fd;
    box-shadow:0 18px 32px rgba(59, 130, 246, 0.12);
  }

  .schedule-entry-choice-btn[disabled]{
    opacity:.55;
    cursor:not-allowed;
    transform:none;
    box-shadow:none;
  }

  .schedule-entry-choice-btn strong{
    font-size:16px;
    line-height:1.25;
  }

  .schedule-entry-choice-btn .small{
    color:#475569;
  }

  .modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15, 23, 42, 0.55);
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
    z-index:1000;
  }

  .modal-overlay.is-open{
    display:flex;
  }

  .modal{
    width:min(1100px, 100%);
    max-height:90vh;
    overflow:auto;
    background:#fff;
    border-radius:22px;
    box-shadow:0 24px 80px rgba(15, 23, 42, 0.25);
    border:1px solid #e5e7eb;
  }

  #scheduleBrowserModal .modal{
    width:min(1100px, calc(100vw - 32px)) !important;
    max-width:none;
    overflow-x:hidden;
  }

  #scheduleBrowserModal .modal-body{
    overflow-x:hidden;
  }

  #bulkImportScheduleModal .modal{
    width:min(980px, calc(100vw - 24px));
  }

  #scheduleReviewRemarksModal .modal{
    width:min(620px, calc(100vw - 24px));
  }

  .modal-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:22px 24px 14px;
    border-bottom:1px solid #e5e7eb;
  }

  .modal-title{
    margin:0;
    font-size:18px;
    font-weight:800;
    color:#0f172a;
  }

  .modal-close{
    border:none;
    background:transparent;
    font-size:28px;
    line-height:1;
    cursor:pointer;
    color:#475569;
  }

  .modal-body{
    padding:20px 24px;
  }

  .modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    padding:0 24px 22px;
  }

  .scheduling-filter-modal .modal{
    max-width:520px;
    border-radius:20px;
  }

  .scheduling-help-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:900;
    width:52px;
    height:52px;
    border-radius:999px;
    border:1px solid #bfdbfe;
    background:#2563eb;
    color:#fff;
    display:grid;
    place-items:center;
    font-size:24px;
    line-height:1;
    font-weight:900;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }

  .scheduling-help-fab:hover,
  .scheduling-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .scheduling-guide-modal .modal{
    width:min(980px, calc(100vw - 32px));
    border-radius:22px;
  }

  .scheduling-guide-modal .modal-header{
    align-items:flex-start;
  }

  .scheduling-guide-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .scheduling-modal-section{
    display:grid;
    gap:12px;
  }

  .scheduling-modal-section + .scheduling-modal-section{
    margin-top:24px;
    padding-top:22px;
    border-top:1px solid var(--line);
  }

  .scheduling-filter-form{
    display:grid;
    gap:14px;
  }

  .scheduling-filter-dates{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
  }

  .scheduling-filter-actions{
    align-items:center;
    flex-wrap:wrap;
  }

  html[data-theme="dark"] .timekeeping-page{
    color:#e8edf5;
  }

  html[data-theme="dark"] .approval-review-note{
    border-color:rgba(148, 163, 184, .18);
    color:#dbeafe;
    background:#0f172a;
  }

  html[data-theme="dark"] .approval-review-note.is-approved{
    border-color:rgba(74, 222, 128, .35);
    color:#bbf7d0;
    background:rgba(20, 83, 45, .28);
  }

  html[data-theme="dark"] .approval-review-note.is-forwarded{
    border-color:rgba(96, 165, 250, .38);
    color:#bfdbfe;
    background:rgba(30, 64, 175, .24);
  }

  html[data-theme="dark"] .timekeeping-page .card,
  html[data-theme="dark"] .timekeeping-process-step,
  html[data-theme="dark"] .timekeeping-mini-stat,
  html[data-theme="dark"] .timekeeping-metric-card,
  html[data-theme="dark"] .schedule-browser-period-item,
  html[data-theme="dark"] .schedule-browser-item,
  html[data-theme="dark"] .timekeeping-guide,
  html[data-theme="dark"] .scheduling-guide-modal .modal-body,
  html[data-theme="dark"] .timekeeping-empty,
  html[data-theme="dark"] .schedule-detail-table-wrap,
  html[data-theme="dark"] .timekeeping-table-wrap,
  html[data-theme="dark"] .import-box{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
    box-shadow:none;
  }

  html[data-theme="dark"] .schedule-entry-choice-btn{
    background:linear-gradient(135deg, #182230 0%, #111827 100%);
    border-color:#354155;
    color:#e8edf5;
  }

  html[data-theme="dark"] .schedule-entry-choice-btn .small{
    color:#aeb8c7;
  }

  html[data-theme="dark"] .timekeeping-process-step{
    background:#182230 !important;
    border-color:#354155 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step h3,
  html[data-theme="dark"] .timekeeping-process-step .small{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step .small{
    color:#aeb8c7 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step-num{
    background:#263244 !important;
    border-color:#3d4b60 !important;
    color:#f8fbff !important;
  }

  html[data-theme="dark"] .schedule-browser-surface{
    background:linear-gradient(135deg, #162231 0%, #18261a 100%) !important;
    border-color:#314056 !important;
  }

  html[data-theme="dark"] .schedule-browser-dashboard-card,
  html[data-theme="dark"] .schedule-browser-reminder{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
    box-shadow:none;
  }

  html[data-theme="dark"] .schedule-browser-dashboard-card.is-draft,
  html[data-theme="dark"] .schedule-browser-reminder.is-draft{
    background:linear-gradient(135deg, rgba(120, 53, 15, 0.42) 0%, rgba(69, 26, 3, 0.25) 100%) !important;
    border-color:#b45309 !important;
  }

  html[data-theme="dark"] .schedule-browser-dashboard-card.is-submitted,
  html[data-theme="dark"] .schedule-browser-reminder.is-submitted{
    background:linear-gradient(135deg, rgba(30, 64, 175, 0.35) 0%, rgba(30, 41, 59, 0.18) 100%) !important;
    border-color:#3b82f6 !important;
  }

  html[data-theme="dark"] .schedule-browser-dashboard-card.is-operation,
  html[data-theme="dark"] .schedule-browser-reminder.is-operation_approved{
    background:linear-gradient(135deg, rgba(107, 33, 168, 0.34) 0%, rgba(30, 41, 59, 0.18) 100%) !important;
    border-color:#8b5cf6 !important;
  }

  html[data-theme="dark"] .schedule-browser-dashboard-card.is-approved,
  html[data-theme="dark"] .schedule-browser-reminder.is-approved{
    background:linear-gradient(135deg, rgba(20, 83, 45, 0.4) 0%, rgba(15, 23, 42, 0.18) 100%) !important;
    border-color:#22c55e !important;
  }

  html[data-theme="dark"] .schedule-browser-open{
    background:linear-gradient(135deg, #0f766e 0%, #4d7c0f 100%) !important;
    color:#f8fbff !important;
    box-shadow:0 18px 40px rgba(15, 118, 110, 0.24) !important;
  }

  html[data-theme="dark"] .timekeeping-kicker,
  html[data-theme="dark"] .tk-badge.primary{
    background:rgba(93,183,255,.14) !important;
    border-color:rgba(93,183,255,.32) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .timekeeping-mini-stat-value,
  html[data-theme="dark"] .timekeeping-metric-card strong,
  html[data-theme="dark"] .schedule-browser-dashboard-value,
  html[data-theme="dark"] .modal-title,
  html[data-theme="dark"] .employee-detail-name,
  html[data-theme="dark"] .employee-preview-copy strong{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .employee-avatar{
    border-color:#334155 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .employee-preview-card{
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
    border-color:#334155 !important;
  }

  html[data-theme="dark"] .timekeeping-page .small,
  html[data-theme="dark"] .timekeeping-page .field-hint{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .tk-note{
    background:rgba(93,183,255,.12) !important;
    border-color:rgba(93,183,255,.32) !important;
    color:#dbeafe !important;
  }

  html[data-theme="dark"] .tk-note strong{
    color:#f8fbff !important;
  }

  html[data-theme="dark"] .tk-warning{
    background:rgba(251,191,36,.14) !important;
    border-color:rgba(251,191,36,.36) !important;
    color:#fde68a !important;
  }

  html[data-theme="dark"] .tk-warning strong{
    color:#fef3c7 !important;
  }

  html[data-theme="dark"] .tk-badge{
    background:#111827 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .tk-badge.success{
    background:rgba(74,222,128,.14) !important;
    border-color:rgba(74,222,128,.32) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .tk-badge.muted{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table,
  html[data-theme="dark"] .timekeeping-table-wrap .table td{
    background:transparent !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table th{
    background:var(--table-head-bg) !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table tbody tr:nth-child(even) td{
    background:var(--table-row-alt) !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table tbody tr:hover td{
    background:var(--table-row-hover) !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal{
    background:#171e2a !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal-header,
  html[data-theme="dark"] .timekeeping-page .modal-actions{
    border-color:#2b3546 !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal-close{
    color:#cbd5e1 !important;
  }

  html[data-theme="dark"] .scheduling-help-fab{
    background:#38bdf8;
    border-color:rgba(125,211,252,.42);
    color:#06111f;
    box-shadow:0 18px 38px rgba(0,0,0,.36);
  }

  @media (max-width: 1100px){
    .timekeeping-hero{
      grid-template-columns:1fr;
    }

    .timekeeping-process-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .schedule-browser-surface,
    .schedule-browser-item,
    .schedule-browser-dashboard{
      grid-template-columns:1fr;
    }

    .schedule-browser-period-item{
      grid-template-columns:minmax(0, 1fr);
      align-items:stretch;
    }

    .schedule-detail-filter{
      grid-template-columns:1fr;
    }

    .schedule-browser-item-actions{
      justify-content:flex-start;
      overflow-x:visible;
      padding-bottom:2px;
    }

    .schedule-browser-period-item .schedule-browser-item-actions{
      justify-content:flex-start;
    }
  }

  @media (max-width: 760px){
    .timekeeping-process-grid,
    .timekeeping-summary-grid,
    .timekeeping-metric-grid,
    .schedule-detail-summary,
    .timekeeping-period-summary,
    .schedule-entry-choice-grid{
      grid-template-columns:1fr;
    }

    .timekeeping-section-title{
      flex-direction:column;
      align-items:flex-start;
    }

    .modal{
      width:100%;
      border-radius:16px;
    }

    #scheduleBrowserModal .modal{
      width:calc(100vw - 16px) !important;
    }

    .modal-header,
    .modal-body,
    .modal-actions{
      padding-left:16px;
      padding-right:16px;
    }

    .schedule-browser-period-item,
    .schedule-browser-item{
      padding:16px;
    }

    .employee-detail-head,
    .employee-preview-card{
      align-items:flex-start;
    }

    .scheduling-filter-dates{
      grid-template-columns:1fr;
    }
  }

  @media (max-width: 520px){
    .schedule-browser-item-actions{
      flex-wrap:wrap;
      overflow-x:visible;
    }

    .schedule-browser-item-actions,
    .schedule-browser-item-actions form,
    .schedule-browser-item-actions .btn{
      width:100%;
    }

    .schedule-browser-item-actions .btn{
      justify-content:center;
    }
  }
</style>

<div
  id="schedulingPage"
  class="timekeeping-page"
  data-scheduling-live-stream-url="<?= e(Response::url($scheduleFilterPath . '/stream')) ?>"
  data-scheduling-live-interval="12000"
>
  <div class="modal-overlay scheduling-filter-modal" id="schedulingFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="schedulingFilterTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="schedulingFilterTitle">Filter Scheduling</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Choose the agency, employee, and optional date range for schedule records.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url($scheduleFilterPath)) ?>" class="scheduling-filter-form">
        <div class="modal-body">
          <?php if ($isAgency): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <div class="small" style="margin-bottom:12px;">
              Agency:
              <b><?= e($selectedAgencyName) ?></b>
            </div>
          <?php else: ?>
            <div style="margin-bottom:12px;">
              <label>Agency</label>
              <select class="input" name="agency_id">
                <option value="">-- select agency --</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)($a['id'] ?? '')) ?>" <?= ((string)$agencyId === (string)($a['id'] ?? '')) ? 'selected' : '' ?>>
                    <?= e((string)($a['name'] ?? '')) ?>
                    <?= !empty($a['building_name']) ? ' (' . e((string)$a['building_name']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div style="margin-bottom:12px;">
            <label>Employee</label>
            <select class="input" name="employee_id" <?= empty($agencyId) ? 'disabled' : '' ?>>
              <?php if (empty($agencyId)): ?>
                <option value="">-- select agency first --</option>
              <?php else: ?>
                <option value="">-- all employees --</option>
                <?php foreach ($employees as $employee): ?>
                  <?php
                    $filterEmployeeName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? ''));
                    if ($filterEmployeeName === ', ') {
                      $filterEmployeeName = (string)($employee['employee_no'] ?? 'Employee');
                    }
                    $filterEmployeeLabel = $filterEmployeeName;
                    if ($filterEmployeeName !== (string)($employee['employee_no'] ?? '') && !empty($employee['employee_no'])) {
                      $filterEmployeeLabel .= ' (' . (string)$employee['employee_no'] . ')';
                    }
                  ?>
                  <option value="<?= e((string)($employee['id'] ?? '')) ?>" <?= ((string)$employeeId === (string)($employee['id'] ?? '')) ? 'selected' : '' ?>>
                    <?= e($filterEmployeeLabel) ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
            <?php if (empty($agencyId)): ?>
              <div class="field-hint">Select an agency first to load employee choices.</div>
            <?php elseif (!$isAgency): ?>
              <div class="field-hint">If you switch agencies here, apply the filter once to refresh the employee list for that agency.</div>
            <?php endif; ?>
          </div>

          <div class="scheduling-filter-dates">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e((string)$from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e((string)$to) ?>">
            </div>
          </div>

          <div class="field-hint">Leave dates blank to view all schedules. Pick both dates when you want workflow status and approval actions for one schedule period.</div>
        </div>

        <div class="modal-actions scheduling-filter-actions">
          <button class="btn primary" type="submit">Apply Filter</button>
          <a class="btn" href="<?= e(Response::url($scheduleFilterPath)) ?>">Clear</a>
        </div>
      </form>
    </div>
  </div>

  <button class="scheduling-help-fab" type="button" data-open-modal="schedulingGuideModal" aria-label="Show scheduling guide" title="Scheduling guide">?</button>

  <div class="modal-overlay scheduling-guide-modal" id="schedulingGuideModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="schedulingGuideModalTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <div class="timekeeping-kicker">Scheduling Module</div>
          <h3 class="modal-title" id="schedulingGuideModalTitle">Scheduling guide</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Employee scheduling workflow and page guidance in one place.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close scheduling guide">&times;</button>
      </div>

      <div class="modal-body">
        <div class="scheduling-modal-section">
          <div>
            <div class="timekeeping-kicker">Scheduling Module</div>
            <h2 style="margin-bottom:8px;">Employee Scheduling</h2>
            <div class="small" style="margin-bottom:12px;">
              This page is for <strong>agency scheduling</strong>. Imported schedule periods follow BU Operation review, then BU Head final approval before payroll preparation.
            </div>
          </div>

          <div class="timekeeping-process-grid">
            <div class="timekeeping-process-step">
              <div class="timekeeping-process-step-num">1</div>
              <div style="font-weight:800; margin-bottom:6px;">Agency Submit Schedule Period</div>
              <div class="small">Agency submits the selected imported schedule period for workflow review.</div>
            </div>

            <div class="timekeeping-process-step">
              <div class="timekeeping-process-step-num">2</div>
              <div style="font-weight:800; margin-bottom:6px;">BU Operation Approval</div>
              <div class="small">BU Operation checks the submitted schedule period and either approves it or returns it to draft.</div>
            </div>

            <div class="timekeeping-process-step">
              <div class="timekeeping-process-step-num">3</div>
              <div style="font-weight:800; margin-bottom:6px;">BU Head Final Approval</div>
              <div class="small">BU Head gives the final go signal after BU Operation approval.</div>
            </div>

            <div class="timekeeping-process-step">
              <div class="timekeeping-process-step-num">4</div>
              <div style="font-weight:800; margin-bottom:6px;">Approved Schedule Period</div>
              <div class="small">The schedule period is fully approved and ready to move forward for payroll preparation.</div>
            </div>
          </div>
        </div>

        <div class="scheduling-modal-section">
          <div>
            <h2>Scheduling Guide</h2>
          </div>

          <div class="timekeeping-guide">
            <div style="font-weight:800; margin-bottom:8px;">How to use this page</div>
            <div class="timekeeping-guide-grid small">
              <div>1. Open <strong>Filter</strong> in the header and choose an agency. Leave dates blank to browse all schedules, or choose both dates for one schedule period.</div>
              <div>2. Click <strong>Add Schedule</strong>.</div>
              <div>3. Agency and building are automatically linked to that employee.</div>
              <div>4. PC From and PC To are the schedule control dates for the schedule line.</div>
              <div>5. Save duty schedules for 1st duty, 2nd duty, and overtime.</div>
              <div>6. Submit imported schedule periods for <strong>BU Operation</strong> review, then <strong>BU Head</strong> final approval.</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($needsAgencySelection): ?>
    <div class="tk-warning">
      <strong>Action needed:</strong> Please select an <strong>agency</strong> first, then click <strong>Apply Filter</strong>.
      Bulk import and schedule listing depend on the selected agency.
    </div>
  <?php endif; ?>

  <?php if ($autoSelectedSchedulePeriod && $autoSelectedSchedulePeriodMessage !== ''): ?>
    <div class="tk-note">
      <strong>Loaded automatically:</strong> <?= e($autoSelectedSchedulePeriodMessage) ?>
    </div>
  <?php endif; ?>

  <?php if ($canManageSchedules): ?>
    <div class="timekeeping-toolbar">
      <button class="btn primary" type="button" data-open-modal="scheduleEntryChoiceModal">Add Schedule</button>
    </div>
  <?php endif; ?>

  <div id="scheduleBrowserLiveSection">
    <div class="card">
      <div class="timekeeping-section-title">
        <div>
          <h2 style="margin:0 0 6px;">Agency Schedule Viewer</h2>
          <div class="small">Use one button to open the agency list, then view the employee schedules under the selected agency in a modal.</div>
          <div class="small" id="schedulingLiveStatusText" style="margin-top:4px;">Scheduling live updates are active.</div>
        </div>
        <span class="tk-badge primary"><?= e((string)count($scheduleAgencyGroups)) ?> Agencies</span>
      </div>

      <div class="schedule-browser-card">
        <div class="schedule-browser-surface">
          <div class="schedule-browser-copy">
            <div>
              <div class="small">Current Agency Context</div>
              <strong style="font-size:20px; line-height:1.2;"><?= e($selectedAgencyName) ?></strong>
            </div>

            <div class="schedule-browser-meta">
              <span class="tk-badge"><?= e('Viewing Dates: ' . $periodLabel) ?></span>
              <span class="tk-badge"><?= e('PC Period: ' . $displayedSchedulePcPeriodLabel) ?></span>
              <span class="tk-badge"><?= e((string)$displayedScheduleSummary['total_rows']) ?> Schedule Rows</span>
              <span class="tk-badge primary"><?= e((string)$displayedScheduleSummary['total_employees']) ?> Employees</span>
            </div>

            <?php if ($showScheduleRejectionNotice): ?>
              <div class="small approval-review-note" style="margin-top:10px;">
                <?php if ($scheduleRejectedBy !== ''): ?>
                  <div><strong>Rejected by:</strong> <?= e($scheduleRejectedBy) ?></div>
                <?php endif; ?>
                <div><strong>Rejection Reason:</strong> <?= e($scheduleRejectionRemarks) ?></div>
              </div>
            <?php endif; ?>

            <?php if ($showScheduleFinalApprovalNotice): ?>
              <div class="small approval-review-note is-approved" style="margin-top:10px;">
                <?php if ($scheduleFinalApprovedBy !== ''): ?>
                  <div><strong>Approved by:</strong> <?= e($scheduleFinalApprovedBy) ?></div>
                <?php endif; ?>
                <div><strong>Approval Remarks:</strong> <?= e($scheduleFinalApprovalRemarks) ?></div>
              </div>
            <?php endif; ?>

            <?php if ($showScheduleFirstApprovalNotice): ?>
              <div class="small approval-review-note is-forwarded" style="margin-top:10px;">
                <?php if ($scheduleFirstApprovedBy !== ''): ?>
                  <div><strong><?= e($isSelectedSecuritySchedule ? 'Security Head' : 'BU Operation') ?>:</strong> <?= e($scheduleFirstApprovedBy) ?></div>
                <?php endif; ?>
                <div><strong>Review Remarks:</strong> <?= e($scheduleFirstApprovalRemarks) ?></div>
              </div>
            <?php endif; ?>
          </div>

          <button
            class="schedule-browser-open"
            type="button"
            data-open-modal="scheduleBrowserModal"
            <?= empty($agencies) ? 'disabled' : '' ?>
          >Open Agency Schedule Viewer</button>
        </div>

        <div class="schedule-browser-dashboard">
          <button
            class="schedule-browser-dashboard-card is-draft"
            type="button"
            data-open-modal="scheduleBrowserModal"
            data-schedule-status-filter="draft"
            data-schedule-status-label="New Uploads / Drafts"
          >
            <div class="small">New Uploads / Drafts</div>
            <div class="schedule-browser-dashboard-value"><?= e((string)($scheduleViewerStatusCounts['draft'] ?? 0)) ?></div>
            <div class="small">Schedule periods with uploaded rows that still need submission.</div>
          </button>

          <button
            class="schedule-browser-dashboard-card is-submitted<?= $canOperationApprovalRole && (int)($scheduleViewerStatusCounts['submitted'] ?? 0) > 0 ? ' has-alert' : '' ?>"
            type="button"
            data-open-modal="scheduleBrowserModal"
            data-schedule-status-filter="agency_submitted"
            data-schedule-status-label="Waiting for First Review"
          >
            <div class="small">Waiting for First Review</div>
            <div class="schedule-browser-dashboard-value"><?= e((string)($scheduleViewerStatusCounts['submitted'] ?? 0)) ?></div>
            <div class="small">Submitted periods that still need BU Operation or Security Head review.</div>
          </button>

          <button
            class="schedule-browser-dashboard-card is-operation<?= $canBuHeadFinalApprovalRole && (int)($scheduleViewerStatusCounts['operation_approved'] ?? 0) > 0 ? ' has-alert' : '' ?>"
            type="button"
            data-open-modal="scheduleBrowserModal"
            data-schedule-status-filter="operation_approved"
            data-schedule-status-label="Waiting for BU Head"
          >
            <div class="small">Waiting for BU Head</div>
            <div class="schedule-browser-dashboard-value"><?= e((string)($scheduleViewerStatusCounts['operation_approved'] ?? 0)) ?></div>
            <div class="small">Periods approved by BU Operation or Security Head and now waiting for BU Head.</div>
          </button>

          <button
            class="schedule-browser-dashboard-card is-approved"
            type="button"
            data-open-modal="scheduleBrowserModal"
            data-schedule-status-filter="bu_head_approved"
            data-schedule-status-label="Approved Periods"
          >
            <div class="small">Approved Periods</div>
            <div class="schedule-browser-dashboard-value"><?= e((string)($scheduleViewerStatusCounts['approved'] ?? 0)) ?></div>
            <div class="small">Agency schedule periods already cleared and ready for payroll preparation.</div>
          </button>
        </div>

        <?php if ($scheduleViewerReminder !== null): ?>
          <div class="schedule-browser-reminder is-<?= e((string)($scheduleViewerReminder['tone'] ?? 'draft')) ?>">
            <div class="small">Reminder Dashboard</div>
            <strong><?= e((string)($scheduleViewerReminder['title'] ?? 'Schedule reminder')) ?></strong>
            <div class="small"><?= e((string)($scheduleViewerReminder['body'] ?? '')) ?></div>
          </div>
        <?php endif; ?>

        <?php if (empty($agencies)): ?>
          <div class="field-hint">No agencies are available for this account yet.</div>
        <?php elseif ($needsAgencySelection): ?>
          <div class="field-hint">Open the agency viewer first, then choose which agency schedule period you want to load.</div>
        <?php elseif (empty($schedules)): ?>
          <div class="timekeeping-empty">
            <div style="font-weight:800; margin-bottom:6px;">No schedules found</div>
            <?php if ($employeeId): ?>
              <div class="small">No schedule records were found for <?= e($selectedEmployeeName) ?> within the selected date range.</div>
            <?php else: ?>
              <div class="small">No schedule records were found for the selected agency and date range.</div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="field-hint">
            Open the viewer to see the agency list first, then click <strong>View</strong> to inspect the employee schedules for the loaded agency.
          </div>
          <?php if ($hasMixedSchedulePcPeriod): ?>
            <div class="field-hint">Some schedule rows use different PC dates, so the viewer keeps the detail grouped by employee inside the agency view.</div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<div class="modal-overlay" id="scheduleBrowserModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Agency Schedule Viewer</h3>
        <div class="small">Choose an agency, then open its schedule directly without changing the page filter.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <div class="modal-body" id="scheduleBrowserModalBody">
      <?php if (!empty($scheduleAgencyGroups)): ?>
        <div class="schedule-browser-filter-state" id="scheduleBrowserStatusFilterState">
          <div>
            <strong id="scheduleBrowserStatusFilterTitle">Filtered Schedule Periods</strong>
            <div class="small" id="scheduleBrowserStatusFilterSummary">Showing selected workflow stage.</div>
          </div>
          <button class="btn" type="button" id="scheduleBrowserStatusFilterClear">Show All Periods</button>
        </div>

        <?php if (!empty($scheduleBrowserPeriods)): ?>
          <div class="schedule-browser-period-list" id="scheduleBrowserApprovalPeriods">
            <?php foreach ($scheduleBrowserPeriods as $approvalPeriod): ?>
              <?php
                $periodAgencyId = (int)($approvalPeriod['agency_id'] ?? 0);
                $periodBuildingId = (int)($approvalPeriod['building_id'] ?? 0);
                $periodFrom = trim((string)($approvalPeriod['period_start'] ?? ''));
                $periodTo = trim((string)($approvalPeriod['period_end'] ?? ''));
                $periodAgencyName = trim((string)($approvalPeriod['agency_name'] ?? 'Agency'));
                $periodBuildingName = trim((string)($approvalPeriod['building_name'] ?? ''));
                $periodBuildingChoices = [];
                if ($periodAgencyId > 0 && $periodFrom !== '' && $periodTo !== '') {
                  foreach ($viewerSchedules as $periodScheduleRow) {
                    $rowAgencyId = (int)($periodScheduleRow['agency_id'] ?? 0);
                    $rowBuildingId = (int)($periodScheduleRow['building_id'] ?? 0);
                    $rowWorkDate = trim((string)($periodScheduleRow['work_date'] ?? ''));
                    if ($rowAgencyId !== $periodAgencyId || $rowBuildingId <= 0 || $rowWorkDate === '') {
                      continue;
                    }
                    if ($rowWorkDate < $periodFrom || $rowWorkDate > $periodTo) {
                      continue;
                    }

                    if (!isset($periodBuildingChoices[$rowBuildingId])) {
                      $choiceName = trim((string)($periodScheduleRow['building_name'] ?? ''));
                      if ($choiceName === '') {
                        $choiceName = (string)($buildingNamesById[$rowBuildingId] ?? ('Building #' . $rowBuildingId));
                      }
                      $periodBuildingChoices[$rowBuildingId] = [
                        'id' => $rowBuildingId,
                        'name' => $choiceName,
                        'rows' => 0,
                      ];
                    }
                    $periodBuildingChoices[$rowBuildingId]['rows']++;
                  }
                  ksort($periodBuildingChoices);
                }
                if ($periodBuildingId <= 0 && count($periodBuildingChoices) === 1) {
                  $onlyPeriodBuilding = reset($periodBuildingChoices);
                  if (is_array($onlyPeriodBuilding)) {
                    $periodBuildingId = (int)($onlyPeriodBuilding['id'] ?? 0);
                    $periodBuildingName = trim((string)($onlyPeriodBuilding['name'] ?? $periodBuildingName));
                  }
                }
                $periodTitle = $periodAgencyName !== '' ? $periodAgencyName : 'Agency';
                if ($periodBuildingName !== '') {
                  $periodTitle .= ' (' . $periodBuildingName . ')';
                }
                $periodStage = strtolower(trim((string)($approvalPeriod['workflow_stage'] ?? 'draft')));
                $periodLabelText = (string)($approvalPeriod['workflow_label'] ?? 'Draft');
                $periodDetailTemplateId = 'scheduleAgencyTemplate-' . $periodAgencyId;
                $canSubmitPeriodApproval = $canSubmitApprovalRole
                  && $periodStage === 'draft'
                  && $periodAgencyId > 0
                  && $periodFrom !== ''
                  && $periodTo !== '';
                $canApprovePeriodApproval = $canOperationApprovalRole
                  && $periodStage === 'agency_submitted'
                  && $periodAgencyId > 0
                  && $periodBuildingId > 0
                  && $periodFrom !== ''
                  && $periodTo !== '';
                $canFinalApprovePeriodApproval = ($canBuHeadFinalApprovalRole || $canSecurityHeadFinalApprovalRole)
                  && (
                    ($canBuHeadFinalApprovalRole && $periodStage === 'operation_approved') ||
                    ($canSecurityHeadFinalApprovalRole && $periodStage === 'agency_submitted')
                  )
                  && $periodAgencyId > 0
                  && $periodBuildingId > 0
                  && $periodFrom !== ''
                  && $periodTo !== '';
                $periodFinalApprovalLabel = $canSecurityHeadFinalApprovalRole ? 'Security Head' : 'BU Head';
                $canRejectPeriodApproval = $periodAgencyId > 0
                  && $periodBuildingId > 0
                  && $periodFrom !== ''
                  && $periodTo !== ''
                  && (
                    ($canOperationApprovalRole && $periodStage === 'agency_submitted') ||
                    ($canBuHeadFinalApprovalRole && $periodStage === 'operation_approved') ||
                    ($canSecurityHeadFinalApprovalRole && $periodStage === 'agency_submitted')
                  );
                $periodSubtitleParts = [];
                if ($periodFrom !== '' && $periodTo !== '') {
                  $periodSubtitleParts[] = 'Period: ' . $fmtDate($periodFrom) . ' to ' . $fmtDate($periodTo);
                }
                if ($periodBuildingName !== '') {
                  $periodSubtitleParts[] = 'Building: ' . $periodBuildingName;
                }
                $periodDetailSubtitle = $periodSubtitleParts !== []
                  ? implode(' | ', $periodSubtitleParts)
                  : 'Selected schedule period.';
                $periodRejectionRemarks = trim((string)($approvalPeriod['remarks'] ?? ''));
                $periodRejectedBy = trim((string)($approvalPeriod['reviewed_by_name'] ?? ''));
                $showPeriodRejectionNotice =
                  $periodStage !== 'bu_head_approved'
                  && trim((string)($approvalPeriod['reviewed_at'] ?? '')) !== ''
                  && $periodRejectionRemarks !== '';
                $periodFinalApprovalRemarks = trim((string)($approvalPeriod['final_approval_remarks'] ?? ''));
                $periodFinalApprovedBy = trim((string)($approvalPeriod['final_approved_by_name'] ?? ''));
                $showPeriodFinalApprovalNotice =
                  $canViewFinalApprovalRemarks
                  && $periodStage === 'bu_head_approved'
                  && trim((string)($approvalPeriod['bu_head_approved_at'] ?? '')) !== ''
                  && $periodFinalApprovalRemarks !== '';
                $periodFirstApprovalRemarks = trim((string)($approvalPeriod['operation_approval_remarks'] ?? ''));
                $periodFirstApprovedBy = trim((string)($approvalPeriod['operation_approved_by_name'] ?? ''));
                $periodIsSecurity = strtolower(trim((string)($approvalPeriod['category'] ?? ''))) === 'security';
                $showPeriodFirstApprovalNotice =
                  $canViewFinalApprovalRemarks
                  && in_array($periodStage, ['operation_approved', 'bu_head_approved'], true)
                  && trim((string)($approvalPeriod['operation_approved_at'] ?? '')) !== ''
                  && $periodFirstApprovalRemarks !== '';
              ?>
              <div
                class="schedule-browser-period-item"
                data-schedule-workflow-stage="<?= e($periodStage) ?>"
                data-schedule-has-rows="1"
              >
                <div class="schedule-browser-item-head">
                  <div class="schedule-browser-item-title"><?= e($periodTitle) ?></div>
                  <div class="schedule-browser-item-meta">
                    <span class="tk-badge"><?= e($fmtDate($periodFrom) . ' to ' . $fmtDate($periodTo)) ?></span>
                    <span class="tk-badge"><?= e((string)($approvalPeriod['schedule_rows'] ?? 0)) ?> Schedule Rows</span>
                    <span class="tk-badge primary"><?= e((string)($approvalPeriod['schedule_employees'] ?? 0)) ?> Employees</span>
                    <span class="tk-badge success"><?= e($periodLabelText) ?></span>
                  </div>
                  <?php if ($showPeriodRejectionNotice): ?>
                    <div class="small approval-review-note" style="margin-top:8px;">
                      <?php if ($periodRejectedBy !== ''): ?>
                        <div><strong>Rejected by:</strong> <?= e($periodRejectedBy) ?></div>
                      <?php endif; ?>
                      <div><strong>Rejection Reason:</strong> <?= e($periodRejectionRemarks) ?></div>
                    </div>
                  <?php endif; ?>
                  <?php if ($showPeriodFinalApprovalNotice): ?>
                    <div class="small approval-review-note is-approved" style="margin-top:8px;">
                      <?php if ($periodFinalApprovedBy !== ''): ?>
                        <div><strong>Approved by:</strong> <?= e($periodFinalApprovedBy) ?></div>
                      <?php endif; ?>
                      <div><strong>Approval Remarks:</strong> <?= e($periodFinalApprovalRemarks) ?></div>
                    </div>
                  <?php endif; ?>
                  <?php if ($showPeriodFirstApprovalNotice): ?>
                    <div class="small approval-review-note is-forwarded" style="margin-top:8px;">
                      <?php if ($periodFirstApprovedBy !== ''): ?>
                        <div><strong><?= e($periodIsSecurity ? 'Security Head' : 'BU Operation') ?>:</strong> <?= e($periodFirstApprovedBy) ?></div>
                      <?php endif; ?>
                      <div><strong>Review Remarks:</strong> <?= e($periodFirstApprovalRemarks) ?></div>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="schedule-browser-item-actions">
                  <?php if ($canSubmitPeriodApproval && $periodBuildingId > 0): ?>
                    <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit this imported period to BU Operation?">
                      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                      <input type="hidden" name="agency_id" value="<?= e((string)$periodAgencyId) ?>">
                      <input type="hidden" name="building_id" value="<?= e((string)$periodBuildingId) ?>">
                      <input type="hidden" name="from" value="<?= e($periodFrom) ?>">
                      <input type="hidden" name="to" value="<?= e($periodTo) ?>">
                      <input type="hidden" name="return_to" value="timekeeping">
                      <button class="btn primary" type="submit">Submit for Approval</button>
                    </form>
                  <?php elseif ($canSubmitPeriodApproval && !empty($periodBuildingChoices)): ?>
                    <div class="schedule-browser-building-picker" aria-label="Select building to submit">
                      <?php foreach ($periodBuildingChoices as $periodBuildingChoice): ?>
                        <?php
                          $choiceBuildingId = (int)($periodBuildingChoice['id'] ?? 0);
                          $choiceBuildingName = trim((string)($periodBuildingChoice['name'] ?? ''));
                          $choiceRows = (int)($periodBuildingChoice['rows'] ?? 0);
                          if ($choiceBuildingId <= 0) {
                            continue;
                          }
                          if ($choiceBuildingName === '') {
                            $choiceBuildingName = 'Building #' . $choiceBuildingId;
                          }
                          $choiceButtonLabel = 'Submit ' . $choiceBuildingName;
                          if ($choiceRows > 0) {
                            $choiceButtonLabel .= ' (' . $choiceRows . ')';
                          }
                        ?>
                        <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit this imported period to BU Operation?">
                          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                          <input type="hidden" name="agency_id" value="<?= e((string)$periodAgencyId) ?>">
                          <input type="hidden" name="building_id" value="<?= e((string)$choiceBuildingId) ?>">
                          <input type="hidden" name="from" value="<?= e($periodFrom) ?>">
                          <input type="hidden" name="to" value="<?= e($periodTo) ?>">
                          <input type="hidden" name="return_to" value="timekeeping">
                          <button class="btn primary" type="submit"><?= e($choiceButtonLabel) ?></button>
                        </form>
                      <?php endforeach; ?>
                    </div>
                  <?php elseif ($canSubmitPeriodApproval): ?>
                    <span class="tk-badge muted">Select one building to submit</span>
                  <?php endif; ?>

                  <?php if ($canApprovePeriodApproval): ?>
                    <button
                      class="btn primary"
                      type="button"
                      data-open-modal="scheduleReviewRemarksModal"
                      data-review-action="<?= e(Response::url('/attendance/operation-approve')) ?>"
                      data-review-agency-id="<?= e((string)$periodAgencyId) ?>"
                      data-review-building-id="<?= e((string)$periodBuildingId) ?>"
                      data-review-from="<?= e($periodFrom) ?>"
                      data-review-to="<?= e($periodTo) ?>"
                      data-review-title="Approve Schedule Period"
                      data-review-subtitle="Add approval remarks before sending this schedule period forward."
                      data-review-placeholder="Add approval remarks, minimum 5 words."
                      data-review-submit-label="Approve as BU Operation"
                      data-review-tone="primary"
                    >Approve as BU Operation</button>
                  <?php endif; ?>

                  <?php if ($canFinalApprovePeriodApproval): ?>
                    <button
                      class="btn primary"
                      type="button"
                      data-open-modal="scheduleReviewRemarksModal"
                      data-review-action="<?= e(Response::url('/attendance/bu-head-approve')) ?>"
                      data-review-agency-id="<?= e((string)$periodAgencyId) ?>"
                      data-review-building-id="<?= e((string)$periodBuildingId) ?>"
                      data-review-from="<?= e($periodFrom) ?>"
                      data-review-to="<?= e($periodTo) ?>"
                      data-review-title="<?= e($periodFinalApprovalLabel === 'Security Head' ? 'Approve Security Schedule Period' : 'Final Approve Schedule Period') ?>"
                      data-review-subtitle="<?= e($periodFinalApprovalLabel === 'Security Head' ? 'Add Security Head remarks before sending this period to BU Head.' : 'Add final approval remarks before clearing this period for payroll.') ?>"
                      data-review-placeholder="Add approval remarks, minimum 5 words."
                      data-review-submit-label="<?= e($periodFinalApprovalLabel === 'Security Head' ? 'Approve and Send to BU Head' : 'Final Approve as BU Head') ?>"
                      data-review-tone="primary"
                    ><?= e($periodFinalApprovalLabel === 'Security Head' ? 'Approve and Send to BU Head' : 'Final Approve as BU Head') ?></button>
                  <?php endif; ?>

                  <?php if ($canRejectPeriodApproval): ?>
                    <button
                      class="btn danger"
                      type="button"
                      data-open-modal="scheduleReviewRemarksModal"
                      data-review-action="<?= e(Response::url('/attendance/bu-head-reject')) ?>"
                      data-review-agency-id="<?= e((string)$periodAgencyId) ?>"
                      data-review-building-id="<?= e((string)$periodBuildingId) ?>"
                      data-review-from="<?= e($periodFrom) ?>"
                      data-review-to="<?= e($periodTo) ?>"
                      data-review-title="Reject Schedule Period"
                      data-review-subtitle="Add rejection remarks before returning this schedule period to draft."
                      data-review-placeholder="Add rejection remarks, minimum 5 words."
                      data-review-submit-label="Reject / Return to Draft"
                      data-review-tone="danger"
                    >Reject / Return to Draft</button>
                  <?php endif; ?>

                  <button
                    class="btn primary"
                    type="button"
                    data-open-modal="scheduleAgencyDetailModal"
                    data-detail-template="<?= e($periodDetailTemplateId) ?>"
                    data-detail-title="<?= e($periodTitle) ?>"
                    data-detail-subtitle="<?= e($periodDetailSubtitle) ?>"
                    data-detail-period-from="<?= e($periodFrom) ?>"
                    data-detail-period-to="<?= e($periodTo) ?>"
                    data-detail-building-id="<?= e((string)$periodBuildingId) ?>"
                    data-detail-building-name="<?= e($periodBuildingName) ?>"
                  >View Schedule</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="schedule-browser-list">
          <?php foreach ($scheduleAgencyGroups as $agencyGroup): ?>
            <?php
              $modalAgencyId = (int)($agencyGroup['agency_id'] ?? 0);
              $modalBuildingId = (int)($agencyGroup['building_id'] ?? 0);
              $modalAgencyLabel = (string)($agencyGroup['agency_name'] ?? 'Agency');
              $modalBuildingName = trim((string)($agencyGroup['building_name'] ?? ''));
              $modalSummary = $agencyGroup['summary'] ?? ['total_rows' => 0, 'total_employees' => 0];
              $modalWorkflowLabel = (string)($agencyGroup['workflow_label'] ?? 'No Schedules');
              $modalWorkflowStage = strtolower(trim((string)($agencyGroup['workflow_stage'] ?? 'draft')));
              $modalWorkflowBadgeClass = $hasScheduleDateRange ? 'success' : 'muted';
              $detailTemplateId = 'scheduleAgencyTemplate-' . $modalAgencyId;
              $isCurrentModalAgency = !empty($agencyId) && $modalAgencyId === (int)$agencyId;
              $hasReviewableBuildingScope = $modalBuildingId > 0;
              $buildingChoiceLinks = [];
              $rowBuildingIds = array_keys((array)($agencyGroup['row_building_ids'] ?? []));
              $rowBuildingIds = array_values(array_filter(array_map('intval', $rowBuildingIds), static fn(int $id): bool => $id > 0));
              sort($rowBuildingIds);
              $modalSchedulePeriodCount = count($rowBuildingIds) > 0 ? count($rowBuildingIds) : 1;
              foreach ($rowBuildingIds as $choiceBuildingId) {
                $choiceQuery = [
                  'agency_id' => $modalAgencyId,
                  'building_id' => $choiceBuildingId,
                ];
                if ($from !== '') {
                  $choiceQuery['from'] = $from;
                }
                if ($to !== '') {
                  $choiceQuery['to'] = $to;
                }
                $choiceName = trim((string)(
                  $agencyGroup['row_building_names'][$choiceBuildingId]
                  ?? ($buildingNamesById[$choiceBuildingId] ?? '')
                ));
                if ($choiceName === '') {
                  $choiceName = 'Building #' . $choiceBuildingId;
                }
                $choiceRows = (int)($agencyGroup['row_building_counts'][$choiceBuildingId] ?? 0);
                $buildingChoiceLinks[] = [
                  'href' => Response::url($scheduleFilterPath) . '?' . http_build_query($choiceQuery),
                  'label' => $choiceName,
                  'rows' => $choiceRows,
                ];
              }
            ?>
            <div
              class="schedule-browser-item"
              data-schedule-workflow-stage="<?= e($modalWorkflowStage) ?>"
              data-schedule-has-rows="<?= ((int)($modalSummary['total_rows'] ?? 0) > 0) ? '1' : '0' ?>"
              data-schedule-period-count="<?= e((string)$modalSchedulePeriodCount) ?>"
            >
              <div class="schedule-browser-item-head">
                <div class="schedule-browser-item-title"><?= e($modalAgencyLabel) ?></div>
                <div class="small">
                  Agency ID: <?= e((string)$modalAgencyId) ?>
                  <?php if ($modalBuildingName !== ''): ?>
                    | Building: <?= e($modalBuildingName) ?>
                  <?php endif; ?>
                </div>

                <div class="schedule-browser-item-meta">
                  <?php if ((int)($modalSummary['total_rows'] ?? 0) > 0): ?>
                    <span class="tk-badge"><?= e((string)($agencyGroup['pc_period_label'] ?? 'No PC period yet')) ?></span>
                    <span class="tk-badge"><?= e((string)($modalSummary['total_rows'] ?? 0)) ?> Schedule Rows</span>
                    <span class="tk-badge primary"><?= e((string)($modalSummary['total_employees'] ?? 0)) ?> Employees</span>
                    <span class="tk-badge <?= e($modalWorkflowBadgeClass) ?>"><?= e($modalWorkflowLabel) ?></span>
                  <?php else: ?>
                    <span class="tk-badge muted">No schedules in period</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="schedule-browser-item-actions">
                <?php if ($isCurrentModalAgency && $hasReviewableBuildingScope && $canSubmitApproval): ?>
                  <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit this imported period to BU Operation?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
                    <input type="hidden" name="building_id" value="<?= e((string)$modalBuildingId) ?>">
                    <input type="hidden" name="from" value="<?= e((string)$from) ?>">
                    <input type="hidden" name="to" value="<?= e((string)$to) ?>">
                    <input type="hidden" name="return_to" value="timekeeping">
                    <button class="btn primary" type="submit">Submit for Approval</button>
                  </form>
                <?php endif; ?>

                <?php if ($isCurrentModalAgency && $hasReviewableBuildingScope && $canApproveApproval): ?>
                  <button
                    class="btn primary"
                    type="button"
                    data-open-modal="scheduleReviewRemarksModal"
                    data-review-action="<?= e(Response::url('/attendance/operation-approve')) ?>"
                    data-review-agency-id="<?= e((string)$agencyId) ?>"
                    data-review-building-id="<?= e((string)$modalBuildingId) ?>"
                    data-review-from="<?= e((string)$from) ?>"
                    data-review-to="<?= e((string)$to) ?>"
                    data-review-title="Approve Schedule Period"
                    data-review-subtitle="Add approval remarks before sending this schedule period forward."
                    data-review-placeholder="Add approval remarks, minimum 5 words."
                    data-review-submit-label="Approve as BU Operation"
                    data-review-tone="primary"
                  >Approve as BU Operation</button>
                <?php endif; ?>

                <?php if ($isCurrentModalAgency && $hasReviewableBuildingScope && $canFinalApproveApproval): ?>
                  <button
                    class="btn primary"
                    type="button"
                    data-open-modal="scheduleReviewRemarksModal"
                    data-review-action="<?= e(Response::url('/attendance/bu-head-approve')) ?>"
                    data-review-agency-id="<?= e((string)$agencyId) ?>"
                    data-review-building-id="<?= e((string)$modalBuildingId) ?>"
                    data-review-from="<?= e((string)$from) ?>"
                    data-review-to="<?= e((string)$to) ?>"
                    data-review-title="<?= e($scheduleFinalApprovalLabel === 'Security Head' ? 'Approve Security Schedule Period' : 'Final Approve Schedule Period') ?>"
                    data-review-subtitle="<?= e($scheduleFinalApprovalLabel === 'Security Head' ? 'Add Security Head remarks before sending this period to BU Head.' : 'Add final approval remarks before clearing this period for payroll.') ?>"
                    data-review-placeholder="Add approval remarks, minimum 5 words."
                    data-review-submit-label="<?= e($scheduleFinalApprovalLabel === 'Security Head' ? 'Approve and Send to BU Head' : 'Final Approve as BU Head') ?>"
                    data-review-tone="primary"
                  ><?= e($scheduleFinalApprovalLabel === 'Security Head' ? 'Approve and Send to BU Head' : 'Final Approve as BU Head') ?></button>
                <?php endif; ?>

                <?php if ($isCurrentModalAgency && $hasReviewableBuildingScope && $canRejectApproval): ?>
                  <button
                    class="btn danger"
                    type="button"
                    data-open-modal="scheduleReviewRemarksModal"
                    data-review-action="<?= e(Response::url('/attendance/bu-head-reject')) ?>"
                    data-review-agency-id="<?= e((string)$agencyId) ?>"
                    data-review-building-id="<?= e((string)$modalBuildingId) ?>"
                    data-review-from="<?= e((string)$from) ?>"
                    data-review-to="<?= e((string)$to) ?>"
                    data-review-title="Reject Schedule Period"
                    data-review-subtitle="Add rejection remarks before returning this schedule period to draft."
                    data-review-placeholder="Add rejection remarks, minimum 5 words."
                    data-review-submit-label="Reject / Return to Draft"
                    data-review-tone="danger"
                  >Reject / Return to Draft</button>
                <?php endif; ?>

                <?php if ($isCurrentModalAgency && !$hasReviewableBuildingScope && $hasScheduleDateRange && (int)($modalSummary['total_rows'] ?? 0) > 0 && ($canSubmitApprovalRole || $canOperationApprovalRole || $canBuHeadFinalApprovalRole)): ?>
                  <?php if (!empty($buildingChoiceLinks)): ?>
                    <div class="schedule-browser-building-picker" aria-label="Select building to review">
                      <?php foreach ($buildingChoiceLinks as $buildingChoice): ?>
                        <a class="btn" href="<?= e((string)$buildingChoice['href']) ?>">
                          <?= e((string)$buildingChoice['label']) ?>
                          <?php if ((int)$buildingChoice['rows'] > 0): ?>
                            (<?= e((string)$buildingChoice['rows']) ?>)
                          <?php endif; ?>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="tk-badge muted">Select one building to review</span>
                  <?php endif; ?>
                <?php endif; ?>

                <button
                  class="btn primary"
                  type="button"
                  data-open-modal="scheduleAgencyDetailModal"
                  data-detail-template="<?= e($detailTemplateId) ?>"
                  data-detail-title="<?= e($modalAgencyLabel) ?>"
                  data-detail-subtitle="<?= e('PC Period: ' . (string)($agencyGroup['pc_period_label'] ?? 'No PC period yet')) ?>"
                >View</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="schedule-browser-empty-filter" id="scheduleBrowserStatusFilterEmpty">
          <div style="font-weight:800; margin-bottom:6px;">No matching schedule periods</div>
          <div class="small">No agency schedule periods match this workflow stage.</div>
        </div>
      <?php else: ?>
        <div class="timekeeping-empty">
          <div style="font-weight:800; margin-bottom:6px;">No agencies found</div>
          <div class="small">There are no agencies available to list in this viewer yet.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal-overlay" id="scheduleReviewRemarksModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <form method="post" id="scheduleReviewRemarksForm">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="scheduleReviewRemarksTitle">Schedule Remarks</h3>
          <div class="small" id="scheduleReviewRemarksSubtitle">Add remarks before continuing.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" id="scheduleReviewRemarksAgencyId">
        <input type="hidden" name="building_id" id="scheduleReviewRemarksBuildingId">
        <input type="hidden" name="from" id="scheduleReviewRemarksFrom">
        <input type="hidden" name="to" id="scheduleReviewRemarksTo">
        <input type="hidden" name="return_to" value="timekeeping">

        <label for="scheduleReviewRemarksText">Remarks</label>
        <textarea class="input" name="remarks" id="scheduleReviewRemarksText" rows="5" placeholder="Add remarks, minimum 5 words." required></textarea>
        <div class="field-hint">Please include at least 5 words so the review decision has a clear audit trail.</div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit" id="scheduleReviewRemarksSubmit">Continue</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="scheduleAgencyDetailModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="scheduleAgencyDetailTitle">Agency Schedule</h3>
        <div class="small" id="scheduleAgencyDetailSubtitle">Selected agency schedule rows.</div>
      </div>
      <div class="schedule-detail-header-actions">
        <button class="schedule-filter-trigger" type="button" data-open-modal="scheduleAgencyFilterModal">
          <span>Filter</span>
          <span class="schedule-filter-trigger-badge" id="scheduleAgencyFilterCount">0</span>
        </button>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>
    </div>

    <div class="modal-body">
      <div class="schedule-detail-filter-state" id="scheduleAgencyFilterState">
        <div class="schedule-detail-filter-state-copy">
          <strong>Filters Applied</strong>
          <div class="small" id="scheduleAgencyFilterSummary">No filters applied.</div>
        </div>
        <button class="btn" type="button" id="scheduleAgencyFilterClearInline">Clear Filters</button>
      </div>

      <div id="scheduleAgencyDetailBody">
        <div class="timekeeping-empty">
          <div class="small">Select an agency from the schedule viewer first.</div>
        </div>
      </div>
    </div>

    <div class="modal-actions">
      <button class="btn" type="button" data-open-modal="scheduleBrowserModal">Back to Agency List</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="scheduleAgencyFilterModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Filter Schedule</h3>
        <div class="small">Refine the current agency schedule without leaving the detail view.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form class="schedule-filter-form" id="scheduleAgencyFilterForm">
      <div class="modal-body">
        <div class="schedule-filter-grid">
          <div>
            <label for="scheduleAgencyFilterEmployee">Employee</label>
            <select class="input" id="scheduleAgencyFilterEmployee">
              <option value="">All employees</option>
            </select>
          </div>
          <div>
            <label for="scheduleAgencyFilterBuilding">Building</label>
            <select class="input" id="scheduleAgencyFilterBuilding">
              <option value="">All buildings</option>
            </select>
          </div>
        </div>

        <div class="field-hint">Choose an employee, a building, or both to narrow the schedule list shown in the agency detail modal.</div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" id="scheduleAgencyFilterClear">Clear</button>
        <button class="btn primary" type="submit">Apply Filters</button>
      </div>
    </form>
  </div>
</div>

<div hidden aria-hidden="true" id="scheduleTemplatesLive">
  <?php foreach ($scheduleAgencyGroups as $agencyGroup): ?>
    <?php
      $detailTemplateId = 'scheduleAgencyTemplate-' . (int)($agencyGroup['agency_id'] ?? 0);
      $agencyWorkflowStage = (string)($agencyGroup['workflow_stage'] ?? 'draft');
      $agencySchedulesLocked = in_array($agencyWorkflowStage, $scheduleLockedStages, true);
      $canManageAgencySchedules = $canManageSchedules && !$agencySchedulesLocked;
    ?>
    <template id="<?= e($detailTemplateId) ?>">
      <?php if (!empty($agencyGroup['employee_groups'])): ?>
        <div class="schedule-detail-shell">
          <div class="schedule-detail-summary">
            <div class="timekeeping-mini-stat">
              <div class="small">Agency</div>
              <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e((string)($agencyGroup['agency_name'] ?? 'Agency')) ?></div>
            </div>

            <div class="timekeeping-mini-stat">
              <div class="small">Employees</div>
              <div class="timekeeping-mini-stat-value" data-schedule-summary="employees" style="font-size:16px;"><?= e((string)(($agencyGroup['summary']['total_employees'] ?? 0))) ?></div>
            </div>

            <div class="timekeeping-mini-stat">
              <div class="small">Positions</div>
              <div class="timekeeping-mini-stat-value" data-schedule-summary="positions" style="font-size:16px;"><?= e((string)(($agencyGroup['summary']['total_positions'] ?? 0))) ?></div>
              <div class="small" data-schedule-summary="position-names" style="margin-top:4px; line-height:1.35;"><?= e(implode(' · ', (array)($agencyGroup['summary']['position_breakdown'] ?? []))) ?></div>
            </div>

            <div class="timekeeping-mini-stat">
              <div class="small">Schedule Rows</div>
              <div class="timekeeping-mini-stat-value" data-schedule-summary="rows" style="font-size:16px;"><?= e((string)(($agencyGroup['summary']['total_rows'] ?? 0))) ?></div>
            </div>

            <div class="timekeeping-mini-stat">
              <div class="small">PC From</div>
              <div class="timekeeping-mini-stat-value" data-schedule-summary="pc-from" style="font-size:16px;"><?= e((string)($agencyGroup['pc_from_label'] ?? '-')) ?></div>
            </div>

            <div class="timekeeping-mini-stat">
              <div class="small">PC To</div>
              <div class="timekeeping-mini-stat-value" data-schedule-summary="pc-to" style="font-size:16px;"><?= e((string)($agencyGroup['pc_to_label'] ?? '-')) ?></div>
            </div>
          </div>

          <?php if ($canManageAgencySchedules && $agencyWorkflowStage === 'draft'): ?>
            <form
              class="import-box"
              method="post"
              action="<?= e(Response::url('/timekeeping/update-pc-period')) ?>"
              data-schedule-pc-period-form
            >
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <div data-schedule-pc-period-ids></div>
              <div class="row">
                <div>
                  <label>PC From</label>
                  <input class="input" type="date" name="pc_from" value="<?= e((string)($agencyGroup['pc_from_value'] ?? '')) ?>" required>
                </div>
                <div>
                  <label>PC To</label>
                  <input class="input" type="date" name="pc_to" value="<?= e((string)($agencyGroup['pc_to_value'] ?? '')) ?>" required>
                </div>
              </div>
              <div class="field-hint">
                Updates PC From and PC To for the schedule rows currently visible in this draft modal. Every row date must stay inside the selected PC range.
              </div>
              <div class="modal-actions" style="padding:0; border:0; margin-top:10px;">
                <button class="btn primary" type="submit">Update PC Period</button>
              </div>
            </form>
          <?php endif; ?>

          <div class="schedule-employee-picker" data-schedule-employee-picker>
            <div class="schedule-employee-picker-head">
              <div>
                <div class="small">Employees</div>
                <div class="schedule-employee-picker-title"><?= e((string)($agencyGroup['agency_name'] ?? 'Agency')) ?></div>
              </div>
              <span class="tk-badge primary"><?= e((string)(($agencyGroup['summary']['total_employees'] ?? 0))) ?> Employees</span>
            </div>

            <div class="schedule-employee-list">
              <?php foreach (($agencyGroup['employee_groups'] ?? []) as $pickerGroup): ?>
                <?php
                  $pickerPcPeriodLabel = (string)($pickerGroup['pc_period_label'] ?? 'No PC period yet');
                  $pickerAvatarSrc = $employeePhotoUrl(
                    (string)($pickerGroup['photo_path'] ?? ''),
                    (string)($pickerGroup['employee_name'] ?? ''),
                    (string)($pickerGroup['employee_id'] ?? '')
                  );
                  $pickerPosition = trim((string)($pickerGroup['position_name'] ?? $pickerGroup['position'] ?? ''));
                  $pickerMetaParts = [];
                  if (!empty($pickerGroup['employee_no'])) {
                    $pickerMetaParts[] = 'Employee No: ' . (string)$pickerGroup['employee_no'];
                  }
                  if ($pickerPosition !== '') {
                    $pickerMetaParts[] = 'Position: ' . $pickerPosition;
                  }
                  if (!empty($pickerGroup['building_name'])) {
                    $pickerMetaParts[] = 'Building: ' . (string)$pickerGroup['building_name'];
                  }
                  $pickerMetaParts[] = 'PC Period: ' . $pickerPcPeriodLabel;
                ?>
                <button
                  class="schedule-employee-choice"
                  type="button"
                  data-schedule-employee-select="<?= e((string)($pickerGroup['employee_name'] ?? '')) ?>"
                >
                  <img
                    class="employee-avatar"
                    src="<?= e($pickerAvatarSrc) ?>"
                    alt="<?= e((string)($pickerGroup['employee_name'] ?? 'Employee')) ?> photo"
                  >
                  <span class="schedule-employee-choice-copy">
                    <span class="schedule-employee-choice-name"><?= e((string)($pickerGroup['employee_name'] ?? 'Unknown employee')) ?></span>
                    <span class="schedule-employee-choice-meta"><?= e(implode(' | ', $pickerMetaParts)) ?></span>
                  </span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?php foreach (($agencyGroup['employee_groups'] ?? []) as $group): ?>
            <?php
              $detailPcPeriodLabel = (string)($group['pc_period_label'] ?? 'No PC period yet');
              $groupAvatarSrc = $employeePhotoUrl(
                (string)($group['photo_path'] ?? ''),
                (string)($group['employee_name'] ?? ''),
                (string)($group['employee_id'] ?? '')
              );
              $groupPosition = trim((string)($group['position_name'] ?? $group['position'] ?? ''));
              $groupFilterText = trim(strtolower(
                (string)($group['employee_name'] ?? '') . ' ' .
                (string)($group['employee_no'] ?? '') . ' ' .
                (string)($group['building_name'] ?? '') . ' ' .
                $detailPcPeriodLabel
              ));
            ?>
            <div
              class="import-box schedule-detail-group"
              data-filter-block="<?= e($groupFilterText) ?>"
              data-employee-id="<?= e((string)($group['employee_id'] ?? '')) ?>"
              data-employee-name="<?= e((string)($group['employee_name'] ?? '')) ?>"
            >
              <div class="employee-detail-head">
                <img
                  class="employee-avatar lg"
                  src="<?= e($groupAvatarSrc) ?>"
                  alt="<?= e((string)($group['employee_name'] ?? 'Employee')) ?> photo"
                >
                <div class="employee-detail-copy">
                  <div class="employee-detail-name"><?= e((string)($group['employee_name'] ?? 'Unknown employee')) ?></div>
                  <div class="small">
                    Employee No: <?= e((string)($group['employee_no'] ?? '-')) ?>
                    <?php if ($groupPosition !== ''): ?>
                      | Position: <?= e($groupPosition) ?>
                    <?php endif; ?>
                    <?php if (!empty($group['building_name'])): ?>
                      | Building: <?= e((string)$group['building_name']) ?>
                    <?php endif; ?>
                    | PC Period: <?= e($detailPcPeriodLabel) ?>
                  </div>
                </div>
                <button class="btn" type="button" data-schedule-employee-list>Choose Another Employee</button>
              </div>

              <div class="schedule-detail-table-wrap">
                <table class="table responsive-table no-table-pagination">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Position</th>
                      <th>Rates</th>
                      <th>1st Duty</th>
                      <th>2nd Duty</th>
                      <th>Overtime</th>
                      <th>Remarks</th>
                      <?php if ($canManageSchedules): ?>
                        <th class="timekeeping-action-col">Actions</th>
                      <?php endif; ?>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      $detailRows = $group['rows'] ?? [];
                      if (is_array($detailRows)) {
                        usort($detailRows, static function ($left, $right): int {
                          return strcmp((string)($left['work_date'] ?? ''), (string)($right['work_date'] ?? ''));
                        });
                      } else {
                        $detailRows = [];
                      }
                    ?>
                    <?php foreach ($detailRows as $row): ?>
                      <?php
                        $firstDuty = $fmtTime($row['first_duty_in'] ?? null) . ' - ' . $fmtTime($row['first_duty_out'] ?? null);
                        $secondDuty = $fmtTime($row['second_duty_in'] ?? null) . ' - ' . $fmtTime($row['second_duty_out'] ?? null);
                        $otDuty = $fmtTime($row['overtime_in'] ?? null) . ' - ' . $fmtTime($row['overtime_out'] ?? null);
                        $remarks = trim((string)($row['remarks'] ?? ''));
                        $rowPosition = trim((string)($row['position_name'] ?? $row['position'] ?? ''));
                        $rowDailyRate = (float)($row['daily_rate'] ?? 0);
                        $rowHourlyRate = (float)($row['hourly_rate'] ?? 0);
                        $relieverName = trim((string)($row['reliever_name'] ?? ''));
                        $relieverContact = trim((string)($row['reliever_contact'] ?? ''));
                        $rowAgencyId = (int)($row['agency_id'] ?? 0);
                        $rowBuildingId = (int)($row['building_id'] ?? 0);
                        $rowWorkDate = trim((string)($row['work_date'] ?? ''));
                        $rowPcFrom = trim((string)($row['pc_from'] ?? ''));
                        $rowPcTo = trim((string)($row['pc_to'] ?? ''));
                        $rowLockFrom = $rowPcFrom !== '' ? $rowPcFrom : $rowWorkDate;
                        $rowLockTo = $rowPcTo !== '' ? $rowPcTo : $rowWorkDate;
                        $rowWorkflowStage = $scheduleApprovalStageByScope[
                          $scheduleApprovalScopeKey($rowAgencyId, $rowBuildingId, $rowLockFrom, $rowLockTo)
                        ] ?? $agencyWorkflowStage;
                        $rowScheduleLocked = in_array($rowWorkflowStage, $scheduleLockedStages, true);
                        $canManageScheduleRow = $canManageSchedules && !$rowScheduleLocked;
                        $rowFilterText = trim(strtolower(
                          $fmtDate((string)($row['work_date'] ?? '')) . ' ' .
                          $rowPosition . ' ' .
                          $firstDuty . ' ' .
                          $secondDuty . ' ' .
                          $otDuty . ' ' .
                          $remarks . ' ' .
                          $relieverName . ' ' .
                          $relieverContact
                        ));
                      ?>
                      <tr
                        data-filter-row="<?= e($rowFilterText) ?>"
                        data-schedule-date="<?= e((string)($row['work_date'] ?? '')) ?>"
                        data-schedule-building-id="<?= e((string)((int)($row['building_id'] ?? 0))) ?>"
                        data-schedule-building-name="<?= e((string)($row['building_name'] ?? '')) ?>"
                        data-schedule-position="<?= e($rowPosition) ?>"
                        data-schedule-pc-from="<?= e((string)($row['pc_from'] ?? '')) ?>"
                        data-schedule-pc-to="<?= e((string)($row['pc_to'] ?? '')) ?>"
                      >
                        <td data-label="Date">
                          <?= e($fmtDate((string)($row['work_date'] ?? ''))) ?>
                          <?php if ($relieverName !== ''): ?>
                            <div class="schedule-reliever-note">
                              <span class="tk-badge primary">Reliever</span>
                              <span><?= e($relieverName) ?></span>
                              <?php if ($relieverContact !== ''): ?>
                                <span class="small"><?= e($relieverContact) ?></span>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                        </td>
                        <td data-label="Position"><?= $rowPosition !== '' ? e($rowPosition) : '-' ?></td>
                        <td data-label="Rates">
                          <span class="small">Daily: <?= e(number_format($rowDailyRate, 2)) ?></span><br>
                          <span class="small">Hourly: <?= e(number_format($rowHourlyRate, 2)) ?></span>
                        </td>
                        <td data-label="1st Duty"><span class="tk-badge"><?= e($firstDuty) ?></span></td>
                        <td data-label="2nd Duty"><span class="tk-badge"><?= e($secondDuty) ?></span></td>
                        <td data-label="Overtime"><span class="tk-badge success"><?= e($otDuty) ?></span></td>
                        <td data-label="Remarks"><?= $remarks !== '' ? e($remarks) : '-' ?></td>

                        <?php if ($canManageSchedules): ?>
                          <td data-label="Actions" class="timekeeping-action-cell">
                            <div class="actions row-actions timekeeping-actions">
                            <?php if ($canManageScheduleRow): ?>
                              <button
                                class="btn"
                                type="button"
                                data-open-modal="editScheduleModal"
                                data-id="<?= e((string)($row['id'] ?? '')) ?>"
                                data-employee_id="<?= e((string)($row['employee_id'] ?? '')) ?>"
                                data-work_date="<?= e((string)($row['work_date'] ?? '')) ?>"
                                data-pc_from="<?= e((string)($row['pc_from'] ?? '')) ?>"
                                data-pc_to="<?= e((string)($row['pc_to'] ?? '')) ?>"
                                data-position_name="<?= e((string)($row['position_name'] ?? $row['position'] ?? '')) ?>"
                                data-first_duty_in="<?= e((string)($row['first_duty_in'] ?? '')) ?>"
                                data-first_duty_out="<?= e((string)($row['first_duty_out'] ?? '')) ?>"
                                data-second_duty_in="<?= e((string)($row['second_duty_in'] ?? '')) ?>"
                                data-second_duty_out="<?= e((string)($row['second_duty_out'] ?? '')) ?>"
                                data-overtime_in="<?= e((string)($row['overtime_in'] ?? '')) ?>"
                                data-overtime_out="<?= e((string)($row['overtime_out'] ?? '')) ?>"
                                data-remarks="<?= e($remarks) ?>"
                                data-agency_name="<?= e((string)($row['agency_name'] ?? '')) ?>"
                                data-building_name="<?= e((string)($row['building_name'] ?? '')) ?>"
                              >Edit</button>

                              <form method="post" action="<?= e(Response::url('/timekeeping/remove')) ?>" data-confirm="Remove this schedule row?">
                                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                                <input type="hidden" name="id" value="<?= e((string)($row['id'] ?? '')) ?>">
                                <button class="btn danger" type="submit">Remove</button>
                              </form>
                            <?php else: ?>
                              <span class="tk-badge muted">Locked</span>
                            <?php endif; ?>
                            </div>
                          </td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="schedule-detail-no-match">No matching schedule rows were found for this employee.</div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="timekeeping-empty">
          <div style="font-weight:800; margin-bottom:6px;">No schedules found</div>
          <div class="small">There are no schedule rows for this agency in <?= e($periodLabel) ?>.</div>
        </div>
      <?php endif; ?>
    </template>
  <?php endforeach; ?>
</div>

<?php if ($canManageSchedules): ?>
<div class="modal-overlay" id="scheduleEntryChoiceModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Add Schedule</h3>
        <div class="small">Choose how you want to create schedule records for the selected agency.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <div class="modal-body">
      <div class="schedule-entry-choice-grid">
        <button class="schedule-entry-choice-btn" type="button" data-open-modal="addScheduleModal">
          <strong>Single Schedule</strong>
          <div class="small">Open the manual entry form to create one employee schedule at a time.</div>
        </button>

        <button class="schedule-entry-choice-btn" type="button" data-open-modal="bulkImportScheduleModal" <?= $needsAgencySelection ? 'disabled' : '' ?>>
          <strong>Bulk Import</strong>
          <div class="small">Upload the scheduling template to import multiple schedule rows in one go.</div>
        </button>
      </div>

      <?php if ($needsAgencySelection): ?>
        <div class="field-hint">Choose an <strong>agency</strong> in the page filter first to unlock bulk import.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal-overlay" id="bulkImportScheduleModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Bulk Import Schedule</h3>
        <div class="small">Upload your scheduling template in CSV, XLSX, or XLS format.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/timekeeping/import')) ?>" enctype="multipart/form-data" id="bulkImportScheduleForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <?php if (!empty($agencyId)): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
        <?php endif; ?>

        <div class="import-box">
          <label>Import Files</label>
          <input class="input" type="file" name="schedule_import_file[]" accept=".csv,.xlsx,.xls" multiple required>

          <div class="field-hint">
            Expected columns:
            <strong>Employee ID, Employee Name, Position, Agency, Building, PC From, PC To, Date, In, Out, In, Out, In, Out, Posting</strong>
          </div>

          <div class="field-hint">
            PC From and PC To are treated as <strong>date range fields</strong>, and Date must fall within that range.
            The downloaded template starts the Date column at <strong>1/1/2026</strong>; update it to the actual duty date before importing.
            The <strong>Juan Dela Cruz</strong> row is an example only; replace or delete it before importing.
          </div>

          <div class="field-hint">
            Download a fresh template after adding, updating, or deactivating employees so inactive employees are removed and employee details are current.
          </div>

          <div class="field-hint">
            You may select multiple templates at once. Imported overtime from these templates will flow into <strong>Overtime Approval</strong> under the Timekeeping workflow.
          </div>

          <div class="field-hint">
            Successful imports will also refresh the related <strong>attendance approval draft</strong> for the imported date range so the agency can submit it to <strong>BU Operation</strong> and then <strong>BU Head</strong> for final approval.
          </div>

          <?php if ($needsAgencySelection): ?>
            <div class="field-hint" style="color:#b45309; font-weight:700;">
              You must choose an agency in the filter first before using bulk import.
            </div>
          <?php endif; ?>

          <div style="height:10px"></div>

          <div class="import-actions">
            <button class="btn primary" type="submit" id="bulkImportScheduleSubmit" <?= $needsAgencySelection ? 'disabled' : '' ?>>Import Schedule Files</button>
            <a class="btn" href="<?= e(Response::url('/timekeeping/template') . (!empty($agencyId) ? '?agency_id=' . urlencode((string)$agencyId) : '')) ?>" download>
              Download Template
            </a>
          </div>
        </div>

        <div class="field-hint" style="margin-top:10px;">
          Import note: if the spreadsheet <strong>Building</strong> column contains a valid building name or code, the schedule row will use that location even when it differs from the employee's home building.
        </div>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="addScheduleModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Schedule</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/timekeeping/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="row">
          <div>
            <label>Employee Name</label>
            <select class="input" name="employee_id" id="tk_employee_id" required>
              <option value="">-- select employee --</option>
              <?php foreach ($employees as $emp): ?>
                <?php
                  $empName = trim((string)($emp['last_name'] ?? '') . ', ' . (string)($emp['first_name'] ?? ''));
                  $agencyName = (string)($emp['agency_name'] ?? '');
                  $buildingName = (string)($emp['building_name'] ?? '');
                  $avatarSrc = $employeePhotoUrl((string)($emp['photo_path'] ?? ''), $empName, (string)($emp['id'] ?? ''));
                ?>
                <option
                  value="<?= e((string)($emp['id'] ?? '')) ?>"
                  data-agency-id="<?= e((string)($emp['agency_id'] ?? '')) ?>"
                  data-agency-name="<?= e($agencyName) ?>"
                  data-building-id="<?= e((string)($emp['building_id'] ?? '')) ?>"
                  data-building-name="<?= e($buildingName) ?>"
                  data-employee-no="<?= e((string)($emp['employee_no'] ?? '')) ?>"
                  data-display-name="<?= e($empName) ?>"
                  data-position="<?= e((string)($emp['position'] ?? '')) ?>"
                  data-avatar-src="<?= e($avatarSrc) ?>"
                >
                  <?= e($empName) ?><?= ($emp['employee_no'] ?? '') !== '' ? ' - ' . e((string)$emp['employee_no']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>

            <div class="employee-preview-card" id="tk_employee_preview" hidden>
              <img class="employee-avatar lg" id="tk_employee_avatar" alt="">
              <div class="employee-preview-copy">
                <strong id="tk_employee_display_name"></strong>
                <div class="small" id="tk_employee_meta"></div>
              </div>
            </div>
          </div>

          <div>
            <label>Date</label>
            <input class="input" type="date" name="work_date" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency</label>
            <input class="input" type="text" id="tk_agency_name" readonly placeholder="Auto-filled from employee">
          </div>
          <div>
            <label>Building</label>
            <input class="input" type="text" id="tk_building_name" readonly placeholder="Auto-filled from employee">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Schedule Position</label>
            <select class="input js-schedule-position" name="position_name" id="tk_schedule_position" required>
              <option value="">-- select position --</option>
              <?php foreach ($schedulePositionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '0')) ?>"
                  data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '0')) ?>"
                ><?= e((string)($profile['position_name'] ?? '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="schedule-rate-preview">
            <label>Position Rates</label>
            <div class="small">
              Daily: <strong data-schedule-daily-rate>0.00</strong>
              &middot; Hourly: <strong data-schedule-hourly-rate>0.00</strong>
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>PC From</label>
            <input class="input" type="date" name="pc_from">
          </div>
          <div>
            <label>PC To</label>
            <input class="input" type="date" name="pc_to">
          </div>
        </div>

        <div class="row">
          <div>
            <label>1st Duty In</label>
            <input class="input" type="time" name="first_duty_in">
          </div>
          <div>
            <label>1st Duty Out</label>
            <input class="input" type="time" name="first_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>2nd Duty In</label>
            <input class="input" type="time" name="second_duty_in">
          </div>
          <div>
            <label>2nd Duty Out</label>
            <input class="input" type="time" name="second_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Overtime In</label>
            <input class="input" type="time" name="overtime_in">
          </div>
          <div>
            <label>Overtime Out</label>
            <input class="input" type="time" name="overtime_out">
          </div>
        </div>

        <div class="row">
          <div style="grid-column:1 / -1;">
            <label>Remarks</label>
            <textarea class="input" name="remarks" rows="3" placeholder="Optional schedule notes"></textarea>
          </div>
        </div>

        <div class="field-hint">
          Agency and building are based on the employee record. Duty schedules are saved per selected date. PC From and PC To are date controls for the schedule line.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Schedule</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="editScheduleModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Schedule</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/timekeeping/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_schedule_id">

        <div class="row">
          <div>
            <label>Employee Name</label>
            <select class="input" name="employee_id" id="edit_schedule_employee_id" required>
              <option value="">-- select employee --</option>
              <?php foreach ($employees as $emp): ?>
                <?php
                  $empName = trim((string)($emp['last_name'] ?? '') . ', ' . (string)($emp['first_name'] ?? ''));
                  $avatarSrc = $employeePhotoUrl((string)($emp['photo_path'] ?? ''), $empName, (string)($emp['id'] ?? ''));
                ?>
                <option
                  value="<?= e((string)($emp['id'] ?? '')) ?>"
                  data-agency-name="<?= e((string)($emp['agency_name'] ?? '')) ?>"
                  data-building-name="<?= e((string)($emp['building_name'] ?? '')) ?>"
                  data-employee-no="<?= e((string)($emp['employee_no'] ?? '')) ?>"
                  data-display-name="<?= e($empName) ?>"
                  data-position="<?= e((string)($emp['position'] ?? '')) ?>"
                  data-avatar-src="<?= e($avatarSrc) ?>"
                >
                  <?= e($empName) ?><?= ($emp['employee_no'] ?? '') !== '' ? ' - ' . e((string)$emp['employee_no']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>

            <div class="employee-preview-card" id="edit_schedule_employee_preview" hidden>
              <img class="employee-avatar lg" id="edit_schedule_employee_avatar" alt="">
              <div class="employee-preview-copy">
                <strong id="edit_schedule_employee_display_name"></strong>
                <div class="small" id="edit_schedule_employee_meta"></div>
              </div>
            </div>
          </div>

          <div>
            <label>Date</label>
            <input class="input" type="date" name="work_date" id="edit_schedule_work_date" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency</label>
            <input class="input" type="text" id="edit_schedule_agency_name" readonly>
          </div>
          <div>
            <label>Building</label>
            <input class="input" type="text" id="edit_schedule_building_name" readonly>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Schedule Position</label>
            <select class="input js-schedule-position" name="position_name" id="edit_schedule_position" required>
              <option value="">-- select position --</option>
              <?php foreach ($schedulePositionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '0')) ?>"
                  data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '0')) ?>"
                ><?= e((string)($profile['position_name'] ?? '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="schedule-rate-preview">
            <label>Position Rates</label>
            <div class="small">
              Daily: <strong data-schedule-daily-rate>0.00</strong>
              &middot; Hourly: <strong data-schedule-hourly-rate>0.00</strong>
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>PC From</label>
            <input class="input" type="date" name="pc_from" id="edit_schedule_pc_from">
          </div>
          <div>
            <label>PC To</label>
            <input class="input" type="date" name="pc_to" id="edit_schedule_pc_to">
          </div>
        </div>

        <div class="row">
          <div>
            <label>1st Duty In</label>
            <input class="input" type="time" name="first_duty_in" id="edit_schedule_first_duty_in">
          </div>
          <div>
            <label>1st Duty Out</label>
            <input class="input" type="time" name="first_duty_out" id="edit_schedule_first_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>2nd Duty In</label>
            <input class="input" type="time" name="second_duty_in" id="edit_schedule_second_duty_in">
          </div>
          <div>
            <label>2nd Duty Out</label>
            <input class="input" type="time" name="second_duty_out" id="edit_schedule_second_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Overtime In</label>
            <input class="input" type="time" name="overtime_in" id="edit_schedule_overtime_in">
          </div>
          <div>
            <label>Overtime Out</label>
            <input class="input" type="time" name="overtime_out" id="edit_schedule_overtime_out">
          </div>
        </div>

        <div class="row">
          <div style="grid-column:1 / -1;">
            <label>Remarks</label>
            <textarea class="input" name="remarks" id="edit_schedule_remarks" rows="3" placeholder="Optional schedule notes"></textarea>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Changes</button>
      </div>
    </form>
  </div>
</div>
  <?php endif; ?>

<script>
(function(){
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    var first = overlay.querySelector('input, select, textarea, button');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  function syncEmployeePreview(prefix, opt){
    if(!prefix) return;

    var card = document.getElementById(prefix + '_preview');
    var avatar = document.getElementById(prefix + '_avatar');
    var name = document.getElementById(prefix + '_display_name');
    var meta = document.getElementById(prefix + '_meta');

    if(!card || !avatar || !name || !meta) return;

    if(!opt || (opt.value || '') === ''){
      card.hidden = true;
      card.classList.remove('is-visible');
      avatar.removeAttribute('src');
      avatar.alt = '';
      name.textContent = '';
      meta.textContent = '';
      return;
    }

    var displayName = opt.getAttribute('data-display-name') || opt.textContent || 'Selected employee';
    var employeeNo = opt.getAttribute('data-employee-no') || '';
    var position = opt.getAttribute('data-position') || '';
    var agencyName = opt.getAttribute('data-agency-name') || '';
    var buildingName = opt.getAttribute('data-building-name') || '';
    var metaParts = [];

    if(employeeNo !== '') metaParts.push('Employee No: ' + employeeNo);
    if(position !== '') metaParts.push('Position: ' + position);
    if(agencyName !== '') metaParts.push('Agency: ' + agencyName);
    if(buildingName !== '') metaParts.push('Building: ' + buildingName);

    avatar.src = opt.getAttribute('data-avatar-src') || '';
    avatar.alt = displayName + ' photo';
    name.textContent = displayName;
    meta.textContent = metaParts.length > 0 ? metaParts.join(' | ') : 'Employee details will appear here.';

    card.hidden = false;
    card.classList.add('is-visible');
  }

  function syncEmployeeContext(selectEl, agencyTargetId, buildingTargetId, previewPrefix){
    if(!selectEl) return;

    var agencyTarget = document.getElementById(agencyTargetId);
    var buildingTarget = document.getElementById(buildingTargetId);
    var opt = selectEl.options[selectEl.selectedIndex];

    if(!opt || (opt.value || '') === ''){
      if(agencyTarget) agencyTarget.value = '';
      if(buildingTarget) buildingTarget.value = '';
      syncEmployeePreview(previewPrefix, null);
      return;
    }

    var agencyName = opt.getAttribute('data-agency-name') || '';
    var buildingName = opt.getAttribute('data-building-name') || '';

    if(agencyTarget) agencyTarget.value = agencyName;
    if(buildingTarget) buildingTarget.value = buildingName;
    syncEmployeePreview(previewPrefix, opt);
  }

  function syncSchedulePosition(selectEl){
    if(!selectEl) return;
    var form = selectEl.closest('form');
    if(!form) return;
    var option = selectEl.options[selectEl.selectedIndex];
    var daily = option ? (option.getAttribute('data-daily-rate') || '0') : '0';
    var hourly = option ? (option.getAttribute('data-hourly-rate') || '0') : '0';
    var dailyTarget = form.querySelector('[data-schedule-daily-rate]');
    var hourlyTarget = form.querySelector('[data-schedule-hourly-rate]');
    if(dailyTarget) dailyTarget.textContent = Number(daily || 0).toFixed(2);
    if(hourlyTarget) hourlyTarget.textContent = Number(hourly || 0).toFixed(2);
  }

  function selectEmployeeDefaultSchedulePosition(employeeSelect, positionSelect){
    if(!employeeSelect || !positionSelect) return;
    var employeeOption = employeeSelect.options[employeeSelect.selectedIndex];
    var employeePosition = employeeOption ? (employeeOption.getAttribute('data-position') || '') : '';
    if(employeePosition !== ''){
      positionSelect.value = employeePosition;
    }
    syncSchedulePosition(positionSelect);
  }

  function resetAddScheduleModal(){
    var overlay = document.getElementById('addScheduleModal');
    if(!overlay) return;

    var form = overlay.querySelector('form');
    if(form) form.reset();

    var agency = document.getElementById('tk_agency_name');
    var building = document.getElementById('tk_building_name');

    if(agency) agency.value = '';
    if(building) building.value = '';

    var select = document.getElementById('tk_employee_id');
    if(select){
      syncEmployeeContext(select, 'tk_agency_name', 'tk_building_name', 'tk_employee');
    }
  }

  function resetBulkImportScheduleModal(){
    var overlay = document.getElementById('bulkImportScheduleModal');
    if(!overlay) return;

    var form = overlay.querySelector('form');
    if(form) form.reset();
  }

  var scheduleDetailFilters = {
    employee: '',
    periodFrom: '',
    periodTo: '',
    buildingId: '',
    buildingName: ''
  };

  var scheduleBrowserStatusFilter = {
    stage: '',
    label: ''
  };

  function applyScheduleBrowserStatusFilter(){
    var modal = document.getElementById('scheduleBrowserModal');
    if(!modal) return;

    var stage = (scheduleBrowserStatusFilter.stage || '').trim();
    var label = (scheduleBrowserStatusFilter.label || '').trim();
    var agencyItems = modal.querySelectorAll('.schedule-browser-item[data-schedule-workflow-stage]');
    var periodItems = modal.querySelectorAll('.schedule-browser-period-item[data-schedule-workflow-stage]');
    var periodList = document.getElementById('scheduleBrowserApprovalPeriods');
    var state = document.getElementById('scheduleBrowserStatusFilterState');
    var title = document.getElementById('scheduleBrowserStatusFilterTitle');
    var summary = document.getElementById('scheduleBrowserStatusFilterSummary');
    var empty = document.getElementById('scheduleBrowserStatusFilterEmpty');
    var visibleAgencyCount = 0;
    var visiblePeriodCount = 0;
    var usePeriodItems = stage !== '' && periodItems.length > 0;

    agencyItems.forEach(function(item){
      var itemStage = (item.getAttribute('data-schedule-workflow-stage') || '').trim();
      var hasRows = (item.getAttribute('data-schedule-has-rows') || '') === '1';
      var periodCount = parseInt(item.getAttribute('data-schedule-period-count') || '1', 10);
      if(!Number.isFinite(periodCount) || periodCount < 1) periodCount = 1;
      var shouldShow = stage === '' || (!usePeriodItems && hasRows && itemStage === stage);

      item.style.display = shouldShow ? '' : 'none';
      if(shouldShow) visibleAgencyCount += stage === '' ? 1 : periodCount;
    });

    periodItems.forEach(function(item){
      var itemStage = (item.getAttribute('data-schedule-workflow-stage') || '').trim();
      var hasRows = (item.getAttribute('data-schedule-has-rows') || '') === '1';
      var shouldShow = stage !== '' && hasRows && itemStage === stage;

      item.style.display = shouldShow ? '' : 'none';
      if(shouldShow) visiblePeriodCount++;
    });

    if(periodList){
      periodList.classList.toggle('is-visible', stage !== '' && visiblePeriodCount > 0);
    }

    if(state){
      state.style.display = stage !== '' ? 'flex' : 'none';
    }

    if(title){
      title.textContent = label !== '' ? label : 'Filtered Schedule Periods';
    }

    if(summary){
      summary.textContent = stage !== ''
        ? 'Showing ' + (visibleAgencyCount + visiblePeriodCount) + ' matching schedule period(s).'
        : 'Showing all agency schedule periods.';
    }

    if(empty){
      empty.style.display = stage !== '' && (visibleAgencyCount + visiblePeriodCount) === 0 ? 'block' : 'none';
    }
  }

  function setScheduleBrowserStatusFilter(stage, label){
    scheduleBrowserStatusFilter.stage = (stage || '').trim();
    scheduleBrowserStatusFilter.label = (label || '').trim();
    applyScheduleBrowserStatusFilter();
  }

  function activeScheduleFilterCount(){
    var count = 0;
    if((scheduleDetailFilters.employee || '').trim() !== '') count++;
    if((scheduleDetailFilters.buildingId || '').trim() !== '' && (scheduleDetailFilters.buildingId || '').trim() !== '0') count++;
    return count;
  }

  function refreshScheduleFilterState(){
    var countEl = document.getElementById('scheduleAgencyFilterCount');
    var stateEl = document.getElementById('scheduleAgencyFilterState');
    var summaryEl = document.getElementById('scheduleAgencyFilterSummary');
    var parts = [];

    if(countEl){
      countEl.textContent = String(activeScheduleFilterCount());
    }

    if((scheduleDetailFilters.employee || '').trim() !== ''){
      parts.push('Employee: ' + scheduleDetailFilters.employee.trim());
    }

    if((scheduleDetailFilters.periodFrom || '').trim() !== '' || (scheduleDetailFilters.periodTo || '').trim() !== ''){
      var fromLabel = (scheduleDetailFilters.periodFrom || '').trim();
      var toLabel = (scheduleDetailFilters.periodTo || '').trim();
      parts.push('Period: ' + (fromLabel !== '' ? fromLabel : 'start') + ' to ' + (toLabel !== '' ? toLabel : 'end'));
    }

    if((scheduleDetailFilters.buildingId || '').trim() !== '' && (scheduleDetailFilters.buildingId || '').trim() !== '0'){
      parts.push('Building: ' + ((scheduleDetailFilters.buildingName || '').trim() || ('#' + scheduleDetailFilters.buildingId.trim())));
    }

    if(summaryEl){
      summaryEl.textContent = parts.length > 0 ? parts.join(' | ') : 'No filters applied.';
    }

    if(stateEl){
      stateEl.style.display = parts.length > 0 ? 'flex' : 'none';
    }
  }

  function populateScheduleFilterEmployeeOptions(){
    var select = document.getElementById('scheduleAgencyFilterEmployee');
    var body = document.getElementById('scheduleAgencyDetailBody');
    if(!select || !body) return;

    var currentValue = scheduleDetailFilters.employee || '';
    var seen = Object.create(null);
    var blocks = body.querySelectorAll('.schedule-detail-group[data-employee-name]');
    var options = ['<option value="">All employees</option>'];

    blocks.forEach(function(block){
      var employeeName = (block.getAttribute('data-employee-name') || '').trim();
      if(employeeName === '') return;
      var key = employeeName.toLowerCase();
      if(seen[key]) return;
      seen[key] = true;
      options.push('<option value="' + employeeName.replace(/"/g, '&quot;') + '">' + employeeName + '</option>');
    });

    select.innerHTML = options.join('');
    select.value = currentValue;
  }

  function populateScheduleFilterBuildingOptions(){
    var select = document.getElementById('scheduleAgencyFilterBuilding');
    var body = document.getElementById('scheduleAgencyDetailBody');
    if(!select || !body) return;

    var currentValue = (scheduleDetailFilters.buildingId || '').trim();
    var currentName = (scheduleDetailFilters.buildingName || '').trim();
    var seen = Object.create(null);
    var buildings = [];

    body.querySelectorAll('tr[data-schedule-building-id]').forEach(function(row){
      var buildingId = (row.getAttribute('data-schedule-building-id') || '').trim();
      var buildingName = (row.getAttribute('data-schedule-building-name') || '').trim();
      if(buildingId === '' || buildingId === '0' || seen[buildingId]) return;
      seen[buildingId] = true;
      buildings.push({
        id: buildingId,
        name: buildingName !== '' ? buildingName : ('Building #' + buildingId)
      });
    });

    if(currentValue !== '' && currentValue !== '0' && !seen[currentValue]){
      buildings.push({
        id: currentValue,
        name: currentName !== '' ? currentName : ('Building #' + currentValue)
      });
    }

    buildings.sort(function(left, right){
      return left.name.localeCompare(right.name, undefined, { sensitivity: 'base' });
    });

    select.innerHTML = '';
    select.appendChild(new Option('All buildings', ''));
    buildings.forEach(function(building){
      select.appendChild(new Option(building.name, building.id));
    });
    select.value = currentValue;
  }

  function syncScheduleFilterModalFields(){
    var employeeSelect = document.getElementById('scheduleAgencyFilterEmployee');
    var buildingSelect = document.getElementById('scheduleAgencyFilterBuilding');

    populateScheduleFilterEmployeeOptions();
    populateScheduleFilterBuildingOptions();

    if(employeeSelect){
      employeeSelect.value = scheduleDetailFilters.employee || '';
    }
    if(buildingSelect){
      buildingSelect.value = scheduleDetailFilters.buildingId || '';
    }
  }

  function clearScheduleDetailFilters(){
    scheduleDetailFilters.employee = '';
    scheduleDetailFilters.buildingId = '';
    scheduleDetailFilters.buildingName = '';
    refreshScheduleFilterState();
    applyScheduleDetailFilter();
  }

  function populateScheduleReviewRemarksModal(trigger){
    var form = document.getElementById('scheduleReviewRemarksForm');
    var title = document.getElementById('scheduleReviewRemarksTitle');
    var subtitle = document.getElementById('scheduleReviewRemarksSubtitle');
    var agencyId = document.getElementById('scheduleReviewRemarksAgencyId');
    var buildingId = document.getElementById('scheduleReviewRemarksBuildingId');
    var from = document.getElementById('scheduleReviewRemarksFrom');
    var to = document.getElementById('scheduleReviewRemarksTo');
    var remarks = document.getElementById('scheduleReviewRemarksText');
    var submit = document.getElementById('scheduleReviewRemarksSubmit');

    if(form){
      form.action = trigger.getAttribute('data-review-action') || '';
      // The remarks modal is already the confirmation step, so avoid a second browser prompt.
      form.removeAttribute('data-confirm');
    }

    if(title) title.textContent = trigger.getAttribute('data-review-title') || 'Schedule Remarks';
    if(subtitle) subtitle.textContent = trigger.getAttribute('data-review-subtitle') || 'Add remarks before continuing.';
    if(agencyId) agencyId.value = trigger.getAttribute('data-review-agency-id') || '';
    if(buildingId) buildingId.value = trigger.getAttribute('data-review-building-id') || '';
    if(from) from.value = trigger.getAttribute('data-review-from') || '';
    if(to) to.value = trigger.getAttribute('data-review-to') || '';

    if(remarks){
      remarks.value = '';
      remarks.placeholder = trigger.getAttribute('data-review-placeholder') || 'Add remarks, minimum 5 words.';
    }

    if(submit){
      submit.textContent = trigger.getAttribute('data-review-submit-label') || 'Continue';
      submit.classList.remove('primary', 'danger');
      submit.classList.add((trigger.getAttribute('data-review-tone') || 'primary') === 'danger' ? 'danger' : 'primary');
    }
  }

  function populateScheduleDetailModal(trigger){
    var title = document.getElementById('scheduleAgencyDetailTitle');
    var subtitle = document.getElementById('scheduleAgencyDetailSubtitle');
    var body = document.getElementById('scheduleAgencyDetailBody');
    var templateId = trigger.getAttribute('data-detail-template');
    var template = templateId ? document.getElementById(templateId) : null;

    if(title) title.textContent = trigger.getAttribute('data-detail-title') || 'Agency Schedule';
    if(subtitle) subtitle.textContent = trigger.getAttribute('data-detail-subtitle') || 'Selected agency schedule rows.';

    if(body){
      body.setAttribute('data-active-template-id', templateId || '');
      if(template && 'innerHTML' in template){
        body.innerHTML = template.innerHTML;
      } else {
        body.innerHTML = '<div class="timekeeping-empty"><div class="small">No agency schedule details were found.</div></div>';
      }
    }

    scheduleDetailFilters.employee = '';
    scheduleDetailFilters.periodFrom = trigger.getAttribute('data-detail-period-from') || '';
    scheduleDetailFilters.periodTo = trigger.getAttribute('data-detail-period-to') || '';
    scheduleDetailFilters.buildingId = trigger.getAttribute('data-detail-building-id') || '';
    scheduleDetailFilters.buildingName = trigger.getAttribute('data-detail-building-name') || '';
    refreshScheduleFilterState();
    syncScheduleFilterModalFields();
    applyScheduleDetailFilter();
  }

  function formatScheduleDateLabel(value){
    value = (value || '').trim();
    if(value === '') return '-';

    var parts = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if(!parts) return value;

    var monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var monthIndex = parseInt(parts[2], 10) - 1;
    var day = parseInt(parts[3], 10);
    if(monthIndex < 0 || monthIndex >= monthNames.length || !day) return value;

    return monthNames[monthIndex] + ' ' + String(day).padStart(2, '0') + ', ' + parts[1];
  }

  function scheduleUniqueDateLabel(values){
    var keys = Object.keys(values || {}).filter(function(value){
      return (value || '').trim() !== '';
    });

    if(keys.length === 0) return '-';
    return keys.length === 1 ? formatScheduleDateLabel(keys[0]) : 'Multiple values';
  }

  function applyScheduleDetailFilter(){
    var body = document.getElementById('scheduleAgencyDetailBody');
    if(!body) return;

    var employeeQuery = (scheduleDetailFilters.employee || '').trim().toLowerCase();
    var periodFrom = (scheduleDetailFilters.periodFrom || '').trim();
    var periodTo = (scheduleDetailFilters.periodTo || '').trim();
    var buildingId = (scheduleDetailFilters.buildingId || '').trim();
    var picker = body.querySelector('[data-schedule-employee-picker]');
    var choices = picker ? picker.querySelectorAll('[data-schedule-employee-select]') : [];
    var blocks = body.querySelectorAll('.schedule-detail-group');
    var visibleEmployeeCount = 0;
    var visibleScheduleRows = 0;
    var availableEmployeeCount = 0;
    var availableScheduleRows = 0;
    var availableEmployees = Object.create(null);
    var availablePositions = Object.create(null);
    var availablePcFromValues = Object.create(null);
    var availablePcToValues = Object.create(null);
    var visiblePositions = Object.create(null);
    var visiblePcFromValues = Object.create(null);
    var visiblePcToValues = Object.create(null);
    var rememberPositionEmployee = function(target, positionKey, positionLabel, employeeKey){
      if(positionKey === '' || employeeKey === '') return;
      if(!target[positionKey]){
        target[positionKey] = {
          label: positionLabel,
          employees: Object.create(null)
        };
      }
      target[positionKey].employees[employeeKey] = true;
    };

    blocks.forEach(function(block){
      var blockEmployee = (block.getAttribute('data-employee-name') || '').trim().toLowerCase();
      var blockEmployeeId = (block.getAttribute('data-employee-id') || '').trim();
      var blockEmployeeKey = blockEmployeeId !== '' ? blockEmployeeId : blockEmployee;
      var rows = block.querySelectorAll('tbody tr[data-filter-row]');
      var emptyState = block.querySelector('.schedule-detail-no-match');
      var employeeMatches = employeeQuery === '' || blockEmployee === employeeQuery;
      var visibleRows = 0;
      var availableRows = 0;

      rows.forEach(function(row){
        var rowDate = (row.getAttribute('data-schedule-date') || '').trim();
        var rowBuildingId = (row.getAttribute('data-schedule-building-id') || '').trim();
        var rowPositionLabel = (row.getAttribute('data-schedule-position') || '').trim();
        var rowPosition = rowPositionLabel.toLowerCase();
        var dateMatches = (periodFrom === '' || rowDate >= periodFrom) && (periodTo === '' || rowDate <= periodTo);
        var buildingMatches = buildingId === '' || buildingId === '0' || rowBuildingId === buildingId;
        var availableMatch = dateMatches && buildingMatches;
        var rowMatches = employeeQuery !== '' && employeeMatches && availableMatch;
        if(availableMatch){
          availableRows++;
          availableScheduleRows++;
          rememberPositionEmployee(availablePositions, rowPosition, rowPositionLabel, blockEmployeeKey);
          var availablePcFrom = (row.getAttribute('data-schedule-pc-from') || '').trim();
          var availablePcTo = (row.getAttribute('data-schedule-pc-to') || '').trim();
          if(availablePcFrom !== '') availablePcFromValues[availablePcFrom] = true;
          if(availablePcTo !== '') availablePcToValues[availablePcTo] = true;
        }
        row.style.display = rowMatches ? '' : 'none';
        if(rowMatches){
          visibleRows++;
          visibleScheduleRows++;
          rememberPositionEmployee(visiblePositions, rowPosition, rowPositionLabel, blockEmployeeKey);
          var visiblePcFrom = (row.getAttribute('data-schedule-pc-from') || '').trim();
          var visiblePcTo = (row.getAttribute('data-schedule-pc-to') || '').trim();
          if(visiblePcFrom !== '') visiblePcFromValues[visiblePcFrom] = true;
          if(visiblePcTo !== '') visiblePcToValues[visiblePcTo] = true;
        }
      });

      if(availableRows > 0 && blockEmployee !== '' && !availableEmployees[blockEmployee]){
        availableEmployees[blockEmployee] = true;
        availableEmployeeCount++;
      }

      var shouldShowBlock = (employeeQuery === '' || employeeMatches) && visibleRows > 0;
      block.hidden = !shouldShowBlock;
      block.style.display = shouldShowBlock ? '' : 'none';
      if(shouldShowBlock) visibleEmployeeCount++;

      if(emptyState){
        emptyState.style.display = employeeMatches && visibleRows === 0 ? '' : 'none';
      }
    });

    if(picker){
      picker.hidden = employeeQuery !== '';
    }

    choices.forEach(function(choice){
      var choiceEmployee = (choice.getAttribute('data-schedule-employee-select') || '').trim().toLowerCase();
      var shouldShowChoice = choiceEmployee !== '' && !!availableEmployees[choiceEmployee];
      choice.hidden = !shouldShowChoice;
      choice.style.display = shouldShowChoice ? '' : 'none';
      choice.classList.toggle('is-selected', employeeQuery !== '' && choiceEmployee === employeeQuery);
    });

    var rowsSummary = body.querySelector('[data-schedule-summary="rows"]');
    var employeesSummary = body.querySelector('[data-schedule-summary="employees"]');
    var positionsSummary = body.querySelector('[data-schedule-summary="positions"]');
    var positionNamesSummary = body.querySelector('[data-schedule-summary="position-names"]');
    var pcFromSummary = body.querySelector('[data-schedule-summary="pc-from"]');
    var pcToSummary = body.querySelector('[data-schedule-summary="pc-to"]');
    var displayedPositions = employeeQuery !== '' ? visiblePositions : availablePositions;
    var displayedPositionBreakdown = Object.keys(displayedPositions).map(function(key){
      return {
        label: displayedPositions[key].label,
        count: Object.keys(displayedPositions[key].employees).length
      };
    }).sort(function(left, right){
      return left.label.localeCompare(right.label, undefined, { sensitivity: 'base' });
    });
    if(rowsSummary) rowsSummary.textContent = String(employeeQuery !== '' ? visibleScheduleRows : availableScheduleRows);
    if(employeesSummary) employeesSummary.textContent = String(employeeQuery !== '' ? visibleEmployeeCount : availableEmployeeCount);
    if(positionsSummary) positionsSummary.textContent = String(displayedPositionBreakdown.length);
    if(positionNamesSummary){
      var breakdownText = displayedPositionBreakdown.map(function(position){
        return position.label + ': ' + String(position.count);
      }).join(' · ');
      positionNamesSummary.textContent = breakdownText !== '' ? breakdownText : 'No positions';
      positionNamesSummary.title = breakdownText;
    }
    if(pcFromSummary) pcFromSummary.textContent = scheduleUniqueDateLabel(employeeQuery !== '' ? visiblePcFromValues : availablePcFromValues);
    if(pcToSummary) pcToSummary.textContent = scheduleUniqueDateLabel(employeeQuery !== '' ? visiblePcToValues : availablePcToValues);
  }

  var createEmployeeSelect = document.getElementById('tk_employee_id');
  var createPositionSelect = document.getElementById('tk_schedule_position');
  if(createEmployeeSelect){
    createEmployeeSelect.addEventListener('change', function(){
      syncEmployeeContext(createEmployeeSelect, 'tk_agency_name', 'tk_building_name', 'tk_employee');
      selectEmployeeDefaultSchedulePosition(createEmployeeSelect, createPositionSelect);
    });
  }
  if(createPositionSelect){
    createPositionSelect.addEventListener('change', function(){
      syncSchedulePosition(createPositionSelect);
    });
  }

  var editEmployeeSelect = document.getElementById('edit_schedule_employee_id');
  var editPositionSelect = document.getElementById('edit_schedule_position');
  if(editEmployeeSelect){
    editEmployeeSelect.addEventListener('change', function(){
      syncEmployeeContext(editEmployeeSelect, 'edit_schedule_agency_name', 'edit_schedule_building_name', 'edit_schedule_employee');
    });
  }
  if(editPositionSelect){
    editPositionSelect.addEventListener('change', function(){
      syncSchedulePosition(editPositionSelect);
    });
  }

  var scheduleFilterForm = document.getElementById('scheduleAgencyFilterForm');
  if(scheduleFilterForm){
    scheduleFilterForm.addEventListener('submit', function(e){
      e.preventDefault();
      var employeeSelect = document.getElementById('scheduleAgencyFilterEmployee');
      var buildingSelect = document.getElementById('scheduleAgencyFilterBuilding');

      scheduleDetailFilters.employee = employeeSelect ? (employeeSelect.value || '').trim() : '';
      scheduleDetailFilters.buildingId = buildingSelect ? (buildingSelect.value || '').trim() : '';
      scheduleDetailFilters.buildingName = buildingSelect && buildingSelect.selectedIndex >= 0
        ? (buildingSelect.options[buildingSelect.selectedIndex].text || '').trim()
        : '';

      refreshScheduleFilterState();
      applyScheduleDetailFilter();
      closeModal(document.getElementById('scheduleAgencyFilterModal'));
    });
  }

  var scheduleFilterClear = document.getElementById('scheduleAgencyFilterClear');
  if(scheduleFilterClear){
    scheduleFilterClear.addEventListener('click', function(){
      var employeeSelect = document.getElementById('scheduleAgencyFilterEmployee');
      var buildingSelect = document.getElementById('scheduleAgencyFilterBuilding');
      if(employeeSelect) employeeSelect.value = '';
      if(buildingSelect) buildingSelect.value = '';
      clearScheduleDetailFilters();
    });
  }

  var scheduleFilterClearInline = document.getElementById('scheduleAgencyFilterClearInline');
  if(scheduleFilterClearInline){
    scheduleFilterClearInline.addEventListener('click', function(){
      clearScheduleDetailFilters();
      syncScheduleFilterModalFields();
    });
  }

  var scheduleBrowserStatusFilterClear = document.getElementById('scheduleBrowserStatusFilterClear');
  if(scheduleBrowserStatusFilterClear){
    scheduleBrowserStatusFilterClear.addEventListener('click', function(){
      setScheduleBrowserStatusFilter('', '');
    });
  }

  function setSchedulingLiveStatus(text){
    var status = document.getElementById('schedulingLiveStatusText');
    if(status && text){
      status.textContent = text;
    }
  }

  function replaceElementById(doc, id){
    var next = doc.getElementById(id);
    var current = document.getElementById(id);
    if(next && current){
      current.replaceWith(next);
      return true;
    }
    return false;
  }

  function replaceInnerById(doc, id){
    var next = doc.getElementById(id);
    var current = document.getElementById(id);
    if(next && current){
      current.innerHTML = next.innerHTML;
      return true;
    }
    return false;
  }

  function refreshActiveScheduleDetail(){
    var detailModal = document.getElementById('scheduleAgencyDetailModal');
    var body = document.getElementById('scheduleAgencyDetailBody');
    if(!detailModal || !body || !detailModal.classList.contains('is-open')) return;

    var templateId = body.getAttribute('data-active-template-id') || '';
    if(templateId === '') return;

    var template = document.getElementById(templateId);
    if(!template || !('innerHTML' in template)) return;

    var scrollParent = body.closest('.modal-body');
    var scrollTop = scrollParent ? scrollParent.scrollTop : 0;
    body.innerHTML = template.innerHTML;
    body.setAttribute('data-active-template-id', templateId);
    refreshScheduleFilterState();
    syncScheduleFilterModalFields();
    applyScheduleDetailFilter();
    if(scrollParent){
      scrollParent.scrollTop = scrollTop;
    }
  }

  (function(){
    var page = document.getElementById('schedulingPage');
    if(!page || !window.fetch || !window.DOMParser || !window.URL) return;

    var streamUrl = page.getAttribute('data-scheduling-live-stream-url') || '';
    var interval = parseInt(page.getAttribute('data-scheduling-live-interval') || '12000', 10);
    if(!Number.isFinite(interval) || interval < 5000){
      interval = 12000;
    }

    var pollTimerId = 0;
    var fallbackTimerId = 0;
    var streamSource = null;
    var isRefreshing = false;
    var hasFirstStreamPayload = false;
    var lastSchedulingSignature = '';

    function buildUrl(baseUrl){
      var url = new URL(baseUrl, window.location.origin);
      var current = new URL(window.location.href);
      current.searchParams.forEach(function(value, key){
        url.searchParams.set(key, value);
      });
      url.searchParams.set('_ts', String(Date.now()));
      return url.toString();
    }

    function buildPageRefreshUrl(){
      var url = new URL(window.location.href);
      url.searchParams.set('_live', String(Date.now()));
      return url.toString();
    }

    function refreshSchedulingSections(statusText){
      if(isRefreshing){
        return Promise.resolve(false);
      }

      isRefreshing = true;
      setSchedulingLiveStatus('Refreshing scheduling...');

      return fetch(buildPageRefreshUrl(), {
        method: 'GET',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
          'Accept': 'text/html',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .then(function(response){
          if(!response.ok){
            throw new Error('Scheduling refresh failed with status ' + response.status);
          }
          return response.text();
        })
        .then(function(html){
          var doc = new DOMParser().parseFromString(html, 'text/html');
          replaceElementById(doc, 'scheduleBrowserLiveSection');
          replaceInnerById(doc, 'scheduleBrowserModalBody');
          replaceElementById(doc, 'scheduleTemplatesLive');
          applyScheduleBrowserStatusFilter();
          refreshActiveScheduleDetail();
          syncScheduleFilterModalFields();
          setSchedulingLiveStatus(statusText || ('Scheduling updated at ' + new Date().toLocaleTimeString() + '.'));
          return true;
        })
        .catch(function(){
          setSchedulingLiveStatus('Live scheduling update unavailable. Retrying...');
          return false;
        })
        .finally(function(){
          isRefreshing = false;
        });
    }

    function schedulePoll(delay){
      window.clearTimeout(pollTimerId);
      pollTimerId = window.setTimeout(function(){
        if(document.hidden){
          schedulePoll(interval);
          return;
        }

        refreshSchedulingSections().finally(function(){
          schedulePoll(interval);
        });
      }, delay);
    }

    function startPolling(immediate){
      if(streamSource){
        streamSource.close();
        streamSource = null;
      }
      window.clearTimeout(fallbackTimerId);
      schedulePoll(immediate ? 0 : interval);
    }

    function handleStreamPayload(payload){
      window.clearTimeout(fallbackTimerId);

      if(!payload || typeof payload !== 'object'){
        return;
      }

      var signature = payload.meta && payload.meta.signature ? String(payload.meta.signature) : '';
      if(!hasFirstStreamPayload){
        hasFirstStreamPayload = true;
        lastSchedulingSignature = signature;
        setSchedulingLiveStatus('Scheduling live updates are active.');
        return;
      }

      if(signature !== '' && signature === lastSchedulingSignature){
        setSchedulingLiveStatus('Scheduling live updates are active.');
        return;
      }

      refreshSchedulingSections(payload.live_status_text || '').then(function(refreshed){
        if(refreshed && signature !== ''){
          lastSchedulingSignature = signature;
        }
      });
    }

    function connectStream(){
      startPolling(true);
    }

    document.addEventListener('visibilitychange', function(){
      if(!document.hidden && pollTimerId){
        schedulePoll(0);
      }
    });

    window.addEventListener('beforeunload', function(){
      if(streamSource){
        streamSource.close();
        streamSource = null;
      }
      window.clearTimeout(pollTimerId);
      window.clearTimeout(fallbackTimerId);
    });

    connectStream();
  })();

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }

    if(e.defaultPrevented || !form || form.id !== 'bulkImportScheduleForm') return;

    var submit = document.getElementById('bulkImportScheduleSubmit');
    if(submit){
      submit.disabled = true;
      submit.textContent = 'Importing...';
    }
  });

  document.addEventListener('click', function(e){
    var employeeChoice = e.target.closest('[data-schedule-employee-select]');
    if(employeeChoice){
      scheduleDetailFilters.employee = (employeeChoice.getAttribute('data-schedule-employee-select') || '').trim();
      refreshScheduleFilterState();
      syncScheduleFilterModalFields();
      applyScheduleDetailFilter();

      var body = document.getElementById('scheduleAgencyDetailBody');
      var selectedGroup = body ? body.querySelector('.schedule-detail-group:not([hidden])') : null;
      if(selectedGroup && typeof selectedGroup.scrollIntoView === 'function'){
        selectedGroup.scrollIntoView({ block: 'start', behavior: 'smooth' });
      }
      return;
    }

    var employeeListButton = e.target.closest('[data-schedule-employee-list]');
    if(employeeListButton){
      scheduleDetailFilters.employee = '';
      refreshScheduleFilterState();
      syncScheduleFilterModalFields();
      applyScheduleDetailFilter();

      var picker = document.querySelector('#scheduleAgencyDetailBody [data-schedule-employee-picker]');
      if(picker && typeof picker.scrollIntoView === 'function'){
        picker.scrollIntoView({ block: 'start', behavior: 'smooth' });
      }
      return;
    }

    var browserStatusClear = e.target.closest('#scheduleBrowserStatusFilterClear');
    if(browserStatusClear){
      setScheduleBrowserStatusFilter('', '');
      return;
    }

    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      if(openBtn.hasAttribute('disabled')) return;

      var modalId = openBtn.getAttribute('data-open-modal');
      var currentOverlay = openBtn.closest('.modal-overlay');
      var keepParentOpen = currentOverlay && (
        (modalId === 'scheduleAgencyFilterModal' && currentOverlay.id === 'scheduleAgencyDetailModal') ||
        (modalId === 'scheduleReviewRemarksModal' && currentOverlay.id === 'scheduleBrowserModal')
      );

      if(modalId === 'addScheduleModal'){
        resetAddScheduleModal();
      }

      if(modalId === 'bulkImportScheduleModal'){
        resetBulkImportScheduleModal();
      }

      if(modalId === 'scheduleBrowserModal'){
        if(openBtn.hasAttribute('data-schedule-status-filter')){
          setScheduleBrowserStatusFilter(
            openBtn.getAttribute('data-schedule-status-filter') || '',
            openBtn.getAttribute('data-schedule-status-label') || ''
          );
        } else {
          setScheduleBrowserStatusFilter('', '');
        }
      }

      if(modalId === 'scheduleAgencyDetailModal'){
        populateScheduleDetailModal(openBtn);
      }

      if(modalId === 'scheduleAgencyFilterModal'){
        syncScheduleFilterModalFields();
      }

      if(modalId === 'scheduleReviewRemarksModal'){
        populateScheduleReviewRemarksModal(openBtn);
      }

      if(modalId === 'editScheduleModal'){
        var setVal = function(id, value){
          var el = document.getElementById(id);
          if(el) el.value = value || '';
        };

        setVal('edit_schedule_id', openBtn.getAttribute('data-id'));
        setVal('edit_schedule_employee_id', openBtn.getAttribute('data-employee_id'));
        setVal('edit_schedule_work_date', openBtn.getAttribute('data-work_date'));
        setVal('edit_schedule_pc_from', openBtn.getAttribute('data-pc_from'));
        setVal('edit_schedule_pc_to', openBtn.getAttribute('data-pc_to'));
        setVal('edit_schedule_position', openBtn.getAttribute('data-position_name'));
        setVal('edit_schedule_first_duty_in', openBtn.getAttribute('data-first_duty_in'));
        setVal('edit_schedule_first_duty_out', openBtn.getAttribute('data-first_duty_out'));
        setVal('edit_schedule_second_duty_in', openBtn.getAttribute('data-second_duty_in'));
        setVal('edit_schedule_second_duty_out', openBtn.getAttribute('data-second_duty_out'));
        setVal('edit_schedule_overtime_in', openBtn.getAttribute('data-overtime_in'));
        setVal('edit_schedule_overtime_out', openBtn.getAttribute('data-overtime_out'));
        setVal('edit_schedule_remarks', openBtn.getAttribute('data-remarks'));
        setVal('edit_schedule_agency_name', openBtn.getAttribute('data-agency_name'));
        setVal('edit_schedule_building_name', openBtn.getAttribute('data-building_name'));

        if(editEmployeeSelect){
          syncEmployeeContext(editEmployeeSelect, 'edit_schedule_agency_name', 'edit_schedule_building_name', 'edit_schedule_employee');
        }
        syncSchedulePosition(editPositionSelect);
      }

      if(currentOverlay && currentOverlay.id !== modalId && !keepParentOpen){
        closeModal(currentOverlay);
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

  });

})();
</script>
