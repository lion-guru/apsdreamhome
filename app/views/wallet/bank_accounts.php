
<?php
$page_title = $page_title ?? 'Bank Accounts - APS Dream Home';
$baseUrl = defined('BASE_URL') ? BASE_URL : '';
$isAssociate = in_array($_SESSION['role'] ?? '', ['associate', 'agent'], true) || (strpos($_SERVER['REQUEST_URI'] ?? '', '/associate/') !== false);
$bankBase = $isAssociate ? $baseUrl . '/associate' : $baseUrl;
$bankListUrl = $isAssociate ? $baseUrl . '/associate/bank-details' : $baseUrl . '/wallet/bank-accounts';
$bankAddUrl = $isAssociate ? $baseUrl . '/associate/bank-details/add' : $baseUrl . '/wallet/bank-accounts/add';
$bankSetPrimaryUrl = $isAssociate ? $baseUrl . '/associate/bank-details/set-primary' : $baseUrl . '/wallet/bank-accounts/set-primary';
$bankDeleteUrl = $isAssociate ? $baseUrl . '/associate/bank-details/delete' : $baseUrl . '/wallet/bank-accounts/delete';
$bankUpdateUrl = $isAssociate ? $baseUrl . '/associate/bank-details/update' : $baseUrl . '/wallet/bank-accounts/update';
?>

<style>
.bank-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    border-left: 4px solid #0d9488;
    position: relative;
}

.bank-card.primary {
    border-left-color: #28a745;
}

.bank-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    margin-right: 20px;
}

