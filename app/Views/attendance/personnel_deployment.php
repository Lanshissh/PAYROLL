<?php
use App\Core\Response;

$agencies = is_array($agencies ?? null) ? $agencies : [];
$buildingOptionsByAgency = is_array($buildingOptionsByAgency ?? null) ? $buildingOptionsByAgency : [];
$positionOptionsByLocation = is_array($positionOptionsByLocation ?? null) ? $positionOptionsByLocation : [];
$positionOptions = is_array($positionOptions ?? null) ? $positionOptions : [];
$rows = is_array($rows ?? null) ? $rows : [];
$agencyId = isset($agencyId) && (int)$agencyId > 0 ? (int)$agencyId : 0;
$buildingId = (int)($buildingId ?? 0);
$positionName = trim((string)($positionName ?? ''));
$from = (string)($from ?? '');
$to = (string)($to ?? '');
$agencyName = trim((string)($agencyName ?? ''));
$buildingName = trim((string)($buildingName ?? ''));
$dateRangeLabel = (string)($dateRangeLabel ?? ($from . ' to ' . $to));
$totalHoursLabel = (string)($totalHoursLabel ?? '0 HOURS');
$reportReady = (bool)($reportReady ?? false);
$selectionError = trim((string)($selectionError ?? ''));
$singleMonthRange = (bool)($singleMonthRange ?? false);
$isAgencyView = (bool)($isAgencyView ?? false);

$reportQuery = http_build_query([
  'from' => $from,
  'to' => $to,
  'agency_id' => $agencyId,
  'building_id' => $buildingId,
  'position' => $positionName,
]);
$excelUrl = Response::url('/attendance/personnel-deployment/export-excel') . '?' . $reportQuery;
$dateLabel = static function (string $value) use ($singleMonthRange): string {
  $ts = strtotime($value);
  if ($ts === false) {
    return $value;
  }

  return date($singleMonthRange ? 'j' : 'M j, Y', $ts);
};
?>

<style>
  .deployment-filter-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:16px;
  }
  .deployment-filter-grid .full{
    grid-column:1 / -1;
  }
  .deployment-page-intro{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:18px;
    margin-bottom:16px;
  }
  .deployment-page-intro h2{
    margin:0;
  }
  .deployment-page-intro p{
    margin:6px 0 0;
    color:#64748b;
    line-height:1.5;
  }
  .deployment-actions{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
  }
  .deployment-selection-note{
    margin-bottom:16px;
    padding:14px 16px;
    border:1px solid #bfdbfe;
    border-radius:14px;
    color:#1e3a8a;
    background:#eff6ff;
    line-height:1.45;
  }
  .deployment-selection-note.is-error{
    border-color:#fed7aa;
    color:#9a3412;
    background:#fff7ed;
  }
  .deployment-report-shell{
    overflow:auto;
    border:1px solid #d8dee8;
    border-radius:18px;
    background:#e9eef5;
    padding:18px;
  }
  .deployment-report{
    width:min(100%, 1120px);
    min-width:820px;
    margin:0 auto;
    padding:28px 28px 34px;
    color:#111827;
    background:#fff;
    box-shadow:0 12px 32px rgba(15,23,42,.10);
    font-family:Arial, Helvetica, sans-serif;
  }
  .deployment-report-heading{
    margin-bottom:24px;
    text-align:center;
    text-transform:uppercase;
  }
  .deployment-report-heading h2{
    margin:0 0 2px;
    color:#050505;
    font-size:30px;
    font-weight:800;
    line-height:1.05;
  }
  .deployment-report-meta{
    margin:1px 0;
    font-size:15px;
    line-height:1.18;
  }
  .deployment-report-meta strong{
    font-weight:800;
  }
  .deployment-report table{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
  }
  .deployment-report th,
  .deployment-report td{
    border:2px solid #202020;
    padding:10px 8px;
    color:#111827;
    font-size:14px;
    vertical-align:middle;
  }
  .deployment-report th{
    height:38px;
    text-align:center;
    font-weight:800;
  }
  .deployment-report tbody td{
    height:34px;
  }
  .deployment-report .col-date{width:8%;}
  .deployment-report .col-time{width:9%;}
  .deployment-report .col-schedule{width:17%;}
  .deployment-report .col-position{width:17%;}
  .deployment-report .col-reliever{width:18%;}
  .deployment-report .col-name{width:22%;}
  .deployment-report .center{text-align:center;}
  .deployment-report .employee-name{
    text-align:center;
    text-transform:uppercase;
  }
  .deployment-report .vacant{
    color:#b91c1c;
    font-weight:700;
  }
  .deployment-report .total-row td{
    font-weight:800;
  }
  .deployment-report .total-hours{
    text-align:center;
    font-weight:400 !important;
  }
  html[data-theme="dark"] .deployment-report-shell{
    border-color:#334155;
    background:#0f172a;
  }
  html[data-theme="dark"] .deployment-report{
    color:#111827;
    background:#fff;
  }
  @media(max-width:760px){
    .deployment-filter-grid{
      grid-template-columns:1fr;
    }
    .deployment-filter-grid .full{
      grid-column:auto;
    }
    .deployment-page-intro{
      display:block;
    }
    .deployment-actions{
      justify-content:flex-start;
      margin-top:14px;
    }
    .deployment-report-shell{
      padding:8px;
      border-radius:12px;
    }
  }
  @media print{
    @page{
      size:A4 landscape;
      margin:9mm;
    }
    html,
    body{
      background:#fff !important;
    }
    .sb,
    .sidebar-backdrop,
    .topbar,
    .app-footer,
    .deployment-page-intro,
    .deployment-selection-note,
    #personnelDeploymentFilterModal,
    .help-fab,
    [class*="-help-fab"]{
      display:none !important;
    }
    .layout-shell,
    main,
    .main,
    .content,
    .container{
      display:block !important;
      width:100% !important;
      max-width:none !important;
      margin:0 !important;
      padding:0 !important;
      overflow:visible !important;
    }
    .deployment-report-shell{
      display:block !important;
      overflow:visible !important;
      border:0 !important;
      border-radius:0 !important;
      padding:0 !important;
      background:#fff !important;
    }
    .deployment-report{
      width:100% !important;
      min-width:0 !important;
      margin:0 !important;
      padding:0 !important;
      box-shadow:none !important;
    }
    .deployment-report-heading{
      margin-bottom:8mm;
    }
    .deployment-report-heading h2{
      font-size:22pt;
    }
    .deployment-report th,
    .deployment-report td{
      border-color:#000 !important;
      padding:6px 5px;
      font-size:9pt;
    }
    .deployment-report thead{
      display:table-header-group;
    }
    .deployment-report tr{
      break-inside:avoid;
    }
  }
