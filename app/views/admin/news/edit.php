<?php $page_title = 'Edit News Article'; $active_page = 'news'; ?>

<div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Edit News Article</h1>
    <a href="<?= BASE_URL ?>/admin/news" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back
    </a>
</div>

<?php if (empty($news)): ?>
    <div class="alert alert-danger">Article not found.</div>
<?php else: ?>
    <div class="card aps-cp-card">
        <div class="card-body aps-cp-card-body">
            <form id="newsForm">
    <?php echo CSRFProtection::csrfField(); ?>
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title *</label>
                            <input aria-label="Title" type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($news['title'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="summary" class="form-label">Summary *</label>
                            <textarea aria-label="Summary" class="form-control" id="summary" name="summary" rows="2" required><?= htmlspecialchars($news['summary'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content *</label>
                            <textarea aria-label="Content" class="form-control summernote" id="content" name="content" rows="10" required><?= htmlspecialchars($news['content'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light mb-3">
                            <div class="card-body aps-cp-card-body">
                                <h6>Publish Settings</h6>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select aria-label="Status" class="form-select" id="status" name="status">
                                        <option value="draft" <?= ($news['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="published" <?= ($news['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                        <option value="archived" <?= ($news['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="published_at" class="form-label">Publish Date</label>
                                    <input aria-label="Published at" type="datetime-local" class="form-control" id="published_at" name="published_at" value="<?= !empty($news['published_at']) ? date('Y-m-d\TH:i', strtotime($news['published_at'])) : '' ?>">
                                </div>

                                <div class="form-check">
                                    <input aria-label="Featured" type="checkbox" class="form-check-input" id="featured" name="featured" value="1" <?= !empty($news['featured']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="featured">Featured</label>
                                </div>
                            </div>
                        </div>

                        <div class="card bg-light mb-3">
                            <div class="card-body aps-cp-card-body">
                                <h6>Featured Image</h6>
                                <?php if (!empty($news['image'])): ?>
                                    <div class="mb-2 text-center">
                                        <img src="<?= (strpos($news['image'], 'http') === 0 ? htmlspecialchars($news['image'] ?? '') : BASE_URL . '/' . htmlspecialchars($news['image'] ?? ''))?>" alt="Current image" class="img-fluid rounded" />
                                    </div>
                                <?php endif; ?>
                                <input aria-label="Image" type="file" class="form-control" id="image" name="image" accept="image/*">
                                <small class="text-muted">Leave empty to keep current</small>
                                <div id="imagePreview" class="mt-2 text-center"></div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Update Article
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<link href="<?= BASE_URL ?>/assets/js/vendor/summernote/summernote-bs5.min.css" rel="stylesheet">
<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
    // Summernote is lazy-loaded on the layout's jQuery (3.7.1, loaded after
    // view content). The native textarea stays fully usable if the vendored
    // file ever fails to load.
    var apsInitNewsSummernote = function () {
        if (!window.$ || !$.fn.summernote) return;
        $('.summernote').summernote({
            tooltip: false,
            height: 300,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'codeview']]
            ]
        });
    };
    var apsRunNewsSummernoteLoader = function () {
        if (window.$ && $.fn.summernote) { apsInitNewsSummernote(); return; }
        if (document.getElementById('apsSummernoteJs')) return;
        var snScript = document.createElement('script');
        snScript.id = 'apsSummernoteJs';
        snScript.src = <?= json_encode(BASE_URL . '/assets/js/vendor/summernote/summernote-bs5.min.js') ?>;
        snScript.onload = apsInitNewsSummernote;
        snScript.onerror = function () { snScript.remove(); console.warn('Summernote failed to load; plain textarea kept.'); };
        document.head.appendChild(snScript);
    };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', apsRunNewsSummernoteLoader); } else { apsRunNewsSummernoteLoader(); }

    document.getElementById('newsForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

        showLoader();
        fetch('<?= BASE_URL ?>/admin/news/<?= $news['id'] ?>/update', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = '<?= BASE_URL ?>/admin/news';
                } else {
                    showToast(data.error || 'Failed to update article', 'danger');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-save"></i> Update Article';
                }
            })
            .catch(error => {
                showToast('An error occurred', 'danger');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Update Article';
            }).finally(() => hideLoader());
    });

    document.getElementById('image').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('imagePreview').innerHTML = '<img src="' + e.target.result + '" class="img-fluid rounded" alt="Preview">';
            };
            reader.readAsDataURL(file);
        }
    });
</script>

