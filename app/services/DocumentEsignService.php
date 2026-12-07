<?php

namespace App\Services;

/**
 * DocumentEsignService - Legacy wrapper for backward compatibility
 *
 * @deprecated Use App\Services\DocumentService instead
 * Document e-signing merged into unified DocumentService.
 */
class DocumentEsignService extends DocumentService
{
    /**
     * @deprecated Use parent constructor instead
     */
    public function __construct()
    {
        parent::__construct();
    }

    // Admin-desk API used by DocumentEsignController. The merged parent
    // exposes getESign* names; these wrappers restore the desk contract
    // (tenant-wide list for admins) without touching the parent surface.

    public function getDocumentsByTenant(int $tid): array
    {
        // Parent $db is private — delegate to the parent implementation.
        return $this->getESignDocumentsByTenant($tid);
    }

    public function getDocumentById(int $id): ?array
    {
        return $this->getESignDocument($id);
    }

    public function createDocument(array $data): array
    {
        return $this->createESignDocument($data);
    }

    public function signDocument(int $id, array $data): array
    {
        return $this->signESignDocument($id, $data);
    }

    public function cancelDocument(int $id, int $userId): array
    {
        // Parent $db/tenantId() are private — delegate to the parent method.
        return $this->cancelESignDocument($id, $userId);
    }
}
