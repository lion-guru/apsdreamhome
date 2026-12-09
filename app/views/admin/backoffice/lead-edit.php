<?php $lead = $lead ?? []; $employees = $employees ?? []; ?>
<div class="container-fluid py-4">
  <h1 class="h3 mb-4"><?= __('bko_edit_lead') ?>: <?= htmlspecialchars($lead['lead_number'] ?? '') ?></h1>
  <div class="card aps-cp-card">
    <div class="card-body aps-cp-card-body">
      <form method="post" action="<?= BASE_URL ?>/admin/backoffice/leads/<?= $lead['id'] ?? '' ?>/update">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label"><?= __('bko_lead_name') ?> *</label><input aria-label="Lead name" type="text" name="lead_name" class="form-control" value="<?= htmlspecialchars($lead['lead_name'] ?? '') ?>" required></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_contact_name') ?></label><input aria-label="Contact name" type="text" name="contact_name" class="form-control" value="<?= htmlspecialchars($lead['contact_name'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_phone') ?></label><input aria-label="Contact phone" type="tel" inputmode="tel" autocomplete="tel" name="contact_phone" class="form-control" value="<?= htmlspecialchars($lead['contact_phone'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_email') ?></label><input aria-label="Contact email" type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($lead['contact_email'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_lead_source') ?></label><select aria-label="Lead source" name="lead_source" class="form-select">
            <?php foreach(['walk_in','referral','website','phone','social_media','agent','advertisement','portal','cold_call','other'] as $s): ?>
              <option value="<?= $s ?>" <?= ($lead['lead_source'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_lead_type') ?></label><select aria-label="Lead type" name="lead_type" class="form-select">
            <?php foreach(['buyer','seller','tenant','landlord','investor'] as $t): ?>
              <option value="<?= $t ?>" <?= ($lead['lead_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_property_type') ?></label><input aria-label="Property type" type="text" name="property_type" class="form-control" value="<?= htmlspecialchars($lead['property_type'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_budget_min') ?></label><input aria-label="Budget min" type="number" name="budget_min" class="form-control" value="<?= $lead['budget_min'] ?? '' ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_budget_max') ?></label><input aria-label="Budget max" type="number" name="budget_max" class="form-control" value="<?= $lead['budget_max'] ?? '' ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_priority') ?></label><select aria-label="Priority" name="priority" class="form-select">
            <?php foreach(['hot','warm','cold','dead'] as $p): ?>
              <option value="<?= $p ?>" <?= ($lead['priority'] ?? '') === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_status') ?></label><select aria-label="Status" name="status" class="form-select">
            <?php foreach(['new','contacted','qualified','viewing','negotiation','closed_won','closed_lost','on_hold'] as $s): ?>
              <option value="<?= $s ?>" <?= ($lead['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_assigned_to') ?></label><select aria-label="Assigned to" name="assigned_to" class="form-select">
            <option value=""><?= __('bko_unassigned') ?></option>
            <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>" <?= (int)($lead['assigned_to'] ?? 0) === (int)$e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['name'] ?? '') ?></option><?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_follow_up_date') ?></label><input aria-label="Follow up date" type="date" name="follow_up_date" class="form-control" value="<?= $lead['follow_up_date'] ?? '' ?>"></div>
          <div class="col-12"><label class="form-label"><?= __('bko_preferred_location') ?></label><input aria-label="Preferred location" type="text" name="preferred_location" class="form-control" value="<?= htmlspecialchars($lead['preferred_location'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label"><?= __('bko_colony') ?></label><select aria-label="Colony" name="colony_id" class="form-select"><option value="">--</option><?php foreach (($colonies ?? []) as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($lead['colony_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option><?php endforeach; ?></select></div>
          <div class="col-12"><label class="form-label"><?= __('bko_requirement_details') ?></label><textarea aria-label="Requirement details" name="requirement_details" class="form-control" rows="3"><?= htmlspecialchars($lead['requirement_details'] ?? '') ?></textarea></div>
          <div class="col-12"><label class="form-label"><?= __('bko_closure_notes') ?></label><textarea aria-label="Closure notes" name="closure_notes" class="form-control" rows="2"><?= htmlspecialchars($lead['closure_notes'] ?? '') ?></textarea></div>
          <div class="col-12"><button class="btn btn-primary"><i class="fas fa-save me-1"></i><?= __('bko_update_lead') ?></button></div>
        </div>
      </form>
    </div>
  </div>
</div>
