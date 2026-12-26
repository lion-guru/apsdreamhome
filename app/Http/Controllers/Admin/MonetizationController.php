<?php

namespace App\Http\Controllers\Admin;

/**
 * MonetizationController - owner-configured monetization policy desk.
 *
 * Shows research-backed SUGGESTION ranges (not applied) and stores
 * owner-confirmed numbers in the global settings table. No number is
 * invented or auto-applied: calculations remain "Not configured" until
 * the owner saves a value.
 */
class MonetizationController extends AdminController
{
    /** @var array<string, array{label:string,type:string,suffix:string,note:string,suggested:string}> */
    private const FIELDS = [
        'rental_commission_percent' => [
            'label' => 'Rental platform commission (%)',
            'type' => 'percent',
            'suffix' => '%',
            'note' => 'Applied only when owner saves it. Rental income register shows commission/owner share from this value.',
            'suggested' => '5% to 10% of collected rent (managed-rental band). One-time onboarding fee model is alternative; choose one model only.',
        ],
        'rental_commission_model' => [
            'label' => 'Rental commission model',
            'type' => 'select',
            'suffix' => '',
            'note' => 'Defines when commission is charged. Keep only one active model.',
            'suggested' => 'percent_of_collected_rent (simplest). Alternatives: one_time_on_booking, first_month_rent.',
        ],
        'ad_revenue_share_percent' => [
            'label' => 'Ad revenue share to property owner/partner (%)',
            'type' => 'percent',
            'suffix' => '%',
            'note' => 'Share of net ad revenue paid to owner/partner. Platform retains the rest after direct costs/taxes.',
            'suggested' => '50% to 70% share to owner/partner; platform keeps 30% to 50% for operations/sales/tech. Confirm with CA.',
        ],
        'min_payout_amount' => [
            'label' => 'Minimum payout amount (INR)',
            'type' => 'money',
            'suffix' => 'INR',
            'note' => 'Payout requests below this amount stay pending until threshold is reached.',
            'suggested' => 'INR 500 to INR 2,000 (start low for trust, raise if ops cost is high).',
        ],
        'payout_cycle' => [
            'label' => 'Payout cycle',
            'type' => 'select',
            'suffix' => '',
            'note' => 'Operational payout schedule. Actual payout still requires admin approval.',
            'suggested' => 'Monthly (T+7 after month close) for low volume; weekly after volume stabilizes.',
        ],
        'gst_percent' => [
            'label' => 'GST on platform fees (%)',
            'type' => 'percent',
            'suffix' => '%',
            'note' => 'Used for invoice/tax display only when owner confirms. GST applicability depends on registration/CA advice.',
            'suggested' => '18% is common for services; confirm GST registration threshold/applicability with CA before enabling.',
        ],
        'ad_cpm_inr' => [
            'label' => 'Ad CPM floor (INR per 1,000 impressions)',
            'type' => 'money',
            'suffix' => 'INR',
            'note' => 'Floor price for impression campaigns. Real price depends on location, audience, season, inventory.',
            'suggested' => 'INR 30 to INR 150 pilot band for local real-estate inventory; validate with 2-4 week pilot.',
        ],
        'ad_cpc_inr' => [
            'label' => 'Ad CPC floor (INR per click)',
            'type' => 'money',
            'suffix' => 'INR',
            'note' => 'Floor price for click campaigns. Use fraud/invalid-click checks before billing.',
            'suggested' => 'INR 5 to INR 30 pilot band; raise for high-intent city/project pages after CTR/conversion data.',
        ],
        'refund_window_days' => [
            'label' => 'Refund request window (days)',
            'type' => 'int',
            'suffix' => 'days',
            'note' => 'Used for policy display/workflow. Legal/refund eligibility still requires owner-approved terms.',
            'suggested' => '7 to 15 days for service-fee disputes before activation; listing/ad fees after delivery usually non-refundable except duplicate/failure.',
        ],
        'refund_policy_mode' => [
            'label' => 'Refund policy mode',
            'type' => 'select',
            'suffix' => '',
            'note' => 'Controls workflow wording. Actual refund decision remains manual admin action.',
            'suggested' => 'manual_review (recommended). Auto-refund only for duplicate payment/system failure.',
        ],
    ];

    private const SELECT_OPTIONS = [
        'rental_commission_model' => [
            '' => 'Not configured',
            'percent_of_collected_rent' => 'Percent of collected rent',
            'one_time_on_booking' => 'One-time on booking',
            'first_month_rent' => 'First month rent equivalent',
        ],
        'payout_cycle' => [
            '' => 'Not configured',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'manual' => 'Manual / on approval',
        ],
        'refund_policy_mode' => [
            '' => 'Not configured',
            'manual_review' => 'Manual review (recommended)',
            'auto_duplicate_only' => 'Auto only for duplicate/system failure',
            'no_refund_after_activation' => 'No refund after activation (manual exceptions)',
        ],
    ];

    public function index()
    {
        $this->requireAdmin();

        $values = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $values[$key] = $this->getSetting($key);
        }

        return $this->render('admin/monetization/index', [
            'page_title' => 'Monetization Policy (Owner-Configured)',
            'fields' => self::FIELDS,
            'select_options' => self::SELECT_OPTIONS,
            'values' => $values,
            'saved' => $_GET['saved'] ?? null,
            'error' => $_GET['error'] ?? null,
        ]);
    }

    public function save()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/monetization');
            return;
        }
        $token = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            $this->redirect(BASE_URL . '/admin/monetization?error=' . urlencode('Invalid CSRF token'));
            return;
        }

        $saved = 0;
        $cleared = 0;
        foreach (self::FIELDS as $key => $meta) {
            $raw = trim((string) ($_POST[$key] ?? ''));
            if ($raw === '') {
                $this->deleteSetting($key);
                $cleared++;
                continue;
            }

            $err = $this->validateField($key, $meta, $raw);
            if ($err !== null) {
                $this->redirect(BASE_URL . '/admin/monetization?error=' . urlencode($err));
                return;
            }

            $normalized = $this->normalizeField($key, $meta, $raw);
            $this->upsertSetting($key, $normalized);
            $saved++;
        }

        $this->redirect(BASE_URL . '/admin/monetization?saved=' . urlencode("Saved {$saved} value(s), cleared {$cleared}."));
    }

    private function validateField(string $key, array $meta, string $raw): ?string
    {
        $type = $meta['type'] ?? 'text';
        if ($type === 'select') {
            $allowed = array_keys(self::SELECT_OPTIONS[$key] ?? []);
            if (!in_array($raw, $allowed, true)) {
                return 'Invalid value for ' . $meta['label'];
            }
            return null;
        }
        if (!is_numeric($raw)) {
            return $meta['label'] . ' must be a number.';
        }
        $n = (float) $raw;
        if ($n < 0) {
            return $meta['label'] . ' cannot be negative.';
        }
        if ($type === 'percent' && $n > 100) {
            return $meta['label'] . ' must be between 0 and 100.';
        }
        if ($type === 'int' && (string) (int) $n !== (string) ((int) $raw) && floor($n) != $n) {
            return $meta['label'] . ' must be a whole number.';
        }
        return null;
    }

    private function normalizeField(string $key, array $meta, string $raw): string
    {
        $type = $meta['type'] ?? 'text';
        if ($type === 'select') {
            return $raw;
        }
        if ($type === 'int') {
            return (string) max(0, (int) round((float) $raw));
        }
        return number_format((float) $raw, 2, '.', '');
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
            error_log('MonetizationController::getSetting ' . $key . ': ' . $e->getMessage());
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