.primary-badge {
    background: #28a745;
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.verified-badge {
    background: #17a2b8;
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.account-number {
    font-family: 'Courier New', monospace;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: 2px;
}

.btn-add-bank {
    background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
    border: none;
    padding: 15px 30px;
    border-radius: 25px;
    color: white;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-add-bank:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
}

.btn-set-primary {
    background: #28a745;
    border: none;
    padding: 8px 20px;
    border-radius: 15px;
    color: white;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-set-primary:hover {
    background: #218838;
}

.btn-edit-bank {
    background: #0d6efd;
    border: none;
    padding: 8px 20px;
    border-radius: 20px;
    color: white;
    font-size: 0.85rem;
    transition: all 0.3s ease;
}

.btn-edit-bank:hover {
    background: #0b5ed7;
    color: white;
}

.btn-delete {
    background: #dc3545;
    border: none;
    padding: 8px 20px;
    border-radius: 20px;
    color: white;
    font-size: 0.85rem;
    transition: all 0.3s ease;
}

.btn-delete:hover {
    background: #c82333;
    color: white;
}

.btn-delete:hover {
    background: #c82333;
}

.form-control:focus {
    border-color: #0d9488;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.bank-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.bank-modal.show {
    display: flex;
}

.bank-modal-content {
    background: white;
    border-radius: 20px;
    padding: 30px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.info-box {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}

.info-box i {
    color: #0d9488;
    margin-right: 10px;
}

@media (max-width: 768px) {
    .d-flex.justify-content-between.align-items-center.mb-4 {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 12px;
    }

    .bank-card .d-flex.justify-content-between.align-items-start {
        flex-direction: column;
        gap: 14px;
    }

    .bank-card .d-flex.align-items-center {
        align-items: flex-start !important;
    }

    .bank-card .text-end {
        text-align: left !important;
        width: 100%;
    }

    .bank-card .btn-edit-bank,
    .bank-card .btn-set-primary,
    .bank-card .btn-delete {
        margin-right: 8px;
    }

    .account-number {
        font-size: 1rem;
        letter-spacing: 1px;
        overflow-wrap: anywhere;
    }
}

@media (max-width: 420px) {
    .bank-card {
        padding: 18px;
    }

    .bank-icon {
        width: 48px;
        height: 48px;
        font-size: 1.3rem;
        margin-right: 12px;
    }
}
</style>

<div class="<?= $isAssociate ? 'container-fluid px-4 py-3' : 'container py-5' ?>">
    <?php if ($isAssociate): ?>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/associate/dashboard" class="text-decoration-none"><i class="fas fa-home me-1"></i>Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/associate/wallet" class="text-decoration-none">My Wallet</a></li>
                <li class="breadcrumb-item active" aria-current="page">Bank Accounts</li>
            </ol>
        </nav>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2><i class="fas fa-university me-2 text-primary"></i>Bank Accounts</h2>
        <div>
            <a href="<?php echo BASE_URL; ?>/<?= $isAssociate ? 'associate/wallet' : 'wallet' ?>" class="btn btn-outline-primary me-2"><i class="fas fa-arrow-left me-2"></i>Back to Wallet</a>
            <button class="btn btn-add-bank" onclick="showAddBankModal()">
                <i class="fas fa-plus me-2"></i>Add Bank Account
            </button>
        </div>
    </div>

    <!-- Info Box -->
    <div class="info-box">
        <i class="fas fa-shield-alt"></i>
        <span>Your bank account information is securely stored. We use bank-grade encryption to protect your data.</span>
    </div>

    <!-- Bank Accounts List -->
    <?php if (!empty($bankAccounts)): ?>
        <?php foreach ($bankAccounts as $account): ?>
            <div class="bank-card <?php echo !empty($account['is_primary']) ? 'primary' : ''; ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="d-flex align-items-center">
                        <div class="bank-icon">
                            <i class="fas fa-university"></i>
                        </div>
                        <div>
                            <h4 class="mb-2"><?php echo htmlspecialchars($account['bank_name'] ?? ''); ?></h4>
                            <p class="mb-1">
                                <strong>Account Holder:</strong> <?php echo htmlspecialchars($account['account_holder_name'] ?? ''); ?>
                            </p>
                            <p class="mb-1">
                                <strong>Account Number:</strong> 
                                <span class="account-number">XXXXXX<?php echo substr($account['account_number'] ?? '', -4); ?></span>
                            </p>
                            <p class="mb-1">
                                <strong>IFSC Code:</strong> <?php echo htmlspecialchars($account['ifsc_code'] ?? ''); ?>
                            </p>
                            <?php if (!empty($account['branch_name'])): ?>
                                <p class="mb-1">
                                    <strong>Branch:</strong> <?php echo htmlspecialchars($account['branch_name'] ?? ''); ?>
                                </p>
                            <?php endif; ?>
                            <p class="mb-0">
                                <strong>Account Type:</strong> <?php echo ucfirst($account['account_type'] ?? ''); ?>
                            </p>
                            <div class="mt-2">
                                <?php if (!empty($account['is_primary'])): ?>
                                    <span class="primary-badge"><i class="fas fa-star me-1"></i>Primary</span>
                                <?php endif; ?>
                                <?php if (!empty($account['is_verified'])): ?>
                                    <span class="verified-badge"><i class="fas fa-check me-1"></i>Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Not Verified</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-edit-bank mb-2" data-account="<?= htmlspecialchars(json_encode($account), ENT_QUOTES, 'UTF-8') ?>" onclick="editBank(<?= (int)$account['id'] ?>, this.dataset.account)">
                            <i class="fas fa-edit me-1"></i>Edit
                        </button>
                        <?php if (empty($account['is_primary'])): ?>
                            <button class="btn btn-set-primary mb-2" onclick="setPrimary(<?php echo (int)$account['id']; ?>)">
                                <i class="fas fa-star me-1"></i>Set Primary
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-delete" onclick="deleteBank(<?php echo (int)$account['id']; ?>)">
                            <i class="fas fa-trash me-1"></i>Delete
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-university fa-4x text-muted mb-3"></i>
                <h4>No Bank Accounts Added</h4>
                <p class="text-muted mb-4">Add a bank account to withdraw your wallet earnings.</p>
                <button class="btn btn-add-bank" onclick="showAddBankModal()">
                    <i class="fas fa-plus me-2"></i>Add Bank Account
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add Bank Account Modal -->
<div class="bank-modal" id="addBankModal">
    <div class="bank-modal-content">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h4 class="mb-0"><i class="fas fa-plus-circle me-2 text-primary"></i>Add Bank Account</h4>
            <button type="button" class="btn-close" onclick="hideAddBankModal()"></button>
        </div>
        
        <form id="addBankForm">
    <?php echo CSRFProtection::csrfField(); ?>
            <div class="mb-3">
                <label class="form-label fw-bold">Bank Name *</label>
                <input aria-label="Bank name" type="text" class="form-control" id="bankName" name="bank_name" required placeholder="e.g., State Bank of India">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Number *</label>
                <input aria-label="Account number" type="text" class="form-control" id="accountNumber" name="account_number" required placeholder="Enter your account number" pattern="[0-9]{9,18}">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Confirm Account Number *</label>
                <input aria-label="Confirm account number" type="text" class="form-control" id="confirmAccountNumber" required placeholder="Confirm account number" pattern="[0-9]{9,18}">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Holder Name *</label>
                <input aria-label="Account holder" type="text" class="form-control" id="accountHolder" name="account_holder" required placeholder="Name as per bank records">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">IFSC Code *</label>
                <input aria-label="Ifsc code" type="text" class="form-control text-uppercase" id="ifscCode" name="ifsc_code" required placeholder="e.g., SBIN0001234" maxlength="15">
                <div id="ifscLookupStatus" class="form-text mt-1"></div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Branch Name</label>
                <input aria-label="Branch name" type="text" class="form-control" id="branchName" name="branch_name" placeholder="e.g., Main Branch, New Delhi">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Type</label>
                <select aria-label="Account type" class="form-select" id="accountType" name="account_type">
                    <option value="savings">Savings</option>
                    <option value="current">Current</option>
                    <option value="joint">Joint</option>
                </select>
            </div>
            
            <div class="mb-4">
                <div class="form-check">
                    <input aria-label="Is primary" class="form-check-input" type="checkbox" id="isPrimary" name="is_primary">
                    <label class="form-check-label" for="isPrimary">
                        Set as primary bank account
                    </label>
                </div>
            </div>
            
            <button type="button" class="btn btn-add-bank w-100" onclick="addBankAccount()">
                <i class="fas fa-plus me-2"></i>Add Bank Account
            </button>
        </form>
    </div>
</div>

<!-- Edit Bank Account Modal -->
<div class="bank-modal" id="editBankModal">
    <div class="bank-modal-content">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h4 class="mb-0"><i class="fas fa-edit me-2 text-primary"></i>Edit Bank Account</h4>
            <button type="button" class="btn-close" onclick="hideEditBankModal()"></button>
        </div>
        
        <div class="alert alert-warning d-flex align-items-center mb-3">
            <i class="fas fa-shield-alt me-2"></i>
            <small>Bank detail changes require verification. Changes will be reviewed by admin.</small>
        </div>
        
        <form id="editBankForm">
    <?php echo CSRFProtection::csrfField(); ?>
            <input type="hidden" id="editBankId" name="bank_id">
            
            <div class="mb-3">
                <label class="form-label fw-bold">Bank Name *</label>
                <input aria-label="Edit bank name" type="text" class="form-control" id="editBankName" name="bank_name" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Number *</label>
                <input aria-label="Edit account number" type="text" class="form-control" id="editAccountNumber" name="account_number" required pattern="[0-9]{9,18}">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Confirm Account Number *</label>
                <input aria-label="Edit confirm account number" type="text" class="form-control" id="editConfirmAccountNumber" required pattern="[0-9]{9,18}">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Holder Name *</label>
                <input aria-label="Edit account holder" type="text" class="form-control" id="editAccountHolder" name="account_holder" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">IFSC Code *</label>
                <input aria-label="Edit ifsc code" type="text" class="form-control text-uppercase" id="editIfscCode" name="ifsc_code" required maxlength="15">
                <div id="editIfscLookupStatus" class="form-text mt-1"></div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Branch Name</label>
                <input aria-label="Edit branch name" type="text" class="form-control" id="editBranchName" name="branch_name">
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Account Type</label>
                <select aria-label="Account type" class="form-select" id="editAccountType" name="account_type">
                    <option value="savings">Savings</option>
                    <option value="current">Current</option>
                    <option value="joint">Joint</option>
                </select>
            </div>
            
            <button type="button" class="btn btn-primary w-100" onclick="updateBankAccount()">
                <i class="fas fa-save me-2"></i>Update Bank Account
            </button>
        </form>
    </div>
</div>

<script>
function showAddBankModal() {
    document.getElementById('addBankModal').classList.add('show');
}

function hideAddBankModal() {
    document.getElementById('addBankModal').classList.remove('show');
    document.getElementById('addBankForm').reset();
}

function addBankAccount() {
    const bankName = document.getElementById('bankName').value.trim();
    const accountNumber = document.getElementById('accountNumber').value.trim();
    const confirmAccountNumber = document.getElementById('confirmAccountNumber').value.trim();
    const accountHolder = document.getElementById('accountHolder').value.trim();
    const ifscCode = document.getElementById('ifscCode').value.trim().toUpperCase();
    const branchName = document.getElementById('branchName').value.trim();
    const accountType = document.getElementById('accountType').value;
    const isPrimary = document.getElementById('isPrimary').checked ? '1' : '0';
    
    // Validation
    if (!bankName || !accountNumber || !confirmAccountNumber || !accountHolder || !ifscCode) {
        alert('Please fill all required fields');
        return;
    }
    
    if (accountNumber !== confirmAccountNumber) {
        alert('Account numbers do not match');
        return;
    }
    
    if (!/^\d{9,18}$/.test(accountNumber)) {
        alert('Account number must be between 9 and 18 digits');
        return;
    }

    if (ifscCode.length < 8 || ifscCode.length > 15) {
        alert('Please enter a valid IFSC code');
        return;
    }

    const addBtn = document.querySelector('#addBankModal button[onclick="addBankAccount()"]');
    if (addBtn) {
        addBtn.disabled = true;
        addBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding...';
    }
    
    const formData = new FormData();
    formData.append('bank_name', bankName);
    formData.append('account_number', accountNumber);
    formData.append('account_holder', accountHolder);
    formData.append('account_holder_name', accountHolder);
    formData.append('ifsc_code', ifscCode);
    formData.append('branch_name', branchName);
    formData.append('account_type', accountType);
    formData.append('is_primary', isPrimary);
    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');
    
    fetch('<?= $bankAddUrl ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Bank account added successfully!');
            window.location.href = '<?= $bankListUrl ?>';
        } else {
            alert('Failed to add bank account: ' + (data.message || 'Unknown error'));
            if (addBtn) {
                addBtn.disabled = false;
                addBtn.innerHTML = '<i class="fas fa-plus me-2"></i>Add Bank Account';
            }
        }
    })
    .catch(error => {
        alert('Error: ' + error);
        if (addBtn) {
            addBtn.disabled = false;
            addBtn.innerHTML = '<i class="fas fa-plus me-2"></i>Add Bank Account';
        }
    });
}

function setPrimary(bankAccountId) {
    if (!confirm('Set this as your primary bank account?')) return;
    var fd = new FormData();
    fd.append('account_id', bankAccountId);
    fd.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');
    fetch('<?= $bankSetPrimaryUrl ?>', { method: 'POST', body: fd })
        .then(r => r.json()).then(d => { if (d.success) { window.location.reload(); } else { alert(d.message); } });
}

function deleteBank(bankAccountId) {
    if (!confirm('Delete this bank account? This cannot be undone.')) return;
    var fd = new FormData();
    fd.append('account_id', bankAccountId);
    fd.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');
    fetch('<?= $bankDeleteUrl ?>', { method: 'POST', body: fd })
        .then(r => r.json()).then(d => { if (d.success) { window.location.reload(); } else { alert(d.message); } });
}

function editBank(id, data) {
    if (typeof data === 'string') {
        try {
            data = JSON.parse(data);
        } catch(e) {
            console.error('Error parsing bank account data', e);
            data = {};
        }
    }
    document.getElementById('editBankId').value = id;
    document.getElementById('editBankName').value = data.bank_name || '';
    document.getElementById('editAccountNumber').value = data.account_number || '';
    document.getElementById('editConfirmAccountNumber').value = data.account_number || '';
    document.getElementById('editAccountHolder').value = data.account_holder_name || data.account_holder || '';
    document.getElementById('editIfscCode').value = data.ifsc_code || '';
    document.getElementById('editBranchName').value = data.branch_name || '';
    document.getElementById('editAccountType').value = (data.account_type === 'joint' || data.account_type === 'current') ? data.account_type : 'savings';
    
    const statusDiv = document.getElementById('editIfscLookupStatus');
    if (statusDiv) statusDiv.innerHTML = '';

    document.getElementById('editBankModal').classList.add('show');
}

function hideEditBankModal() {
    document.getElementById('editBankModal').classList.remove('show');
}

function updateBankAccount() {
    const bankId = document.getElementById('editBankId').value;
    const bankName = document.getElementById('editBankName').value.trim();
    const accountNumber = document.getElementById('editAccountNumber').value.trim();
    const confirmAccountNumber = document.getElementById('editConfirmAccountNumber').value.trim();
    const accountHolder = document.getElementById('editAccountHolder').value.trim();
    const ifscCode = document.getElementById('editIfscCode').value.trim().toUpperCase();
    const branchName = document.getElementById('editBranchName').value.trim();
    const accountType = document.getElementById('editAccountType').value;
    
    if (!bankName || !accountNumber || !confirmAccountNumber || !accountHolder || !ifscCode) {
        alert('Please fill all required fields');
        return;
    }
    
    if (accountNumber !== confirmAccountNumber) {
        alert('Account numbers do not match');
        return;
    }
    
    if (!/^\d{9,18}$/.test(accountNumber)) {
        alert('Account number must be between 9 and 18 digits');
        return;
    }

    if (ifscCode.length < 8 || ifscCode.length > 15) {
        alert('Please enter a valid IFSC code');
        return;
    }
    
    const formData = new FormData();
    formData.append('bank_id', bankId);
    formData.append('bank_name', bankName);
    formData.append('account_number', accountNumber);
    formData.append('account_holder', accountHolder);
    formData.append('account_holder_name', accountHolder);
    formData.append('ifsc_code', ifscCode);
    formData.append('branch_name', branchName);
    formData.append('account_type', accountType);
    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');

    const updateBtn = document.querySelector('#editBankModal button[onclick="updateBankAccount()"]');
    if (updateBtn) {
        updateBtn.disabled = true;
        updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
    }
    
    fetch('<?= $bankUpdateUrl ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Bank account updated successfully!');
            window.location.href = '<?= $bankListUrl ?>';
        } else {
            alert('Failed: ' + (data.message || 'Unknown error'));
            if (updateBtn) {
                updateBtn.disabled = false;
                updateBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Bank Account';
            }
        }
    })
    .catch(error => {
        alert('Error: ' + error);
        if (updateBtn) {
            updateBtn.disabled = false;
            updateBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Bank Account';
        }
    });
}

