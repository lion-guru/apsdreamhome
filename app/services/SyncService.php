<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;
use Exception;

/**
 * SyncService
 * Handles incremental data fetching for mobile offline synchronization.
 */
class SyncService
{
    use ServiceTenantTrait;

    protected $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getPdo();
    }

    /**
     * Get delta updates for a specific table since a given timestamp.
     *
     * @param string $table The table name
     * @param string $lastSync The ISO timestamp of the last sync
     * @param array $options Additional filters or limit/offset
     * @return array
     */
    public function getDeltaUpdates($table, $lastSync, $options = [])
    {
        try {
            $allowedTables = ['properties', 'leads', 'mlm_commission_ledger', 'mlm_profiles', 'mlm_monthly_incentives'];
            if (!in_array($table, $allowedTables, true)) {
                throw new Exception("Table $table is not supported for sync.");
            }

            $limit = (int) ($options['limit'] ?? 100);
            $offset = (int) ($options['offset'] ?? 0);
            $limit = max(1, min(500, $limit));
            $offset = max(0, $offset);

            // Map table to its sync timestamp column (default to sync_updated_at or updated_at)
            $timestampColumn = ($table === 'properties') ? 'sync_updated_at' : 'updated_at';

            $sql = "SELECT * FROM $table WHERE $timestampColumn > ?" . $this->tenantSql();
            $sql .= " ORDER BY $timestampColumn ASC LIMIT $limit OFFSET $offset";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$lastSync]);

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("SyncService Error ($table): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get a comprehensive sync package for multiple modules.
     */
    public function getSyncPackage($lastSync, $userId = null)
    {
        $package = [
            'timestamp' => date('Y-m-d H:i:s'),
            'data' => []
        ];

        // 1. Sync Properties
        $package['data']['properties'] = $this->getDeltaUpdates('properties', $lastSync);

        // 2. Sync Leads (Filtered by user if provided)
        $leadsOptions = [];
        if ($userId) {
            // We need to override getDeltaUpdates or add specific logic for user-filtered leads
            $package['data']['leads'] = $this->getUserLeadsDelta($lastSync, $userId);
        } else {
            $package['data']['leads'] = $this->getDeltaUpdates('leads', $lastSync);
        }

        return $package;
    }

    /**
     * Specialized delta for leads assigned to a specific user.
     */
    protected function getUserLeadsDelta($lastSync, $userId)
    {
        try {
            $sql = "SELECT * FROM leads WHERE updated_at > ? AND assigned_to = ?" . $this->tenantSql() . " ORDER BY updated_at ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$lastSync, $userId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("SyncService Leads Error: " . $e->getMessage());
            return [];
        }
    }
}
