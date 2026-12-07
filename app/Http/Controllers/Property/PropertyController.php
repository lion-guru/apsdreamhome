<?php

namespace App\Http\Controllers\Property;

use App\Http\Controllers\BaseController;
use App\Core\Middleware\TenantContext;

/**
 * PropertyController
 * Handles property related operations
 */
class PropertyController extends BaseController
{
    /** Map a properties row to the shape properties/index + detail views read. */
    private function mapProperty(array $row): array
    {
        $area = $row['area_sqft'] ?? null;
        if ($area === null || $area === '' || (float)$area === 0.0) {
            $area = $row['area'] ?? null;
        }
        return [
            'id' => (int)($row['id'] ?? 0),
            'title' => (string)($row['title'] ?? ''),
            'location' => (string)(!empty($row['location']) ? $row['location'] : ($row['city'] ?? '')),
            'price' => (float)($row['price'] ?? 0),
            'type' => (string)($row['type'] ?? ''),
            'bedrooms' => $row['bedrooms'] ?? '',
            'bathrooms' => $row['bathrooms'] ?? '',
            'area' => $area !== null && $area !== '' ? rtrim(rtrim((string)$area, '0'), '.') : '',
            'featured' => !empty($row['featured']),
            'image' => '',
            'description' => (string)($row['description'] ?? ''),
            'amenities' => [],
            'status' => (string)($row['status'] ?? 'active'),
            'plot_id' => isset($row['plot_id']) ? (int)$row['plot_id'] : null,
        ];
    }

    private function fetchActiveProperty(int $id): ?array
    {
        try {
            $row = $this->db->fetchOne(
                "SELECT * FROM properties WHERE id = ? AND status = 'active' AND deleted_at IS NULL AND tenant_id = ? LIMIT 1",
                [$id, TenantContext::getId()]
            );
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('PropertyController::fetchActiveProperty failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Index method - List all properties
     * @return void
     */
    public function index()
    {
        $properties = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM properties WHERE status = 'active' AND deleted_at IS NULL AND tenant_id = ? ORDER BY featured DESC, id DESC LIMIT 24",
                [TenantContext::getId()]
            ) ?: [];
            $properties = array_map(fn($r) => $this->mapProperty($r), $rows);
        } catch (\Throwable $e) {
            error_log('PropertyController::index failed: ' . $e->getMessage());
        }
        $data = [
            'page_title' => 'Properties - APS Dream Home',
            'page_description' => 'Browse our extensive collection of residential and commercial properties in Gorakhpur, Lucknow, and across Uttar Pradesh.',
            'properties' => $properties,
        ];

        return $this->render('properties/index', $data, 'layouts/base');
    }

    /**
     * Show method - Display single property
     * @param int $id
     * @return void
     */
    public function show($id)
    {
        $row = $this->fetchActiveProperty((int)$id);
        if (!$row) {
            $this->setFlash('error', 'Property not found');
            $this->redirect('/properties-workflow');
            return;
        }
        $related = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM properties WHERE status = 'active' AND deleted_at IS NULL AND tenant_id = ? AND id <> ? ORDER BY featured DESC, id DESC LIMIT 4",
                [TenantContext::getId(), (int)$id]
            ) ?: [];
            $related = array_map(fn($r) => $this->mapProperty($r), $rows);
        } catch (\Throwable $e) {
            error_log('PropertyController::show related failed: ' . $e->getMessage());
        }
        $data = [
            'page_title' => 'Property Details - APS Dream Home',
            'page_description' => 'View detailed information about this property including features, amenities, and contact details.',
            'property' => $this->mapProperty($row),
            'related_properties' => $related,
        ];

        return $this->render('properties/detail', $data);
    }

    public function sell() { return $this->render('pages/list_property', ['mode' => 'sell']); }
    public function buy($id = null) { return $id !== null ? $this->show((int)$id) : $this->render('properties/detail', ['page_title' => 'Buy Property', 'property' => null, 'related_properties' => []]); }
    public function scheduleVisit($id) { $this->setFlash('info', 'Please share your preferred date and time — our team will confirm your visit.'); return $this->redirect('/contact?plot=' . (int)$id . '&subject=' . urlencode('I want to schedule a site visit')); }
}