// Close modal when clicking outside
document.getElementById('addBankModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideAddBankModal();
    }
});

document.getElementById('editBankModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideEditBankModal();
    }
});

// Format IFSC code to uppercase & smart bank lookup
function lookupIfsc(code, nameInputId, branchInputId, statusDivId) {
    code = (code || '').trim().toUpperCase();
    const statusEl = document.getElementById(statusDivId);
    if (!statusEl) return;
    if (code.length < 8) {
        statusEl.innerHTML = '';
        return;
    }
    statusEl.innerHTML = '<small class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Looking up bank details...</small>';
    fetch('<?= $baseUrl ?>/api/banks/ifsc/' + encodeURIComponent(code))
        .then(r => r.json())
        .then(data => {
            if (data.found && data.bank_name) {
                const nameEl = document.getElementById(nameInputId);
                const branchEl = document.getElementById(branchInputId);
                if (nameEl && (!nameEl.value || nameEl.value.trim() === '')) {
                    nameEl.value = data.bank_name;
                }
                if (branchEl && (!branchEl.value || branchEl.value.trim() === '')) {
                    branchEl.value = data.branch + (data.city ? ', ' + data.city : '');
                }
                statusEl.innerHTML = `<small class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i>${data.bank_name} (${data.branch || data.city || 'Verified'})</small>`;
            } else {
                statusEl.innerHTML = '';
            }
        })
        .catch(() => {
            statusEl.innerHTML = '';
        });
}

document.getElementById('ifscCode').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
    if (this.value.length === 11) {
        lookupIfsc(this.value, 'bankName', 'branchName', 'ifscLookupStatus');
    }
});

const editIfscEl = document.getElementById('editIfscCode');
if (editIfscEl) {
    editIfscEl.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        if (this.value.length === 11) {
            lookupIfsc(this.value, 'editBankName', 'editBranchName', 'editIfscLookupStatus');
        }
    });
}
</script>
