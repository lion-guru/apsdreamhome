<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-crown me-2 text-warning"></i>Premium Packages</h2>
    <a href="<?= BASE_URL ?>/admin/premium-packages/create" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>New Package</a>
  </div>
  <div class="aps-cp-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0 aps-mcards">
        <thead><tr><th scope="col">ID</th><th scope="col">Name</th><th scope="col">Badge</th><th scope="col">Price</th><th scope="col">Duration</th><th scope="col">Priority</th><th scope="col">Active</th><th scope="col">Purchases</th><th scope="col">Actions</th></tr></thead>
        <tbody>
          <?php if (empty($packages)): ?>
            <tr>
                <td colspan="9" class="text-center py-5">
                    <i class="fas fa-crown fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No packages defined yet</h5>
                    <p class="text-muted mb-3">Create premium membership packages to offer exclusive benefits and priority listing access to customers.</p>
                    <a href="<?= BASE_URL ?>/admin/premium-packages/create" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Create Package
                    </a>
                </td>
            </tr>
          <?php else: ?>
            <?php foreach ($packages as $pkg): ?>
              <?php $features = json_decode($pkg['features'] ?? '[]', true); ?>
              <tr>
                <td>#<?= $pkg['id'] ?></td>
                <td data-label="Name"><strong><?= htmlspecialchars($pkg['name'] ?? '') ?></strong></td>
                <td data-label="Badge"><span class="badge"><?= htmlspecialchars($pkg['badge_label'] ?? '') ?></span></td>
                <td data-label="Price">₹<?= number_format($pkg['price']) ?></td>
                <td data-label="Duration"><?= $pkg['duration_days'] ?> days</td>
                <td data-label="Priority"><?= $pkg['priority_order'] ?></td>
                <td data-label="Active"><?= $pkg['is_active'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                <td data-label="Purchases">-</td>
                <td data-label="Actions">
                  <a href="<?= BASE_URL ?>/admin/premium-packages/edit/<?= $pkg['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                  <form method="post" action="<?= BASE_URL ?>/admin/premium-packages/delete/<?= $pkg['id'] ?>" class="d-inline" data-aps-confirm="Delete this package?">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </td>
              </tr>
              <?php if (!empty($features)): ?>
                <tr class="table-light"><td colspan="9" class="small text-muted py-1 ps-5">Features: <?= htmlspecialchars(implode(' | ', $features)) ?></td></tr>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
