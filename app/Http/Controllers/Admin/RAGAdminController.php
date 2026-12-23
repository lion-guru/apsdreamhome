<?php

namespace App\Http\Controllers\Admin;

use App\Services\AI\RAGFeedbackService;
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
                        COUNT(kc.id) AS chunk_count,
                        (SELECT COUNT(*) FROM ai_knowledge_versions v WHERE v.knowledge_base_id = kb.id AND v.tenant_id = kb.tenant_id) AS version_count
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
            'curatable_answers' => (new RAGFeedbackService())->recentAnswers(8),
            'pending_feedback' => (new RAGFeedbackService())->pending(10),
        ]);
    }

    /** POST /admin/rag/feedback/capture - queue an AI answer for knowledge review. */
    public function captureFeedback()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $res = (new RAGFeedbackService())->captureAnswer((int)($_POST['message_id'] ?? 0), (int)$this->getUserId());
        $this->setFlash(
            !empty($res['success']) ? 'success' : 'error',
            !empty($res['success']) ? 'Answer queued for review.' : (string)($res['error'] ?? 'Could not queue')
        );
        return $this->redirect('/admin/rag');
    }

    /** POST /admin/rag/feedback/{id}/approve - embed and store the answer as knowledge. */
    public function approveFeedback($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $res = (new RAGFeedbackService())->approve((int)$id, (int)$this->getUserId());
        $this->setFlash(
            !empty($res['success']) ? 'success' : 'error',
            !empty($res['success'])
                ? 'Knowledge added (chunk #' . (int)($res['chunk_id'] ?? 0) . ', ' . (string)($res['model'] ?? '') . ').'
                : (string)($res['error'] ?? 'Could not ingest')
        );
        return $this->redirect('/admin/rag');
    }

    /** POST /admin/rag/feedback/{id}/reject */
    public function rejectFeedback($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $res = (new RAGFeedbackService())->reject((int)$id, (int)$this->getUserId());
        $this->setFlash(
            !empty($res['success']) ? 'success' : 'error',
            !empty($res['success']) ? 'Feedback rejected.' : 'Could not reject'
        );
        return $this->redirect('/admin/rag');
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

    /**
     * Upload a .txt/.md document, store it under storage/app/rag_uploads/
     * with a random server-side name, then chunk + embed it through the
     * existing RAGService::addDocument() path (same pipeline the seed
     * scripts use — no parallel ingestion). PDFs are rejected: no PDF
     * text extractor exists in this codebase and none is added here.
     * Reports the outcome via flash + redirect (admin layout renders it).
     */
    public function upload()
    {
        $this->requireAdmin();

        try {
            $this->validateCsrfOrFail();
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF failed'], 419);
            return;
        }

        $fail = function (string $message): void {
            $this->setFlash('error', $message);
            $this->redirect('/admin/rag');
        };

        $file = $_FILES['document'] ?? null;
        if (!is_array($file) || !isset($file['tmp_name']) || !is_string($file['tmp_name']) || $file['tmp_name'] === '') {
            $fail('No document was uploaded — please choose a .txt or .md file.');
            return;
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server size limit (5MB max).',
                UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the 5MB limit.',
                UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded — please retry.',
                UPLOAD_ERR_NO_FILE => 'No document was uploaded — please choose a .txt or .md file.',
                UPLOAD_ERR_NO_TMP_DIR => 'Upload failed: server temp directory missing.',
                UPLOAD_ERR_CANT_WRITE => 'Upload failed: cannot write the file to disk.',
                UPLOAD_ERR_EXTENSION => 'Upload failed: blocked by a server extension.',
            ];
            $fail($messages[$error] ?? 'Upload failed with error code ' . $error . '.');
            return;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $fail('Upload failed: the uploaded file is not available.');
            return;
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            $fail('Document must be 5MB or smaller.');
            return;
        }

        $clientName = basename((string) ($file['name'] ?? ''));
        $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['txt', 'md', 'pdf'], true)) {
            $fail('Only .txt, .md and .pdf files are accepted.');
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($file['tmp_name']) ?: '');

        if ($ext === 'pdf' || $mime === 'application/pdf') {
            $fail('PDF upload is not supported yet — no PDF text extractor is installed in this codebase. Please upload the same content as a .txt or .md file.');
            return;
        }

        if (!in_array($mime, ['text/plain', 'text/markdown', 'text/x-markdown'], true)) {
            $fail('Uploaded file content is not plain text (detected: ' . ($mime !== '' ? $mime : 'unknown') . '). Only .txt/.md text files are accepted.');
            return;
        }

        $content = file_get_contents($file['tmp_name']);
        if ($content === false || strlen($content) > $maxBytes || trim($content) === '') {
            $fail('Document must be 5MB or smaller and contain readable text.');
            return;
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');
        }

        // Title: explicit form title wins, else the client file name minus
        // extension (display only — storage below never trusts this name).
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            $title = trim(pathinfo($clientName, PATHINFO_FILENAME));
        }
        $title = trim((string) preg_replace('/[^\p{L}\p{N} _.\-]/u', ' ', $title));
        $title = $title !== '' ? mb_substr($title, 0, 255, 'UTF-8') : 'Uploaded document';

        $dir = dirname(__DIR__, 4) . '/storage/app/rag_uploads';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            $fail('Upload storage is not available — please retry later.');
            return;
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $fail('File storage failed — please retry.');
            return;
        }

        $svc = RAGService::getInstance();
        $uploadMeta = [
            'uploaded_file' => $storedName,
            'original_name' => $clientName,
            'mime' => $mime,
            'size' => strlen($content),
        ];
        $flashPrefix = null;
        $docId = 0;
        try {
            // Same-title re-upload replaces in place after snapshotting the
            // previous content (version control, backlog #12). Identical
            // content is a no-op (stored file removed, nothing written).
            $existing = $svc->findActiveByTitle($title);
            if ($existing && hash_equals(hash('sha256', (string) ($existing['content'] ?? '')), hash('sha256', $content))) {
                @unlink($dest);
                $this->setFlash('success', sprintf(
                    'Document "%s" is unchanged (document #%d) — no new version created.',
                    $title,
                    (int) $existing['id']
                ));
                $this->redirect('/admin/rag');
                return;
            }
            if ($existing) {
                $existingId = (int) $existing['id'];
                $snap = $svc->snapshotVersion($existingId, $this->getUserId(), 'pre_replace');
                if (empty($snap['success'])) {
                    @unlink($dest);
                    $fail('Could not snapshot the previous version before replacing: ' . (string) ($snap['error'] ?? 'unknown error'));
                    return;
                }
                $svc->replaceDocumentContent(
                    $existingId,
                    $content,
                    $title,
                    'admin-upload',
                    json_encode(['upload']),
                    json_encode($uploadMeta),
                    'admin'
                );
                $docId = $existingId;
                $flashPrefix = sprintf('Document "%s" updated — previous version saved as v%d (rollback available). ', $title, (int) ($snap['version_no'] ?? 0));
            } else {
                $docId = $svc->addDocument([
                    'title' => $title,
                    'content' => $content,
                    'source' => 'admin-upload',
                    'tags' => ['upload'],
                    'metadata' => $uploadMeta,
                    'visibility' => 'admin',
                ]);
            }
        } catch (\Throwable $e) {
            @unlink($dest);
            error_log('RAG upload ingestion failed: ' . $e->getMessage());
            $fail('Document was stored but could not be indexed. Please retry; the error has been logged.');
            return;
        }

        $row = $this->db->fetch(
            'SELECT COUNT(*) AS c FROM ai_knowledge_chunks WHERE knowledge_base_id = ? AND tenant_id = ?',
            [$docId, \App\Core\Middleware\TenantContext::getId()]
        ) ?: [];
        $chunkCount = (int) ($row['c'] ?? 0);

        if ($chunkCount > 0) {
            $this->setFlash('success', ($flashPrefix ?? '') . sprintf(
                'Indexed: %d chunk(s) created (document #%d).',
                $chunkCount,
                $docId
            ));
        } else {
            $this->setFlash('error', sprintf(
                'Document "%s" was stored (document #%d) but produced 0 chunks — check that the text content is sufficient.',
                $title,
                $docId
            ));
        }
        $this->redirect('/admin/rag');
    }

    /**
     * Version history for one document: snapshot list + optional summary
     * diff (?diff={versionId}) against current content.
     */
    public function versions($id)
    {
        $this->requireAdmin();
        $svc = RAGService::getInstance();
        $docId = (int) $id;

        $doc = null;
        try {
            $doc = $this->db->fetchOne(
                'SELECT id, title, source, visibility, is_active, created_at, updated_at FROM ai_knowledge_base WHERE id = ? AND tenant_id = ? LIMIT 1',
                [$docId, \App\Core\Middleware\TenantContext::getId()]
            );
        } catch (\Throwable $e) {
            error_log('RAG versions doc lookup failed: ' . $e->getMessage());
        }
        if (!$doc) {
            $this->setFlash('error', 'Document not found.');
            $this->redirect('/admin/rag');
            return;
        }

        $versions = [];
        try {
            $versions = $svc->listVersions($docId);
        } catch (\Throwable $e) {
            error_log('RAG versions list failed: ' . $e->getMessage());
        }

        $diff = null;
        $diffVersionId = (int) ($_GET['diff'] ?? 0);
        if ($diffVersionId > 0) {
            $diffResult = $svc->versionDiff($docId, $diffVersionId);
            if (!empty($diffResult['success'])) {
                $diff = $diffResult;
            }
        }

        return $this->render('admin/rag/versions', [
            'page_title' => 'Document Versions - APS Dream Home',
            'active_page' => 'rag',
            'doc' => $doc,
            'versions' => $versions,
            'diff' => $diff,
            'csrf' => $_SESSION['csrf_token'] ?? '',
        ]);
    }

    /** Manual snapshot of the current content (reason: manual). */
    public function snapshot($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $result = RAGService::getInstance()->snapshotVersion((int) $id, $this->getUserId(), 'manual');
        if (!empty($result['success'])) {
            $this->setFlash('success', !empty($result['deduped'])
                ? 'Current content already matches the latest snapshot — no new version needed.'
                : 'Snapshot saved as v' . (int) ($result['version_no'] ?? 0) . '.');
        } else {
            $this->setFlash('error', 'Snapshot failed: ' . (string) ($result['error'] ?? 'unknown error'));
        }
        $this->redirect('/admin/rag/documents/' . (int) $id . '/versions');
    }

    /** Roll back to a snapshot. Current content is snapshotted first (pre_rollback). */
    public function rollback($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $versionId = (int) ($_POST['version_id'] ?? 0);
        $result = RAGService::getInstance()->rollbackVersion((int) $id, $versionId, $this->getUserId());
        if (!empty($result['success'])) {
            $msg = 'Rolled back. The replaced content was saved as v' . (int) ($result['version_no'] ?? 0) . ' (pre-rollback snapshot).';
            $msg .= ' Re-indexed into ' . (int) ($result['chunk_count'] ?? 0) . ' chunk(s). Visibility was preserved from the current document.';
            if ((int) ($result['chunk_count'] ?? 0) === 0) {
                $msg .= ' Warning: 0 chunks — check the document text or provider health.';
            } elseif (!empty($result['degraded'])) {
                $msg .= ' Warning: embedding providers are unavailable — new chunks use hash-placeholder vectors, so semantic search quality is degraded until a re-embed with a working provider.';
            }
            $this->setFlash('success', $msg);
        } else {
            $this->setFlash('error', 'Rollback failed: ' . (string) ($result['error'] ?? 'unknown error'));
        }
        $this->redirect('/admin/rag/documents/' . (int) $id . '/versions');
    }
}