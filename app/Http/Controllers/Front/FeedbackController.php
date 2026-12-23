<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Helpers\SecurityHelper;

/**
 * Public feedback / bug-report intake (website side).
 *
 * Stores into app_feedback - the same table the mobile API and the admin desk
 * (/admin/app-feedback) use - so every report from every channel reaches the
 * team in one place. An optional screenshot is stored under
 * storage/app/feedback (never web-served) and read back only through the
 * authenticated admin route.
 */
class FeedbackController extends PageController
{
    public function index()
    {
        $csrf = SecurityHelper::generateCSRFToken();
        $this->render('pages/feedback', [
            'page_title' => 'Feedback & Bug Report - APS Dream Home',
            'page_description' => 'Tell us what is wrong or what should improve on the website or the mobile app.',
            'csrf' => $csrf,
        ]);
    }

    public function submit()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/feedback');
            return;
        }

        $type = (string)($_POST['feedback_type'] ?? 'bug');
        $allowedTypes = ['bug', 'feature', 'improvement', 'complaint', 'other'];
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $pageUrl = mb_substr(trim((string)($_POST['page_url'] ?? '')), 0, 120);

        if (!in_array($type, $allowedTypes, true) || mb_strlen($description) < 5
            || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $_SESSION['error'] = 'Please describe the issue (at least 5 characters) and use a valid email if given.';
            $this->redirect('/feedback');
            return;
        }

        // Optional screenshot: validated, random name, stored outside the web root.
        $screenshotPath = '';
        try {
            if (!empty($_FILES['screenshot']['tmp_name']) && is_uploaded_file($_FILES['screenshot']['tmp_name'])) {
                $file = $_FILES['screenshot'];
                if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
                    throw new \RuntimeException('The image must be under 2 MB.');
                }
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($file['tmp_name']);
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extMap[$mime])) {
                    throw new \RuntimeException('Only JPG, PNG or WEBP images are allowed.');
                }
                $dir = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 4)) . '/storage/app/feedback';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $fileName = 'fb_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
                if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $fileName)) {
                    throw new \RuntimeException('Could not store the image.');
                }
                $screenshotPath = 'feedback/' . $fileName;
            }
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/feedback');
            return;
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $tid = max(1, (int)$this->tenantId());
            $userId = (int)($_SESSION['user_id'] ?? 0) ?: null;
            $deviceInfo = trim(($pageUrl !== '' ? 'page ' . $pageUrl . ' | ' : '') . (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));

            $stmt = $pdo->prepare(
                "INSERT INTO app_feedback
                    (tenant_id, user_id, user_name, user_email, feedback_type, platform, title,
                     description, screenshot_path, channel, device_info, status, created_at)
                 VALUES (?, ?, ?, ?, ?, 'web', ?, ?, ?, 'web', ?, 'new', NOW())"
            );
            $stmt->execute([
                $tid, $userId, mb_substr($name, 0, 150), mb_substr($email, 0, 150), $type,
                mb_substr($title, 0, 255), $description, $screenshotPath, mb_substr($deviceInfo, 0, 255),
            ]);
            $_SESSION['success'] = 'Thank you! Your feedback was recorded and reached our team.';
        } catch (\Throwable $e) {
            error_log('FeedbackController::submit ' . $e->getMessage());
            $_SESSION['error'] = 'Could not save your feedback. Please try again.';
        }

        $this->redirect('/feedback');
    }
}
