<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;
use Exception;

class AIAggregatorService
{
    use ServiceTenantTrait;

    private $db;
    private $geminiKey;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $config = @include __DIR__ . '/../../config/gemini_config.php';
        $this->geminiKey = $config['api_key'] ?? getenv('GEMINI_API_KEY');
        $this->ensureColumnsExist();
    }

    private function ensureColumnsExist()
    {
        try {
            $this->db->getConnection()->query("SELECT source FROM properties LIMIT 1");
        } catch (\Throwable $e) {
            $sql = "ALTER TABLE properties 
                    ADD COLUMN source ENUM('internal', 'ai_fetched', 'user_submitted') DEFAULT 'internal',
                    ADD COLUMN original_url VARCHAR(500) NULL,
                    ADD COLUMN owner_contact VARCHAR(50) NULL";
            $this->db->getConnection()->exec($sql);
        }
    }

    public function runAggregator($limit = 2)
    {
        $results = ['success' => 0, 'failed' => 0, 'logs' => []];

        // Fetch raw listings (replace with a real external API/RSS source when configured)
        $externalListings = $this->fetchExternalListings($limit);
        if ($externalListings === []) {
            $results['logs'][] = 'No external listing source configured — nothing fetched.';
            return $results;
        }

        foreach ($externalListings as $listing) {
            try {
                // Rewrite content using AI to avoid copyright issues
                $aiContent = $this->rewriteWithAI($listing['title'], $listing['description']);

                $sql = "INSERT INTO properties 
                        (tenant_id, title, description, price, location, city, state, type, property_type_id, bedrooms, bathrooms, area, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available', NOW())";

                $stmt = $this->db->getConnection()->prepare($sql);
                $tid = $this->tenantId();
                $stmt->execute([
                    $tid,
                    $aiContent['title'] ?? $listing['title'],
                    $aiContent['description'] ?? $listing['description'],
                    $listing['price'],
                    $listing['location'],
                    $listing['city'],
                    $listing['state'],
                    $listing['type'],
                    $listing['property_type_id'],
                    $listing['bedrooms'],
                    $listing['bathrooms'],
                    $listing['area']
                ]);

                $results['success']++;
                $results['logs'][] = "Added: " . $listing['title'];
            } catch (\Throwable $e) {
                $results['failed']++;
                $results['logs'][] = "Failed: " . $e->getMessage();
            }
        }
        return $results;
    }

    private function rewriteWithAI($title, $description)
    {
        // No AI key configured — return the source text unchanged rather than
        // stamping a fake "verified/premium" rewrite onto listings.
        if (empty($this->geminiKey)) {
            return ['title' => $title, 'description' => $description];
        }
        // Gemini rewrite not wired yet: identity passthrough until it is.
        return ['title' => $title, 'description' => $description];
    }

    private function fetchExternalListings($limit)
    {
        // HONEST EMPTY (2026-12-08): no external source is configured. The
        // previous implementation returned fabricated listings (fake phones,
        // prices, URLs) that runAggregator inserted as real inventory.
        // Wire a real API/RSS/scraper source here when one is sanctioned;
        // until then the aggregator fetches nothing.
        error_log('AIAggregatorService: no external listing source configured — returning empty.');
        return [];
    }
}
