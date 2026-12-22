<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

class UserPackageController extends BaseController
{
    use TenantAwareTrait;

    /** S779: these two helpers were called but never defined - every boost flow fataled. */
    private function requireCustomerLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
        $role = (string)($_SESSION['role'] ?? '');
        if (!in_array($role, ['', 'customer', 'user'], true)) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    private function getUser(): array
    {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        $id = (int)($_SESSION['user_id'] ?? 0);
        if ($id <= 0) { return []; }
        return $this->db->fetch('SELECT * FROM users WHERE id = ?', [$id]) ?: [];
    }

    public function __construct()
    {
        parent::__construct();
    }

    public function boost($propertyId)
    {
        $this->requireCustomerLogin();
        $user = $this->getUser();
        $userId = (int)$user['id'];

        $prop = $this->db->fetch(
            "SELECT * FROM user_properties WHERE id = ? AND email = ? AND status = 'approved'",
            [$propertyId, $user['email']]
        );
        if (!$prop) {
            $this->setFlash('error', 'Property not found or not eligible for boosting');
            $this->redirect('/user/properties');
            return;
        }

        $packages = $this->db->fetchAll(
            "SELECT * FROM premium_packages WHERE is_active = 1 ORDER BY priority_order ASC, price ASC"
        );

        $activePackage = $this->db->fetch(
            "SELECT up.*, pp.name as package_name, pp.slug as package_slug
             FROM user_packages up
             JOIN premium_packages pp ON up.package_id = pp.id
             WHERE up.property_id = ? AND up.user_id = ? AND up.is_active = 1 AND up.expiry_date > NOW()
             LIMIT 1",
            [$propertyId, $userId]
        );

        $this->layout = 'layouts/customer';
        $this->render('pages/boost_property', [
            'page_title' => 'Boost Your Listing - APS Dream Home',
            'property' => $prop,
            'packages' => $packages,
            'activePackage' => $activePackage,
        ]);
    }

    public function purchase()
    {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }

        // This endpoint performs a COMP grant: it inserts a completed
        // user_packages row and upgrades the listing with no gateway call.
        // It used to be open to any logged-in customer, who could boost
        // their own listing for free. Only admin-panel roles may comp now;
        // a paid path must verify the Razorpay signature (and order amount)
        // before calling grantPackage().
        if (!$this->isAdmin()) {
            $this->setFlash('error', 'This action requires an admin comp or a completed payment.');
            $this->redirect('/user/properties');
            return;
        }

        $this->validateCsrfOrFail();
        $propertyId = (int)($_POST['property_id'] ?? 0);
        $packageId = (int)($_POST['package_id'] ?? 0);

        if (!$propertyId || !$packageId) {
            $this->setFlash('error', 'Invalid request');
            $this->redirect('/user/properties');
            return;
        }

        $prop = $this->db->fetch(
            "SELECT * FROM user_properties WHERE id = ? AND status = 'approved'",
            [$propertyId]
        );
        if (!$prop) {
            $this->setFlash('error', 'Property not found');
            $this->redirect('/user/properties');
            return;
        }

        // Target owner of the comp is the property's owner.
        $userId = (int)($prop['user_id'] ?? 0);
        if ($userId <= 0 && !empty($prop['email'])) {
            $owner = $this->db->fetch("SELECT id FROM users WHERE email = ? LIMIT 1", [$prop['email']]);
            $userId = (int)($owner['id'] ?? 0);
        }
        if ($userId <= 0) {
            $this->setFlash('error', 'Property owner not found');
            $this->redirect('/user/properties');
            return;
        }

        $pkg = $this->db->fetch(
            "SELECT * FROM premium_packages WHERE id = ? AND is_active = 1",
            [$packageId]
        );
        if (!$pkg) {
            $this->setFlash('error', 'Package not found');
            $this->redirect('/user/boost-property/' . $propertyId);
            return;
        }

        $existing = $this->db->fetch(
            "SELECT id FROM user_packages WHERE property_id = ? AND user_id = ? AND is_active = 1 AND expiry_date > NOW()",
            [$propertyId, $userId]
        );
        if ($existing) {
            $this->setFlash('error', 'This property already has an active package');
            $this->redirect('/user/boost-property/' . $propertyId);
            return;
        }

        $this->grantPackage($userId, $propertyId, $pkg);

        $this->setFlash('success', 'Package granted. Listing is now boosted.');
        $this->redirect('/user/properties');
    }

    /**
     * Apply a package to a listing. Call only after authorization: an admin
     * comp, or a verified gateway payment.
     */
    private function grantPackage(int $userId, int $propertyId, array $pkg): void
    {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . (int)$pkg['duration_days'] . ' days'));

        $this->db->execute(
            "INSERT INTO user_packages (user_id, property_id, package_id, amount_paid, payment_status, expiry_date, start_date, created_at) VALUES (?, ?, ?, ?, 'completed', ?, NOW(), NOW())",
            [$userId, $propertyId, $pkg['id'], (float)$pkg['price'], $expiresAt]
        );

        $features = json_decode($pkg['features'] ?? '[]', true);
        $slug = $pkg['slug'] ?? '';
        $updates = [];
        if ($slug === 'featured' || in_array('Featured listing', $features)) {
            $updates[] = "is_featured = 1";
        }
        if ($slug === 'urgent' || in_array('Urgent tag', $features)) {
            $updates[] = "is_urgent = 1";
        }
        if ($slug === 'premium-plus' || $slug === 'premium') {
            $updates[] = "is_premium = 1, is_featured = 1";
        }
        if (!empty($updates)) {
            $this->db->execute(
                "UPDATE user_properties SET " . implode(', ', $updates) . ", expires_at = ? WHERE id = ?",
                [$expiresAt, $propertyId]
            );
        }
    }
}