</style>

<div class="modal-overlay" id="personnelDeploymentFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="personnelDeploymentFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:760px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="personnelDeploymentFilterTitle">Personnel Deployment Report Filters</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Choose the location, position, and coverage period to build the report.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/attendance/personnel-deployment')) ?>">
      <div class="modal-body">
        <div class="deployment-filter-grid">
          <div>
            <label for="deployment_from">From</label>
            <input class="input" id="deployment_from" type="date" name="from" value="<?= e($from) ?>" required>
          </div>
          <div>
            <label for="deployment_to">To</label>
            <input class="input" id="deployment_to" type="date" name="to" value="<?= e($to) ?>" required>
          </div>

          <?php if ($isAgencyView): ?>
            <div>
              <label>Agency</label>
              <input class="input" value="<?= e($agencyName) ?>" readonly>
              <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            </div>
          <?php else: ?>
            <div>
              <label for="deployment_agency_id">Agency</label>
              <select class="input" id="deployment_agency_id" name="agency_id" required>
                <option value="">-- select agency --</option>
                <?php foreach ($agencies as $agency): ?>
                  <?php $optionAgencyId = (int)($agency['id'] ?? 0); ?>
                  <option value="<?= e((string)$optionAgencyId) ?>" <?= $agencyId === $optionAgencyId ? 'selected' : '' ?>>
                    <?= e((string)($agency['name'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div>
            <label for="deployment_building_id">Building</label>
            <select class="input" id="deployment_building_id" name="building_id" required>
              <option value="">-- select building --</option>
              <?php foreach ((array)($buildingOptionsByAgency[$agencyId] ?? []) as $building): ?>
                <?php $optionBuildingId = (int)($building['id'] ?? 0); ?>
                <option value="<?= e((string)$optionBuildingId) ?>" <?= $buildingId === $optionBuildingId ? 'selected' : '' ?>>
                  <?= e((string)($building['name'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="full">
            <label for="deployment_position">Position / Post</label>
            <select class="input" id="deployment_position" name="position" required>
              <option value="">-- select position --</option>
              <?php foreach ($positionOptions as $position): ?>
                <option value="<?= e($position) ?>" <?= strcasecmp($positionName, $position) === 0 ? 'selected' : '' ?>><?= e($position) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="small" style="margin-top:6px; opacity:.75;">Only positions with a duty schedule in the chosen period are listed.</div>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Generate Report</button>
        <a class="btn" href="<?= e(Response::url('/attendance/personnel-deployment')) ?>">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="deployment-page-intro">
    <div>
      <h2>Personnel Deployment Report</h2>
      <p>Daily personnel assigned to a selected post, with actual biometric attendance and approved reliever coverage.</p>
    </div>
    <div class="deployment-actions">
      <button class="btn" type="button" data-open-modal="personnelDeploymentFilterModal">Change Filters</button>
      <?php if ($reportReady): ?>
        <a class="btn" href="<?= e($excelUrl) ?>">Export Excel</a>
        <button class="btn primary" type="button" onclick="window.print()">Print / Save PDF</button>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!$reportReady): ?>
    <div class="deployment-selection-note<?= $selectionError !== '' ? ' is-error' : '' ?>">
      <?= e($selectionError !== '' ? $selectionError : 'Choose the report filters to continue.') ?>
    </div>
  <?php endif; ?>

  <?php if ($reportReady): ?>
    <div class="deployment-report-shell">
      <section class="deployment-report" aria-label="Personnel Deployment Report">
        <header class="deployment-report-heading">
          <h2>Personnel Deployment Report</h2>
          <div class="deployment-report-meta"><strong>Date Range:</strong> <?= e($dateRangeLabel) ?></div>
          <div class="deployment-report-meta">Building: <?= e($buildingName) ?></div>
          <div class="deployment-report-meta">Position: <?= e($positionName) ?></div>
          <div class="deployment-report-meta">Agency: <?= e($agencyName) ?></div>
        </header>

        <table>
          <colgroup>
            <col class="col-date">
            <col class="col-time">
            <col class="col-time">
            <col class="col-schedule">
            <col class="col-position">
            <col class="col-reliever">
            <col class="col-name">
          </colgroup>
          <thead>
            <tr>
              <th rowspan="2">DATE</th>
              <th colspan="2">ACTUAL ATTENDANCE</th>
              <th rowspan="2">SCHEDULE</th>
              <th rowspan="2">POSITION</th>
              <th rowspan="2">RELIEVER</th>
              <th rowspan="2">NAME OF THE<br>EMPLOYEE ON DUTY</th>
            </tr>
            <tr>
              <th>IN</th>
              <th>OUT</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <?php $isVacant = !empty($row['is_vacant']); ?>
              <tr>
                <td class="center"><strong><?= e($dateLabel((string)($row['work_date'] ?? ''))) ?></strong></td>
                <td class="center"><?= e((string)($row['duty_in_label'] ?? '')) ?></td>
                <td class="center"><?= e((string)($row['duty_out_label'] ?? '')) ?></td>
                <td class="center"><?= e((string)($row['schedule_label'] ?? '')) ?></td>
                <td><?= e((string)($row['position_display'] ?? '')) ?></td>
                <td><?= e((string)($row['reliever_display'] ?? '')) ?></td>
                <td class="employee-name<?= $isVacant ? ' vacant' : '' ?>"><?= e((string)($row['employee_on_duty'] ?? '')) ?></td>
              </tr>
            <?php endforeach; ?>
            <tr class="total-row">
              <td class="center">TOTAL</td>
              <td class="total-hours" colspan="2"><?= e($totalHoursLabel) ?></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </section>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var buildingMap = <?= json_encode($buildingOptionsByAgency, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  var positionMap = <?= json_encode($positionOptionsByLocation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  var agencySelect = document.getElementById('deployment_agency_id');
  var buildingSelect = document.getElementById('deployment_building_id');
  var positionSelect = document.getElementById('deployment_position');
  var fixedAgencyId = <?= json_encode((string)$agencyId) ?>;
  var initialBuildingId = <?= json_encode((string)$buildingId) ?>;
  var initialPosition = <?= json_encode($positionName, JSON_UNESCAPED_UNICODE) ?>;

  function agencyId() {
    return agencySelect ? agencySelect.value : fixedAgencyId;
  }

  function populatePositions(preferred) {
    if (!positionSelect) return;
    var key = agencyId() + '|' + (buildingSelect ? buildingSelect.value : '');
    var options = positionMap[key] || [];
    positionSelect.innerHTML = '';
    positionSelect.appendChild(new Option('-- select position --', ''));
    options.forEach(function (position) {
      positionSelect.appendChild(new Option(position, position));
    });
    if (preferred && options.some(function (position) {
      return String(position).toLowerCase() === String(preferred).toLowerCase();
    })) {
      positionSelect.value = options.find(function (position) {
        return String(position).toLowerCase() === String(preferred).toLowerCase();
      });
    }
  }

  function populateBuildings(preferredBuilding, preferredPosition) {
    if (!buildingSelect) return;
    var options = buildingMap[agencyId()] || [];
    buildingSelect.innerHTML = '';
    buildingSelect.appendChild(new Option('-- select building --', ''));
    options.forEach(function (building) {
      buildingSelect.appendChild(new Option(building.name || ('Building #' + building.id), String(building.id)));
    });
    if (preferredBuilding && options.some(function (building) {
      return String(building.id) === String(preferredBuilding);
    })) {
      buildingSelect.value = String(preferredBuilding);
    } else if (options.length === 1) {
      buildingSelect.value = String(options[0].id);
    }
    populatePositions(preferredPosition || '');
  }

  if (agencySelect) {
    agencySelect.addEventListener('change', function () {
      populateBuildings('', '');
    });
  }
  if (buildingSelect) {
    buildingSelect.addEventListener('change', function () {
      populatePositions('');
    });
  }
  populateBuildings(initialBuildingId, initialPosition);
})();
</script>
