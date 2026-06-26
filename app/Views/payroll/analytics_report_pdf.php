<?php
use App\Core\Response;

/**
 * View expects: $report (array), $reportFilters (array)
 * Guard against undefined variables to avoid notices.
 */
$report = $report ?? [];
$reportFilters = $reportFilters ?? [];

$columns = is_array($report['columns'] ?? null) ? $report['columns'] : [];

$rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
$summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
$generatedAt = date('M d, Y h:i A', strtotime((string)($report['generated_at'] ?? 'now')));
$queryString = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
$backUrl = Response::url('/payroll/analytics') . ($queryString !== '' ? '?' . $queryString : '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e((string)($report['title'] ?? 'Analytics Report')) ?> PDF View</title>
  <style>
    @page{
      size: legal landscape;
      margin: 10mm;
    }

    *{ box-sizing:border-box; }

    body{
      margin:0;
      font-family: Arial, Helvetica, sans-serif;
      background:#f8fafc;
      color:#0f172a;
    }

    .page{
      max-width:100%;
      margin:0 auto;
      padding:20px;
    }

    .toolbar{
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:12px;
      margin-bottom:18px;
      padding:12px 16px;
      border:1px solid #cbd5e1;
      border-radius:12px;
      background:#ffffff;
    }

    .toolbar-copy{
      display:grid;
      gap:4px;
      color:#475569;
      font-size:13px;
    }

    .toolbar-copy strong{
      color:#0f172a;
      font-size:15px;
    }

    .toolbar-actions{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
    }

    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-height:38px;
      padding:0 14px;
      border-radius:8px;
      border:1px solid #cbd5e1;
      background:#ffffff;
      color:#0f172a;
      text-decoration:none;
      font-size:14px;
      font-weight:700;
      cursor:pointer;
    }

    .btn.primary{
      border-color:#1d4ed8;
      background:#1d4ed8;
      color:#ffffff;
    }

    .sheet{
      border:1px solid #cbd5e1;
      border-radius:16px;
      background:#ffffff;
      padding:18px;
    }

    .hero{
      display:flex;
      justify-content:space-between;
      align-items:flex-start;
      gap:18px;
      flex-wrap:wrap;
      margin-bottom:18px;
    }

    .hero h1{
      margin:0 0 10px;
      font-size:28px;
      line-height:1.1;
    }

    .hero p{
      margin:0;
      max-width:880px;
      color:#475569;
      line-height:1.7;
    }

    .badge{
      display:inline-flex;
      align-items:center;
      min-height:28px;
      padding:0 10px;
      border-radius:999px;
      border:1px solid #bfdbfe;
      background:#eff6ff;
      color:#1d4ed8;
      font-size:12px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.04em;
      margin-bottom:10px;
    }

    .hero-side{
      display:grid;
      gap:10px;
      min-width:260px;
    }

    .hero-pill{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-height:42px;
      padding:0 14px;
      border-radius:999px;
      border:1px solid #bfdbfe;
      background:#eff6ff;
      color:#1d4ed8;
      font-size:14px;
      font-weight:700;
      white-space:nowrap;
    }

    .summary-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
      gap:12px;
      margin-bottom:14px;
    }

    .summary-card{
      padding:14px 16px;
      border:1px solid #dbeafe;
      border-radius:14px;
      background:#f8fbff;
    }

    .summary-card .label{
      color:#64748b;
      font-size:12px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    .summary-card .value{
      margin-top:6px;
      color:#0f172a;
      font-size:22px;
      font-weight:800;
      line-height:1.15;
    }

    .scope-row{
      display:flex;
      flex-wrap:wrap;
      gap:10px;
      margin-bottom:14px;
    }

    .scope-pill{
      display:inline-flex;
      align-items:center;
      gap:6px;
      padding:10px 14px;
      border-radius:999px;
      border:1px solid #cbd5e1;
      background:#ffffff;
      color:#334155;
      font-size:13px;
    }

    .scope-pill strong{
      color:#0f172a;
    }

    .note{
      margin:0 0 14px;
      color:#475569;
      line-height:1.7;
    }

    .table-wrap{
      overflow:hidden;
      border:1px solid #dbeafe;
      border-radius:16px;
    }

    table{
      width:100%;
      border-collapse:collapse;
    }

    th, td{
      padding:12px 14px;
      border-bottom:1px solid #dbeafe;
      text-align:left;
      vertical-align:top;
      font-size:13px;
    }

    th{
      background:#f8fbff;
      color:#475f7f;
      font-size:12px;
      font-weight:800;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    tbody tr:nth-child(even) td{
      background:#fbfdff;
    }

    tbody tr:last-child td{
      border-bottom:0;
    }

    .empty{
      padding:28px 16px;
      border:1px dashed #cbd5e1;
      border-radius:14px;
      background:#f8fafc;
      text-align:center;
      color:#64748b;
      line-height:1.7;
    }

    @media print{
      body{
        background:#ffffff;
      }

      .page{
        padding:0;
      }

      .toolbar{
        display:none;
      }

      .sheet{
        border:0;
        border-radius:0;
        padding:0;
      }
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="toolbar">
      <div class="toolbar-copy">
        <strong>PDF / Print View</strong>
        <span>Use your browser's print dialog to save this report as PDF.</span>
      </div>
      <div class="toolbar-actions">
        <a class="btn" href="<?= e($backUrl) ?>">Back to Analytics</a>
        <button class="btn primary" type="button" onclick="window.print()">Print / Save PDF</button>
      </div>
    </div>

    <div class="sheet">
      <div class="hero">
        <div>
          <div class="badge"><?= e((string)($report['category'] ?? 'Reports')) ?> Report</div>
          <h1><?= e((string)($report['title'] ?? 'Analytics Report')) ?></h1>
          <p><?= e((string)($report['description'] ?? '')) ?></p>
        </div>
        <div class="hero-side">
          <div class="hero-pill"><?= e((string)($report['supports'] ?? 'Standard scope')) ?></div>
          <div class="hero-pill">Generated <?= e($generatedAt) ?></div>
        </div>
      </div>

      <?php if ($summary !== []): ?>
        <div class="summary-grid">
          <?php foreach ($summary as $metric): ?>
            <div class="summary-card">
              <div class="label"><?= e((string)($metric['label'] ?? 'Metric')) ?></div>
              <div class="value"><?= e((string)($metric['value'] ?? '0')) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="scope-row">
        <?php if ((string)($report['key'] ?? '') === 'payroll_voucher'): ?>
          <span class="scope-pill"><strong>Cutoff</strong> <?= e((string)($reportFilters['from'] ?? '')) ?></span>
        <?php else: ?>
          <span class="scope-pill"><strong>Date</strong> <?= e((string)($reportFilters['from'] ?? '') . ' to ' . (string)($reportFilters['to'] ?? '')) ?></span>
        <?php endif; ?>
        <span class="scope-pill"><strong>Agency</strong> <?= e((string)($reportFilters['agency_name'] ?? 'All visible agencies')) ?></span>
        <span class="scope-pill"><strong>Building</strong> <?= e((string)($reportFilters['building_name'] ?? 'All visible buildings')) ?></span>
        <span class="scope-pill"><strong>Employee</strong> <?= e((string)($reportFilters['employee_name'] ?? 'All visible employees')) ?></span>
      </div>

      <?php if (!empty($report['preview_note'])): ?>
        <p class="note"><?= e((string)$report['preview_note']) ?></p>
      <?php endif; ?>

      <?php if ($rows !== [] && $columns !== []): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <?php foreach ($columns as $column): ?>
                  <th><?= e((string)($column['label'] ?? 'Column')) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <?php foreach ($columns as $column): ?>
                    <?php $columnKey = (string)($column['key'] ?? ''); ?>
                    <td><?= e((string)($row[$columnKey] ?? '-')) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty"><?= e((string)($report['empty_message'] ?? 'No rows matched the selected filters.')) ?></div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
