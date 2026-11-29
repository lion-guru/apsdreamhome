<?php
// Data passed from route closure (routes/web.php /admin/ai/dashboard)
$stats = $stats ?? [];
$recentMessages = $recentMessages ?? [];
$topIntents = $topIntents ?? [];
$topScores = $topScores ?? [];
$priceModels = $priceModels ?? [];

$page_title = $page_title ?? 'AI Dashboard - APS Dream Home';
$page_heading = $page_heading ?? 'Self-Learning AI';
$content = ob_start();
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="fas fa-brain"></i> Self-Learning AI Dashboard</h1>
        <button class="btn btn-primary" onclick="retrainAI()">
            <i class="fas fa-sync"></i> Retrain All Models
        </button>
    </div>

    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        <strong>Self-Hosted AI:</strong> No external APIs. All intelligence runs locally on our infrastructure.
        Every interaction is learned and used to improve responses.
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body aps-cp-card-body">
                    <h5 class="card-title"><?= $stats['learning_events'] ?></h5>
                    <p class="card-text">Learning Events</p>
                    <small>+<?= $stats['learnings_24h'] ?> in 24h</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3">
                <div class="card-body aps-cp-card-body">
                    <h5 class="card-title"><?= $stats['intent_patterns'] ?></h5>
                    <p class="card-text">Intent Patterns</p>
                    <small>Multi-language (Hindi/English)</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info mb-3">
                <div class="card-body aps-cp-card-body">
                    <h5 class="card-title"><?= $stats['chat_sessions'] ?></h5>
                    <p class="card-text">Chat Sessions</p>
                    <small>+<?= $stats['chat_sessions_24h'] ?> in 24h</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body aps-cp-card-body">
                    <h5 class="card-title"><?= $stats['lead_scores'] ?></h5>
                    <p class="card-text">Leads Scored</p>
                    <small>AI-grade quality</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-user-friends"></i> User Profiles</div>
                <div class="card-body aps-cp-card-body">
                    <h2><?= $stats['user_profiles'] ?></h2>
                    <p class="text-muted">Auto-learned from behavior</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-magic"></i> Recommendations</div>
                <div class="card-body aps-cp-card-body">
                    <h2><?= $stats['recommendations'] ?></h2>
                    <p class="text-muted">Personalized for users</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-chart-line"></i> Price Models</div>
                <div class="card-body aps-cp-card-body">
                    <h2><?= $stats['price_models'] ?></h2>
                    <p class="text-muted">ML regression models</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-comments"></i> Recent Chat Messages</div>
                <div class="card-body aps-cp-card-body">
                    <?php foreach ($recentMessages as $m): ?>
                        <div class="mb-2 p-2 <?= $m['sender'] === 'user' ? 'bg-light' : 'bg-info text-white' ?>">
                            <div><strong><?= $m['sender'] === 'user' ? 'User' : 'Bot' ?>:</strong> <?= htmlspecialchars(substr($m['message'], 0, 100)) ?></div>
                            <?php if ($m['detected_intent']): ?>
                                <small>Intent: <code><?= htmlspecialchars($m['detected_intent'], ENT_QUOTES, 'UTF-8') ?></code> (conf: <?= round($m['confidence'] * 100) ?>%)</small>
                            <?php endif; ?>
                            <div class="text-end"><small><?= htmlspecialchars($m['created_at'], ENT_QUOTES, 'UTF-8') ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-chart-bar"></i> Top Detected Intents</div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table">
                        <thead><tr><th scope="col">Intent</th><th scope="col">Count</th></tr></thead>
                        <tbody>
                            <?php foreach ($topIntents as $i): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($i['detected_intent'] ?? '') ?></code></td>
                                    <td><span class="badge bg-primary"><?= $i['cnt'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-fire"></i> Top Scored Leads (AI-Powered)</div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Lead</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Score</th>
                                <th scope="col">Grade</th>
                                <th scope="col">Predicted Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topScores as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['name'] ?? 'Lead #' . $s['lead_id']) ?></td>
                                    <td><?= htmlspecialchars($s['phone'] ?? '-') ?></td>
                                    <td><strong><?= $s['score'] ?></strong>/100</td>
                                    <td>
                                        <span class="badge bg-<?= match($s['grade']) { 'A' => 'success', 'B' => 'info', 'C' => 'warning', default => 'secondary' } ?>">
                                            <?= htmlspecialchars($s['grade'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><small><?= htmlspecialchars($s['predicted_action'] ?? '-') ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card aps-cp-card">
                <div class="card-header aps-cp-card-header"><i class="fas fa-tags"></i> Price Prediction Models</div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table">
                        <thead>
                            <tr><th scope="col">Type</th><th scope="col">District</th><th scope="col">R-sq</th><th scope="col">Samples</th><th scope="col">Trained At</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($priceModels as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['property_type'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($m['location_id'] ?? 'All', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= round($m['r_squared'], 3) ?></td>
                                    <td><?= $m['sample_size'] ?></td>
                                    <td><?= htmlspecialchars($m['trained_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const AI_DASH_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

function retrainAI() {
    apsConfirm('Retrain all AI models? This may take a moment.').then(function(ok) {
        if (!ok) return;
        showLoader();
        fetch('<?= BASE_URL ?>/api/ai/retrain', { method: 'POST', headers: { 'X-CSRF-Token': AI_DASH_CSRF } })
            .then(r => r.json())
            .then(data => {
                hideLoader();
                if (data.success) {
                    showToast({type: 'success', body: 'AI models retrained successfully!'});
                    location.reload();
                } else {
                    showToast({type: 'error', body: 'Error: ' + (data.error || 'unknown')});
                }
            })
            .catch(err => console.error('Request failed:', err));
    });
}
</script>
<?php
$content = ob_get_clean();
