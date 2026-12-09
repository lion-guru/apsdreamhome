<?php
/**
 * Bhulekh Fetch Desk view (2026-12-05).
 * Candidates = gata-number SEQUENCE neighbours, NOT mapped neighbours.
 * Nothing is verified until a fetch/upload parsed the khatauni AND an
 * operator pressed Verify. Phone numbers never come from khatauni.
 */
$colonies = $colonies ?? [];
$colony_id = (int)($colony_id ?? 6);
$defaults = $defaults ?? ['district' => 'Gorakhpur', 'tehsil' => '', 'village' => '', 'start_gata' => null];
$records = $records ?? [];
$jobs = $jobs ?? [];
$stats = $stats ?? [];
$suggestions = $suggestions ?? [];
$csrf = $_SESSION['csrf_token'] ?? '';
$flashSuccess = method_exists($this, 'getFlash') ? $this->getFlash('flash_success') : ($_SESSION['flash_success'] ?? null);
$flashError = method_exists($this, 'getFlash') ? $this->getFlash('flash_error') : ($_SESSION['flash_error'] ?? null);
$badge = [
    'candidate' => 'secondary', 'queued' => 'warning', 'awaiting_captcha' => 'info',
    'fetching' => 'primary', 'fetched' => 'primary', 'parsed' => 'info',
    'failed' => 'danger', 'verified' => 'success',
];
$ownersOf = static function ($json): array {
    if (!is_string($json) || $json === '') {
        return [];
    }
    $d = json_decode($json, true);
    return is_array($d) ? $d : [];
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="fas fa-landmark text-success me-2"></i>Bhulekh Fetch Desk</h3>
            <p class="text-muted small mb-0">Gata number daalo &rarr; fetch job queue hogi &rarr; worker chalane par Bhulekh se khatauni aayegi &rarr; kisan/khata/rakba yahan save hoga &rarr; jitna hissa kharida, utna hi parcel me jud ega.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake?colony_id=<?= $colony_id ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-file-contract me-1"></i>Land Document Intake</a>
            <a href="<?= htmlspecialchars(BASE_URL) ?>/admin/land-plot-link?colony_id=<?= $colony_id ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-link me-1"></i>Plot–Gata–Kisan Desk</a>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>

    <div class="alert alert-warning small mb-4">
        <strong>Imandari wali baat:</strong> &ldquo;sequence_neighbour&rdquo; matlab gata number me aas-paas (jaise 1208 ke 1207/1209) &mdash; ye <strong>mapped (naksha wale) padosi NAHI</strong> hain.
        Candidate rows me kisan/area ka <strong>koi data nahi</strong> hota. Status <strong>verified</strong> tabhi hoga jab khatauni fetch/upload ho aur aap desk par check karke Verify dabao.
        Kisan ka <strong>phone khatauni me nahi hota</strong> &mdash; phone kisan se lena padega (agent invent nahi karega).
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-3">
        <form method="GET" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh" class="row g-2 align-items-center">
            <div class="col-md-5">
                <select aria-label="Colony id" name="colony_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === $colony_id) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?><?= empty($c['is_active']) ? ' (hidden)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7 text-muted small">
                Default hierarchy: <strong><?= htmlspecialchars($defaults['district'] ?? '') ?> / <?= htmlspecialchars($defaults['tehsil'] ?? '') ?> / <?= htmlspecialchars($defaults['village'] ?? '') ?></strong>
                (Bhulekh dropdown se match na kare to neeche record edit karke sahi gaon likh do.)
            </div>
        </form>
    </div></div>

    <div class="row g-3 mb-4">
        <?php foreach ([['Total saved (tenant-wide)', $stats['total'] ?? 0, 'primary'], ['Candidate (unfetched)', $stats['candidate'] ?? 0, 'secondary'], ['Parsed (check baki)', $stats['parsed'] ?? 0, 'info'], ['Verified', $stats['verified'] ?? 0, 'success'], ['Failed', $stats['failed'] ?? 0, 'danger']] as [$label, $val, $color]): ?>
            <div class="col-md-2">
                <div class="card border-0 shadow-sm p-3 bg-white border-start border-<?= htmlspecialchars($color) ?> border-4 rounded-3">
                    <div class="text-muted small text-uppercase fw-semibold"><?= htmlspecialchars($label) ?></div>
                    <div class="fs-3 fw-bold mt-1"><?= (int)$val ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold"><i class="fas fa-robot text-primary me-1"></i>System Suggestions <span class="text-muted small fw-normal">— dono system saath chal rahe hain: auto-fetch agent (portal chale to) + manual upload (portal slow/down ho to)</span></h6>
        <?php if ($suggestions === []): ?>
            <p class="small text-success mb-0"><i class="fas fa-check-circle me-1"></i>Abhi koi suggestion nahi — records verified/complete lag rahe hain.</p>
        <?php else: ?>
            <ul class="list-unstyled mb-0">
            <?php foreach ($suggestions as $sg): ?>
                <li class="small mb-1"><span class="badge bg-<?= htmlspecialchars(($sg['level'] ?? '') === 'high' ? 'danger' : (($sg['level'] ?? '') === 'medium' ? 'warning' : 'secondary')) ?>"><?= htmlspecialchars(strtoupper((string)($sg['level'] ?? ''))) ?></span>
                <strong><?= htmlspecialchars((string)$sg['title']) ?></strong> — <span class="text-muted"><?= htmlspecialchars((string)$sg['detail']) ?></span></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div></div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="fw-bold">1) Aas-paas ke gate save karo (candidate)</h6>
                <p class="small text-muted">Colony ke known gate ke number-sequence aas-paas wale gate cache me save ho jayenge taaki baad me ek click me fetch/add ho sakein. Raghunath: cluster ranges + known 14 gate. Suryoday (Prempur): 508 &plusmn; radius.</p>
                <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/seed" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                    <div class="col-7"><input type="number" name="radius" min="1" max="25" class="form-control form-control-sm" placeholder="Radius (khali = colony default)"></div>
                    <div class="col-5"><button class="btn btn-success btn-sm w-100" type="submit"><i class="fas fa-save me-1"></i>Candidate save karo</button></div>
                </form>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="fw-bold">2) Ek gata fetch queue karo</h6>
                <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/queue" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                    <div class="col-6"><label class="small">Gata number *</label><input required type="text" name="gata_number" class="form-control form-control-sm" placeholder="1208"></div>
                    <div class="col-6"><label class="small">Fasli saal</label><input type="text" name="fasli_year" class="form-control form-control-sm" placeholder="khali = portal default"></div>
                    <div class="col-4"><label class="small">District</label><input type="text" name="district" class="form-control form-control-sm" value="<?= htmlspecialchars($defaults['district'] ?? '') ?>"></div>
                    <div class="col-4"><label class="small">Tehsil</label><input type="text" name="tehsil" class="form-control form-control-sm" value="<?= htmlspecialchars($defaults['tehsil'] ?? '') ?>"></div>
                    <div class="col-4"><label class="small">Gaon</label><input type="text" name="village" class="form-control form-control-sm" value="<?= htmlspecialchars($defaults['village'] ?? '') ?>"></div>
                    <div class="col-12"><button class="btn btn-primary btn-sm w-100" type="submit"><i class="fas fa-robot me-1"></i>Fetch job queue karo</button></div>
                </form>
                <p class="small text-muted mt-2 mb-0">Asli fetch: <code>php scripts/bhulekh_worker.php --job=&lt;id&gt; --live</code> (headed browser, captcha aap doge). Pehle <code>--dry-run</code> se plan dekho.</p>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="fw-bold">3) Khatauni file upload (manual tareeka)</h6>
                <p class="small text-muted">Bhulekh se khatauni HTML/JSON daal do &mdash; system padh kar save karega (status: parsed). Portal slow/down ho to khatauni/naksha ki <strong>PDF ya photo</strong> daal do &mdash; wo evidence ke roop me jud jayegi, naam/area Edit se bharna hoga.</p>
                <form method="POST" enctype="multipart/form-data" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/upload" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                    <div class="col-6"><label class="small">Gata number *</label><input required type="text" name="gata_number" class="form-control form-control-sm" placeholder="1208"></div>
                    <div class="col-6"><label class="small">Gaon</label><input type="text" name="village" class="form-control form-control-sm" value="<?= htmlspecialchars($defaults['village'] ?? '') ?>"></div>
                    <div class="col-12"><input required type="file" name="file" accept=".html,.htm,.json,.pdf,.png,.jpg,.jpeg" class="form-control form-control-sm"></div>
                    <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100" type="submit"><i class="fas fa-upload me-1"></i>Upload karke save karo</button></div>
                </form>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Saved gatas (is colony ke candidates + fetched, pehle 250 tak)</h6>
        <p class="small text-muted mb-2">Upar wale counters tenant-wide hain; ye table colony-filtered hai.</p>
        <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Gata</th><th>Gaon / Tehsil</th><th>Relation</th><th>Khata</th><th>Kisan (khatauni)</th><th>Total rakba</th><th>Khareeda hua</th><th>Status</th><th style="min-width:340px">Actions</th></tr></thead>
            <tbody>
            <?php if ($records === []): ?>
                <tr><td colspan="9" class="text-muted small">Abhi is colony ka koi gata save nahi hai. Upar &ldquo;Candidate save karo&rdquo; dabao ya ek gata fetch queue karo.</td></tr>
            <?php endif; ?>
            <?php foreach ($records as $r): ?>
                <?php
                $owners = $ownersOf($r['owners_json'] ?? null);
                $ownerLines = [];
                foreach ($owners as $o) {
                    $ownerLines[] = trim(((string)($o['name'] ?? '')) . ' | ' . ((string)($o['father'] ?? '')) . ' | ' . ((string)($o['share'] ?? '')));
                }
                $totalAcres = !empty($r['total_area_acres']) ? (float)$r['total_area_acres'] : null;
                $acquired = (float)($r['acquired_acres_sum'] ?? 0);
                ?>
                <tr>
                    <td class="fw-bold">Gata <?= htmlspecialchars((string)$r['gata_number']) ?><div class="text-muted small fw-normal">#<?= (int)$r['id'] ?></div></td>
                    <td class="small"><?= htmlspecialchars($r['village']) ?><div class="text-muted"><?= htmlspecialchars($r['tehsil']) ?>, <?= htmlspecialchars($r['district']) ?></div></td>
                    <td class="small"><?= htmlspecialchars((string)($r['relation_type'] ?? '')) ?><?php if (!empty($r['related_gata'])): ?><div class="text-muted">related: <?= htmlspecialchars((string)$r['related_gata']) ?></div><?php endif; ?></td>
                    <td class="small"><?= htmlspecialchars((string)($r['khata_number'] ?? '—')) ?></td>
                    <td class="small"><?php if ($owners === []): ?><span class="text-muted">— darj nahi —</span><?php else: ?><?php foreach ($owners as $o): ?><div><?= htmlspecialchars((string)($o['name'] ?? '')) ?><?php if (!empty($o['share'])): ?> <span class="text-muted">(hissa: <?= htmlspecialchars((string)$o['share']) ?>)</span><?php endif; ?></div><?php endforeach; ?><?php endif; ?></td>
                    <td class="small"><?= $totalAcres !== null ? number_format($totalAcres, 4) . ' acre' : '<span class="text-muted">—</span>' ?></td>
                    <td class="small"><?= $acquired > 0 ? number_format($acquired, 4) . ' acre' : '<span class="text-muted">—</span>' ?><?php if ($totalAcres !== null && $acquired > 0): ?><div class="text-muted">baki: <?= number_format(max(0, $totalAcres - $acquired), 4) ?> acre</div><?php endif; ?></td>
                    <td><span class="badge bg-<?= htmlspecialchars($badge[$r['fetch_status']] ?? 'secondary') ?>"><?= htmlspecialchars((string)$r['fetch_status']) ?></span>
                        <div class="text-muted small"><?= htmlspecialchars((string)($r['source'] ?? '')) ?></div>
                        <?php if (!empty($r['last_error'])): ?><div class="text-danger small"><?= htmlspecialchars((string)$r['last_error']) ?></div><?php endif; ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/queue" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                                <input type="hidden" name="gata_number" value="<?= htmlspecialchars((string)$r['gata_number']) ?>">
                                <input type="hidden" name="district" value="<?= htmlspecialchars((string)$r['district']) ?>">
                                <input type="hidden" name="tehsil" value="<?= htmlspecialchars((string)$r['tehsil']) ?>">
                                <input type="hidden" name="village" value="<?= htmlspecialchars((string)$r['village']) ?>">
                                <input type="hidden" name="fasli_year" value="<?= htmlspecialchars((string)($r['fasli_year'] ?? '')) ?>">
                                <button class="btn btn-outline-primary btn-sm" type="submit" title="Fetch job queue karo"><i class="fas fa-robot"></i> Fetch</button>
                            </form>
                            <?php if (($r['fetch_status'] ?? '') !== 'verified'): ?>
                                <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/verify" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                                    <button class="btn btn-outline-success btn-sm" type="submit" title="Khatauni check karke verified karo"><i class="fas fa-badge-check"></i> Verify</button>
                                </form>
                            <?php endif; ?>
                            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bh-edit-<?= (int)$r['id'] ?>"><i class="fas fa-pen"></i> Edit / Hissa judao</button>
                        </div>
                        <div class="collapse mt-2" id="bh-edit-<?= (int)$r['id'] ?>">
                            <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/update" class="row g-1 border rounded p-2 bg-light">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
                                <div class="col-4"><label class="small">Gata</label><input type="text" name="gata_number" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$r['gata_number']) ?>"></div>
                                <div class="col-4"><label class="small">Khata no</label><input type="text" name="khata_number" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['khata_number'] ?? '')) ?>"></div>
                                <div class="col-4"><label class="small">Khatauni no</label><input type="text" name="khatauni_no" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['khatauni_no'] ?? '')) ?>"></div>
                                <div class="col-4"><label class="small">Gaon</label><input type="text" name="village" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$r['village']) ?>"></div>
                                <div class="col-4"><label class="small">Tehsil</label><input type="text" name="tehsil" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$r['tehsil']) ?>"></div>
                                <div class="col-4"><label class="small">District</label><input type="text" name="district" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$r['district']) ?>"></div>
                                <div class="col-4"><label class="small">Total rakba (acre)</label><input type="text" name="total_area_acres" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['total_area_acres'] ?? '')) ?>"></div>
                                <div class="col-4"><label class="small">Total (sqft)</label><input type="text" name="total_area_sqft" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['total_area_sqft'] ?? '')) ?>"></div>
                                <div class="col-4"><label class="small">Mutation</label><input type="text" name="mutation_status" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['mutation_status'] ?? '')) ?>"></div>
                                <div class="col-12"><label class="small">Kisan naam | Pita naam | Hissa (har line ek kisan)</label>
                                    <textarea name="owners_text" rows="2" class="form-control form-control-sm" placeholder="Ram Kumar | Shyam Kumar | 1/2"><?= htmlspecialchars(implode("\n", $ownerLines)) ?></textarea></div>
                                <div class="col-12"><button class="btn btn-dark btn-sm" type="submit"><i class="fas fa-save me-1"></i>Save karo</button></div>
                            </form>
                            <?php if (in_array((string)($r['fetch_status'] ?? ''), ['parsed', 'verified'], true)): ?>
                            <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh/link" class="row g-1 border rounded p-2 mt-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>">
                                <div class="col-12 small fw-semibold">Is gate ka kitna hissa khareeda? (kisan pura gata nahi bechta aksar)</div>
                                <div class="col-4"><label class="small">Colony</label>
                                    <select name="colony_id" class="form-select form-select-sm">
                                        <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === $colony_id) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-3"><label class="small">Acquired (acre)</label><input type="text" name="acquired_acres" class="form-control form-control-sm" placeholder="0.30"></div>
                                <div class="col-3"><label class="small">Acquired (sqft)</label><input type="text" name="acquired_sqft" class="form-control form-control-sm" placeholder="13068"></div>
                                <div class="col-2"><label class="small">Share %</label><input type="text" name="share_pct" class="form-control form-control-sm" placeholder="50"></div>
                                <div class="col-12"><button class="btn btn-success btn-sm" type="submit"><i class="fas fa-link me-1"></i>Parcel se judao</button></div>
                            </form>
                            <?php else: ?>
                                <div class="small text-muted mt-2">Parcel tabhi jud sakta hai jab ye record fetched/parsed ho (abhi: <?= htmlspecialchars((string)($r['fetch_status'] ?? '')) ?>). Pehle Fetch ya Upload karo, phir naam/area check karke judao.</div>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="fw-bold">Latest fetch jobs</h6>
        <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Job</th><th>Gata</th><th>Gaon</th><th>Colony</th><th>Status</th><th>Error / note</th><th>Time</th></tr></thead>
            <tbody>
            <?php if ($jobs === []): ?><tr><td colspan="7" class="text-muted small">Abhi koi job nahi &mdash; upar se gata queue karo ya worker chalao.</td></tr><?php endif; ?>
            <?php foreach ($jobs as $j): ?>
                <tr>
                    <td>#<?= (int)$j['id'] ?></td>
                    <td class="fw-bold"><?= htmlspecialchars((string)$j['gata_number']) ?></td>
                    <td class="small"><?= htmlspecialchars((string)$j['village']) ?></td>
                    <td class="small"><?= htmlspecialchars((string)($j['colony_name'] ?? '')) ?></td>
                    <td><span class="badge bg-<?= htmlspecialchars($badge[$j['status']] ?? 'secondary') ?>"><?= htmlspecialchars((string)$j['status']) ?></span><div class="text-muted small"><?= htmlspecialchars((string)($j['mode'] ?? '')) ?></div></td>
                    <td class="small text-danger"><?= htmlspecialchars((string)($j['error_message'] ?? '')) ?></td>
                    <td class="small"><?= htmlspecialchars((string)($j['created_at'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <p class="small text-muted mt-3 mb-0">Worker commands: <code>php scripts/bhulekh_worker.php --dry-run</code> (sirf plan) &middot; <code>php scripts/bhulekh_worker.php --job=&lt;id&gt; --live</code> (browser khulega, captcha aap doge) &middot; <code>php scripts/bhulekh_worker.php --seed --colony=6</code> (candidates dobara seed, idempotent).</p>
    </div></div>
</div>
