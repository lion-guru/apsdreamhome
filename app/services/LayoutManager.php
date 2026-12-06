<?php

namespace App\Services;

use App\Traits\ServiceTenantTrait;

// Admin Layout Manager
class LayoutManager {
    use ServiceTenantTrait;

    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function getLayoutSettings() {
        $result = null;
        try {
            $tid = $this->tenantId();
            $result = $this->db->fetchOne("SELECT settings FROM layout_settings WHERE tenant_id = ? ORDER BY id ASC LIMIT 1", [$tid]);
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }
        $decoded = ($result && !empty($result['settings'])) ? json_decode($result['settings'], true) : null;
        return is_array($decoded) ? $decoded : $this->getDefaultSettings();
    }

    public function updateLayoutSettings($settings) {
        $json = json_encode($settings);
        $tid = $this->tenantId();
        $existing = $this->db->fetchOne("SELECT id FROM layout_settings WHERE tenant_id = ? ORDER BY id ASC LIMIT 1", [$tid]);
        if ($existing) {
            $this->db->query("UPDATE layout_settings SET settings = ?, updated_at = NOW() WHERE id = ?", [$json, (int)$existing['id']]);
        } else {
            $this->db->query("INSERT INTO layout_settings (tenant_id, settings) VALUES (?, ?)", [$tid, $json]);
        }
        return true;
    }
    
    // Get default settings
    private function getDefaultSettings() {
        return [
            'premium_layout' => true,
            'header_type' => 'dynamic',
            'footer_type' => 'dynamic',
            'navigation_items' => [
                ['label' => '🏠 Home', 'url' => '/', 'active' => true],
                ['label' => '🏢 Properties', 'url' => '/properties', 'active' => false],
                ['label' => '🔧 Tools Hub', 'url' => '/tools-hub', 'active' => false],
                ['label' => '📚 About', 'url' => '/about', 'active' => false],
                ['label' => '📞 Contact', 'url' => '/contact', 'active' => false],
                ['label' => '🔂 Admin', 'url' => '/admin/login', 'active' => false]
            ],
            'footer_content' => '<p>© 2026 APS Dream Home. All rights reserved.</p>',
            'custom_css' => '',
            'custom_js' => ''
        ];
    }
    
    // Generate navigation JSON
    public function generateNavigationJson($items) {
        return json_encode($items);
    }
    
    // Generate footer HTML
    public function generateFooterHtml($content) {
        return $content;
    }
}
