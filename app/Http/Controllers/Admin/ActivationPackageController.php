<?php
namespace App\Http\Controllers\Admin;

use App\Traits\TenantAwareTrait;

/**
 * Admin desk for wallet activation packages (paid tiers used for
 * ID / wallet activation). Packages are never deleted because
 * wallet_activation_purchases references them (ON DELETE RESTRICT);
 * only is_active can be toggled.
 *
 * Routes (already registered):
 *   GET  /admin/activation-packages
 *   POST /admin/activation-packages/save
 *   POST /admin/activation-packages/toggle
 */
class ActivationPackageController extends AdminController
{
    use TenantAwareTrait;

    /** price is decimal(12,2); business cap is 1 billion */
    private const MAX_PRICE = 1000000000.0;
    /** longtext column, keep a sane cap */
    private const MAX_FEATURES_LEN = 20000;
    /** text column, keep a sane cap */
    private const MAX_DESCRIPTION_LEN = 2000;

    public function __construct()
    {
        parent::__construct();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $tid = (int)$this->tenantId();
        $tenantWhere = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $stmt = $this->db->prepare(
            "SELECT * FROM wallet_activation_packages WHERE 1 = 1" . $tenantWhere . " ORDER BY sort_order ASC, price ASC"
        );
        $stmt->execute($params);
        $packages = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('admin/activation_packages/index', [
            'page_title' => 'Wallet Activation Packages',
            'packages'   => $packages,
        ]);
    }

    public function save(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin/activation-packages');
            return;
        }
        $this->validateCsrfOrFail();

        $tid = (int)$this->tenantId();
        $tenantWhere = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tenantParams = $tid > 1 ? [$tid] : [];

        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $features = trim((string)($_POST['features'] ?? ''));
        $priceRaw = trim((string)($_POST['price'] ?? ''));
        $l1Raw = trim((string)($_POST['referral_pct_l1'] ?? ''));
        $l2Raw = trim((string)($_POST['referral_pct_l2'] ?? ''));
        $sortRaw = trim((string)($_POST['sort_order'] ?? ''));

        $existing = null;
        if ($id > 0) {
            $stmt = $this->db->prepare(
                "SELECT * FROM wallet_activation_packages WHERE id = ?" . $tenantWhere . " LIMIT 1"
            );
            $stmt->execute(array_merge([$id], $tenantParams));
            $existing = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
            if ($existing === null) {
                $this->setFlash('error', 'Package not found.');
                $this->redirect('/admin/activation-packages');
                return;
            }
        }

        $errors = [];

        if ($name === '') {
            $errors[] = 'Name is required.';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Name must be 100 characters or fewer.';
        }

        if ($description !== '' && mb_strlen($description) > self::MAX_DESCRIPTION_LEN) {
            $errors[] = 'Description must be ' . self::MAX_DESCRIPTION_LEN . ' characters or fewer.';
        }

        if ($features !== '' && mb_strlen($features) > self::MAX_FEATURES_LEN) {
            $errors[] = 'Features must be ' . self::MAX_FEATURES_LEN . ' characters or fewer.';
        } elseif ($features !== '' && json_decode($features, true) === null && json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = 'Features must be valid JSON (or left blank).';
        }

        $price = 0.0;
        if ($priceRaw === '' || !is_numeric($priceRaw)) {
            $errors[] = 'Price must be a number.';
        } else {
            $price = round((float)$priceRaw, 2);
            if ($price < 0 || $price > self::MAX_PRICE) {
                $errors[] = 'Price must be between 0 and ' . number_format(self::MAX_PRICE, 0) . '.';
            }
        }

        $l1 = null;
        if ($l1Raw !== '') {
            if (!is_numeric($l1Raw) || (float)$l1Raw < 0 || (float)$l1Raw > 100) {
                $errors[] = 'Referral L1 % must be a number between 0 and 100.';
            } else {
                $l1 = round((float)$l1Raw, 2);
            }
        }

        $l2 = null;
        if ($l2Raw !== '') {
            if (!is_numeric($l2Raw) || (float)$l2Raw < 0 || (float)$l2Raw > 100) {
                $errors[] = 'Referral L2 % must be a number between 0 and 100.';
            } else {
                $l2 = round((float)$l2Raw, 2);
            }
        }

