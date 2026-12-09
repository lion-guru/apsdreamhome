<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * FranchiseApplyController — public franchise partner application (v1,
 * 2026-12-09). Mirrors BuilderApplyController: desk reviews at
 * /admin/franchise-applications; approval creates the franchise row,
 * owner seat is added afterwards from /admin/franchises.
 */
class FranchiseApplyController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    public function apply()
    {
        @session_start();
        return $this->render('franchise_apply', [
            'page_title' => 'Franchise Partner — APS Dream Home',
        ], 'layouts/partner');
    }

    public function submit()
    {
        @session_start();
        $this->validateCsrfOrFail();

        $firmName = mb_substr(trim((string) ($_POST['firm_name'] ?? '')), 0, 255);
        $contactPerson = mb_substr(trim((string) ($_POST['contact_person'] ?? '')), 0, 120);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 190);
        $phoneDigits = preg_replace('/\D+/', '', trim((string) ($_POST['phone'] ?? ''))) ?? '';
        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if ($firmName === '') {
            $this->setFlash('error', 'Firm / business name is required.');
            $this->redirect('/franchise-apply');
            return;
        }
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
            $this->setFlash('error', 'Please enter a valid phone number (10-15 digits).');
            $this->redirect('/franchise-apply');
            return;
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->setFlash('error', 'Please enter a valid email address (or leave it blank).');
            $this->redirect('/franchise-apply');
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
            "SELECT id, status FROM franchise_applications WHERE phone = ? AND LOWER(firm_name) = LOWER(?) AND status IN ('pending','approved'){$tidSql} LIMIT 1",
            $dupParams
        );
        if ($duplicate) {
            $this->setFlash('error', 'An application with this phone and business name is already ' . $duplicate['status'] . '. Our desk will contact you.');
            $this->redirect('/franchise-apply');
            return;
        }

        try {
            \App\Core\Database\Database::getInstance()->insert('franchise_applications', [
                'tenant_id' => $tid,
                'firm_name' => $firmName,
                'contact_person' => $contactPerson !== '' ? $contactPerson : null,
                'email' => $email !== '' ? $email : null,
                'phone' => $phoneDigits,
                'city' => $city !== '' ? $city : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Application submitted. Our desk will verify your details and contact you — approval creates your franchise and we will share owner login details.');
        } catch (\Throwable $e) {
            error_log('FranchiseApplyController::submit: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the application. Please try again.');
        }
        $this->redirect('/franchise-apply');
    }
}
