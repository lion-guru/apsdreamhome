<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * BuilderApplyController — public builder onboarding application
 * (Round-3 #2 v1).
 *
 * External builders submit firm/contact/KYC-number references; the admin
 * desk reviews at /admin/builder-onboarding. Approval creates a row in
 * the existing developers register (kyc_status pending). No builder
 * account or project self-listing in v1.
 */
class BuilderApplyController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    public function apply()
    {
        @session_start();
        return $this->render('builder_apply', [
            'page_title' => 'Builder Onboarding — APS Dream Home',
        ], 'layouts/partner');
    }

    public function submit()
    {
        @session_start();
        $this->validateCsrfOrFail();

        $firmName = mb_substr(trim((string) ($_POST['firm_name'] ?? '')), 0, 150);
        $contactPerson = mb_substr(trim((string) ($_POST['contact_person'] ?? '')), 0, 120);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 190);
        $phoneRaw = trim((string) ($_POST['phone'] ?? ''));
        $phoneDigits = preg_replace('/\D+/', '', $phoneRaw) ?? '';
        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $pan = mb_substr(strtoupper(trim((string) ($_POST['pan_number'] ?? ''))), 0, 20);
        $gst = mb_substr(strtoupper(trim((string) ($_POST['gst_number'] ?? ''))), 0, 20);
        $rera = mb_substr(trim((string) ($_POST['rera_number'] ?? '')), 0, 50);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if ($firmName === '') {
            $this->setFlash('error', 'Firm / company name is required.');
            $this->redirect('/builder-apply');
            return;
        }
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
            $this->setFlash('error', 'Please enter a valid phone number (10–15 digits).');
            $this->redirect('/builder-apply');
            return;
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->setFlash('error', 'Please enter a valid email address (or leave it blank).');
            $this->redirect('/builder-apply');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $dupParams = [$phoneDigits, $firmName];
        if ($tid > 1) {
            $dupParams[] = $tid;
        }
        $duplicate = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT id, status FROM builder_applications WHERE phone = ? AND LOWER(firm_name) = LOWER(?) AND status IN ('pending','approved'){$tidSql} LIMIT 1",
            $dupParams
        );
        if ($duplicate) {
            $this->setFlash('error', 'An application with this phone and firm name is already ' . $duplicate['status'] . '. Our desk will contact you.');
            $this->redirect('/builder-apply');
            return;
        }

        try {
            \App\Core\Database\Database::getInstance()->insert('builder_applications', [
                'tenant_id' => $tid,
                'firm_name' => $firmName,
                'contact_person' => $contactPerson !== '' ? $contactPerson : null,
                'email' => $email !== '' ? $email : null,
                'phone' => $phoneDigits,
                'city' => $city !== '' ? $city : null,
                'pan_number' => $pan !== '' ? $pan : null,
                'gst_number' => $gst !== '' ? $gst : null,
                'rera_number' => $rera !== '' ? $rera : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Application submitted. Our onboarding desk will verify your details and contact you — approval adds your firm to our builder register (KYC verification follows).');
        } catch (\Throwable $e) {
            error_log('BuilderApplyController::submit: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the application. Please try again.');
        }
        $this->redirect('/builder-apply');
    }
}
