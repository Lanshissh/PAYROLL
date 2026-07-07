<style>
.approval-page {
  display: grid;
  gap: 16px;
  --approval-accent: #0f766e;
  --approval-accent-soft: #ccfbf1;
  --approval-accent-border: rgba(15, 118, 110, .2);
  --approval-note-border: rgba(15, 118, 110, .14);
  --approval-note-bg: rgba(240, 253, 250, .82);
  --approval-hero-glow: rgba(34, 197, 94, .22);
  --approval-hero-mid: #eef7f1;
  --approval-hero-end: #fff8ed;
  --approval-hero-orb: rgba(7, 89, 133, .12);
  --approval-card-glow: rgba(15, 118, 110, .14);
  --approval-browser-glow: rgba(34, 197, 94, .18);
  --approval-browser-mid: #f4fbf7;
  --approval-browser-end: #fffdf5;
  --approval-dark-glow: rgba(20, 184, 166, .18);
}

.approval-page--request {
  --approval-accent: #1d4ed8;
  --approval-accent-soft: #dbeafe;
  --approval-accent-border: rgba(29, 78, 216, .22);
  --approval-note-border: rgba(29, 78, 216, .14);
  --approval-note-bg: rgba(239, 246, 255, .84);
  --approval-hero-glow: rgba(96, 165, 250, .24);
  --approval-hero-mid: #eef4ff;
  --approval-hero-end: #f5f3ff;
  --approval-hero-orb: rgba(76, 29, 149, .12);
  --approval-card-glow: rgba(59, 130, 246, .14);
  --approval-browser-glow: rgba(96, 165, 250, .18);
  --approval-browser-mid: #eef4ff;
  --approval-browser-end: #f6f8ff;
  --approval-dark-glow: rgba(59, 130, 246, .22);
}

.approval-page .card {
  border: 1px solid rgba(11, 31, 63, .08);
  box-shadow: 0 18px 45px rgba(15, 23, 42, .06);
}

.approval-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(320px, .85fr);
  gap: 16px;
  align-items: stretch;
}

.approval-hero--single {
  grid-template-columns: minmax(0, 1fr);
}

.approval-hero-card,
.approval-filter-card,
.approval-request-card,
.approval-browser-card,
.approval-table-card,
.approval-workflow-summary-card {
  border-radius: 22px;
  overflow: hidden;
}

.approval-hero-card,
.approval-filter-card,
.approval-request-card,
.approval-browser-card,
.approval-table-card,
.approval-workflow-summary-card {
  padding: 22px;
}

.approval-hero-card {
  position: relative;
  padding: 26px;
  color: #0b1324;
  background:
    radial-gradient(circle at top right, var(--approval-hero-glow), transparent 32%),
    linear-gradient(135deg, #f7fbff 0%, var(--approval-hero-mid) 44%, var(--approval-hero-end) 100%);
}

.approval-hero-card::after {
  content: "";
  position: absolute;
  right: -72px;
  bottom: -86px;
  width: 230px;
  height: 230px;
  border-radius: 999px;
  background: var(--approval-hero-orb);
}

.approval-hero-content {
  position: relative;
  z-index: 1;
}

.approval-kicker {
  margin: 0 0 8px;
  color: var(--approval-accent);
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .16em;
  text-transform: uppercase;
}

.approval-hero h1 {
  margin: 0;
  max-width: 720px;
  color: #0f172a;
  font-size: clamp(2rem, 4vw, 3.6rem);
  line-height: .98;
  letter-spacing: -.06em;
}

.approval-hero-lead {
  max-width: 760px;
  margin: 14px 0 0;
  color: #475569;
  font-size: 1rem;
  line-height: 1.7;
}

.approval-process-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin-top: 22px;
}

.approval-process-step {
  min-height: 136px;
  padding: 16px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: rgba(255, 255, 255, .72);
  backdrop-filter: blur(10px);
}

.approval-process-step-num {
  display: inline-flex;
  width: 32px;
  height: 32px;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  border-radius: 999px;
  color: #fff;
  background: var(--approval-accent);
  font-weight: 900;
}

.approval-process-step strong {
  display: block;
  color: #0f172a;
}

.approval-process-step > span:not(.approval-process-step-num) {
  display: block;
  margin-top: 6px;
  color: #64748b;
  font-size: .88rem;
  line-height: 1.45;
}

.approval-summary-grid,
.approval-browser-dashboard {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
  margin-top: 18px;
}

.approval-mini-stat,
.approval-browser-dashboard-card {
  position: relative;
  padding: 18px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 20px;
  background: rgba(255, 255, 255, .78);
}

