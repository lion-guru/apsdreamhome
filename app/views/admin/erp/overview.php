<?php
$s = $stats ?? [];
$recent = $recent_activity ?? [];
$cashFlow = $cash_flow_chart ?? [];
$pipeline = $lead_pipeline_chart ?? [];
$updated = $updated_at ?? date('d M Y, h:i A');
$fmt = function ($v) {
    $n = (int) round((float)$v);
    $neg = $n < 0;
    $s = (string) abs($n);
    if (strlen($s) <= 3) {
        $g = $s;
    } else {
        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);
        $parts = [];
        while (strlen($rest) > 2) { array_unshift($parts, substr($rest, -2)); $rest = substr($rest, 0, -2); }
        if ($rest !== '') array_unshift($parts, $rest);
        $g = implode(',', $parts) . ',' . $last3;
    }
    return ($neg ? '-' : '') . '₹' . $g;
};
$tenantId = (int)($tenant_id ?? 1);
$colonies = $colony_summary ?? [];
$byMode = $collections_by_mode ?? [];
$leaderboardData = $leaderboard ?? [];
$sparkBookingsData = $spark_bookings ?? [];
$sparkLeadsData = $spark_leads ?? [];
$sparkMoneyData = $spark_money ?? [];
$pipelineByStatus = [];
foreach ($pipeline as $pl) { $pipelineByStatus[(string)($pl['status'] ?? '')] = (int)($pl['cnt'] ?? 0); }
$funnelStages = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'negotiation' => 'Negotiation', 'booked' => 'Booked', 'closed_won' => 'Won'];
$funnelBase = $pipelineByStatus['new'] ?? array_sum($pipelineByStatus);
$cashRangeDays = (int)($cash_range_days ?? 7);
$tenantPreview = (int)($tenant_preview ?? 0);
$erpRangeUrl = function ($d) use ($tenantPreview) {
    $q = 'range=' . (int)$d;
    if ($tenantPreview > 0) $q = 'tenant=' . $tenantPreview . '&' . $q;
    return BASE_URL . '/admin/erp?' . $q;
};
$cashReceiptsTotal = array_sum(array_column($cashFlow, 'receipts'));
$cashPaymentsTotal = array_sum(array_column($cashFlow, 'payments'));
$todayNet = (float)($s['money_today_collections'] ?? 0) - (float)($s['money_today_payments'] ?? 0);
$pipelineTotal = array_sum(array_column($pipeline, 'cnt'));
$deltaHtml = function ($cur, $prev) {
    $cur = (float)$cur; $prev = (float)$prev;
    if ($prev <= 0) return '<span class="mc-delta mc-delta--na">—</span>';
    $p = round(($cur - $prev) / $prev * 100, 1);
    $cls = $p >= 0 ? 'mc-delta--up' : 'mc-delta--down';
    $arrow = $p >= 0 ? '▲' : '▼';
    return '<span class="mc-delta ' . $cls . '">' . $arrow . ' ' . abs($p) . '%</span>';
};
?>

