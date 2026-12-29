<?php

namespace App\Http\Controllers\Admin;

/**
 * GstChargeHeadController - charge-head wise GST configuration (advisory).
 *
 * Allows owner/CA to configure GST treatment per charge head instead of one
 * global rate. Safe default: every head is "Not configured" until owner/CA
 * saves it. No tax rate is invented. Nothing moves money.
 *
 * Stored keys: gst_head_<slug>_status  (not_configured | non_taxable | exempt | taxable)
 *              gst_head_<slug>_rate    (percent string, only when status = taxable)
 */
class GstChargeHeadController extends AdminController
{
    /** @var array<string, array{label:string,default:string,note:string}> */
    private const HEADS = [
        'land_plot_sale' => [
            'label' => 'Land / Plot sale',
            'default' => 'non_taxable',
            'note' => 'Immovable property transfer; GST not applicable unless bundled with service/development. CA confirm.',
        ],
        'development_infrastructure' => [
            'label' => 'Development / Infrastructure charge',
            'default' => 'taxable',
            'note' => 'Road, sewer, park, electrification, boundary etc. Taxable candidate - CA confirm rate.',
        ],
        'plc_amenities' => [
            'label' => 'PLC / Amenities charge',
            'default' => 'taxable',
            'note' => 'Preferential location / amenity charges. Taxable candidate - CA confirm rate.',
        ],
        'construction_service' => [
            'label' => 'Construction service',
            'default' => 'taxable',
            'note' => 'If construction service is bundled. Taxable candidate - CA confirm rate/conditions.',
        ],
        'maintenance_service' => [
            'label' => 'Maintenance / service fee',
            'default' => 'taxable',
            'note' => 'Monthly maintenance or service charges. Taxable candidate - CA confirm rate.',
        ],
        'processing_convenience' => [
            'label' => 'Processing / convenience fee',
            'default' => 'taxable',
            'note' => 'Booking processing or convenience fees. Taxable candidate - CA confirm rate.',
        ],
        'late_penalty' => [
            'label' => 'Late fee / penalty',
            'default' => 'taxable',
            'note' => 'EMI/booking late fee or penalty. Taxable candidate - CA confirm rate.',
        ],
        'emi_interest' => [
            'label' => 'EMI interest',
            'default' => 'exempt',
            'note' => 'Pure interest on finance/credit; exempt candidate - CA confirm nature.',
        ],
        'govt_charges' => [
            'label' => 'Govt stamp / registration fee',
            'default' => 'non_taxable',
            'note' => 'Pass-through government charges; not collected as GST by us.',
        ],
    ];

    /** @var array<string,string> */
    private const STATUSES = [
        '' => 'Not configured',
        'non_taxable' => 'Non-taxable',
        'exempt' => 'Exempt',
        'taxable' => 'Taxable',
    ];

    public function index()
    {
        $this->requireAdmin();

        $heads = [];
        foreach (self::HEADS as $slug => $meta) {
            $heads[$slug] = array_merge($meta, [
                'slug' => $slug,
                'status' => $this->getSetting('gst_head_' . $slug . '_status'),
                'rate' => $this->getSetting('gst_head_' . $slug . '_rate'),
            ]);
        }

        $configuredCount = 0;
        foreach ($heads as $h) {
            if ($h['status'] !== null && $h['status'] !== '') {
                $configuredCount++;
            }
        }

        return $this->render('admin/gst_charge_heads/index', [
            'page_title' => 'GST Charge-Head Configuration',
            'heads' => $heads,
            'statuses' => self::STATUSES,
            'configured_count' => $configuredCount,
            'total_count' => count($heads),
            'saved' => $_GET['saved'] ?? null,
            'error' => $_GET['error'] ?? null,
        ]);
    }

    public function save()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/gst/charge-heads');
            return;
        }
        $token = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            $this->redirect(BASE_URL . '/admin/gst/charge-heads?error=' . urlencode('Invalid CSRF token'));
            return;
        }

        $saved = 0;
        $cleared = 0;
        foreach (self::HEADS as $slug => $meta) {
            $status = trim((string) ($_POST['status_' . $slug] ?? ''));
            $rate = trim((string) ($_POST['rate_' . $slug] ?? ''));

            if ($status === '' && $rate === '') {
                $this->deleteSetting('gst_head_' . $slug . '_status');
                $this->deleteSetting('gst_head_' . $slug . '_rate');
                $cleared++;
                continue;
            }

            if (!array_key_exists($status, self::STATUSES)) {
                $this->redirect(BASE_URL . '/admin/gst/charge-heads?error=' . urlencode('Invalid status for ' . $meta['label']));
                return;
            }

            $err = $this->validateRate($status, $rate);
            if ($err !== null) {
                $this->redirect(BASE_URL . '/admin/gst/charge-heads?error=' . urlencode($err));
                return;
            }

            $this->upsertSetting('gst_head_' . $slug . '_status', $status);
            if ($status === 'taxable' && $rate !== '') {
                $this->upsertSetting('gst_head_' . $slug . '_rate', $this->normalizeRate($rate));
            } else {
                $this->deleteSetting('gst_head_' . $slug . '_rate');
            }
            $saved++;
        }

        $this->redirect(BASE_URL . '/admin/gst/charge-heads?saved=' . urlencode("Saved {$saved} head(s), cleared {$cleared}."));
    }

    private function validateRate(string $status, string $rate): ?string
    {
        if ($rate === '') {
            if ($status === 'taxable') {
                return 'Rate is required when status is Taxable.';
            }
            return null;
        }
        if (!is_numeric($rate)) {
            return 'Rate must be a number.';
        }
        $n = (float) $rate;
        if ($n < 0 || $n > 100) {
            return 'Rate must be between 0 and 100.';
        }
        if ($status === 'non_taxable' || $status === 'exempt') {
            return 'Rate should be blank for Non-taxable / Exempt.';
        }
        return null;
    }

    private function normalizeRate(string $rate): string
    {
        return number_format((float) $rate, 2, '.', '');
    }

    private function getSetting(string $key): ?string
    {
        try {
            $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", [$key]);
            if (!$row) {
                return null;
            }
            $v = trim((string) ($row['value'] ?? ''));
            return $v === '' ? null : $v;
        } catch (\Throwable $e) {
            error_log('GstChargeHeadController::getSetting ' . $key . ': ' . $e->getMessage());
            return null;
        }
    }

    private function upsertSetting(string $key, string $value): void
    {
        $existing = $this->db->fetchOne("SELECT id FROM settings WHERE `key` = ? ORDER BY id LIMIT 1", [$key]);
        if ($existing) {
            $this->db->execute("UPDATE settings SET value = ? WHERE id = ?", [$value, (int) $existing['id']]);
        } else {
            $this->db->execute("INSERT INTO settings (`key`, `value`) VALUES (?, ?)", [$key, $value]);
        }
    }

    private function deleteSetting(string $key): void
    {
        $this->db->execute("DELETE FROM settings WHERE `key` = ?", [$key]);
    }
}
