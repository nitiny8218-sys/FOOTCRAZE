<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';

// Redirect if already logged in
if (isLoggedIn('user')) {
    header('Location: ' . BASE_URL . '/account.php');
    exit;
}
?>

<div style="padding-top: clamp(70px, 10vw, 90px);"></div>

<div class="container" style="padding: clamp(24px, 5vw, 48px) 0;">
    <div style="max-width:440px; margin:0 auto;">
        <div class="card" style="border:none; box-shadow:var(--shadow-md);">
            <div class="card-body" style="padding:clamp(20px, 4vw, 36px);">
                <!-- Header -->
                <div style="text-align:center; margin-bottom:clamp(20px, 4vw, 32px);">
                    <div style="width:60px; height:60px; border-radius:var(--radius-lg); background:linear-gradient(135deg, var(--primary), var(--primary-light)); display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
                        <i class="fas fa-user" style="color:white; font-size:24px;"></i>
                    </div>
                    <h2 style="margin-bottom:4px;">Welcome Back</h2>
                    <p style="color:var(--gray-500); font-size:14px;">Sign in to your account</p>
                </div>

                <!-- Login Form -->
                <form id="loginForm">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div style="position:relative;">
                            <input type="password" name="password" class="form-input" placeholder="Enter your password" required id="loginPassword">
                            <button type="button" onclick="togglePassword('loginPassword', this)" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--gray-500);">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div id="loginError" style="color:var(--danger); font-size:13px; margin-bottom:12px; display:none;"></div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginBtn">
                        <span>Sign In</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <!-- Divider -->
                <div style="display:flex; align-items:center; gap:12px; margin:clamp(16px, 3vw, 24px) 0;">
                    <div style="flex:1; height:1px; background:var(--gray-200);"></div>
                    <span style="color:var(--gray-500); font-size:13px;">or</span>
                    <div style="flex:1; height:1px; background:var(--gray-200);"></div>
                </div>

                <!-- Register Link -->
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline btn-block">
                    Create New Account
                </a>

                <!-- Vendor Link -->
                <p style="text-align:center; margin-top:16px; font-size:13px; color:var(--gray-500);">
                    Are you a vendor? <a href="<?= BASE_URL ?>/vendor/login.php" style="color:var(--primary); font-weight:600;">Vendor Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'far fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'far fa-eye';
    }
}

document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('loginBtn');
    const errorEl = document.getElementById('loginError');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
    errorEl.style.display = 'none';

    const formData = new FormData(this);
    formData.append('action', 'user_login');

    try {
        const res = await fetch(BASE_URL + '/ajax/auth.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.success) {
            Toast.show(data.message, 'success');
            setTimeout(() => window.location.href = data.data.redirect, 500);
        } else {
            errorEl.textContent = data.message;
            errorEl.style.display = 'block';
            btn.disabled = false;
            btn.innerHTML = '<span>Sign In</span><i class="fas fa-arrow-right"></i>';
        }
    } catch(err) {
        errorEl.textContent = 'Something went wrong. Please try again.';
        errorEl.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = '<span>Sign In</span><i class="fas fa-arrow-right"></i>';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