.approval-browser-dashboard-card.has-alert {
  padding-right: 52px;
}

.approval-browser-dashboard-card.has-alert::after {
  content: "!";
  position: absolute;
  top: 12px;
  right: 12px;
  width: 24px;
  height: 24px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
  color: #ffffff;
  border: 2px solid #ffffff;
  font-size: 14px;
  font-weight: 900;
  line-height: 1;
  box-shadow: 0 10px 22px rgba(37, 99, 235, 0.24);
}

a.approval-browser-dashboard-card {
  display: block;
  color: inherit;
  text-decoration: none;
  transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
}

a.approval-browser-dashboard-card:hover,
a.approval-browser-dashboard-card:focus-visible {
  transform: translateY(-2px);
  box-shadow: 0 16px 30px rgba(15, 23, 42, .08);
  text-decoration: none;
}

.approval-mini-stat b,
.approval-browser-dashboard-value {
  display: block;
  margin-top: 6px;
  color: #0f172a;
  font-size: 2rem;
  line-height: 1;
  font-weight: 900;
}

.approval-mini-stat span {
  display: block;
  margin-top: 7px;
  color: #64748b;
  font-size: .78rem;
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
}

.approval-filter-card {
  background:
    linear-gradient(180deg, rgba(255,255,255,.96), rgba(248,250,252,.98)),
    radial-gradient(circle at top left, rgba(14, 165, 233, .16), transparent 35%);
}

.approval-filter-card h2,
.approval-request-card h2,
.approval-browser-card h2,
.approval-table-card h2 {
  margin: 0;
  color: #0f172a;
  letter-spacing: -.03em;
}

.approval-filter-form,
.approval-request-form {
  display: grid;
  gap: 12px;
}

.approval-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.approval-actions-row,
.approval-action-stack {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
}

.approval-actions-row {
  margin-top: 4px;
}

.approval-note,
.approval-filter-note,
.approval-review-note {
  padding: 12px 14px;
  border: 1px solid var(--approval-note-border);
  border-radius: 16px;
  color: #475569;
  background: var(--approval-note-bg);
  font-size: .9rem;
  line-height: 1.55;
}

.approval-status-strip,
.approval-browser-meta {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 14px;
}

.approval-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 28px;
  padding: 6px 10px;
  border-radius: 999px;
  border: 1px solid rgba(15, 23, 42, .08);
  color: #334155;
  background: #f8fafc;
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .04em;
  text-transform: uppercase;
  white-space: nowrap;
}

.approval-badge.primary {
  color: var(--approval-accent);
  border-color: var(--approval-accent-border);
  background: var(--approval-accent-soft);
}

.approval-badge.success {
  color: #166534;
  border-color: rgba(22, 101, 52, .18);
  background: #dcfce7;
}

.approval-badge.warn {
  color: #92400e;
  border-color: rgba(146, 64, 14, .2);
  background: #fef3c7;
}

.approval-badge.danger {
  color: #991b1b;
  border-color: rgba(153, 27, 27, .18);
  background: #fee2e2;
}

.approval-badge.muted {
  color: #475569;
  background: #f1f5f9;
}

.approval-request-card,
.approval-browser-card {
  background:
    radial-gradient(circle at bottom right, var(--approval-card-glow), transparent 34%),
    #fff;
}