        $sortOrder = 0;
        if ($sortRaw !== '') {
            if (!preg_match('/^-?\d+$/', $sortRaw)) {
                $errors[] = 'Sort order must be a whole number.';
            } else {
                $sortOrder = (int)$sortRaw;
            }
        }

        if (!empty($errors)) {
            $this->setFlash('error', implode(' ', $errors));
            $this->redirect('/admin/activation-packages');
            return;
        }

        if ($id > 0) {
            // Blank referral / features fields keep the existing values.
            $l1 = $l1 ?? (isset($existing['referral_pct_l1']) ? (float)$existing['referral_pct_l1'] : 20.0);
            $l2 = $l2 ?? (isset($existing['referral_pct_l2']) ? (float)$existing['referral_pct_l2'] : 5.0);
            if ($features === '') {
                $features = (string)($existing['features'] ?? '{}');
            }

            $stmt = $this->db->prepare(
                "UPDATE wallet_activation_packages
                    SET name = ?, description = ?, price = ?, referral_pct_l1 = ?, referral_pct_l2 = ?,
                        features = ?, sort_order = ?, updated_at = NOW()
                  WHERE id = ?" . $tenantWhere
            );
            $stmt->execute([
                $name,
                $description !== '' ? $description : null,
                $price,
                $l1,
                $l2,
                $features,
                $sortOrder,
                $id,
                ...$tenantParams,
            ]);

            $this->setFlash('success', 'Package updated.');
        } else {
            $l1 = $l1 ?? 20.0;
            $l2 = $l2 ?? 5.0;
            if ($features === '') {
                $features = '{}';
            }

            $slug = $this->uniqueSlug($name);

            $stmt = $this->db->prepare(
                "INSERT INTO wallet_activation_packages
                    (name, slug, description, price, referral_pct_l1, referral_pct_l2, features, is_active, sort_order, tenant_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)"
            );
            $stmt->execute([
                $name,
                $slug,
                $description !== '' ? $description : null,
                $price,
                $l1,
                $l2,
                $features,
                $sortOrder,
                $tid,
            ]);

            $this->setFlash('success', 'Package created.');
        }

        $this->redirect('/admin/activation-packages');
    }

    public function toggle(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin/activation-packages');
            return;
        }
        $this->validateCsrfOrFail();

        $tid = (int)$this->tenantId();
        $tenantWhere = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tenantParams = $tid > 1 ? [$tid] : [];

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->setFlash('error', 'Invalid package.');
            $this->redirect('/admin/activation-packages');
            return;
        }

        $stmt = $this->db->prepare(
            "SELECT id, is_active FROM wallet_activation_packages WHERE id = ?" . $tenantWhere . " LIMIT 1"
        );
        $stmt->execute(array_merge([$id], $tenantParams));
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            $this->setFlash('error', 'Package not found.');
            $this->redirect('/admin/activation-packages');
            return;
        }

        $newState = ((int)$row['is_active'] === 1) ? 0 : 1;
        $stmt = $this->db->prepare(
            "UPDATE wallet_activation_packages SET is_active = ?, updated_at = NOW() WHERE id = ?" . $tenantWhere
        );
        $stmt->execute(array_merge([$newState, $id], $tenantParams));

        $this->setFlash('success', $newState === 1 ? 'Package activated.' : 'Package deactivated.');
        $this->redirect('/admin/activation-packages');
    }

    /**
     * Build a unique slug from the package name.
     * The slug column has a GLOBAL unique index, so uniqueness is checked
     * across all tenants (not tenant-scoped). Existing packages are never
     * renamed: slug is assigned once, at creation.
     */
    private function uniqueSlug(string $name): string
    {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'package';
        }
        $slug = substr($slug, 0, 90);

        $base = $slug;
        $suffix = 2;
        $stmt = $this->db->prepare("SELECT id FROM wallet_activation_packages WHERE slug = ? LIMIT 1");
        while (true) {
            $stmt->execute([$slug]);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
    }
}
