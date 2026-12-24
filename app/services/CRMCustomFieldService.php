<?php
/**
 * CRMCustomFieldService — Admin-configurable custom fields for leads
 */
namespace App\Services;

use App\Core\Database;
use \App\Traits\ServiceTenantTrait;

class CRMCustomFieldService
{
    use \App\Traits\ServiceTenantTrait;

    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAllFields() {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM crm_custom_fields WHERE 1=1" . $this->tenantWhere() . " ORDER BY section ASC, order_index ASC",
                $this->tenantParams()
            ) ?: [];
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return []; }
    }

    public function getActiveFields() {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM crm_custom_fields WHERE is_active = 1" . $this->tenantWhere() . " ORDER BY section ASC, order_index ASC",
                $this->tenantParams()
            ) ?: [];
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return []; }
    }

    public function getFieldById($id) {
        try {
            return $this->db->fetch(
                "SELECT * FROM crm_custom_fields WHERE id = ?" . $this->tenantWhere(),
                $this->tenantParams([$id])
            );
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return null; }
    }

    public function createField($data) {
        try {
            $tenantId = $this->tenantId();
            $cols = "field_name, field_label, field_type, options_json, is_required, is_searchable, section, order_index, is_active";
            $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?";
            $params = [
                $data['field_name'], $data['field_label'], $data['field_type'] ?? 'text',
                !empty($data['options']) ? json_encode($data['options']) : null,
                $data['is_required'] ?? 0, $data['is_searchable'] ?? 1,
                $data['section'] ?? 'general', $data['order_index'] ?? 0, $data['is_active'] ?? 1
            ];
            if ($tenantId > 1) {
                $cols .= ", tenant_id";
                $vals .= ", ?";
                $params[] = $tenantId;
            }
            $this->db->query(
                "INSERT INTO crm_custom_fields ({$cols}) VALUES ({$vals})",
                $params
            );
            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function updateField($id, $data) {
        try {
            $fields = []; $params = [];
            foreach (['field_name','field_label','field_type','is_required','is_searchable','section','order_index','is_active'] as $f) {
                if (array_key_exists($f, $data)) { $fields[] = "$f = ?"; $params[] = $data[$f]; }
            }
            if (isset($data['options'])) { $fields[] = "options_json = ?"; $params[] = json_encode($data['options']); }
            if (empty($fields)) return ['success' => false, 'error' => 'No fields'];
            $params[] = $id;
            $sql = "UPDATE crm_custom_fields SET " . implode(', ', $fields) . " WHERE id = ?" . $this->tenantWhere();
            $this->db->query($sql, $this->tenantParams($params));
            return ['success' => true];
        } catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function deleteField($id) {
        try {
            $this->db->query(
                "DELETE FROM crm_lead_custom_values WHERE custom_field_id = ?" . $this->tenantWhere(),
                $this->tenantParams([$id])
            );
            $this->db->query(
                "DELETE FROM crm_custom_fields WHERE id = ?" . $this->tenantWhere(),
                $this->tenantParams([$id])
            );
            return ['success' => true];
        } catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function getLeadCustomValues($leadId) {
        try {
            $rows = $this->db->fetchAll(
                "SELECT cv.*, cf.field_name, cf.field_label, cf.field_type, cf.options_json
                 FROM crm_lead_custom_values cv
                 JOIN crm_custom_fields cf ON cf.id = cv.custom_field_id
                 WHERE cv.lead_id = ?" . $this->tenantWhereForAlias('cv') . $this->tenantWhereForAlias('cf') . "
                 ORDER BY cf.section ASC, cf.order_index ASC",
                $this->tenantId() > 1
                    ? [$leadId, $this->tenantId(), $this->tenantId()]
                    : [$leadId]
            ) ?: [];
            $result = [];
            foreach ($rows as $r) { $result[$r['field_name']] = $r; }
            return $result;
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return []; }
    }

    public function saveLeadCustomValues($leadId, $data) {
        try {
            $fields = $this->getActiveFields();
            $tenantId = $this->tenantId();
            foreach ($fields as $field) {
                $val = $data['cf_' . $field['field_name']] ?? null;
                if ($field['is_required'] && empty($val)) continue;
                $existing = $this->db->fetch(
                    "SELECT id FROM crm_lead_custom_values WHERE lead_id = ? AND custom_field_id = ?" . $this->tenantWhere(),
                    $this->tenantParams([$leadId, $field['id']])
                );
                if ($existing) {
                    $this->db->query(
                        "UPDATE crm_lead_custom_values SET field_value = ? WHERE id = ?" . $this->tenantWhere(),
                        $this->tenantParams([$val, $existing['id']])
                    );
                } else {
                    $cols = "lead_id, custom_field_id, field_value";
                    $vals = "?, ?, ?";
                    $params = [$leadId, $field['id'], $val];
                    if ($tenantId > 1) {
                        $cols .= ", tenant_id";
                        $vals .= ", ?";
                        $params[] = $tenantId;
                    }
                    $this->db->query(
                        "INSERT INTO crm_lead_custom_values ({$cols}) VALUES ({$vals})",
                        $params
                    );
                }
            }
            return ['success' => true];
        } catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    }

    public function getFieldsBySection($section = 'general') {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM crm_custom_fields WHERE is_active = 1 AND section = ?" . $this->tenantWhere() . " ORDER BY order_index ASC",
                $this->tenantParams([$section])
            ) ?: [];
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return []; }
    }
}
