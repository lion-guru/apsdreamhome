<?php

namespace App\Services\AI;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;

/**
 * Feedback-to-knowledge curation loop for RAG.
 *
 * Candidates are AI answers (ai_chat_messages) or stored feedback rows
 * (ai_feedback). A human reviewer approves or rejects each one; approving
 * embeds the text and inserts it as a knowledge chunk. The index therefore
 * grows from *vetted* AI output - it never learns from the model on its own,
 * so a hallucinated answer cannot become "truth" without review.
 */
class RAGFeedbackService
{
    use ServiceTenantTrait;

    /** Reserved knowledge_base_id for curated feedback chunks. */
    public const CURATED_KB_ID = 1;

    private \PDO $db;

    public function __construct(?\PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /**
     * Recent bot answers that can be promoted to knowledge.
     * @return array<int, array<string, mixed>>
     */
    public function recentAnswers(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        try {
            $stmt = $this->db->prepare(
                "SELECT m.id, m.session_id, m.message, m.intent, m.created_at,
                        (SELECT COUNT(*) FROM ai_feedback f WHERE CAST(f.message_id AS UNSIGNED) = m.id) AS feedback_count
                   FROM ai_chat_messages m
                  WHERE m.sender = 'bot' AND m.message IS NOT NULL AND m.message <> ''
                    " . $this->tenantWhereForAlias('m') . "
               ORDER BY m.id DESC LIMIT {$limit}"
            );
            $stmt->execute($this->tenantParams());
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('RAGFeedbackService::recentAnswers ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Queue one AI answer for review.
     * @return array{success: bool, id?: int, error?: string}
     */
    public function captureAnswer(int $messageId, int $userId = 0, string $note = ''): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, message FROM ai_chat_messages WHERE id = ? AND sender = 'bot'" . $this->tenantWhere() . " LIMIT 1"
            );
            $stmt->execute($this->tenantParams([$messageId]));
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row || trim((string)$row['message']) === '') {
                return ['success' => false, 'error' => 'Answer not found'];
            }
            $dupe = $this->db->prepare("SELECT id FROM ai_feedback WHERE message_id = ?" . $this->tenantWhere() . " LIMIT 1");
            $dupe->execute($this->tenantParams([(string)$messageId]));
            if ($dupe->fetchColumn()) {
                return ['success' => false, 'error' => 'This answer is already in the review queue'];
            }
            $ins = $this->db->prepare(
                "INSERT INTO ai_feedback
                    (user_id, session_id, message_id, rating, feedback_text, category, is_helpful, tenant_id, status, feedback, created_at)
                 VALUES (?, NULL, ?, 1, ?, 'quality', 1, ?, 'pending', ?, NOW())"
            );
            $ins->execute([
                $userId > 0 ? $userId : null,
                (string)$messageId,
                (string)$row['message'],
                $this->tenantId(),
                trim($note) !== '' ? trim($note) : 'Promoted from AI answer #' . $messageId,
            ]);
            return ['success' => true, 'id' => (int)$this->db->lastInsertId()];
        } catch (\Throwable $e) {
            error_log('RAGFeedbackService::captureAnswer ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not queue the answer'];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function pending(int $limit = 20): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT f.* FROM ai_feedback f
                  WHERE f.status = 'pending' " . $this->tenantWhereForAlias('f') . "
               ORDER BY f.id DESC LIMIT " . max(1, min(100, $limit))
            );
            $stmt->execute($this->tenantParams());
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('RAGFeedbackService::pending ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Embed an approved answer and store it as knowledge.
     * @return array{success: bool, chunk_id?: int, model?: string, error?: string}
     */
    public function approve(int $feedbackId, int $reviewerId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM ai_feedback WHERE id = ? AND status = 'pending'" . $this->tenantWhere() . " LIMIT 1"
            );
            $stmt->execute($this->tenantParams([$feedbackId]));
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                return ['success' => false, 'error' => 'Pending feedback not found'];
            }
            $text = trim((string)($row['feedback_text'] ?? ''));
            if ($text === '') {
                return ['success' => false, 'error' => 'Nothing to embed'];
            }

            $embedding = RAGService::getInstance()->embed($text);
            $decoded = json_decode($embedding, true);
            $model = (string)($decoded['model'] ?? RAGService::MODEL_HASH);
            if ($model === RAGService::MODEL_HASH) {
                return ['success' => false, 'error' => 'No embedding provider available - nothing was stored'];
            }

            $ownsTxn = !$this->db->inTransaction();
            if ($ownsTxn) {
                $this->db->beginTransaction();
            }
            try {
                $ins = $this->db->prepare(
                    "INSERT INTO ai_knowledge_chunks
                        (knowledge_base_id, chunk_text, embedding, chunk_index, metadata, tenant_id, created_at)
                     VALUES (?, ?, ?, 0, ?, ?, NOW())"
                );
                $ins->execute([
                    self::CURATED_KB_ID,
                    $text,
                    $embedding,
                    json_encode(['source' => 'curated_feedback', 'feedback_id' => $feedbackId, 'reviewer' => $reviewerId, 'model' => $model]),
                    $this->tenantId(),
                ]);
                $chunkId = (int)$this->db->lastInsertId();

                $upd = $this->db->prepare(
                    "UPDATE ai_feedback SET status = 'ingested', reviewed_by = ?, reviewed_at = NOW(), chunk_id = ?
                      WHERE id = ? AND status = 'pending'" . $this->tenantWhere()
                );
                $upd->execute($this->tenantParams([$reviewerId, $chunkId, $feedbackId]));

                if ($ownsTxn) {
                    $this->db->commit();
                }
                return ['success' => true, 'chunk_id' => $chunkId, 'model' => $model];
            } catch (\Throwable $e) {
                if ($ownsTxn && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        } catch (\Throwable $e) {
            error_log('RAGFeedbackService::approve ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not ingest the knowledge'];
        }
    }

    /** @return array{success: bool} */
    public function reject(int $feedbackId, int $reviewerId): array
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE ai_feedback SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW()
                  WHERE id = ? AND status = 'pending'" . $this->tenantWhere()
            );
            $stmt->execute($this->tenantParams([$reviewerId, $feedbackId]));
            return ['success' => $stmt->rowCount() === 1];
        } catch (\Throwable $e) {
            error_log('RAGFeedbackService::reject ' . $e->getMessage());
            return ['success' => false];
        }
    }
}
