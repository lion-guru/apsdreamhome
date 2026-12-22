<?php
/**
 * RAG embedding provider switch (dry-run unless --execute)
 *
 * The index has one vector dimension, so switching provider means re-embedding
 * every chunk. This script probes the target, re-embeds the whole index with it
 * (pinned - no silent fallback), and persists the choice only when every chunk
 * succeeded.
 *
 * Usage:
 *   php scripts/rag_switch_provider.php                              # report only
 *   php scripts/rag_switch_provider.php --to=ollama --execute        # switch to local free model
 *   php scripts/rag_switch_provider.php --to=gemini --execute
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\AI\RAGService;

$svc = RAGService::getInstance();
$target = 'ollama';
foreach ($argv ?? [] as $a) {
    if (str_starts_with($a, '--to=')) {
        $target = substr($a, 5);
    }
}
$execute = in_array('--execute', $argv ?? [], true);

$model = match ($target) {
    'ollama' => RAGService::MODEL_OLLAMA,
    'gemini' => RAGService::MODEL_GEMINI,
    'hf' => RAGService::MODEL_HF,
    'openrouter' => RAGService::MODEL_OPENROUTER,
    default => null,
};
if ($model === null) {
    echo "unknown target {$target} (ollama|gemini|hf|openrouter)\n";
    exit(1);
}

$currentDim = $svc->indexDimension();
$currentModel = $svc->getEmbeddingModel();
$chunks = (int)Database::getInstance()->query("SELECT COUNT(*) FROM ai_knowledge_chunks")->fetchColumn();
$probe = $svc->probeModel($model);

echo "target:        {$model}\n";
echo "current model: {$currentModel} | index dim: {$currentDim} | chunks: {$chunks}\n";
echo "probe:         " . ($probe['ok'] ? 'OK' : 'FAILED - ' . $probe['reason']) . "\n";

if (!$probe['ok']) {
    exit(1);
}
if (!$execute) {
    echo "dry-run: would re-embed {$chunks} chunk(s) with {$model} and persist the choice (--execute).\n";
    exit(0);
}

$svc->pinProvider($model);
$res = $svc->reembedAllChunks(true);
$svc->pinProvider(null);

echo json_encode($res) . "\n";
if (($res['failed'] ?? 0) === 0 && ($res['reembedded'] ?? 0) > 0) {
    $saved = $svc->setEmbeddingModel($model);
    echo $saved ? "saved active model: {$model}\n" : "re-embed ok but saving the model failed\n";
    exit($saved ? 0 : 1);
}
echo "not saving: failed=" . ($res['failed'] ?? '?') . " reembedded=" . ($res['reembedded'] ?? '?') . "\n";
exit(1);
