<?php
namespace App\Services;

use PDO;
use App\Traits\ServiceTenantTrait;

/**
 * Owner-listing service (customer / associate / agent posted properties).
 *
 * MERGED 2026-12-05: canonical table is user_properties (status lifecycle
 * pending → verified/approved → rejected/sold, verified_by/verified_at,
 * posted_by_type). The legacy resell_properties table (0 rows) and its
 * separate desk/service paths are retired; this service now reads/writes
 * user_properties and normalizes rows to the old resell field names
 * (title / asking_price / owner_*) so existing API consumers keep working.
 */
class ResellPropertyService
{
    use ServiceTenantTrait;

    private $db;
    private $pdo;
    public function __construct($db) { $this->db = $db; if (is_object($db) && method_exists($db, "getPdo")) { $this->pdo = $db->getPdo(); } elseif ($db instanceof PDO) { $this->pdo = $db; } else { $this->pdo = $db; } }

    /** Normalize a user_properties row to the legacy resell output shape. */
    private function normalizeRow(array $r): array
    {
        $r['title'] = $r['name'] ?? '';
        $r['asking_price'] = $r['price'] ?? 0;
        $r['original_price'] = $r['price'] ?? 0;
        if (empty($r['owner_name'])) $r['owner_name'] = $r['name'] ?? '';
        if (empty($r['owner_phone'])) $r['owner_phone'] = $r['phone'] ?? '';
        if (empty($r['owner_email'])) $r['owner_email'] = $r['email'] ?? '';
        $meta = json_decode((string)($r['metadata'] ?? ''), true);
        $r['subtype'] = is_array($meta) ? ($meta['subtype'] ?? '') : '';
        $r['type_label'] = $r['subtype'] === 'agricultural_land'
            ? 'Agricultural Land'
            : ucfirst((string)($r['property_type'] ?? 'Property'));
        return $r;
    }