.approval-section-title {
  display: flex;
  gap: 16px;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.approval-section-title p {
  margin: 6px 0 0;
  color: #64748b;
  line-height: 1.55;
}

.approval-request-cta {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}

.approval-request-launch {
  min-width: 148px;
}

.approval-browser-surface {
  display: flex;
  gap: 18px;
  justify-content: space-between;
  align-items: center;
  padding: 22px 20px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 24px;
  background:
    radial-gradient(circle at top right, var(--approval-browser-glow), transparent 30%),
    linear-gradient(135deg, #f7fbff 0%, var(--approval-browser-mid) 48%, var(--approval-browser-end) 100%);
}

.approval-browser-copy {
  display: grid;
  gap: 14px;
}

.approval-browser-meta {
  gap: 10px;
  margin-top: 0;
}

.approval-browser-open {
  min-width: 300px;
  min-height: 68px;
  border-radius: 22px;
  font-size: 1rem;
  font-weight: 800;
}

.approval-page--approval .approval-browser-open.btn.primary {
  background: linear-gradient(135deg, #1238bf 0%, #0630a7 100%);
  color: #ffffff;
  border-color: #0b3bbd;
  box-shadow: 0 18px 32px rgba(37, 99, 235, .22);
}

.approval-page--approval .approval-browser-open.btn.primary:hover {
  background: linear-gradient(135deg, #1238bf 0%, #0630a7 100%);
  color: #ffffff;
}

.approval-browser-dashboard-card.is-pending {
  border-color: rgba(59, 130, 246, .28);
  background: rgba(239, 246, 255, .88);
}

.approval-browser-dashboard-card.is-approved {
  border-color: rgba(34, 197, 94, .28);
  background: rgba(240, 253, 244, .88);
}

.approval-browser-dashboard-card.is-declined {
  border-color: rgba(244, 114, 182, .28);
  background: rgba(253, 242, 248, .88);
}

.approval-browser-dashboard-card.is-total {
  border-color: rgba(148, 163, 184, .25);
  background: rgba(248, 250, 252, .95);
}

.approval-browser-reminder {
  margin-top: 18px;
  padding: 18px 20px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 22px;
  background: #f8fafc;
}

.approval-browser-reminder strong {
  display: block;
  margin-top: 6px;
  color: #0f172a;
  font-size: 1.05rem;
}

.approval-browser-reminder.is-pending {
  border-color: rgba(59, 130, 246, .28);
  background: rgba(239, 246, 255, .86);
}

.approval-browser-reminder.is-approved {
  border-color: rgba(34, 197, 94, .28);
  background: rgba(240, 253, 244, .88);
}

.approval-browser-reminder.is-declined {
  border-color: rgba(244, 114, 182, .28);
  background: rgba(253, 242, 248, .86);
}

.approval-browser-reminder.is-empty {
  border-color: rgba(148, 163, 184, .28);
  background: rgba(248, 250, 252, .92);
}

.approval-workflow-help-button {
  position: fixed;
  right: clamp(18px, 3vw, 32px);
  bottom: clamp(18px, 3vw, 32px);
  z-index: 9000;
  width: 56px;
  height: 56px;
  border: 0;
  border-radius: 999px;
  color: #fff;
  background: var(--primary, #2563eb);
  box-shadow: 0 18px 36px rgba(37, 99, 235, .32);
  font-size: 28px;
  font-weight: 900;
  line-height: 1;
  cursor: pointer;
  transition: transform .2s ease, box-shadow .2s ease;
}

.approval-workflow-help-button:hover,
.approval-workflow-help-button:focus-visible {
  transform: translateY(-2px);
  box-shadow: 0 22px 42px rgba(37, 99, 235, .38);
}

.dark-mode .approval-workflow-help-button {
  background: var(--primary, #4f8cff);
  box-shadow: 0 18px 36px rgba(79, 140, 255, .28);
}

.approval-modal--workflow {
  --approval-accent: #0f766e;
}

.approval-modal.approval-modal--workflow .modal {
  width: min(1080px, calc(100vw - 40px));
  max-width: none;
}

.approval-modal--workflow .modal-body {
  padding: 22px;
}

.approval-modal--workflow .approval-hero-lead {
  max-width: 760px;
  margin-top: 8px;
}

.approval-table-wrap {
  overflow: auto;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: #fff;
}

.approval-requests-table {
  margin: 0;
}

.approval-requests-table td {
  vertical-align: top;
}

.approval-note-cell {
  max-width: 360px;
  color: #475569;
  line-height: 1.5;
}

.approval-empty {
  padding: 28px;
  text-align: center;
  color: #64748b;
}

.approval-empty strong {
  display: block;
  margin-bottom: 6px;
  color: #0f172a;
  font-size: 1rem;
}

.approval-modal {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 18px;
  background: rgba(15, 23, 42, .62);
  opacity: 0;
  pointer-events: none;
  transition: opacity .18s ease;
}

.approval-modal.is-open {
  opacity: 1;
  pointer-events: auto;
}

.approval-modal .modal {
  width: min(560px, calc(100vw - 36px));
  max-width: none;
  overflow: hidden;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 24px;
  background: #fff;
  box-shadow: 0 30px 90px rgba(15, 23, 42, .28);
  transform: translateY(10px) scale(.98);
  transition: transform .18s ease;
}

.approval-modal.is-open .modal {
  transform: translateY(0) scale(1);
}

.approval-modal--request .modal {
  width: min(920px, calc(100vw - 40px));
}

.approval-modal--viewer {
  padding: 12px;
}

.approval-modal--viewer .modal {
  width: min(1600px, calc(100vw - 24px));
}

.approval-modal--viewer .modal-body {
  padding: 16px;
}

.approval-modal .modal-header,
.approval-modal .modal-actions {
  display: flex;
  gap: 12px;
  justify-content: space-between;
  align-items: center;
  padding: 18px 22px;
  border-bottom: 1px solid rgba(15, 23, 42, .08);
}

.approval-modal .modal-header h2 {
  margin: 0;
  color: #0f172a;
}

.approval-modal .modal-body {
  padding: 22px;
}

.approval-modal .modal-actions {
  justify-content: flex-end;
  border-top: 1px solid rgba(15, 23, 42, .08);
  border-bottom: 0;
  background: #f8fafc;
}

.approval-modal .modal-close {
  width: 38px;
  height: 38px;
  border: 0;
  border-radius: 999px;
  color: #0f172a;
  background: #f1f5f9;
  cursor: pointer;
  font-size: 1.4rem;
  line-height: 1;
}

.approval-modal .modal form {
  margin: 0;
}

html[data-theme="dark"] .approval-hero-card {
  color: #e5eef9;
  background:
    radial-gradient(circle at top right, var(--approval-dark-glow), transparent 34%),
    linear-gradient(135deg, #0f172a 0%, #111827 48%, #1f2937 100%);
}

html[data-theme="dark"] .approval-hero h1,
html[data-theme="dark"] .approval-process-step strong,
html[data-theme="dark"] .approval-mini-stat b,
html[data-theme="dark"] .approval-filter-card h2,
html[data-theme="dark"] .approval-request-card h2,
html[data-theme="dark"] .approval-browser-card h2,
html[data-theme="dark"] .approval-table-card h2,
html[data-theme="dark"] .approval-browser-copy strong,
html[data-theme="dark"] .approval-browser-dashboard-value,
html[data-theme="dark"] .approval-browser-reminder strong,
html[data-theme="dark"] .approval-modal .modal-header h2,
html[data-theme="dark"] .approval-empty strong {
  color: #f8fafc;
}

html[data-theme="dark"] .approval-hero-lead,
html[data-theme="dark"] .approval-process-step > span:not(.approval-process-step-num),
html[data-theme="dark"] .approval-mini-stat span,
html[data-theme="dark"] .approval-section-title p,
html[data-theme="dark"] .approval-note-cell,
html[data-theme="dark"] .approval-browser-copy .small,
html[data-theme="dark"] .approval-browser-dashboard-card .small,
html[data-theme="dark"] .approval-browser-reminder .small,
html[data-theme="dark"] .approval-empty {
  color: #cbd5e1;
}

html[data-theme="dark"] .approval-filter-card,
html[data-theme="dark"] .approval-request-card,
html[data-theme="dark"] .approval-browser-card,
html[data-theme="dark"] .approval-table-card,
html[data-theme="dark"] .approval-modal .modal {
  background: #111827;
}

html[data-theme="dark"] .approval-process-step,
html[data-theme="dark"] .approval-mini-stat,
html[data-theme="dark"] .approval-browser-dashboard-card,
html[data-theme="dark"] .approval-browser-reminder,
html[data-theme="dark"] .approval-table-wrap {
  border-color: rgba(148, 163, 184, .18);
  background: rgba(15, 23, 42, .82);
}

html[data-theme="dark"] .approval-browser-surface {
  border-color: rgba(148, 163, 184, .18);
  background:
    radial-gradient(circle at top right, var(--approval-dark-glow), transparent 34%),
    linear-gradient(135deg, #0f172a 0%, #111827 48%, #1f2937 100%);
}

html[data-theme="dark"] .approval-note,
html[data-theme="dark"] .approval-filter-note,
html[data-theme="dark"] .approval-review-note,
html[data-theme="dark"] .approval-modal .modal-actions,
html[data-theme="dark"] .approval-modal .modal-close {
  border-color: rgba(148, 163, 184, .18);
  color: #dbeafe;
  background: #0f172a;
}

@media (max-width: 1040px) {
  .approval-hero,
  .approval-summary-grid,
  .approval-browser-dashboard {
    grid-template-columns: 1fr;
  }

  .approval-browser-surface {
    display: grid;
  }

  .approval-browser-open {
    min-width: 0;
    width: 100%;
  }
}

@media (max-width: 760px) {
  .approval-hero-card,
  .approval-filter-card,
  .approval-request-card,
  .approval-browser-card,
  .approval-table-card {
    border-radius: 18px;
    padding: 18px;
  }

  .approval-process-grid,
  .approval-form-grid,
  .approval-browser-dashboard {
    grid-template-columns: 1fr;
  }

  .approval-section-title {
    display: grid;
  }

  .approval-modal {
    padding: 12px;
  }

  .approval-modal .modal-header,
  .approval-modal .modal-body,
  .approval-modal .modal-actions {
    padding-left: 16px;
    padding-right: 16px;
  }
}
</style>
