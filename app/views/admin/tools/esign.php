<?php
$stats = $stats ?? ['total' => 0, 'initiated' => 0, 'signed' => 0, 'expired' => 0, 'today' => 0];
$transactions = $transactions ?? [];
$config = $config ?? [];
$status_filter = $status_filter ?? '';
?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-file-signature me-2 text-primary"></i>eSign Management</h4>
            <p class="text-muted mb-0">NSDL/CDSL eSign transactions, OTP verification, and signed documents</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Total Transactions</div>
                            <div class="fs-3 fw-bold"><?= number_format($stats['total']) ?></div>
                        </div>
                        <i class="fas fa-file-signature fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Pending OTP</div>
                            <div class="fs-3 fw-bold"><?= $stats['initiated'] ?></div>
                        </div>
                        <i class="fas fa-hourglass-half fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Signed</div>
                            <div class="fs-3 fw-bold"><?= number_format($stats['signed']) ?></div>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Expired</div>
                            <div class="fs-3 fw-bold"><?= $stats['expired'] ?></div>
                        </div>
                        <i class="fas fa-times-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- eSign Provider Config -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-cog me-2"></i>eSign Provider Configuration</h5>
            <span class="badge bg-<?= !empty($config) ? 'success' : 'warning' ?>"><?= !empty($config) ? 'Configured' : 'Mock Mode' ?></span>
        </div>
        <div class="card-body">
            <?php
            $secretish = static fn (string $k): bool => (bool) preg_match('/secret|token|key|password/i', $k);
            $mask = static function (string $v): string {
                $v = trim($v);
                return $v === '' ? '' : str_repeat('•', 8) . substr($v, -4);
            };
            $csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
            <?php $leegality = $leegality ?? ['configured' => false, 'tail' => '', 'source' => 'empty']; ?>
            <div class="alert alert-<?= !empty($leegality['configured']) ? 'success' : 'warning' ?>">
                <strong><i class="fas fa-plug me-1"></i>Leegality (booking e-sign provider):</strong>
                <?= !empty($leegality['configured']) ? 'configured ✓ (key …' . htmlspecialchars((string) $leegality['tail']) . ')' : 'NOT configured' ?>
                &middot; key source: <code><?= htmlspecialchars((string) $leegality['source']) ?></code>
                <?php if (empty($leegality['configured'])): ?>
                    &middot; paste the API key below (or set <code>LEEGALITY_API_KEY</code>) to activate e-sign.
                <?php endif; ?>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/tools/esign/save">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="row g-3">
                    <?php if (empty($config)): ?>
                        <div class="col-12"><p class="text-muted mb-0">No esign_config rows found.</p></div>
                    <?php endif; ?>
                    <?php foreach ($config as $cfgKey => $cfgVal): if (!is_string($cfgKey)) { continue; } $id = 'cfg_' . preg_replace('/[^a-z0-9_]/i', '_', $cfgKey); ?>
                        <div class="col-md-6">
                            <label class="form-label" for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cfgKey, ENT_QUOTES, 'UTF-8') ?></label>
                            <?php if ($secretish($cfgKey)): ?>
                                <input id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" type="password" name="<?= htmlspecialchars($cfgKey, ENT_QUOTES, 'UTF-8') ?>" class="form-control" autocomplete="new-password"
                                       placeholder="<?= htmlspecialchars(($mask((string) $cfgVal) ?: 'not set') . ' — blank keeps current', ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <input id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" type="text" name="<?= htmlspecialchars($cfgKey, ENT_QUOTES, 'UTF-8') ?>" class="form-control" value="<?= htmlspecialchars((string) $cfgVal, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="cfg_leegality_api_key">leegality_api_key <span class="text-muted small">(service_configs &middot; used by the booking e-sign provider)</span></label>
                        <input id="cfg_leegality_api_key" type="password" name="leegality_api_key" class="form-control" autocomplete="new-password"
                               placeholder="<?= htmlspecialchars(!empty($leegality['configured']) ? ('…' . $leegality['tail'] . ' — blank keeps current') : 'not set', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted">The <code>esign_*</code> fields live in <code>esign_config</code> (legacy NSDL/Aadhaar-OTP desk); <code>leegality_api_key</code> saves to <code>service_configs</code> and is what the live booking e-sign provider reads. Secrets render masked (last 4 only); a blank field keeps its stored value. Values are never logged.</small>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save me-1"></i>Save configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recent Transactions</h5>
            <div class="btn-group btn-group-sm">
                <a href="<?= BASE_URL ?>/admin/tools/esign" class="btn btn-<?= $status_filter === '' ? 'primary' : 'outline-primary' ?>">All</a>
                <a href="<?= BASE_URL ?>/admin/tools/esign?status=initiated" class="btn btn-<?= $status_filter === 'initiated' ? 'warning' : 'outline-warning' ?>">Pending</a>
                <a href="<?= BASE_URL ?>/admin/tools/esign?status=signed" class="btn btn-<?= $status_filter === 'signed' ? 'success' : 'outline-success' ?>">Signed</a>
                <a href="<?= BASE_URL ?>/admin/tools/esign?status=expired" class="btn btn-<?= $status_filter === 'expired' ? 'danger' : 'outline-danger' ?>">Expired</a>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-signature fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No eSign transactions found</p>
                    <p class="text-muted small">Transactions will appear here when customers sign documents via Aadhaar eSign</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Transaction ID</th>
                                <th scope="col">Document Type</th>
                                <th scope="col">Signer</th>
                                <th scope="col">Aadhaar</th>
                                <th scope="col">Status</th>
                                <th scope="col">Provider</th>
                                <th scope="col">Created</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><code class="small"><?= htmlspecialchars($t['transaction_id'] ?? '') ?></code></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars(str_replace('_', ' ', $t['document_type'] ?? '')) ?></span></td>
                                <td><?= htmlspecialchars($t['signer_name'] ?? '') ?></td>
                                <td><code class="small"><?= htmlspecialchars($t['signer_aadhaar'] ?? '') ?></code></td>
                                <td>
                                    <?php
                                    $statusColors = ['initiated' => 'warning', 'pending_otp' => 'info', 'signed' => 'success', 'expired' => 'danger', 'failed' => 'danger'];
                                    $color = $statusColors[$t['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $color ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($t['esign_provider'] ?? 'mock') ?></span></td>
                                <td><small class="text-muted"><?= date('d M Y H:i', strtotime($t['created_at'] ?? '')) ?></small></td>
                                <td>
                                    <?php if (($t['status'] ?? '') === 'signed'): ?>
                                        <a href="<?= BASE_URL ?>/api/esign/document/<?= htmlspecialchars($t['transaction_id'] ?? '') ?>" class="btn btn-sm btn-outline-primary" title="Download Signed Doc">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
