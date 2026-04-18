<?php
$pageTitle = 'My Account';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to continue', 'error');
}

$userId = getLoggedInId('user');
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

$orderCount = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?"); $orderCount->execute([$userId]); $orderCount = $orderCount->fetchColumn();
$wishlistCount2 = $pdo->prepare("SELECT COUNT(*) FROM wishlists WHERE user_id = ?"); $wishlistCount2->execute([$userId]); $wishlistCount2 = $wishlistCount2->fetchColumn();
$addressCount = $pdo->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ?"); $addressCount->execute([$userId]); $addressCount = $addressCount->fetchColumn();

// Recent orders
$recentOrders = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$recentOrders->execute([$userId]);
$recentOrders = $recentOrders->fetchAll();
?>

<div style="padding-top: clamp(80px, 12vw, 110px);"></div>

<div class="container" style="padding-bottom: 80px;">
    <!-- Profile Aesthetic Header -->
    <div style="background:var(--bg-dark); border-radius:var(--radius-lg); padding:clamp(30px, 6vw, 60px); color:white; margin-bottom:40px; position:relative; overflow:hidden; border:1px solid rgba(255,255,255,0.05);">
        <div style="position:absolute; top:-20px; right:-20px; font-size:180px; color:rgba(255,255,255,0.02); font-family:'Outfit'; font-weight:900; pointer-events:none; text-transform:uppercase;">Account</div>
        
        <div style="display:flex; align-items:center; gap:30px; position:relative; z-index:2; flex-wrap:wrap;">
            <div style="width:100px; height:100px; border-radius:var(--radius-full); background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-size:40px; font-weight:800; font-family:'Outfit'; color:white; flex-shrink:0;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div style="flex:1;">
                <div style="display:flex; align-items:center; gap:16px; margin-bottom:8px;">
                    <h1 style="color:white; margin:0; font-size:clamp(1.8rem, 4vw, 2.5rem); letter-spacing:-0.03em;"><?= sanitize($user['name']) ?></h1>
                </div>
                <div style="display:flex; gap:20px; color:rgba(255,255,255,0.5); font-size:14px; font-weight:600; letter-spacing:0.02em;">
                    <span><i class="far fa-envelope" style="margin-right:8px; color:var(--accent);"></i> <?= sanitize($user['email']) ?></span>
                    <span><i class="far fa-calendar-alt" style="margin-right:8px; color:var(--accent);"></i> Joined <?= date('M Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>
            <div style="display:flex; gap:12px;">
                <button onclick="userLogout()" class="btn btn-outline" style="border-color:rgba(255,255,255,0.2); color:white; padding:12px 24px; font-size:13px; text-transform:uppercase; letter-spacing:1px; font-weight:700;">
                    Logout Session
                </button>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:30px;">
        <!-- Left Column: Navigation & Stats -->
        <div style="display:flex; flex-direction:column; gap:30px;">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                <a href="<?= BASE_URL ?>/orders.php" style="background:var(--bg-soft); padding:30px; border-radius:var(--radius-lg); text-decoration:none; display:flex; flex-direction:column; gap:12px; transition:var(--transition); border:1px solid transparent;" onmouseover="this.style.borderColor='var(--primary)'; this.style.transform='translateY(-5px)'" onmouseout="this.style.borderColor='transparent'; this.style.transform='translateY(0)'">
                    <div style="width:40px; height:40px; border-radius:12px; background:var(--primary); color:white; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div>
                        <div style="font-size:28px; font-weight:800; color:var(--text-main); font-family:'Outfit';"><?= $orderCount ?></div>
                        <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;">Orders</div>
                    </div>
                </a>
                <a href="<?= BASE_URL ?>/wishlist.php" style="background:var(--bg-soft); padding:30px; border-radius:var(--radius-lg); text-decoration:none; display:flex; flex-direction:column; gap:12px; transition:var(--transition); border:1px solid transparent;" onmouseover="this.style.borderColor='var(--accent)'; this.style.transform='translateY(-5px)'" onmouseout="this.style.borderColor='transparent'; this.style.transform='translateY(0)'">
                    <div style="width:40px; height:40px; border-radius:12px; background:var(--accent); color:white; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div>
                        <div style="font-size:28px; font-weight:800; color:var(--text-main); font-family:'Outfit';"><?= $wishlistCount2 ?></div>
                        <div style="font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;">Wishlist</div>
                    </div>
                </a>
            </div>

            <div style="background:var(--white); border:1px solid var(--border-soft); border-radius:var(--radius-lg); padding:30px;">
                <h4 style="font-size:12px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:24px;">Global Navigation</h4>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <a href="<?= BASE_URL ?>/profile-edit.php" style="display:flex; align-items:center; justify-content:space-between; padding:16px; background:var(--bg-soft); border-radius:var(--radius-md); font-weight:700; font-size:14px; transition:var(--transition);" onmouseover="this.style.background='var(--primary)'; this.style.color='white'" onmouseout="this.style.background='var(--bg-soft)'; this.style.color='inherit'">
                        Edit Profile <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/addresses.php" style="display:flex; align-items:center; justify-content:space-between; padding:16px; background:var(--bg-soft); border-radius:var(--radius-md); font-weight:700; font-size:14px; transition:var(--transition);" onmouseover="this.style.background='var(--primary)'; this.style.color='white'" onmouseout="this.style.background='var(--bg-soft)'; this.style.color='inherit'">
                        Shipping Addresses <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/shop.php" style="display:flex; align-items:center; justify-content:space-between; padding:16px; background:var(--primary); color:white; border-radius:var(--radius-md); font-weight:700; font-size:14px;">
                        Explore Catalog <i class="fas fa-arrow-right" style="font-size:10px;"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Column: Recent Activity -->
        <div style="flex:1;">
            <div style="background:var(--white); border:1px solid var(--border-soft); border-radius:var(--radius-lg); padding:35px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:30px;">
                    <h3 style="margin:0; font-size:24px; font-family:'Outfit';">Recent Transactions</h3>
                    <a href="<?= BASE_URL ?>/orders.php" style="font-size:13px; font-weight:800; color:var(--primary); text-transform:uppercase; letter-spacing:1px;">View All &rarr;</a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <div style="text-align:center; padding:60px 20px; background:var(--bg-soft); border-radius:var(--radius-md);">
                        <i class="fas fa-shopping-bag" style="font-size:40px; color:var(--border); margin-bottom:20px;"></i>
                        <h4 style="font-size:18px; color:var(--text-main); margin-bottom:10px;">No Orders Found</h4>
                        <p style="font-size:14px; color:var(--text-muted); margin-bottom:24px;">Your transaction history is currently empty.</p>
                        <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <?php foreach ($recentOrders as $order): ?>
                        <a href="<?= BASE_URL ?>/orders.php#order-<?= $order['order_number'] ?>" style="display:flex; align-items:center; justify-content:space-between; padding:20px; background:var(--bg-soft); border-radius:var(--radius-md); text-decoration:none; transition:var(--transition); border:1px solid transparent;" onmouseover="this.style.borderColor='var(--border)'; this.style.background='white'" onmouseout="this.style.borderColor='transparent'; this.style.background='var(--bg-soft)'">
                            <div style="display:flex; align-items:center; gap:16px;">
                                <div style="width:50px; height:50px; border-radius:12px; background:white; display:flex; align-items:center; justify-content:center; color:var(--primary); font-size:20px; border:1px solid var(--border-soft);">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div>
                                    <div style="font-weight:800; color:var(--text-main); font-size:15px; font-family:'Outfit';">Order #<?= $order['order_number'] ?></div>
                                    <div style="font-size:12px; color:var(--text-muted); font-weight:600;"><?= date('D, d M Y', strtotime($order['created_at'])) ?></div>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-weight:900; color:var(--primary); font-size:16px; font-family:'Outfit'; mb-4"><?= formatPrice($order['final_amount']) ?></div>
                                <div style="margin-top:4px;"><?= statusBadge($order['status']) ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>

<script>
function userLogout() {
    if (confirm('Are you sure you want to logout?')) {
        const f = new FormData();
        f.append('action', 'logout');
        f.append('type', 'user');
        fetch(BASE_URL + '/ajax/auth.php', { method: 'POST', body: f })
            .then(() => window.location.href = BASE_URL);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
