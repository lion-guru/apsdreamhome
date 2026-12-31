<?php
$page_title = $page_title ?? (($module['label'] ?? 'Record') . ' Detail');
$slug = $slug ?? '';
$module = is_array($module ?? null) ? $module : [];
$row = is_array($row ?? null) ? $row : [];
$label = (string)($module['label'] ?? 'Record');
$pk = (string)($pk ?? ($module['source']['pk'] ?? 'id'));
$id = $row[$pk] ?? ($row['id'] ?? '');
$baseUrl = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
$listUrl = $baseUrl . '/admin/crm/records/' . rawurlencode((string)$slug);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-file-alt me-2 text-primary"></i><?= htmlspecialchars($label) ?> #<?= htmlspecialchars((string)$id) ?></h1>
            <p class="text-muted mb-0">Read-only record detail (registry-backed).</p>
        </div>
        <div>
            <a href="<?= htmlspecialchars($listUrl) ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back to list</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($row)): ?>
                <div class="p-4 text-muted">Record not found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <tbody>
                            <?php foreach ($row as $key => $value): ?>
                                <tr>
                                    <th style="width: 260px;"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)$key))) ?></th>
                                    <td>
                                        <?php
                                        if (is_array($value) || is_object($value)) {
                                            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                        }
                                        $text = (string)$value;
                                        ?>
                                        <?php if (strpos($text, "\n") !== false || strlen($text) > 120): ?>
                                            <pre class="mb-0" style="white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars($text) ?></pre>
                                        <?php else: ?>
                                            <?= htmlspecialchars($text) ?>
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
