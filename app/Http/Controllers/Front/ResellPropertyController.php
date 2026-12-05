<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * Public owner-listing pages (/resell, /resell-properties).
 *
 * MERGED 2026-12-05: "user property" and "resell property" were the same
 * thing built twice — user_properties (posting form + admin/employee
 * verification desk) and resell_properties (0 rows, its own service/desk).
 * user_properties is now the single canonical table: every public resale
 * page reads verified/approved rows from it, and submit/show redirect to
 * the one posting form (/list-property) and the one detail page (/listing/{id}).
 */
class ResellPropertyController extends BaseController
{
    use TenantAwareTrait;
    public function __construct() { parent::__construct(); }

    public function index()
    {
        $tid = (int)$this->tenantId();
        $q = trim((string)($_GET['q'] ?? ''));
        $type = strtolower(trim((string)($_GET['type'] ?? '')));
        $listingType = strtolower(trim((string)($_GET['listing_type'] ?? '')));
        $sort = (string)($_GET['sort'] ?? 'newest');

        $where = "WHERE up.tenant_id = ? AND up.status IN ('verified','approved')";
        $params = [$tid > 0 ? $tid : 1];

        if ($q !== '') {
            $where .= " AND (up.name LIKE ? OR up.address LIKE ? OR up.location LIKE ? OR up.city_name LIKE ?)";
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (in_array($type, ['plot','house','flat','shop','farmhouse','land','apartment','villa'], true)) {
            $where .= " AND up.property_type = ?";
            $params[] = $type;
        }
        if (in_array($listingType, ['sell','rent','lease'], true)) {
            $where .= " AND up.listing_type = ?";
            $params[] = $listingType;
        }
        $order = match ($sort) {
            'price_low' => 'up.price ASC',
            'price_high' => 'up.price DESC',
            default => 'up.created_at DESC',
        };

        $properties = $this->db->fetchAll(
            "SELECT up.*, d.name AS district_name, s.name AS state_name
             FROM user_properties up
             LEFT JOIN districts d ON d.id = up.district_id
             LEFT JOIN states s ON s.id = up.state_id
             $where
             ORDER BY $order
             LIMIT 60",
            $params
        ) ?: [];

        $this->data = array_merge($this->data, [
            'page_title' => 'Verified Resale Properties - APS Dream Home',
            'page_heading' => 'Verified Resale Properties',
            'properties' => $properties,
            'filters' => ['q' => $q, 'type' => $type, 'listing_type' => $listingType, 'sort' => $sort],
        ]);
        return $this->render('pages/user_property_listing', $this->data);
    }

    public function show($id)
    {
        header('Location: ' . BASE_URL . '/listing/' . (int)$id, true, 302);
        exit;
    }

    public function submit()
    {
        header('Location: ' . BASE_URL . '/list-property', true, 302);
        exit;
    }
}