    public function listProperties(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $tid = $this->tenantId();
        $sql = "SELECT up.*, COALESCE(u.name, up.name) AS owner_name, COALESCE(u.phone, up.phone) AS owner_phone,
                       COALESCE(u.email, up.email) AS owner_email,
                       d.name AS district_name, s.name AS state_name
                FROM user_properties up
                LEFT JOIN users u ON u.id = up.user_id
                LEFT JOIN districts d ON d.id = up.district_id
                LEFT JOIN states s ON s.id = up.state_id
                WHERE up.status IN ('verified','approved') AND up.tenant_id = :tid";
        $params = [':tid' => $tid > 0 ? $tid : 1];
        if (!empty($filters['property_type'])) { $sql .= " AND up.property_type = :pt"; $params[':pt'] = $filters['property_type']; }
        if (!empty($filters['min_price'])) { $sql .= " AND up.price >= :mp"; $params[':mp'] = $filters['min_price']; }
        if (!empty($filters['max_price'])) { $sql .= " AND up.price <= :xp"; $params[':xp'] = $filters['max_price']; }
        if (!empty($filters['district_id'])) { $sql .= " AND up.district_id = :d"; $params[':d'] = $filters['district_id']; }
        if (!empty($filters['bedrooms'])) { $sql .= " AND up.bedrooms = :br"; $params[':br'] = (int)$filters['bedrooms']; }
        if (!empty($filters['city'])) { $sql .= " AND (up.city_name LIKE :ci OR up.location LIKE :ci)"; $params[':ci'] = '%' . $filters['city'] . '%'; }
        if (!empty($filters['listing_type']) && in_array($filters['listing_type'], ['sell','rent','lease'], true)) { $sql .= " AND up.listing_type = :lt"; $params[':lt'] = $filters['listing_type']; }
        $order = match ((string)($filters['sort'] ?? '')) {
            'price_low', 'price_asc' => 'up.price ASC',
            'price_high', 'price_desc' => 'up.price DESC',
            'oldest' => 'up.created_at ASC',
            default => 'up.created_at DESC',
        };
        $sql .= " ORDER BY $order LIMIT :lim OFFSET :off";
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map(fn($r) => $this->normalizeRow($r), $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function createProperty(array $data): array
    {
        $tid = $this->tenantId();
        $title = trim((string)($data['title'] ?? $data['name'] ?? ''));
        $asking = (float)($data['asking_price'] ?? $data['price'] ?? 0);
        $area = (int)($data['area_sqft'] ?? 0);
        $type = strtolower(trim((string)($data['property_type'] ?? '')));
        if (empty($data['user_id'])) return ['error' => 'Missing field: user_id'];
        if ($title === '') return ['error' => 'Missing field: title'];
        if ($asking <= 0) return ['error' => 'Missing field: asking_price'];
        if ($area <= 0) return ['error' => 'Missing field: area_sqft'];

        $subtype = '';
        if ($type === 'agriculture') { $type = 'land'; $subtype = 'agricultural_land'; }
        if (!in_array($type, ['plot','house','flat','shop','farmhouse','land','apartment','villa'], true)) {
            return ['error' => 'Invalid property_type'];
        }
        $listingType = strtolower(trim((string)($data['listing_type'] ?? 'sell')));
        if (!in_array($listingType, ['sell','rent','lease'], true)) $listingType = 'sell';

        $uSt = $this->pdo->prepare("SELECT id, name, phone, email, role FROM users WHERE id = ? LIMIT 1");
        $uSt->execute([(int)$data['user_id']]);
        $user = $uSt->fetch(PDO::FETCH_ASSOC);
        if (!$user) return ['error' => 'User not found'];
        $phone = preg_replace('/\D/', '', (string)($user['phone'] ?? ''));
        if (strlen($phone) < 10) return ['error' => 'User phone number is required to list a property'];
        $ownerRole = in_array((string)($user['role'] ?? ''), ['associate','agent'], true) ? (string)$user['role'] : 'customer';

        $latitude = null; $longitude = null;
        if (isset($data['latitude']) && $data['latitude'] !== '' && isset($data['longitude']) && $data['longitude'] !== '') {
            if (!is_numeric($data['latitude']) || !is_numeric($data['longitude'])) return ['error' => 'Invalid latitude/longitude'];
            $latitude = (float)$data['latitude']; $longitude = (float)$data['longitude'];
            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) return ['error' => 'Invalid latitude/longitude'];
        }

        $age = (int)($data['age_years'] ?? 0);
        $yearBuilt = (int)($data['year_built'] ?? 0);
        if (!$yearBuilt && $age > 0) $yearBuilt = (int)date('Y') - $age;

        $st = $this->pdo->prepare("INSERT INTO user_properties
            (tenant_id, user_id, posted_by, posted_by_type, name, phone, email, property_type, listing_type,
             address, location, city_name, state_id, district_id, pincode, latitude, longitude, area_sqft, bedrooms, bathrooms,
             year_built, price, price_type, description, image, metadata, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())");
        $st->execute([
            $tid > 0 ? $tid : 1,
            (int)$data['user_id'],
            (int)$data['user_id'],
            $ownerRole,
            $title,
            $phone,
            !empty($data['email']) ? $data['email'] : ($user['email'] ?? null),
            $type,
            $listingType,
            (string)($data['address'] ?? $data['location'] ?? ''),
            (string)($data['location'] ?? $data['city'] ?? ''),
            (string)($data['city'] ?? $data['location'] ?? ''),
            !empty($data['state_id']) ? (int)$data['state_id'] : null,
            !empty($data['district_id']) ? (int)$data['district_id'] : null,
            (string)($data['pincode'] ?? ''),
            $latitude,
            $longitude,
            $area,
            (int)($data['bedrooms'] ?? 0),
            (int)($data['bathrooms'] ?? 0),
            $yearBuilt > 0 ? $yearBuilt : null,
            $asking,
            (string)($data['price_type'] ?? ($listingType === 'rent' ? 'per_month' : 'INR')),
            (string)($data['description'] ?? ''),
            (string)($data['image'] ?? ''),
            json_encode([
                'subtype' => $subtype,
                'source' => 'api_v2_resell_create',
                'property_title' => $title,
                'owner_name' => $user['name'] ?? '',
                'amenities' => $data['amenities'] ?? null,
                'original_price' => $data['original_price'] ?? null,
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $id = (int)$this->pdo->lastInsertId();
        return ['ok' => true, 'id' => $id, 'status' => 'pending'];
    }

    public function getProperty(int $id): ?array
    {
        $tid = $this->tenantId();
        $st = $this->pdo->prepare("SELECT up.*, COALESCE(u.name, up.name) AS owner_name, COALESCE(u.phone, up.phone) AS owner_phone,
                       COALESCE(u.email, up.email) AS owner_email,
                       d.name AS district_name, s.name AS state_name
                FROM user_properties up
                LEFT JOIN users u ON u.id = up.user_id
                LEFT JOIN districts d ON d.id = up.district_id
                LEFT JOIN states s ON s.id = up.state_id
                WHERE up.id = :id AND up.tenant_id = :tid AND up.status IN ('verified','approved') LIMIT 1");
        $st->execute([':id' => $id, ':tid' => $tid > 0 ? $tid : 1]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) return null;
        $r = $this->normalizeRow($r);

        try {
            $st2 = $this->pdo->prepare("SELECT * FROM property_images WHERE property_id = :id AND tenant_id = :tid ORDER BY sort_order");
            $st2->execute([':id' => $id, ':tid' => $tid > 0 ? $tid : 1]);
            $r['images'] = $st2->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { $r['images'] = []; }
        if (!empty($r['image'])) {
            $paths = array_column($r['images'], 'image_path');
            if (!in_array($r['image'], $paths, true)) {
                array_unshift($r['images'], ['image_path' => $r['image'], 'is_primary' => 1]);
            }
        }

        try {
            $st3 = $this->pdo->prepare("SELECT * FROM property_ai_tags WHERE property_id = :id AND tenant_id = :tid");
            $st3->execute([':id' => $id, ':tid' => $tid > 0 ? $tid : 1]);
            $r['ai_tags'] = $st3->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { $r['ai_tags'] = []; }

        return $r;
    }

    public function addImage(int $propertyId, string $imageUrl, int $sortOrder = 0): array
    {
        $tid = $this->tenantId();
        $st = $this->pdo->prepare("INSERT INTO property_images (tenant_id, property_id, image_path, image_type, is_primary, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, 'gallery', ?, ?, 1, NOW(), NOW())");
        $st->execute([$tid > 0 ? $tid : 1, $propertyId, $imageUrl, $sortOrder === 0 ? 1 : 0, $sortOrder]);
        return ['ok' => true, 'id' => (int)$this->pdo->lastInsertId()];
    }

    public function recordValuation(int $propertyId, float $estimatedValue, string $source = 'manual', array $details = []): array
    {
        $tid = $this->tenantId();
        $chk = $this->pdo->prepare("SELECT id FROM user_properties WHERE id = ? AND tenant_id = ? LIMIT 1");
        $chk->execute([$propertyId, $tid > 0 ? $tid : 1]);
        if (!$chk->fetch()) return ['error' => 'Property not found'];
        try {
            // Live columns: property_id, estimated_value, method, valuation_data
            // (the previous valuation_source/valuation_details/valid_until
            // columns do not exist — every insert silently failed before).
            $details['source_table'] = 'user_properties';
            $st = $this->pdo->prepare("INSERT INTO property_valuations (property_id, estimated_value, method, valuation_data, tenant_id, created_at)
                                      VALUES (?, ?, ?, ?, ?, NOW())");
            $st->execute([$propertyId, $estimatedValue, $source, json_encode($details, JSON_UNESCAPED_UNICODE), $tid > 0 ? $tid : 1]);
            return ['ok' => true, 'id' => (int)$this->pdo->lastInsertId()];
        } catch (\Throwable $e) {
            error_log('ResellPropertyService::recordValuation failed: ' . $e->getMessage());
            return ['error' => 'Could not record valuation'];
        }
    }

    public function getLatestValuation(int $propertyId): ?array
    {
        $tid = $this->tenantId();
        $sql = "SELECT * FROM property_valuations WHERE property_id = :p" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY created_at DESC LIMIT 1";
        $params = [':p' => $propertyId];
        if ($tid > 1) $params[] = $tid;
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) { if (is_int($k)) { $st->execute(array_values($params)); break; } else $st->bindValue($k, $v); }
        if ($tid > 1) $st->execute(array_values($params));
        else $st->execute([$propertyId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function tagProperty(int $propertyId, string $tag, float $confidence = 1.0, string $source = 'ai'): array
    {
        $tid = $this->tenantId();
        $extraCol = $tid > 1 ? ', tenant_id' : '';
        $extraVal = $tid > 1 ? ', ?' : '';
        $st = $this->pdo->prepare("INSERT INTO property_ai_tags (property_id, tag, confidence, source, created_at{$extraCol}) VALUES (:p, :t, :c, :s, NOW(){$extraVal})
                                  ON DUPLICATE KEY UPDATE confidence = VALUES(confidence), source = VALUES(source)");
        $params = [':p' => $propertyId, ':t' => $tag, ':c' => $confidence, ':s' => $source];
        if ($tid > 1) $params[':tid'] = $tid;
        $st->execute($params);
        return ['ok' => true];
    }

    public function recordAnalytics(int $propertyId, string $event, array $data = []): array
    {
        $tid = $this->tenantId();
        // Live property_analytics is a metric time-series (metric_type / metric_value);
        // event names become metric_type, each call counts one hit.
        $stmt = $this->pdo->prepare("INSERT INTO property_analytics (property_id, metric_type, metric_value, tenant_id, created_at) VALUES (?, ?, 1, ?, NOW())");
        $stmt->execute([$propertyId, substr($event, 0, 50), $tid]);
        return ['ok' => true];
    }

    public function getAnalytics(int $propertyId, int $days = 30): array
    {
        $tid = $this->tenantId();
        $sql = "SELECT metric_type AS event_type, COUNT(*) as count, DATE(created_at) as day
                FROM property_analytics
                WHERE property_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? DAY)" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
                GROUP BY metric_type, day ORDER BY day DESC";
        $params = [$propertyId, (int)$days];
        if ($tid > 1) $params[] = $tid;
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMarketData(int $districtId = 0, int $propertyType = 0, int $days = 90): array
    {
        $tid = $this->tenantId();
        $sql = "SELECT * FROM property_market_data WHERE 1=1";
        $params = [];
        if ($districtId) { $sql .= " AND district_id = :d"; $params[':d'] = $districtId; }
        if ($propertyType) { $sql .= " AND property_type = :pt"; $params[':pt'] = $propertyType; }
        $sql .= " AND created_at > DATE_SUB(NOW(), INTERVAL :days DAY) ORDER BY created_at DESC LIMIT 50";
        $params[':days'] = $days;
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $st->bindValue($k, $v);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addMarketData(int $districtId, int $propertyType, float $avgPrice, int $totalListings, int $totalSold, float $priceChangePct = 0): array
    {
        $tid = $this->tenantId();
        $extraCol = $tid > 1 ? ', tenant_id' : '';
        $extraVal = $tid > 1 ? ', ?' : '';
        $st = $this->pdo->prepare("INSERT INTO property_market_data (district_id, property_type, avg_price, total_listings, total_sold, price_change_pct, created_at{$extraCol}) VALUES (:d, :pt, :ap, :tl, :ts, :pc, NOW(){$extraVal})");
        $params = [':d' => $districtId, ':pt' => $propertyType, ':ap' => $avgPrice, ':tl' => $totalListings, ':ts' => $totalSold, ':pc' => $priceChangePct];
        if ($tid > 1) $params[':tid'] = $tid;
        $st->execute($params);
        return ['ok' => true, 'id' => (int)$this->pdo->lastInsertId()];
    }

    public function getCommissionStructure(): array
    {
        try {
            $st = $this->pdo->query("SELECT * FROM resell_commission_structure WHERE is_active = 1 ORDER BY min_price ASC");
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) { error_log('Silent catch: ' . $e->getMessage()); return []; }
    }
}
