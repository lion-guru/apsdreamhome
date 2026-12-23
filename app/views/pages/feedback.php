<?php
$csrf = $csrf ?? htmlspecialchars($_SESSION['csrf_token'] ?? '');
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<section class="section-padding py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-6 fw-bold text-primary mb-2">Feedback &amp; Bug Report</h1>
                <p class="text-muted mb-4">
                    Website या mobile app में जो गलत लगे, कुछ टूटा दिखे या कुछ बेहतर हो सकता है - यहाँ बताइए।
                    आपकी report हमारी team के desk तक जाती है और उस पर काम होता है। चाहें तो screenshot भी भेजें।
                </p>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars((string)$success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars((string)$error) ?></div>
                <?php endif; ?>

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <form method="POST" action="<?= BASE_URL ?>/feedback/submit" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf) ?>">
                            <input type="hidden" name="page_url" id="pageUrlField" value="">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="feedbackType">Type *</label>
                                    <select class="form-select" id="feedbackType" name="feedback_type" required>
                                        <option value="bug">Bug / कुछ टूटा है</option>
                                        <option value="improvement">Improvement / सुधार</option>
                                        <option value="feature">New feature</option>
                                        <option value="complaint">Complaint</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="feedbackTitle">Short title</label>
                                    <input type="text" class="form-control" id="feedbackTitle" name="title" maxlength="255" placeholder="e.g. EMI page payment button not working">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="feedbackDescription">What happened? *</label>
                                    <textarea class="form-control" id="feedbackDescription" name="description" rows="4" required minlength="5"
                                              placeholder="कहाँ गया, क्या दबाया, क्या हुआ - जितना साफ बताएँ उतना अच्छा।"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="feedbackName">Your name</label>
                                    <input type="text" class="form-control" id="feedbackName" name="name" maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="feedbackEmail">Email / phone (for a reply)</label>
                                    <input type="text" class="form-control" id="feedbackEmail" name="email" maxlength="150" placeholder="you@example.com">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="feedbackScreenshot">Screenshot (optional, JPG/PNG/WEBP, max 2 MB)</label>
                                    <input type="file" class="form-control" id="feedbackScreenshot" name="screenshot" accept="image/jpeg,image/png,image/webp">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                                <small class="text-muted">हम आपका नाम/email केवल reply के लिए रखते हैं।</small>
                                <button type="submit" class="btn btn-primary rounded-pill px-4">
                                    <i class="fas fa-paper-plane me-2"></i>Send feedback
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="<?= BASE_URL ?>/" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="fas fa-home me-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
    (function () {
        var f = document.getElementById('pageUrlField');
        if (f) { f.value = location.pathname + location.search; }
    })();
</script>
