<?php

namespace App\Http\Controllers\Admin;

use App\Core\Database;

class CRMFormController extends AdminController
{
    /**
     * Only the public embed submit skips session CSRF (cross-site iframe
     * visitors have no session; honeypot + throttle guard it instead).
     * Admin POSTs (store/update/delete) keep full CSRF protection.
     */
    protected function skipCsrfProtection(): bool
    {
        $uri = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
        return (bool)preg_match('#/form/\d+/submit$#', $uri);
    }

    public function index()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $forms = $db->query("SELECT * FROM crm_lead_forms ORDER BY created_at DESC")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $forms = [];
        }
        return $this->render('admin/crm/forms/index', [
            'forms' => $forms,
            'page_title' => 'Lead Capture Forms',
        ]);
    }

    public function create()
    {
        $this->requireAdmin();
        return $this->render('admin/crm/forms/builder', [
            'form' => null,
            'page_title' => 'Create Lead Form',
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $fields = $_POST['fields'] ?? '[]';
            $settings = [
                'submit_text' => $_POST['submit_text'] ?? 'Submit',
                'success_message' => $_POST['success_message'] ?? 'Thank you for your interest!',
                'redirect_url' => $_POST['redirect_url'] ?? '',
                'auto_assign' => isset($_POST['auto_assign']),
                'assign_to' => $_POST['assign_to'] ?? null,
                'drip_campaign' => $_POST['drip_campaign'] ?? null,
                'tags' => array_filter(explode(',', $_POST['tags'] ?? '')),
            ];

            if (empty($name)) {
                $this->setFlash('error', 'Form name is required');
                return $this->redirect('/admin/crm/forms');
            }

            // form_code is NOT NULL UNIQUE with no default — the old
            // INSERT omitted it entirely, so admin form creation always
            // failed with 1364. Generate a slug code with collision retry.
            $base = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', trim($name)));
            $base = trim($base, '_') ?: 'FORM';
            $formCode = $base;
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $chk = $db->prepare("SELECT 1 FROM crm_lead_forms WHERE form_code = ?");
                $chk->execute([$formCode]);
                if (!$chk->fetchColumn()) {
                    break;
                }
                $formCode = $base . '_' . strtoupper(bin2hex(random_bytes(2)));
            }

            $db->query(
                "INSERT INTO crm_lead_forms (name, form_code, description, fields_config, source_tag, default_assign_to, auto_score, auto_enroll_drip, drip_campaign_id, thank_you_message, redirect_url, webhook_url, tenant_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$name, $formCode, $description, $fields, 'website', $_SESSION['admin_id'] ?? 0, 1, 0, null, $settings['success_message'], $settings['redirect_url'], '', $this->tenantId()]
            );
            $this->setFlash('success', 'Form created successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to create form: ' . $e->getMessage());
        }
        return $this->redirect('/admin/crm/forms');
    }

    public function edit($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM crm_lead_forms WHERE id = ?");
            $stmt->execute([$id]);
            $form = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $form = null;
        }
        return $this->render('admin/crm/forms/builder', [
            'form' => $form,
            'page_title' => 'Edit Lead Form',
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $fields = $_POST['fields'] ?? '[]';
            $settings = [
                'submit_text' => $_POST['submit_text'] ?? 'Submit',
                'success_message' => $_POST['success_message'] ?? 'Thank you for your interest!',
                'redirect_url' => $_POST['redirect_url'] ?? '',
                'auto_assign' => isset($_POST['auto_assign']),
                'assign_to' => $_POST['assign_to'] ?? null,
                'drip_campaign' => $_POST['drip_campaign'] ?? null,
                'tags' => array_filter(explode(',', $_POST['tags'] ?? '')),
            ];

            [$tenantSql, $tenantParams] = $this->tenantWhere();
            $db->query(
                "UPDATE crm_lead_forms SET name=?, description=?, fields_config=?, source_tag=?, default_assign_to=?, auto_score=?, auto_enroll_drip=?, drip_campaign_id=?, thank_you_message=?, redirect_url=?, webhook_url=? WHERE id=? $tenantSql",
                array_merge([$name, $description, $fields, 'website', $_SESSION['admin_id'] ?? 0, 1, 0, null, $settings['success_message'], $settings['redirect_url'], '', $id], $tenantParams)
            );
            $this->setFlash('success', 'Form updated successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to update form');
        }
        return $this->redirect('/admin/crm/forms');
    }

    public function delete($id)
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            [$tenantSql, $tenantParams] = $this->tenantWhere();
            $db->query("DELETE FROM crm_lead_forms WHERE id = ? $tenantSql", array_merge([$id], $tenantParams));
            $this->setFlash('success', 'Form deleted');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to delete form');
        }
        return $this->redirect('/admin/crm/forms');
    }

    public function preview($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM crm_lead_forms WHERE id = ?");
            $stmt->execute([$id]);
            $form = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $form = null;
        }
        return $this->render('admin/crm/forms/preview', [
            'form' => $form,
            'page_title' => 'Form Preview',
        ]);
    }

    public function embedCode($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM crm_lead_forms WHERE id = ?");
            $stmt->execute([$id]);
            $form = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $form = null;
        }
        
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        $embedCode = '<iframe src="' . $baseUrl . '/form/' . $id . '" width="100%" height="500" frameborder="0" class="style-37644"></iframe>';
        $scriptCode = '<script src="' . $baseUrl . '/assets/js/lead-form-embed.js" data-form-id="' . $id . '"></script>';
        
        return $this->render('admin/crm/forms/embed', [
            'form' => $form,
            'embed_code' => $embedCode,
            'script_code' => $scriptCode,
            'page_title' => 'Embed Code',
        ]);
    }

    private function fetchActivePublicForm(int $id): ?array
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM crm_lead_forms WHERE id = ? AND is_active = 1");
            $stmt->execute([$id]);
            return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CRMFormController::fetchActivePublicForm failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Public standalone form page (unauthenticated by design; tenant
     * always comes from the form row, never the session). Renders the
     * same standalone preview template the admin preview uses.
     */
    public function publicShow($id)
    {
        $form = $this->fetchActivePublicForm((int)$id);
        if (!$form) {
            http_response_code(404);
            echo 'Form not found';
            return;
        }
        return $this->render('admin/crm/forms/preview', [
            'form' => $form,
            'page_title' => $form['name'] ?? 'Lead Form',
        ]);
    }

    /**
     * Public form submission. No session CSRF by design (cross-site
     * iframe embeds cannot reliably carry the visitor session cookie);
     * defenses instead: honeypot field, per-IP/hour throttle, strict
     * field-capping against the form's own fields_config, and tenant
     * taken from the form row. Stores a crm_form_submissions row and,
     * best-effort, a lead when mappable identity fields are present.
     * No drip/webhook/scoring side effects are fired from here.
     */
    public function publicSubmit($id)
    {
        $id = (int)$id;
        $wantsJson = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $fail = function (int $status, string $message) use ($wantsJson, $id) {
            if ($wantsJson) {
                http_response_code($status);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $message]);
            } else {
                header('Location: ' . BASE_URL . '/form/' . $id . '?error=1');
            }
            exit;
        };
        $succeed = function (array $form) use ($wantsJson, $id) {
            if ($wantsJson) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $form['thank_you_message'] ?? 'Thank you! We will contact you soon.']);
                exit;
            }
            $redirectUrl = trim((string)($form['redirect_url'] ?? ''));
            if ($redirectUrl !== '' && (str_starts_with($redirectUrl, '/') || preg_match('#^https?://#i', $redirectUrl))) {
                header('Location: ' . $redirectUrl);
            } else {
                header('Location: ' . BASE_URL . '/form/' . $id . '?sent=1');
            }
            exit;
        };

        $form = $this->fetchActivePublicForm($id);
        if (!$form) {
            $fail(404, 'Form not found');
        }

        // Honeypot: bots fill hidden fields; humans never see this one.
        if (!empty($_POST['website'])) {
            $succeed($form);
        }

        $db = Database::getInstance()->getConnection();
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

        try {
            $throttle = $db->prepare("SELECT COUNT(*) FROM crm_form_submissions WHERE form_id = ? AND ip_address = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $throttle->execute([$id, $ip]);
            if ((int)$throttle->fetchColumn() >= 10) {
                $fail(429, 'Too many submissions. Please try again later.');
            }
        } catch (\Throwable $e) {
            error_log('CRMFormController::publicSubmit throttle failed: ' . $e->getMessage());
        }

        $fields = json_decode((string)($form['fields_config'] ?? '[]'), true) ?: [];
        $data = [];
        $missing = [];
        foreach ($fields as $field) {
            $type = (string)($field['type'] ?? '');
            if (in_array($type, ['section', 'heading'], true)) {
                continue;
            }
            $fname = (string)($field['name'] ?? '');
            if ($fname === '') {
                continue;
            }
            $value = mb_substr(trim((string)($_POST[$fname] ?? '')), 0, 2000);
            $data[$fname] = $value;
            if (!empty($field['required']) && $value === '') {
                $missing[] = (string)($field['label'] ?? $fname);
            }
        }
        if ($missing) {
            $fail(422, 'Please fill required fields: ' . implode(', ', $missing));
        }

        $name = trim((string)($data['name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        foreach ($fields as $field) {
            $fname = (string)($field['name'] ?? '');
            if ($fname === '' || !isset($data[$fname])) {
                continue;
            }
            if ($email === '' && (($field['type'] ?? '') === 'email')) {
                $email = $data[$fname];
            }
            if ($phone === '' && in_array($field['type'] ?? '', ['tel', 'phone'], true)) {
                $phone = $data[$fname];
            }
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fail(422, 'Invalid email address');
        }
        if ($name === '' && $phone === '' && $email === '') {
            $fail(422, 'Please provide your name, phone or email');
        }

        $tenantId = (int)$form['tenant_id'];
        $leadId = null;
        try {
            $guard = \App\Services\CRMGuard::getInstance();
            if ($guard->isCrmEnabled()) {
                $extra = [];
                foreach ($data as $k => $v) {
                    if ($v !== '' && !in_array($k, ['name', 'phone', 'email'], true)) {
                        $extra[] = $k . ': ' . $v;
                    }
                }
                $leadName = $name !== '' ? $name : ($email !== '' ? $email : $phone);
                $assignTo = !empty($form['default_assign_to']) ? (int)$form['default_assign_to'] : null;
                $colonyId = null;
                if (!empty($data['colony_id'])) {
                    $cRow = $db->fetchOne("SELECT id FROM colonies WHERE id = ?" . ($tenantId > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1", $tenantId > 1 ? [(int)$data['colony_id'], $tenantId] : [(int)$data['colony_id']]);
                    $colonyId = $cRow ? (int)$data['colony_id'] : null;
                }
                $stmt = $db->prepare(
                    "INSERT INTO leads (tenant_id, name, phone, email, source, status, assigned_to, message, location_preference, colony_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, 'new', ?, ?, ?, ?, NOW(), NOW())"
                );
                $stmt->execute([
                    $tenantId,
                    mb_substr($leadName, 0, 255),
                    mb_substr($phone, 0, 50),
                    mb_substr($email, 0, 255),
                    mb_substr((string)($form['source_tag'] ?: $form['form_code']), 0, 100),
                    $assignTo,
                    mb_substr(implode("\n", $extra), 0, 2000) ?: null,
                    $data['location_preference'] ?? $data['location'] ?? null,
                    $colonyId,
                ]);
                $leadId = (int)$db->lastInsertId() ?: null;
                if ($leadId) {
                    // Creation-time smart assignment (fairness-capped, no-op when already assigned).
                    \App\Services\AI\SmartLeadAssignmentService::tryAssignNew($leadId);
                }
            }
        } catch (\Throwable $e) {
            error_log('CRMFormController::publicSubmit lead create failed: ' . $e->getMessage());
            $leadId = null;
        }

        try {
            $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $device = preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 'mobile' : 'desktop';
            $stmt = $db->prepare(
                "INSERT INTO crm_form_submissions (form_id, lead_id, submitted_data, ip_address, user_agent, utm_source, utm_medium, utm_campaign, page_url, device_type, tenant_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $id,
                $leadId,
                json_encode($data),
                $ip,
                $ua,
                mb_substr(trim((string)($_POST['utm_source'] ?? '')), 0, 100) ?: null,
                mb_substr(trim((string)($_POST['utm_medium'] ?? '')), 0, 100) ?: null,
                mb_substr(trim((string)($_POST['utm_campaign'] ?? '')), 0, 100) ?: null,
                mb_substr(trim((string)($_POST['page_url'] ?? $_SERVER['HTTP_REFERER'] ?? '')), 0, 500) ?: null,
                $device,
                $tenantId,
            ]);
            $db->prepare("UPDATE crm_lead_forms SET submission_count = submission_count + 1 WHERE id = ?")->execute([$id]);
        } catch (\Throwable $e) {
            error_log('CRMFormController::publicSubmit submission insert failed: ' . $e->getMessage());
            $fail(500, 'Submission failed. Please try again later.');
        }

        $succeed($form);
    }
}