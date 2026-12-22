<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Front\PageController;
use App\Core\Database\Database;
use Exception;
use App\Traits\TenantAwareTrait;

class ServiceController extends PageController
{
    use TenantAwareTrait;
    public function services()
    {
        return parent::services();
    }

    public function financialServices()
    {
        return parent::financialServices();
    }

    public function legalServices()
    {
        return parent::legalServices();
    }

    public function interiorDesign()
    {
        return parent::interiorDesign();
    }

    public function constructionServices()
    {
        return parent::constructionServices();
    }

    public function documents()
    {
        return parent::documents();
    }

    public function resell()
    {
        return parent::resell();
    }

    public function constructionInquiry()
    {
        // Real implementation (PageController has no such method — the old
        // parent:: call fell through to a redirect and saved nothing).
        // Accepts the mobile JSON payload and the legacy web form alike;
        // persists to contact_submissions either way.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/construction-services');
            return;
        }
        $raw = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        $isJson = is_array($raw);
        $input = $isJson ? $raw : $_POST;

        $name = trim((string)($input['name'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        if ($name === '' || $phone === '') {
            if ($isJson) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Name and phone are required']);
            } else {
                $_SESSION['error'] = 'Please fill your name and phone.';
                $this->redirect('/construction-services');
            }
            return;
        }

        try {
            $detail = trim(implode(' | ', array_filter([
                isset($input['project_type']) ? 'Type: ' . $input['project_type'] : (isset($input['type']) ? 'Type: ' . $input['type'] : ''),
                isset($input['budget']) && $input['budget'] !== '' ? 'Budget: ' . $input['budget'] : '',
                isset($input['location']) && $input['location'] !== '' ? 'Location: ' . $input['location'] : '',
                (string)($input['message'] ?? ''),
            ])));
            $stmt = $this->db->prepare(
                "INSERT INTO inquiries (name, email, phone, subject, message, type, status, tenant_id, created_at)
                 VALUES (?, ?, ?, 'Construction inquiry', ?, 'general', 'new', ?, NOW())"
            );
            $stmt->execute([
                $name,
                trim((string)($input['email'] ?? '')),
                $phone,
                $detail,
                $this->tenantId(),
            ]);
            try {
                $inqId = (int)$this->db->lastInsertId();
                $notifService = new \App\Services\NotificationService($this->db);
                $notifService->notify('inquiry', "New construction inquiry from {$name} ({$phone}).", null, "/admin/inquiries/view/{$inqId}", "New Construction Inquiry: {$name}");
                \App\Core\Cache::delete('admin_notify_inquiries_pending');
            } catch (\Throwable $ne) {
                error_log('Construction inquiry notify error: ' . $ne->getMessage());
            }
        } catch (\Throwable $e) {
            error_log('constructionInquiry failed: ' . $e->getMessage());
            if ($isJson) {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Could not submit your request. Please try again.']);
            } else {
                $_SESSION['error'] = 'Something went wrong. Please try again.';
                $this->redirect('/construction-services');
            }
            return;
        }

        if ($isJson) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Inquiry submitted successfully! We will contact you soon.']);
        } else {
            $_SESSION['success'] = 'Inquiry submitted successfully! We will contact you soon.';
            $this->redirect('/construction-services');
        }
    }

    public function inquiry()
    {
        return parent::inquiry();
    }
}