<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';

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
                <div style="text-align:center; margin-bottom:clamp(20px, 4vw, 32px);">
                    <div style="width:60px; height:60px; border-radius:var(--radius-lg); background:linear-gradient(135deg, var(--secondary), var(--primary)); display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
                        <i class="fas fa-user-plus" style="color:white; font-size:24px;"></i>
                    </div>
                    <h2 style="margin-bottom:4px;">Create Account</h2>
                    <p style="color:var(--gray-500); font-size:14px;">Join FOOTCRAZE today</p>
                </div>

                <form id="registerForm">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-input" placeholder="Enter your full name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-input" placeholder="Enter your phone number">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-input" placeholder="Min 6 characters" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
                    </div>

                    <div id="registerError" style="color:var(--danger); font-size:13px; margin-bottom:12px; display:none;"></div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="registerBtn">
                        <span>Create Account</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <p style="text-align:center; margin-top:clamp(16px, 3vw, 24px); font-size:14px; color:var(--gray-500);">
                    Already have an account? <a href="<?= BASE_URL ?>/login.php" style="color:var(--primary); font-weight:600;">Sign In</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('registerBtn');
    const errorEl = document.getElementById('registerError');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';
    errorEl.style.display = 'none';

    const formData = new FormData(this);
    formData.append('action', 'user_register');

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
            btn.innerHTML = '<span>Create Account</span><i class="fas fa-arrow-right"></i>';
        }
    } catch(err) {
        errorEl.textContent = 'Something went wrong. Please try again.';
        errorEl.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = '<span>Create Account</span><i class="fas fa-arrow-right"></i>';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
