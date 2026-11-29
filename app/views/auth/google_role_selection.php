<?php require_once __DIR__ . '/../../Helpers/TranslationHelper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('auth_complete_registration_title', 'Complete Registration'); ?></title>
    <link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/fonts/fontawesome/css/all.min.css" rel="stylesheet">
    <style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .role-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
        }

        .google-user-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }

        .google-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .role-option {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .role-option:hover {
            border-color: #0d9488;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }

        .role-option.selected {
            border-color: #0d9488;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }

        .role-option .icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .role-option .info h5 {
            margin-bottom: 5px;
            color: #333;
        }

        .role-option .info small {
            color: #666;
        }

        .referral-section {
            display: none;
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }

        .referral-section.show {
            display: block;
        }

        .company-code-badge {
            background: #28a745;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .company-code-badge:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-complete {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            padding: 15px 40px;
            border-radius: 25px;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-complete:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .btn-complete:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .loading.show {
            display: block;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #0d9488;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/uiux-fixes.css?v=13">
</head>
<body>
    <div class="role-card">
        <div class="google-user-info">
            <div class="google-avatar">
                <i class="fab fa-google"></i>
            </div>
            <h4>Welcome, <?php echo htmlspecialchars($googleUserData['name'] ?? ''); ?>!</h4>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($googleUserData['email'] ?? ''); ?></p>
        </div>

        <h5 class="mb-3"><?php echo __('auth_join_as', 'I want to join as:'); ?></h5>

        <div role="button" tabindex="0" class="role-option" onclick="selectRole('customer')" id="role-customer">
            <div class="d-flex align-items-center">
                <div class="icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="info">
                    <h5><?php echo __('auth_role_customer', 'Customer'); ?></h5>
                    <small><?php echo __('auth_role_customer_desc', 'Buy, sell & rent properties, get 5% discount with referral'); ?></small>
                </div>
            </div>
        </div>

        <div role="button" tabindex="0" class="role-option" onclick="selectRole('associate')" id="role-associate">
            <div class="d-flex align-items-center">
                <div class="icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <div class="info">
                    <h5><?php echo __('auth_role_associate', 'Associate'); ?></h5>
                    <small><?php echo __('auth_role_associate_desc', 'Earn commissions, build network, mandatory referral code'); ?></small>
                </div>
            </div>
        </div>

        <div role="button" tabindex="0" class="role-option" onclick="selectRole('agent')" id="role-agent">
            <div class="d-flex align-items-center">
                <div class="icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="info">
                    <h5><?php echo __('auth_role_agent', 'Agent'); ?></h5>
                    <small><?php echo __('auth_role_agent_desc', 'Sell properties, earn higher commissions, mandatory referral'); ?></small>
                </div>
            </div>
        </div>

<div class="referral-section" id="referralSection">
            <h6 class="mb-3"><i class="fas fa-ticket-alt me-2"></i><?php echo __('auth_referral_code', 'Referral Code'); ?></h6>
<div class="d-flex align-items-center mb-3">
                 <input aria-label="Referral code" type="text" class="form-control" id="referralCode" placeholder="<?php echo __('auth_enter_referral', 'Enter referral code'); ?>" value="<?php echo htmlspecialchars($_GET['ref'] ?? $_COOKIE['aps_ref'] ?? $_SESSION['aps_ref'] ?? ''); ?>">
                 <span class="company-code-badge ms-2" onclick="useCompanyCode()">
                     <i class="fas fa-building me-1"></i>Use Company Code
                 </span>
             </div>
             <div id="referral_name_display" class="mt-2"></div>
             <small class="text-muted">
                 <i class="fas fa-info-circle me-1"></i>
                 <?php echo __('auth_referral_note', 'Associate/Agent require referral code. Use company code to join directly.'); ?>
             </small>
        </div>

        <div class="mb-3 mt-4" id="phoneSection" >
            <label class="form-label fw-bold"><?php echo __('auth_phone_number_required', 'Phone Number *'); ?></label>
            <input aria-label="Phone" type="tel" class="form-control" id="phone" placeholder="<?php echo __('auth_enter_phone', 'Enter your phone number'); ?>" pattern="[0-9]{10}">
        </div>

        <button class="btn-complete mt-3" id="completeBtn" onclick="completeRegistration()" disabled>
            <i class="fas fa-check-circle me-2"></i>Complete Registration
        </button>

        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p><?php echo __('auth_creating_account', 'Creating your account...'); ?></p>
        </div>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>/login" class="text-muted text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i>Back to Login
            </a>
        </div>
    </div>

    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        let selectedRole = null;
        const companyReferralCode = '<?php echo e($companyReferralCode); ?>';

        function selectRole(role) {
            selectedRole = role;

            // Remove selected class from all options
            document.querySelectorAll('.role-option').forEach(option => {
                option.classList.remove('selected');
            });

            // Add selected class to clicked option
            document.getElementById('role-' + role).classList.add('selected');

            // Show/hide referral section
            const referralSection = document.getElementById('referralSection');
            const phoneSection = document.getElementById('phoneSection');

            if (role === 'customer') {
                referralSection.classList.remove('show');
                phoneSection.style.display = 'block';
            } else {
                referralSection.classList.add('show');
                phoneSection.style.display = 'block';
            }

            // Enable complete button
            document.getElementById('completeBtn').disabled = false;
        }

function useCompanyCode() {
             document.getElementById('referralCode').value = companyReferralCode;
         }
         
         // Referral name resolution
         function resolveReferralName() {
             var referralInput = document.getElementById('referralCode');
             var referralCode = referralInput ? referralInput.value.trim() : '';
             var display = document.getElementById('referral_name_display');
             if (!referralCode) {
                 display.innerHTML = '';
                 return;
             }
             display.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resolving...';
fetch('<?= rtrim(BASE_URL, '/') ?>/api/user/resolve-sponsor?code=' + encodeURIComponent(referralCode))
                  .then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          var name = data.name || 'Unknown';
                          var role = data.role || '';
                          var displayText = '<strong>' + name + '</strong> (' + role + ')';
                          display.innerHTML = displayText;
                      } else {
                          display.innerHTML = '<span class="text-danger">Invalid referral code</span>';
                      }
                  })
                  .catch(() => {
                      display.innerHTML = '<span class="text-danger">Error validating referral</span>';
                  });
         }
         
         // Attach listener to referralCode input
         var referralInput = document.getElementById('referralCode');
         if (referralInput) {
             referralInput.addEventListener('input', resolveReferralName);
             referralInput.addEventListener('blur', resolveReferralName);
         }

        function completeRegistration() {
            const phone = document.getElementById('phone').value;
            const referralCode = document.getElementById('referralCode').value;

            if (!phone || phone.length !== 10) {
                alert('Please enter a valid 10-digit phone number');
                return;
            }

            if (selectedRole !== 'customer' && !referralCode) {
                alert('Referral code is required for Associate/Agent registration');
                return;
            }

            // Show loading
            document.getElementById('completeBtn').style.display = 'none';
            document.getElementById('loading').classList.add('show');

            const formData = new FormData();
            formData.append('role', selectedRole);
            formData.append('phone', phone);
            formData.append('referral_code', referralCode);

            fetch('<?= BASE_URL ?>/auth/google/complete-registration', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    alert('Registration failed: ' + data.message);
                    document.getElementById('completeBtn').style.display = 'block';
                    document.getElementById('loading').classList.remove('show');
                }
            })
            .catch(error => {
                alert('Error: ' + error);
                document.getElementById('completeBtn').style.display = 'block';
                document.getElementById('loading').classList.remove('show');
            });
        }
    </script>
</body>
</html>
