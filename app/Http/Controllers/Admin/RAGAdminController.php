<?php

namespace App\Http\Controllers\Admin;

use App\Services\AI\RAGService;

/**
 * RAGAdminController (Session 341)
 *
 * Admin surface for the RAG knowledge base:
 *   - health card (provider, dimension, stale-chunk count, key presence)
 *   - embedding-model switch (admin-configurable instead of hardcoded)
 *   - idempotent re-embed trigger
 *   - searchable chunk listing so the owner can see what the AI actually knows
 */
class RAGAdminController extends \App\Http\Controllers\Admin\AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $svc = RAGService::getInstance();
        $health = $svc->getHealth();
        $documents = [];

        try {
            // ai_knowledge_base has no `category` column (verified via DESCRIBE in S341):
            // real columns are id, tenant_id, title, content, source, tags, metadata,
            // is_active, created_at, updated_at. `tags` is the classification field.
            $documents = $this->db->fetchAll(
                "SELECT kb.id, kb.title, kb.tags, kb.source, kb.is_active,
                        COUNT(kc.id) AS chunk_count
                 FROM ai_knowledge_base kb
                 LEFT JOIN ai_knowledge_chunks kc ON kc.knowledge_base_id = kb.id
                 WHERE kb.tenant_id = ?
                 GROUP BY kb.id, kb.title, kb.tags, kb.source, kb.is_active
                 ORDER BY kb.id DESC",
                [\App\Core\Middleware\TenantContext::getId()]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('RAG admin list failed: ' . $e->getMessage());
            $documents = [];
        }

        return $this->render('admin/rag/index', [
            'page_title' => 'RAG Knowledge Base - APS Dream Home',
            'active_page' => 'rag',
            'health' => $health,
            'documents' => $documents,
            'csrf' => $_SESSION['csrf_token'] ?? '',
        ]);
    }

    /**
     * Switch the embedding provider/model and (optionally) re-embed immediately.
     */
    public function setModel()
    {
        $this->requireAdmin();

        try {
            $this->validateCsrfOrFail();
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF failed'], 419);
            return;
        }

        $model = trim((string) ($_POST['model'] ?? ''));
        $svc = RAGService::getInstance();

        if (!$svc->setEmbeddingModel($model)) {
            $probe = $svc->probeModel($model);
            $this->jsonResponse(['success' => false, 'message' => 'Provider not reachable — switch refused. Reason: ' . ($probe['reason'] ?? 'unknown')], 503);
            return;
        }

        $result = null;
        if (!empty($_POST['reembed'])) {
            $result = $svc->reembedAllChunks((string) ($_POST['mode'] ?? '') === 'force');
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Embedding model set to ' . $model,
            'reembed' => $result,
            'health' => $svc->getHealth(),
        ]);
    }

    /**
     * Test a provider WITHOUT switching to it — the admin sees the live pass/fail
     * and reason before clicking Save. Same probe setEmbeddingModel uses; the
     * one-off read never mutates configuration.
     */
    public function testProvider()
    {
        $this->requireAdmin();

        try {
            $this->validateCsrfOrFail();
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF failed'], 419);
            return;
        }

        $model = trim((string) ($_POST['model'] ?? ''));
        $probe = RAGService::getInstance()->probeModel($model);
        $this->jsonResponse([
            'success' => (bool) ($probe['ok'] ?? false),
            'model' => $model,
            'ok' => (bool) ($probe['ok'] ?? false),
            'reason' => (string) ($probe['reason'] ?? 'unknown'),
        ]);
    }

    /**
     * Trigger a re-embed without changing the model.
     */
    public function reembed()
    {
        $this->requireAdmin();

        try {
            $this->validateCsrfOrFail();
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF failed'], 419);
            return;
        }

        $force = ($_POST['mode'] ?? '') === 'force';
        $svc = RAGService::getInstance();
        $result = $svc->reembedAllChunks($force);

        $this->jsonResponse([
            'success' => $result['failed'] === 0,
            'message' => sprintf(
                'Re-embedded %d of %d chunk(s), %d skipped, %d failed (provider: %s)',
                $result['reembedded'],
                $result['total'],
                $result['skipped'],
                $result['failed'],
                $result['active_provider']
            ),
            'result' => $result,
            'health' => $svc->getHealth(),
        ]);
    }
}