<style>
.erp-modern-header{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 50%,#0d9488 100%);border-radius:16px;padding:28px 32px;margin-bottom:24px;position:relative;overflow:hidden}
.erp-modern-header::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M20 20h20v20H20z'/%3E%3C/g%3E%3C/svg%3E")}
.erp-modern-header .hdr-content{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px}
.erp-modern-header h1{margin:0;font-size:1.5rem;font-weight:800;color:#fff;letter-spacing:-0.3px}
.erp-modern-header p{margin:4px 0 0;font-size:0.85rem;color:rgba(255,255,255,0.7)}
.erp-modern-header .hdr-actions{display:flex;gap:10px;flex-wrap:wrap}
.erp-modern-header .hdr-actions a,.erp-modern-header .hdr-actions button,.erp-modern-header .hdr-actions label{padding:8px 18px;border-radius:10px;font-size:0.82rem;font-weight:600;text-decoration:none;transition:all 0.2s;border:1px solid rgba(255,255,255,0.2);color:#fff;background:rgba(255,255,255,0.1);backdrop-filter:blur(8px)}
.erp-modern-header .hdr-actions a:hover,.erp-modern-header .hdr-actions button:hover,.erp-modern-header .hdr-actions label:hover{background:rgba(255,255,255,0.2);transform:translateY(-1px)}

.erp-module-card{background:#fff;border-radius:16px;padding:20px 22px;box-shadow:0 2px 12px rgba(0,0,0,0.04);border:none;position:relative;overflow:hidden;transition:all 0.3s ease}
.erp-module-card:hover{transform:translateY(-4px);box-shadow:0 8px 24px rgba(0,0,0,0.08)}
.erp-module-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:16px 16px 0 0}
.erp-module-card.mc-land::before{background:linear-gradient(90deg,#10b981,#34d399)}
.erp-module-card.mc-sales::before{background:linear-gradient(90deg,#3b82f6,#60a5fa)}
.erp-module-card.mc-money::before{background:linear-gradient(90deg,#14b8a6,#5eead4)}
.erp-module-card.mc-mlm::before{background:linear-gradient(90deg,#f59e0b,#fbbf24)}
.erp-module-card.mc-backoffice::before{background:linear-gradient(90deg,#ef4444,#f87171)}
.erp-module-card .mc-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0}
.erp-module-card .mc-icon.icon-land{background:linear-gradient(135deg,#ecfdf5,#d1fae5);color:#10b981}
.erp-module-card .mc-icon.icon-sales{background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#3b82f6}
.erp-module-card .mc-icon.icon-money{background:linear-gradient(135deg,#f5f3ff,#ede9fe);color:#14b8a6}
.erp-module-card .mc-icon.icon-mlm{background:linear-gradient(135deg,#fffbeb,#fef3c7);color:#f59e0b}
.erp-module-card .mc-icon.icon-backoffice{background:linear-gradient(135deg,#fef2f2,#fee2e2);color:#ef4444}
.erp-module-card .mc-label{font-size:0.72rem;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:12px}
.erp-module-card .mc-stats{display:flex;justify-content:space-between;align-items:flex-end}
.erp-module-card .mc-val{font-size:1.6rem;font-weight:800;color:#1e293b;line-height:1}
.erp-module-card .mc-lbl{font-size:0.72rem;color:#94a3b8;margin-top:2px}

.erp-alert-card{border-radius:14px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;transition:transform 0.2s;margin-bottom:12px}
.erp-alert-card:hover{transform:translateX(4px)}
.erp-alert-card .alert-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.erp-alert-card .alert-content{flex:1;margin:0 16px}
.erp-alert-card .alert-val{font-size:1.4rem;font-weight:800;line-height:1}
.erp-alert-card .alert-lbl{font-size:0.72rem;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin-top:2px}
.erp-alert-card .alert-link{font-size:0.78rem;font-weight:600;text-decoration:underline;white-space:nowrap;padding:6px 14px;border-radius:8px;transition:all 0.2s}

.erp-quick-action{display:flex;align-items:center;gap:14px;padding:14px 18px;border-radius:14px;border:1.5px solid #f1f5f9;background:#fff;text-decoration:none;color:inherit;transition:all 0.25s ease}
.erp-quick-action:hover{transform:translateX(6px);box-shadow:0 4px 16px rgba(0,0,0,0.06);border-color:#e2e8f0;background:#fafbfc}
.erp-quick-action .qa-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;transition:transform 0.2s}
.erp-quick-action:hover .qa-icon{transform:scale(1.1)}
.erp-quick-action .qa-text{flex:1}
.erp-quick-action .qa-title{font-weight:600;color:#1e293b;font-size:0.9rem}
.erp-quick-action .qa-desc{font-size:0.75rem;color:#94a3b8;margin-top:1px}
.erp-quick-action .qa-arrow{color:#cbd5e1;font-size:0.8rem;transition:transform 0.2s}
.erp-quick-action:hover .qa-arrow{transform:translateX(4px);color:#94a3b8}
.erp-quick-action--alert{border-color:#fca5a5;background:#fef2f2}
.erp-quick-action--alert .qa-title{color:#b91c1c}
.erp-quick-action--alert .qa-arrow{color:#ef4444}

.erp-activity-item{display:flex;align-items:flex-start;gap:12px;padding:12px 0;border-bottom:1px solid #f1f5f9;transition:background 0.15s}
.erp-activity-item:last-child{border-bottom:none}
.erp-activity-item:hover{background:#f8fafc;border-radius:8px;margin:0 -8px;padding:12px 8px}
.erp-activity-item .ai-badge{padding:4px 10px;border-radius:8px;font-size:0.65rem;font-weight:700;white-space:nowrap;letter-spacing:0.3px}
.erp-activity-item .ai-type{font-size:0.82rem;color:#1e293b;font-weight:600}
.erp-activity-item .ai-desc{font-size:0.75rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:280px}
.erp-activity-item .ai-date{font-size:0.7rem;color:#94a3b8;white-space:nowrap}

.erp-chart-card{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,0.04);overflow:hidden}
.erp-chart-card .chart-header{padding:18px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.erp-chart-card .chart-header h2{margin:0;font-weight:700;color:#1e293b;font-size:0.95rem}
.erp-chart-card .chart-body{padding:20px 24px;height:280px;position:relative}

.erp-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;margin-bottom:24px}
.erp-module-card{height:100%;display:flex;flex-direction:column;text-decoration:none;color:inherit}
.erp-module-card .mc-top{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.erp-module-card .mc-label{margin-bottom:0}
.erp-module-card .mc-stats{margin-top:auto}
.erp-module-card .mc-val{font-size:clamp(1.12rem,1.5vw,1.55rem);overflow-wrap:anywhere}
.erp-module-card .mc-open{margin-top:14px;padding-top:12px;border-top:1px solid #f1f5f9;font-size:0.75rem;font-weight:700;color:#64748b;display:flex;justify-content:space-between;align-items:center}
.erp-module-card:hover .mc-open{color:#0f172a}
.erp-module-card .mc-open i{transition:transform 0.2s}
.erp-module-card:hover .mc-open i{transform:translateX(3px)}

.erp-ops-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:24px}
.erp-ops-item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px;text-decoration:none;color:inherit;transition:all 0.2s}
a.erp-ops-item:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(0,0,0,0.06);border-color:#99f6e4}
.erp-ops-item .ops-icon{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:#f0fdfa;color:#0d9488;flex-shrink:0}
.erp-ops-item .ops-val{font-weight:800;color:#1e293b;line-height:1.1}
.erp-ops-item .ops-lbl{font-size:0.72rem;color:#94a3b8}

.erp-tools{margin-bottom:24px}
.erp-section-title{font-size:0.95rem;font-weight:700;color:#1e293b;margin:0 0 12px}
.erp-tools-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
.erp-tool{display:flex;flex-direction:column;gap:6px;padding:16px;border:1px solid #e2e8f0;border-radius:14px;background:#fff;text-decoration:none;color:#1e293b;transition:all 0.2s}
.erp-tool:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(0,0,0,0.07);border-color:#99f6e4;color:#1e293b}
.erp-tool i{font-size:1.25rem;color:#0d9488}
.erp-tool strong{font-size:0.85rem}
.erp-tool span{font-size:0.72rem;color:#94a3b8;line-height:1.35}

.erp-alert-row{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:24px}
.erp-alert-card{margin-bottom:0;background:#fff;border:1px solid #e2e8f0}
.erp-alert-card--danger{background:#fef2f2;border-color:#fecaca}
.erp-alert-card--danger .alert-icon{background:#fee2e2;color:#dc2626}
.erp-alert-card--warning{background:#fffbeb;border-color:#fde68a}
.erp-alert-card--warning .alert-icon{background:#fef3c7;color:#d97706}
.erp-alert-card .alert-val{font-size:clamp(1.05rem,1.4vw,1.4rem);overflow-wrap:anywhere}

.erp-two-col{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;margin-bottom:24px;align-items:start}
.erp-two-col > *,.erp-chart-grid > *, .erp-kpi-grid > *, .erp-tools-grid > *, .erp-alert-row > *, .erp-ops-strip > *, .erp-panel {min-width:0}
.erp-panel{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,0.04);padding:22px}
.erp-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.erp-panel-head h2{margin:0}
.erp-quick-list{display:grid;gap:12px}
.erp-activity-item .ai-badge{background:#dbeafe;color:#1d4ed8}
.erp-activity-item .ai-badge--fin{background:#ccfbf1;color:#0f766e}
.erp-activity-item .ai-status{font-size:0.65rem;font-weight:700;background:#f1f5f9;color:#475569;border-radius:999px;padding:3px 9px;white-space:nowrap}
.erp-empty{text-align:center;color:#94a3b8;padding:28px 12px}

.erp-chart-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;margin-bottom:24px}
.erp-chart-card{height:100%}
.chart-summary{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;align-items:center}
.chart-summary .chip{background:#f8fafc;border:1px solid #e2e8f0;border-radius:999px;padding:4px 10px;font-size:0.7rem;font-weight:700;color:#475569}
.chart-link{font-size:0.78rem;font-weight:700;color:#0d9488;text-decoration:none;white-space:nowrap}
.chart-link:hover{color:#0f766e;text-decoration:underline}

.erp-system-alerts{display:grid;gap:10px;margin-bottom:24px}
.erp-system-alert{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;border-radius:12px;border:1px solid;font-size:0.85rem}
.erp-system-alert--warning{background:#fffbeb;border-color:#fde68a;color:#92400e}
.erp-system-alert--info{background:#eff6ff;border-color:#bfdbfe;color:#1e40af}
.erp-system-alert--error{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.erp-system-alert a{font-weight:700;color:inherit;white-space:nowrap}

.erp-module-card .mc-val--alert{color:#dc2626}
.erp-tenant-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.25);color:#fff;border-radius:999px;padding:2px 10px;font-size:0.7rem;font-weight:700;margin-left:8px;vertical-align:middle}
.erp-nav-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.erp-nav-chips a{font-size:0.72rem;font-weight:600;color:rgba(255,255,255,0.85);text-decoration:none;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.06);border-radius:999px;padding:4px 12px;transition:all 0.2s}
.erp-nav-chips a:hover{background:rgba(255,255,255,0.14);color:#fff}
.erp-alerts-ok{display:flex;align-items:center;gap:12px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:14px;padding:16px 20px;margin-bottom:24px;font-weight:600;font-size:0.88rem}
.erp-alerts-ok a{margin-left:auto;color:#047857;font-weight:700;white-space:nowrap}
.erp-auto-chip{display:inline-flex;align-items:center;gap:7px;cursor:pointer}
.erp-auto-chip input{accent-color:#14b8a6}
.erp-module-card:focus-visible,.erp-tool:focus-visible,.erp-quick-action:focus-visible,.erp-ops-item:focus-visible,.erp-modern-header .hdr-actions a:focus-visible{outline:3px solid #14b8a6;outline-offset:2px}
.erp-tenant-form select{padding:8px 12px;border-radius:10px;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.1);color:#fff;font-size:0.82rem;font-weight:600}
.erp-tenant-form select option{color:#1e293b}
.chart-summary a.chip{text-decoration:none}
.chart-summary .chip--active{background:#0d9488!important;color:#fff!important;border-color:#0d9488!important}
.erp-activity-item .ai-drill{color:#94a3b8;font-size:0.72rem;text-decoration:none;flex-shrink:0}
.erp-activity-item .ai-drill:hover{color:#0d9488}
.erp-colonies{margin-bottom:24px}
.erp-colonies table{font-size:0.88rem}
.erp-colonies th{font-size:0.7rem;text-transform:uppercase;letter-spacing:0.04em;color:#64748b;white-space:nowrap}
.erp-module-card .mc-delta{font-size:0.65rem;font-weight:800;margin-left:6px;white-space:nowrap}
.erp-module-card .mc-delta--up{color:#059669}
.erp-module-card .mc-delta--down{color:#dc2626}
.erp-module-card .mc-delta--na{color:#94a3b8}
.erp-search{position:relative;margin-top:14px;max-width:460px}
.erp-search i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:rgba(255,255,255,0.6);font-size:0.82rem;z-index:2}
.erp-search input{width:100%;padding:9px 14px 9px 36px;border-radius:10px;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.1);color:#fff;font-size:0.85rem}
.erp-search input::placeholder{color:rgba(255,255,255,0.55)}
.erp-search input:focus{outline:3px solid #14b8a6;outline-offset:1px;background:rgba(255,255,255,0.16)}
.erp-search-results{position:absolute;left:0;right:0;top:calc(100% + 8px);background:#fff;border-radius:12px;box-shadow:0 18px 40px rgba(0,0,0,0.22);overflow:hidden;z-index:30;max-height:340px;overflow-y:auto}
.erp-search-group{padding:8px 14px 4px;font-size:0.65rem;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#94a3b8;background:#f8fafc}
.erp-search-item{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:9px 14px;color:#1e293b;text-decoration:none;font-size:0.85rem;font-weight:600;border-bottom:1px solid #f1f5f9}
.erp-search-item small{color:#94a3b8;font-weight:500;white-space:nowrap}
.erp-search-item:hover{background:#f0fdfa}
.erp-aging{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:-12px 0 24px}
.erp-aging-label{font-size:0.75rem;font-weight:700;color:#64748b}
.erp-aging a{font-size:0.75rem;font-weight:700;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:999px;padding:4px 12px;text-decoration:none}
.erp-aging a:hover{background:#fef3c7}
.erp-aging a.erp-aging--critical{color:#991b1b;background:#fef2f2;border-color:#fecaca}
.erp-onboard{margin-bottom:24px;border:1.5px dashed #99f6e4;background:#f0fdfa}
.erp-onboard-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.erp-onboard-step{display:flex;gap:12px;align-items:flex-start;background:#fff;border:1px solid #ccfbf1;border-radius:14px;padding:16px;text-decoration:none;color:#1e293b}
.erp-onboard-step:hover{box-shadow:0 6px 18px rgba(0,0,0,0.06)}
.erp-onboard-step .step-num{width:30px;height:30px;border-radius:50%;background:#0d9488;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:0.85rem}
.erp-onboard-step strong{display:block;font-size:0.9rem}
.erp-onboard-step span{font-size:0.78rem;color:#64748b}
@media(max-width:767px){.erp-onboard-steps{grid-template-columns:1fr}}
.erp-colony-chart{height:230px;margin-top:18px;position:relative}
.erp-module-card .mc-split{margin-top:8px;font-size:0.7rem;color:#64748b;font-weight:600}
.erp-spark{height:30px;margin-top:10px;position:relative}
.erp-target{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 18px;margin-bottom:24px}
.erp-target-head{display:flex;justify-content:space-between;gap:12px;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:8px;flex-wrap:wrap}
.erp-board-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:0.88rem}
.erp-board-row:last-child{border-bottom:none}
.erp-board-rank{width:26px;height:26px;border-radius:50%;background:#f0fdfa;color:#0f766e;font-weight:800;font-size:0.75rem;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.erp-board-name{flex:1;font-weight:600;color:#1e293b}
.erp-board-meta{color:#64748b;font-size:0.8rem;white-space:nowrap}
.erp-funnel{display:flex;flex-wrap:wrap;gap:8px;padding:14px 20px 18px;border-top:1px solid #f1f5f9}
.erp-funnel-step{display:flex;flex-direction:column;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:6px 14px;min-width:84px}
.erp-funnel-label{font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:#94a3b8}
.erp-funnel-val{font-size:0.85rem;font-weight:800;color:#1e293b}
html.dark-mode .erp-module-card,html.dark-mode .erp-panel,html.dark-mode .erp-chart-card,html.dark-mode .erp-ops-item,html.dark-mode .erp-tool,html.dark-mode .erp-quick-action,html.dark-mode .erp-alert-card,html.dark-mode .erp-target{background:#1e293b;color:#e2e8f0;border-color:#334155}
html.dark-mode .erp-module-card .mc-val,html.dark-mode .erp-panel-head h2,html.dark-mode .erp-chart-card .chart-header h2,html.dark-mode .erp-quick-action .qa-title,html.dark-mode .erp-onboard-step strong,html.dark-mode .erp-board-name,html.dark-mode .erp-funnel-val,html.dark-mode .erp-target-head{color:#f1f5f9}
html.dark-mode .erp-chart-card .chart-header,html.dark-mode .erp-module-card .mc-open,html.dark-mode .erp-funnel{border-color:#334155}
html.dark-mode .erp-activity-item:hover{background:#0f172a}
html.dark-mode .erp-search-results{background:#1e293b}
html.dark-mode .erp-search-item{color:#e2e8f0;border-bottom-color:#334155}
html.dark-mode .erp-colonies .table{color:#e2e8f0}
html.dark-mode .erp-board-row{border-bottom-color:#334155}
#erp-modules,#erp-tools,#erp-colonies,#erp-alerts,#erp-activity,#erp-charts{scroll-margin-top:16px}
@media print{
.erp-modern-header .hdr-actions,.erp-nav-chips,.erp-quick-action .qa-arrow{display:none!important}
.erp-module-card,.erp-panel,.erp-chart-card,.erp-ops-item,.erp-tool{box-shadow:none!important}
}

@media(max-width:1199px){
.erp-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
.erp-tools-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
.erp-alert-row{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:991px){
.erp-two-col,.erp-chart-grid{grid-template-columns:minmax(0,1fr)}
}
@media(max-width:767px){
.erp-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.erp-ops-strip{grid-template-columns:repeat(2,minmax(0,1fr))}
.erp-tools-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:575px){
.erp-kpi-grid,.erp-ops-strip,.erp-alert-row,.erp-tools-grid{grid-template-columns:minmax(0,1fr)}
.erp-modern-header{padding:22px 20px}
.erp-activity-item{flex-wrap:wrap;row-gap:6px}
.erp-activity-item > div.flex-grow-1{flex:1 1 calc(100% - 64px);min-width:0}
.erp-activity-item .ai-desc{max-width:100%;white-space:normal;overflow:visible;text-overflow:clip;overflow-wrap:anywhere}
}

@media(max-width:991px){
.erp-modern-header .hdr-content{flex-direction:column;align-items:flex-start}
.erp-module-card{margin-bottom:8px}
.erp-alert-card{flex-direction:column;align-items:flex-start;gap:12px}
}
</style>

<!-- Modern Header -->
<div class="erp-modern-header">
    <div class="hdr-content">
        <div>
            <h1><i class="fas fa-cogs me-2"></i>ERP Overview<?php if ($tenantId > 1): ?><span class="erp-tenant-chip"><i class="fas fa-shield-alt"></i> Tenant #<?= (int)$tenantId ?> view<?= ($tenantPreview > 0) ? ' · preview' : '' ?></span><?php endif; ?></h1>
            <p>Last updated: <span id="erpUpdatedAt"><?= htmlspecialchars($updated ?? '') ?></span></p>
            <nav class="erp-nav-chips" aria-label="Page sections">
                <a href="#erp-modules">Modules</a>
                <a href="#erp-tools">ERP Tools</a>
                <a href="#erp-colonies">Colonies</a>
                <a href="#erp-alerts">Alerts</a>
                <a href="#erp-activity">Activity</a>
                <a href="#erp-charts">Charts</a>
            </nav>
            <div class="erp-search">
                <i class="fas fa-search"></i>
                <input type="search" id="erpSearchInput" placeholder="Search leads, plots, bookings…  ( / )" autocomplete="off" aria-label="Search records">
                <div id="erpSearchResults" class="erp-search-results" hidden></div>
            </div>
        </div>
        <div class="hdr-actions">
            <a href="<?= BASE_URL ?>/admin/sales/dashboard"><i class="fas fa-chart-line me-1"></i> Sales</a>
            <a href="<?= BASE_URL ?>/admin/finance/dashboard"><i class="fas fa-wallet me-1"></i> Finance</a>
            <a href="<?= BASE_URL ?>/admin/mlm/commissions"><i class="fas fa-sitemap me-1"></i> MLM</a>
            <a href="<?= BASE_URL ?>/admin/erp/export.csv<?= ($tenantPreview > 0) ? '?tenant=' . (int)$tenantPreview : '' ?>"><i class="fas fa-download me-1"></i> CSV</a>
            <a href="<?= BASE_URL ?>/admin/erp/collection-sheet"><i class="fas fa-file-invoice me-1"></i> Collection Sheet</a>
            <?php if (!empty($tenants) || !empty($tenant_preview)): ?>
            <form method="GET" action="<?= BASE_URL ?>/admin/erp" class="erp-tenant-form">
                <input type="hidden" name="range" value="<?= (int)$cashRangeDays ?>">
                <label class="visually-hidden" for="erpTenantSelect">Preview tenant</label>
                <select id="erpTenantSelect" name="tenant" onchange="this.form.submit()">
                    <option value="0"<?= empty($tenant_preview) ? ' selected' : '' ?>>All tenants (superadmin)</option>
                    <?php foreach (($tenants ?? []) as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"<?= ((int)($tenant_preview ?? 0) === (int)$t['id']) ? ' selected' : '' ?>>Tenant: <?= htmlspecialchars($t['name'] ?? ('#' . $t['id'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php if (!empty($tenant_preview)): ?><a href="<?= BASE_URL ?>/admin/erp?range=<?= (int)$cashRangeDays ?>"><i class="fas fa-times me-1"></i> Exit preview</a><?php endif; ?>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/admin/erp"><i class="fas fa-sync-alt me-1"></i> Refresh</a>
            <button type="button" onclick="window.print()"><i class="fas fa-print me-1"></i> Print</button>
            <label class="erp-auto-chip" title="Reload this page every 60 seconds"><input type="checkbox" id="erpAutoRefresh"> Auto-refresh <span id="erpAutoCountdown"></span></label>
        </div>
    </div>
</div>

<!-- Module KPI Cards -->
<div class="erp-kpi-grid" id="erp-modules">
    <a href="<?= BASE_URL ?>/admin/erp/inventory" class="erp-module-card mc-land scroll-reveal">
        <div class="mc-top">
            <div class="mc-icon icon-land"><i class="fas fa-map-marked-alt"></i></div>
            <div class="mc-label">Module 1: Land</div>
        </div>
        <div class="mc-stats">
            <div><div class="mc-val" data-stat="land_active_leads"><?= (int)($s['land_active_leads'] ?? 0) ?></div><div class="mc-lbl">Active Leads</div></div>
            <div><div class="mc-val" data-stat="land_acquisitions"><?= (int)($s['land_acquisitions'] ?? 0) ?></div><div class="mc-lbl">Acquisitions</div></div>
        </div>
        <div class="mc-open"><span><?= (int)($s['leads_today'] ?? 0) ?> new leads today <?= $deltaHtml($s['leads_today'] ?? 0, $s['leads_yesterday'] ?? 0) ?></span><i class="fas fa-arrow-right"></i></div>
        <div class="erp-spark"><canvas id="sparkLeads"></canvas></div>
    </a>

    <a href="<?= BASE_URL ?>/admin/sales/bookings" class="erp-module-card mc-sales scroll-reveal">
        <div class="mc-top">
            <div class="mc-icon icon-sales"><i class="fas fa-chart-line"></i></div>
            <div class="mc-label">Module 2: Sales</div>
        </div>
        <div class="mc-stats">
            <div><div class="mc-val" data-stat="sales_active_bookings"><?= (int)($s['sales_active_bookings'] ?? 0) ?></div><div class="mc-lbl">Active Bookings</div></div>
            <div><div class="mc-val" data-stat="sales_booking_value"><?= $fmt($s['sales_booking_value'] ?? 0) ?></div><div class="mc-lbl">Total Value</div></div>
        </div>
        <div class="mc-open"><span><?= (int)($s['bookings_mtd'] ?? 0) ?> bookings this month <?= $deltaHtml($s['bookings_mtd'] ?? 0, $s['bookings_last_mtd'] ?? 0) ?></span><i class="fas fa-arrow-right"></i></div>
        <div class="erp-spark"><canvas id="sparkBookings"></canvas></div>
    </a>

    <a href="<?= BASE_URL ?>/admin/finance/cash-book" class="erp-module-card mc-money scroll-reveal">
        <div class="mc-top">
            <div class="mc-icon icon-money"><i class="fas fa-hand-holding-usd"></i></div>
            <div class="mc-label">Module 3: Money</div>
        </div>
        <div class="mc-stats">
            <div><div class="mc-val" data-stat="money_today_collections"><?= $fmt($s['money_today_collections'] ?? 0) ?></div><div class="mc-lbl">Today In <?= $deltaHtml($s['money_today_collections'] ?? 0, $s['collections_yesterday'] ?? 0) ?></div></div>
            <div><div class="mc-val" data-stat="money_today_payments"><?= $fmt($s['money_today_payments'] ?? 0) ?></div><div class="mc-lbl">Today Out</div></div>
        </div>
        <div class="mc-open"><span data-stat="today_net">Net today: <?= $fmt($todayNet) ?></span><i class="fas fa-arrow-right"></i></div>
        <div class="mc-split">
            <?php if (!empty($byMode)): ?>
                <?php foreach ($byMode as $bm): ?><?= htmlspecialchars($bm['payment_mode'] ?: 'Other') ?> <?= $fmt($bm['amt'] ?? 0) ?> · <?php endforeach; ?>
            <?php else: ?>
                No collections today yet
            <?php endif; ?>
        </div>
        <div class="erp-spark"><canvas id="sparkMoney"></canvas></div>
    </a>

    <a href="<?= BASE_URL ?>/admin/mlm/commissions" class="erp-module-card mc-mlm scroll-reveal">
        <div class="mc-top">
            <div class="mc-icon icon-mlm"><i class="fas fa-sitemap"></i></div>
            <div class="mc-label">Module 4: MLM</div>
        </div>
        <div class="mc-stats">
            <div><div class="mc-val" data-stat="mlm_commissions_paid"><?= (int)($s['mlm_commissions_paid'] ?? 0) ?></div><div class="mc-lbl">Paid (MTD)</div></div>
            <div><div class="mc-val<?= (($s['mlm_pending_payouts'] ?? 0) > 0) ? ' mc-val--alert' : '' ?>" data-stat="mlm_pending_payouts"><?= (int)($s['mlm_pending_payouts'] ?? 0) ?></div><div class="mc-lbl">Pending</div></div>
        </div>
        <div class="mc-open"><span>Open commissions</span><i class="fas fa-arrow-right"></i></div>
    </a>

    <a href="<?= BASE_URL ?>/admin/backoffice" class="erp-module-card mc-backoffice scroll-reveal">
        <div class="mc-top">
            <div class="mc-icon icon-backoffice"><i class="fas fa-building"></i></div>
            <div class="mc-label">Module 5: Backoffice</div>
        </div>
        <div class="mc-stats">
            <div><div class="mc-val" data-stat="backoffice_active_leads"><?= (int)($s['backoffice_active_leads'] ?? 0) ?></div><div class="mc-lbl">Active Leads</div></div>
            <div><div class="mc-val" data-stat="backoffice_present_today"><?= (int)($s['backoffice_present_today'] ?? 0) ?></div><div class="mc-lbl">Present Today</div></div>
        </div>
        <div class="mc-open"><span>Open backoffice</span><i class="fas fa-arrow-right"></i></div>
    </a>
</div>

<!-- Operations strip -->
<div class="erp-ops-strip">
    <div class="erp-ops-item">
        <div class="ops-icon"><i class="fas fa-heartbeat"></i></div>
        <div>
            <div class="ops-val" data-stat="system_health_pct"><?= isset($s['system_health_pct']) && $s['system_health_pct'] !== null ? number_format((float)$s['system_health_pct'], 1) . '%' : '—' ?></div>
            <div class="ops-lbl">System health (24h)</div>
        </div>
    </div>
    <a class="erp-ops-item" href="<?= BASE_URL ?>/admin/users">
        <div class="ops-icon"><i class="fas fa-users"></i></div>
        <div>
            <div class="ops-val" data-stat="active_users"><?= (int)($s['active_users'] ?? 0) ?> / <?= (int)($s['total_users'] ?? 0) ?></div>
            <div class="ops-lbl">Active users</div>
        </div>
    </a>
    <a class="erp-ops-item" href="<?= BASE_URL ?>/admin/backoffice/leaves">
        <div class="ops-icon"><i class="fas fa-calendar-check"></i></div>
        <div>
            <div class="ops-val" data-stat="backoffice_pending_leaves"><?= (int)($s['backoffice_pending_leaves'] ?? 0) ?></div>
            <div class="ops-lbl">Pending leaves</div>
        </div>
    </a>
    <a class="erp-ops-item" href="<?= BASE_URL ?>/admin/department-requests">
        <div class="ops-icon"><i class="fas fa-tasks"></i></div>
        <div>
            <div class="ops-val" data-stat="dept_pending"><?= (int)($s['dept_pending'] ?? 0) ?></div>
            <div class="ops-lbl">Open dept. requests</div>
        </div>
    </a>
</div>

<?php if (($s['monthly_target'] ?? 0) > 0): ?>
<div class="erp-target">
    <div class="erp-target-head">
        <span><i class="fas fa-bullseye me-1"></i>Monthly collection target</span>
        <span><?= $fmt($s['collections_mtd'] ?? 0) ?> / <?= $fmt($s['monthly_target']) ?> (<?= rtrim(rtrim(number_format((float)($s['target_pct'] ?? 0), 1), '0'), '.') ?>%)</span>
    </div>
    <div class="progress" style="height:10px">
        <div class="progress-bar bg-success" role="progressbar" style="width: <?= (float)($s['target_pct'] ?? 0) ?>%" aria-valuenow="<?= (float)($s['target_pct'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100"></div>
    </div>
</div>
<?php endif; ?>

<?php if (empty($colonies) && (int)($s['sales_active_bookings'] ?? 0) === 0): ?>
<!-- New tenant onboarding -->
<div class="erp-panel erp-onboard">
    <div class="erp-panel-head">
        <h2 class="fs-5"><i class="fas fa-rocket me-2"></i>Getting started</h2>
    </div>
    <div class="erp-onboard-steps">
        <a class="erp-onboard-step" href="<?= BASE_URL ?>/admin/erp/land-mapping">
            <span class="step-num">1</span>
            <span><strong>Create a colony</strong><span>Land mapping se colony aur plots set karein.</span></span>
        </a>
        <a class="erp-onboard-step" href="<?= BASE_URL ?>/admin/erp/inventory">
            <span class="step-num">2</span>
            <span><strong>Add plots</strong><span>Inventory mein plot numbers aur sizes daalein.</span></span>
        </a>
        <a class="erp-onboard-step" href="<?= BASE_URL ?>/admin/sales/bookings">
            <span class="step-num">3</span>
            <span><strong>First booking</strong><span>Sales bookings se pehli booking complete karein.</span></span>
        </a>
    </div>
</div>
<?php endif; ?>

<!-- ERP Tools -->
<div class="erp-tools" id="erp-tools">
    <h2 class="erp-section-title"><i class="fas fa-toolbox me-2"></i>ERP Tools</h2>
    <div class="erp-tools-grid">
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/inventory">
            <i class="fas fa-boxes"></i><strong>Inventory</strong><span>Plots &amp; availability</span>
        </a>
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/plot-profit">
            <i class="fas fa-chart-line"></i><strong>Plot Profit</strong><span>Per-plot profit view</span>
        </a>
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/land-mapping">
            <i class="fas fa-map-marked-alt"></i><strong>Land Mapping</strong><span>Acquisitions &amp; survey</span>
        </a>
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/colony-pnl">
            <i class="fas fa-balance-scale"></i><strong>Colony P&amp;L</strong><span>Colony income &amp; cost</span>
        </a>
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/collection-sheet">
            <i class="fas fa-file-invoice-dollar"></i><strong>Collection Sheet</strong><span>EMI collection list</span>
        </a>
        <a class="erp-tool" href="<?= BASE_URL ?>/admin/erp/defaulters">
            <i class="fas fa-user-clock"></i><strong>EMI Defaulters</strong><span>Overdue follow-ups</span>
        </a>
    </div>
</div>

<!-- Colony Summary -->
<div class="erp-panel erp-colonies" id="erp-colonies">
    <div class="erp-panel-head">
        <h2 class="fs-5"><i class="fas fa-map-marked-alt me-2"></i>Colony Summary</h2>
        <a class="chart-link" href="<?= BASE_URL ?>/admin/erp/colony-pnl">Colony P&amp;L <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <?php if (!empty($colonies)): ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th scope="col">Colony</th>
                    <th scope="col">Location</th>
                    <th scope="col" class="text-end">Available Plots</th>
                    <th scope="col" class="text-end">Total Plots</th>
                    <th scope="col" class="text-end">Bookings</th>
                    <th scope="col" class="text-end">Booking Value</th>
                    <th scope="col" class="text-end">Collected</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($colonies as $col): ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= BASE_URL ?>/admin/erp/colony-pnl?colony=<?= (int)($col['id'] ?? 0) ?>"><?= htmlspecialchars($col['name'] ?? ('Colony #' . (int)($col['id'] ?? 0))) ?></a></td>
                    <td><?= htmlspecialchars($col['location'] ?? '-') ?></td>
                    <td class="text-end"><a href="<?= BASE_URL ?>/admin/erp/inventory?colony=<?= (int)($col['id'] ?? 0) ?>"><?= (int)($col['available_plots'] ?? 0) ?></a></td>
                    <td class="text-end"><?= (int)($col['total_plots'] ?? 0) ?></td>
                    <td class="text-end"><?= (int)($col['bookings'] ?? 0) ?></td>
                    <td class="text-end"><?= $fmt($col['booking_value'] ?? 0) ?></td>
                    <td class="text-end text-success fw-semibold"><?= $fmt($col['collected'] ?? 0) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="erp-colony-chart"><canvas id="colonyChart" aria-label="Available and booked plots per colony"></canvas></div>
    <?php else: ?>
    <div class="erp-empty"><i class="fas fa-map-marked-alt fa-2x mb-2"></i><p class="mb-0">No colonies found for this tenant.</p></div>
    <?php endif; ?>
</div>

<!-- Sales Leaderboard -->
<div class="erp-panel" style="margin-bottom:24px">
    <div class="erp-panel-head">
        <h2 class="fs-5"><i class="fas fa-trophy me-2"></i>Sales Leaderboard (This Month)</h2>
        <a class="chart-link" href="<?= BASE_URL ?>/admin/sales/bookings">Bookings <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <?php if (!empty($leaderboardData)): ?>
        <?php $boardRank = 0; foreach ($leaderboardData as $lb): $boardRank++; ?>
        <div class="erp-board-row">
            <span class="erp-board-rank"><?= $boardRank ?></span>
            <span class="erp-board-name"><?= htmlspecialchars($lb['person'] ?? 'Unknown') ?></span>
            <span class="erp-board-meta"><?= (int)($lb['bookings'] ?? 0) ?> bookings · <?= $fmt($lb['value'] ?? 0) ?></span>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
    <div class="erp-empty"><i class="fas fa-trophy fa-2x mb-2"></i><p class="mb-0">No bookings this month yet.</p></div>
    <?php endif; ?>
</div>

<!-- EMI Dunning Alerts -->
<?php if (($s['emi_overdue_count'] ?? 0) > 0): ?>
<div class="erp-alert-row" id="erp-alerts">
    <div class="erp-alert-card erp-alert-card--danger">
        <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="alert-content">
            <div class="alert-val" data-stat="emi_overdue_count"><?= (int)($s['emi_overdue_count'] ?? 0) ?></div>
            <div class="alert-lbl">Overdue Installments</div>
        </div>
        <a href="<?= BASE_URL ?>/admin/erp/collection-sheet" class="alert-link">Collection sheet <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="erp-alert-card erp-alert-card--danger">
        <div class="alert-icon"><i class="fas fa-rupee-sign"></i></div>
        <div class="alert-content">
            <div class="alert-val" data-stat="emi_overdue_amount"><?= $fmt($s['emi_overdue_amount'] ?? 0) ?></div>
            <div class="alert-lbl">Overdue Amount</div>
        </div>
        <a href="<?= BASE_URL ?>/admin/erp/collection-sheet" class="alert-link">View <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="erp-alert-card erp-alert-card--warning">
        <div class="alert-icon"><i class="fas fa-gavel"></i></div>
        <div class="alert-content">
            <div class="alert-val" data-stat="emi_total_penalties"><?= $fmt($s['emi_total_penalties'] ?? 0) ?></div>
            <div class="alert-lbl">Penalties Accrued</div>
        </div>
        <a href="<?= BASE_URL ?>/admin/finance/penalties" class="alert-link">Penalties <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="erp-alert-card erp-alert-card--danger">
        <div class="alert-icon"><i class="fas fa-user-slash"></i></div>
        <div class="alert-content">
            <div class="alert-val" data-stat="emi_defaulted_count"><?= (int)($s['emi_defaulted_count'] ?? 0) ?></div>
            <div class="alert-lbl">Defaulted Bookings</div>
        </div>
        <a href="<?= BASE_URL ?>/admin/erp/defaulters" class="alert-link">Defaulters <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
</div>
<div class="erp-aging">
    <span class="erp-aging-label"><i class="fas fa-hourglass-half me-1"></i>EMI aging:</span>
    <a href="<?= BASE_URL ?>/admin/erp/defaulters">1–30 days: <?= (int)($s['emi_age_1_30'] ?? 0) ?></a>
    <a href="<?= BASE_URL ?>/admin/erp/defaulters">31–60 days: <?= (int)($s['emi_age_31_60'] ?? 0) ?></a>
    <a href="<?= BASE_URL ?>/admin/erp/defaulters">61–90 days: <?= (int)($s['emi_age_61_90'] ?? 0) ?></a>
    <a class="<?= ((int)($s['emi_age_90_plus'] ?? 0) > 0) ? 'erp-aging--critical' : '' ?>" href="<?= BASE_URL ?>/admin/erp/defaulters">90+ days: <?= (int)($s['emi_age_90_plus'] ?? 0) ?></a>
</div>
<?php else: ?>
<div class="erp-alerts-ok" id="erp-alerts">
    <i class="fas fa-check-circle"></i>
    <span>No overdue installments — EMI book is clean.</span>
    <a href="<?= BASE_URL ?>/admin/erp/collection-sheet">Collection sheet <i class="fas fa-arrow-right ms-1"></i></a>
</div>
<?php endif; ?>

<!-- Quick Actions + Activity -->
<div class="erp-two-col">
    <!-- Quick Actions -->
    <div class="erp-panel">
        <div class="erp-panel-head">
            <h2 class="fs-5"><i class="fas fa-bolt me-2"></i>Quick Actions</h2>
        </div>
        <div class="erp-quick-list">
            <a href="<?= BASE_URL ?>/admin/land-inventory/leads" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-map-marked-alt"></i></div>
                <div class="qa-text"><div class="qa-title">Land Inventory</div><div class="qa-desc">Leads, acquisitions & mapping</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/sales/bookings" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-chart-line"></i></div>
                <div class="qa-text"><div class="qa-title">Sales Bookings</div><div class="qa-desc">Bookings, EMI & commissions</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/finance/penalties" class="erp-quick-action<?= (($s['emi_overdue_count'] ?? 0) > 0) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="qa-text"><div class="qa-title">EMI Dunning</div><div class="qa-desc"><span data-stat="emi_overdue_count"><?= (int)($s['emi_overdue_count'] ?? 0) ?></span> overdue installments</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/finance/cash-book" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-wallet"></i></div>
                <div class="qa-text"><div class="qa-title">Finance Hub</div><div class="qa-desc">Cash book, cheques, TDS & GST</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/mlm/commissions" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-sitemap"></i></div>
                <div class="qa-text"><div class="qa-title">MLM Network</div><div class="qa-desc">Commissions, payouts & tree</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/backoffice" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-briefcase"></i></div>
                <div class="qa-text"><div class="qa-title">Backoffice Ops</div><div class="qa-desc">Attendance, leaves & payslips</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/rental-listings/income" class="erp-quick-action<?= (($s['rental_due_this_month'] ?? 0) > 0) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-key"></i></div>
                <div class="qa-text"><div class="qa-title">Rent Income</div><div class="qa-desc"><span data-stat="rental_due_this_month"><?= (int)($s['rental_due_this_month'] ?? 0) ?></span> approved listing(s) missing rent for <?= htmlspecialchars((string)($s['rental_current_month'] ?? date('Y-m')), ENT_QUOTES, 'UTF-8') ?> · <?= $fmt($s['rental_collected_this_month'] ?? 0) ?> collected</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/legal/ai-desk" class="erp-quick-action<?= (($s['legal_pending_total'] ?? 0) > 0) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-scale-balanced"></i></div>
                <div class="qa-text"><div class="qa-title">Legal Pending</div><div class="qa-desc"><span data-stat="legal_pending_total"><?= (int)($s['legal_pending_total'] ?? 0) ?></span> pending: RERA <?= (int)($s['legal_rera_missing'] ?? 0) ?> · overdue <?= (int)($s['legal_deadlines_overdue'] ?? 0) ?> · NOC <?= (int)($s['legal_noc_pending'] ?? 0) ?> · expiring <?= (int)($s['legal_docs_expiring'] ?? 0) ?></div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/monetization" class="erp-quick-action<?= empty($s['monetization_commission_configured']) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-coins"></i></div>
                <div class="qa-text"><div class="qa-title">Monetization</div><div class="qa-desc"><?= !empty($s['monetization_commission_configured']) ? 'Rental commission configured: ' . htmlspecialchars((string)$s['monetization_commission_percent'], ENT_QUOTES, 'UTF-8') . '%' : 'Not configured — owner decision needed' ?></div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>            <a href="<?= BASE_URL ?>/admin/accounts/ai-desk" class="erp-quick-action<?= empty($s['monetization_commission_configured']) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-calculator"></i></div>
                <div class="qa-text"><div class="qa-title">CA / Accounts AI</div><div class="qa-desc">GST/commission/payout/EMI pending checks (advisory)</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>            <a href="<?= BASE_URL ?>/admin/owner-actions" class="erp-quick-action">
                <div class="qa-icon"><i class="fas fa-clipboard-check"></i></div>
                <div class="qa-text"><div class="qa-title">Owner Action Center</div><div class="qa-desc">RERA/GST/Play Console/SMTP/Twilio/Scheduler pending items</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/gst/charge-heads" class="erp-quick-action<?= empty($s['gst_heads_configured']) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-percentage"></i></div>
                <div class="qa-text"><div class="qa-title">GST Charge-Heads</div><div class="qa-desc"><?= !empty($s['gst_heads_configured']) ? 'GST heads configured' : 'GST charge-head config pending (CA/owner)' ?></div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/ca-ai-agent" class="erp-quick-action<?= empty($s['gst_heads_configured']) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-user-tie"></i></div>
                <div class="qa-text"><div class="qa-title">CA AI Agent</div><div class="qa-desc">GST/EMI/month-close advisory checks</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="<?= BASE_URL ?>/admin/lawyer-ai-agent" class="erp-quick-action<?= (($s['legal_pending_total'] ?? 0) > 0) ? ' erp-quick-action--alert' : '' ?>">
                <div class="qa-icon"><i class="fas fa-gavel"></i></div>
                <div class="qa-text"><div class="qa-title">Lawyer AI Agent</div><div class="qa-desc">RERA/NOC/GDA/deadline pending checks</div></div>
                <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="erp-panel" id="erp-activity">
        <div class="erp-panel-head">
            <h2 class="fs-5"><i class="fas fa-clock me-2"></i>Recent Activity</h2>
            <span class="text-muted small">Last 10 entries</span>
        </div>
        <div>
            <?php if (empty($recent)): ?>
                <div class="erp-empty">
                    <i class="fas fa-inbox fa-2x mb-2"></i>
                    <p class="mb-0">No recent activity found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recent as $item): ?>
                    <?php
                        $src = $item['source'] ?? 'operation';
                        $type = ucfirst(htmlspecialchars($item['type'] ?? '-'));
                        $desc = htmlspecialchars($item['description'] ?? '-');
                        $descTitle = htmlspecialchars($item['description'] ?? '-', ENT_QUOTES, 'UTF-8');
                        $date = htmlspecialchars($item['activity_date'] ?? '');
                        $st = htmlspecialchars($item['status'] ?? '');
                    ?>
                    <div class="erp-activity-item">
                        <span class="ai-badge<?= $src === 'finance' ? ' ai-badge--fin' : '' ?>"><?= $src === 'finance' ? 'FIN' : 'OPS' ?></span>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="ai-type"><?= $type ?></div>
                            <div class="ai-desc" title="<?= $descTitle ?>"><?= $desc ?></div>
                        </div>
                        <div class="ai-date"><?= $date ?></div>
                        <?php if ($st): ?>
                            <span class="ai-status"><?= $st ?></span>
                        <?php endif; ?>
                        <a class="ai-drill" href="<?= $src === 'finance' ? BASE_URL . '/admin/finance/cash-book' : BASE_URL . '/admin/backoffice/operations' ?>" title="Open source page" aria-label="Open source page"><i class="fas fa-external-link-alt"></i></a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="erp-chart-grid" id="erp-charts">
    <div class="erp-chart-card">
        <div class="chart-header">
            <h2 class="fs-5"><i class="fas fa-chart-bar me-2"></i>Cash Flow (Last <?= (int)$cashRangeDays ?> Days)</h2>
            <div class="chart-summary">
                <a class="chip<?= ($cashRangeDays === 7) ? ' chip--active' : '' ?>" href="<?= $erpRangeUrl(7) ?>">7D</a>
                <a class="chip<?= ($cashRangeDays === 30) ? ' chip--active' : '' ?>" href="<?= $erpRangeUrl(30) ?>">30D</a>
                <a class="chip<?= ($cashRangeDays === 90) ? ' chip--active' : '' ?>" href="<?= $erpRangeUrl(90) ?>">90D</a>
                <span class="chip">In <?= $fmt($cashReceiptsTotal) ?></span>
                <span class="chip">Out <?= $fmt($cashPaymentsTotal) ?></span>
                <a class="chart-link" href="<?= BASE_URL ?>/admin/finance/cash-book">Cash book <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="chart-body"><canvas id="cashFlowChart"></canvas></div>
        <table class="visually-hidden">
            <caption>Cash flow — last <?= (int)$cashRangeDays ?> days</caption>
            <thead><tr><th>Date</th><th>Receipts (Rs)</th><th>Payments (Rs)</th></tr></thead>
            <tbody>
            <?php foreach ($cashFlow as $cfRow): ?>
                <tr><td><?= htmlspecialchars($cfRow['transaction_date'] ?? '') ?></td><td><?= htmlspecialchars(number_format((float)($cfRow['receipts'] ?? 0))) ?></td><td><?= htmlspecialchars(number_format((float)($cfRow['payments'] ?? 0))) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="erp-chart-card">
        <div class="chart-header">
            <h2 class="fs-5"><i class="fas fa-chart-pie me-2"></i>Lead Pipeline</h2>
            <div class="chart-summary">
                <span class="chip">Total <?= (int)$pipelineTotal ?> leads</span>
                <a class="chart-link" href="<?= BASE_URL ?>/admin/leads">Open leads <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="chart-body"><canvas id="leadPipelineChart"></canvas></div>
        <table class="visually-hidden">
            <caption>Lead pipeline by status</caption>
            <thead><tr><th>Status</th><th>Leads</th></tr></thead>
            <tbody>
            <?php foreach ($pipeline as $plRow): ?>
                <tr><td><?= htmlspecialchars($plRow['status'] ?? 'Unknown') ?></td><td><?= (int)($plRow['cnt'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="erp-funnel">
            <?php foreach ($funnelStages as $fCode => $fLabel): if (!isset($pipelineByStatus[$fCode])) continue; $fPct = $funnelBase > 0 ? round($pipelineByStatus[$fCode] / $funnelBase * 100, 1) : 0; ?>
            <div class="erp-funnel-step">
                <span class="erp-funnel-label"><?= htmlspecialchars($fLabel) ?></span>
                <span class="erp-funnel-val"><?= (int)$pipelineByStatus[$fCode] ?> (<?= rtrim(rtrim(number_format($fPct, 1), '0'), '.') ?>%)</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- System Alerts -->
<?php
$alerts = [];
if (($s['money_bounced_cheques'] ?? 0) > 0) $alerts[] = ['warning', '<strong>Bounced Cheques:</strong> ' . (int)$s['money_bounced_cheques'] . ' require attention.', BASE_URL . '/admin/finance/cheques'];
if (($s['money_pending_tds'] ?? 0) > 0) $alerts[] = ['info', '<strong>Pending TDS:</strong> ' . (int)$s['money_pending_tds'] . ' pending filing.', BASE_URL . '/admin/finance/tds'];
if (($s['mlm_pending_payouts'] ?? 0) > 0) $alerts[] = ['warning', '<strong>Pending Payouts:</strong> ' . (int)$s['mlm_pending_payouts'] . ' MLM payouts awaiting.', BASE_URL . '/admin/mlm/payouts'];
if (($s['backoffice_pending_leaves'] ?? 0) > 0) $alerts[] = ['info', '<strong>Pending Leaves:</strong> ' . (int)$s['backoffice_pending_leaves'] . ' need approval.', BASE_URL . '/admin/backoffice/leaves'];
if (($s['dept_high_priority'] ?? 0) > 0) $alerts[] = ['warning', '<strong>High-Priority Requests:</strong> ' . (int)$s['dept_high_priority'] . ' department requests need urgent attention.', BASE_URL . '/admin/department-requests'];
if (($s['dept_overdue'] ?? 0) > 0) $alerts[] = ['error', '<strong>Overdue Requests:</strong> ' . (int)$s['dept_overdue'] . ' department requests are overdue.', BASE_URL . '/admin/department-requests'];
?>
<?php if (!empty($alerts)): ?>
<div class="erp-system-alerts">
    <?php foreach ($alerts as [$type, $msg, $url]): ?>
        <div class="erp-system-alert erp-system-alert--<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
            <span><?= $msg ?></span>
            <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-underline">View <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/vendor/chart.umd.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var cashData = <?= json_encode($cashFlow, JSON_HEX_TAG) ?>;
    var cashLabels = cashData.map(function(r) { return r.transaction_date || ''; });
    var cashReceipts = cashData.map(function(r) { return parseFloat(r.receipts || 0); });
    var cashPayments = cashData.map(function(r) { return parseFloat(r.payments || 0); });
    if (cashLabels.length > 0) {
        window.erpCashChart = new Chart(document.getElementById('cashFlowChart'), {
            type: 'bar',
            data: {
                labels: cashLabels,
                datasets: [
                    { label: 'Receipts', data: cashReceipts, backgroundColor: 'rgba(16,185,129,0.75)', borderRadius: 6, borderSkipped: false },
                    { label: 'Payments', data: cashPayments, backgroundColor: 'rgba(239,68,68,0.75)', borderRadius: 6, borderSkipped: false }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'top', labels: { usePointStyle: true, pointStyle: 'circle', padding: 16, font: { size: 12 } } } },
                scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: function(v) { return '₹' + v.toLocaleString('en-IN'); }, font: { size: 11 } } }, x: { grid: { display: false }, ticks: { font: { size: 11 } } } }
            }
        });
    }
    var pipeData = <?= json_encode($pipeline, JSON_HEX_TAG) ?>;
    var pipeLabels = pipeData.map(function(r) { return r.status || 'Unknown'; });
    var pipeValues = pipeData.map(function(r) { return parseInt(r.cnt || 0); });
    var pipeColors = ['#3b82f6','#10b981','#f59e0b','#ef4444','#14b8a6','#06b6d4','#ec4899','#84cc16'];
    var erpCenterText = {
        id: 'erpCenterText',
        afterDraw: function(chart) {
            var area = chart.chartArea;
            if (!area) return;
            var ctx = chart.ctx;
            var total = pipeValues.reduce(function(a, b) { return a + b; }, 0);
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '800 22px sans-serif';
            ctx.fillStyle = '#1e293b';
            ctx.fillText(total, (area.left + area.right) / 2, (area.top + area.bottom) / 2 - 8);
            ctx.font = '600 11px sans-serif';
            ctx.fillStyle = '#94a3b8';
            ctx.fillText('total leads', (area.left + area.right) / 2, (area.top + area.bottom) / 2 + 14);
            ctx.restore();
        }
    };
    if (typeof Chart !== 'undefined' && Chart.register) { Chart.register(erpCenterText); }
    if (pipeLabels.length > 0) {
        window.erpLeadChart = new Chart(document.getElementById('leadPipelineChart'), {
            type: 'doughnut',
            data: { labels: pipeLabels, datasets: [{ data: pipeValues, backgroundColor: pipeColors.slice(0, pipeLabels.length), borderWidth: 3, borderColor: '#fff' }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '65%',
                plugins: { legend: { position: 'right', labels: { usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12 } } } }
            }
        });
    } else {
        document.getElementById('leadPipelineChart').parentElement.innerHTML = '<div class="erp-empty"><i class="fas fa-chart-pie me-2"></i>No pipeline data available</div>';
    }
    function erpSpark(id, data, color) {
        var el = document.getElementById(id);
        if (!el || !data || !data.length) return;
        new Chart(el, {
            type: 'line',
            data: { labels: data.map(function(_, i) { return i; }), datasets: [{ data: data, borderColor: color, backgroundColor: color, borderWidth: 2, pointRadius: 0, tension: 0.35, fill: false }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false } } }
        });
    }
    erpSpark('sparkLeads', <?= json_encode($sparkLeadsData) ?>, '#10b981');
    erpSpark('sparkBookings', <?= json_encode($sparkBookingsData) ?>, '#3b82f6');
    erpSpark('sparkMoney', <?= json_encode($sparkMoneyData) ?>, '#14b8a6');
    var colonyEl = document.getElementById('colonyChart');
    if (colonyEl) {
        var colonyData = <?= json_encode($colonies, JSON_HEX_TAG) ?>;
        new Chart(colonyEl, {
            type: 'bar',
            data: {
                labels: colonyData.map(function(r) { return r.name || ''; }),
                datasets: [
                    { label: 'Available', data: colonyData.map(function(r) { return parseInt(r.available_plots || 0); }), backgroundColor: 'rgba(16,185,129,0.75)', borderRadius: 6, borderSkipped: false },
                    { label: 'Booked / Others', data: colonyData.map(function(r) { return Math.max(0, parseInt(r.total_plots || 0) - parseInt(r.available_plots || 0)); }), backgroundColor: 'rgba(59,130,246,0.75)', borderRadius: 6, borderSkipped: false }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'top', labels: { usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12 } } } },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 8,
                            font: { size: 10 },
                            callback: function(value) {
                                var label = this.getLabelForValue(value) || '';
                                return label.length > 12 ? label.slice(0, 12) + '…' : label;
                            }
                        }
                    },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }
    var cashDataLen = <?= count($cashFlow) ?>;
    if (cashDataLen === 0) {
        document.getElementById('cashFlowChart').parentElement.innerHTML = '<div class="erp-empty"><i class="fas fa-chart-line me-2"></i>No recent cash activity</div>';
    }
    // Record search (leads / plots / bookings) + keyboard shortcuts
    var erpSearchInput = document.getElementById('erpSearchInput');
    var erpSearchResults = document.getElementById('erpSearchResults');
    var erpSearchTimer = null;
    function erpEsc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function(c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function erpSearchRender(data) {
        if (!erpSearchResults) return;
        var groups = [['leads', 'Leads'], ['plots', 'Plots'], ['bookings', 'Bookings']];
        var html = '';
        groups.forEach(function(g) {
            var items = data[g[0]] || [];
            if (items.length) {
                html += '<div class="erp-search-group">' + g[1] + '</div>';
                items.forEach(function(it) {
                    html += '<a class="erp-search-item" href="' + erpEsc(it.url) + '"><span>' + erpEsc(it.label) + '</span><small>' + erpEsc(it.sub) + '</small></a>';
                });
            }
        });
        if (!html) html = '<div class="erp-search-item"><span>No results</span></div>';
        erpSearchResults.innerHTML = html;
        erpSearchResults.hidden = false;
    }
    if (erpSearchInput) {
        erpSearchInput.addEventListener('input', function() {
            var v = erpSearchInput.value.trim();
            if (erpSearchTimer) clearTimeout(erpSearchTimer);
            if (v.length < 2) { if (erpSearchResults) erpSearchResults.hidden = true; return; }
            erpSearchTimer = setTimeout(function() {
                var tenantParam = new URLSearchParams(window.location.search).get('tenant');
                var url = '<?= BASE_URL ?>/admin/api/erp-search?q=' + encodeURIComponent(v) + (tenantParam ? '&tenant=' + encodeURIComponent(tenantParam) : '');
                fetch(url, { credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(erpSearchRender)
                    .catch(function() {});
            }, 300);
        });
        document.addEventListener('click', function(e) {
            if (erpSearchResults && !erpSearchResults.hidden && !e.target.closest('.erp-search')) {
                erpSearchResults.hidden = true;
            }
        });
    }
    document.addEventListener('keydown', function(e) {
        var tag = (e.target && e.target.tagName) || '';
        var typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
        if (e.key === 'Escape' && erpSearchResults) { erpSearchResults.hidden = true; }
        if (typing) return;
        if (e.key === '/' && erpSearchInput) { e.preventDefault(); erpSearchInput.focus(); }
        else if (e.key === 'r') { window.location.reload(); }
    });
    // Auto-refresh (opt-in, remembers choice; default off)
    var autoToggle = document.getElementById('erpAutoRefresh');
    var autoCountdown = document.getElementById('erpAutoCountdown');
    var autoTimer = null;
    var autoLeft = 60;
    function autoRender() { if (autoCountdown) autoCountdown.textContent = '(' + autoLeft + 's)'; }
    function erpPoll() {
        return fetch(window.location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.text(); })
            .then(function(html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var hadAlerts = !!document.querySelector('#erp-alerts');
                var hasAlerts = !!doc.querySelector('#erp-alerts');
                if (hadAlerts !== hasAlerts) { window.location.reload(); return; }
                document.querySelectorAll('[data-stat]').forEach(function(el) {
                    var fresh = doc.querySelector('[data-stat="' + el.getAttribute('data-stat') + '"]');
                    if (fresh) el.textContent = fresh.textContent;
                });
                var upd = doc.getElementById('erpUpdatedAt');
                var cur = document.getElementById('erpUpdatedAt');
                if (upd && cur) cur.textContent = upd.textContent;
                var cm = html.match(/var cashData = (\[[\s\S]*?\]);/);
                if (cm && window.erpCashChart) {
                    try {
                        var arr = JSON.parse(cm[1]);
                        window.erpCashChart.data.labels = arr.map(function(r) { return r.transaction_date || ''; });
                        window.erpCashChart.data.datasets[0].data = arr.map(function(r) { return parseFloat(r.receipts || 0); });
                        window.erpCashChart.data.datasets[1].data = arr.map(function(r) { return parseFloat(r.payments || 0); });
                        window.erpCashChart.update();
                    } catch (e) {}
                }
                var pm = html.match(/var pipeData = (\[[\s\S]*?\]);/);
                if (pm && window.erpLeadChart) {
                    try {
                        var parr = JSON.parse(pm[1]);
                        window.erpLeadChart.data.labels = parr.map(function(r) { return r.status || 'Unknown'; });
                        window.erpLeadChart.data.datasets[0].data = parr.map(function(r) { return parseInt(r.cnt || 0); });
                        window.erpLeadChart.update();
                    } catch (e) {}
                }
            });
    }
    function autoStart() {
        if (autoTimer) return;
        autoLeft = 60;
        autoRender();
        autoTimer = setInterval(function() {
            autoLeft--;
            if (autoLeft <= 0) {
                autoLeft = 60;
                autoRender();
                erpPoll().catch(function() { window.location.reload(); });
                return;
            }
            autoRender();
        }, 1000);
    }
    function autoStop() {
        if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
        if (autoCountdown) autoCountdown.textContent = '';
    }
    if (autoToggle) {
        try { if (window.localStorage.getItem('erpAutoRefresh') === '1') { autoToggle.checked = true; autoStart(); } } catch (e) {}
        autoToggle.addEventListener('change', function() {
            try { window.localStorage.setItem('erpAutoRefresh', autoToggle.checked ? '1' : '0'); } catch (e) {}
            if (autoToggle.checked) { autoStart(); } else { autoStop(); }
        });
    }
});
</script>
