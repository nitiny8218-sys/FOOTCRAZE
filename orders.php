<?php
$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to view orders', 'error');
}

$userId = getLoggedInId('user');
$orders = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders->execute([$userId]);
$orders = $orders->fetchAll();
?>

<div style="padding-top: clamp(80px, 12vw, 110px);"></div>

<div class="container" style="padding-bottom: 100px;">
    <!-- Minimalist Breadcrumbs -->
    <div style="display:flex; align-items:center; gap:12px; font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:40px;">
        <a href="<?= BASE_URL ?>" style="transition:var(--transition-fast);">Discovery</a>
        <i class="fas fa-chevron-right" style="font-size:8px; opacity:0.5;"></i>
        <a href="<?= BASE_URL ?>/account.php" style="transition:var(--transition-fast);">Account</a>
        <i class="fas fa-chevron-right" style="font-size:8px; opacity:0.5;"></i>
        <span style="color:var(--primary);">Orders Manifest</span>
    </div>

    <div style="margin-bottom:50px;">
        <h1 style="font-size:clamp(2rem, 5vw, 3.5rem); letter-spacing:-0.04em; margin:0 0 10px 0;">Order History</h1>
        <p style="font-size:16px; color:var(--text-muted);">Manage and track your premium footwear acquisitions.</p>
    </div>

    <?php if (empty($orders)): ?>
        <div style="text-align:center; padding:100px 20px; background:var(--bg-soft); border-radius:var(--radius-lg); border:2px dashed var(--border);">
            <div style="width:80px; height:80px; background:white; border-radius:var(--radius-full); display:flex; align-items:center; justify-content:center; margin:0 auto 30px; font-size:32px; color:var(--border);">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <h2 style="font-size:24px; margin-bottom:12px;">The Archive is Empty</h2>
            <p style="color:var(--text-muted); margin-bottom:30px; max-width:400px; margin-left:auto; margin-right:auto;">You haven't initiated any transactions yet. Our latest collection is waiting for you.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary btn-lg">Explore Collection</a>
        </div>
    <?php else: ?>
    <div style="display:flex; flex-direction:column; gap:30px;">
        <?php foreach ($orders as $order):
            $itemsStmt = $pdo->prepare("SELECT oi.*, p.name, p.slug FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $itemsStmt->execute([$order['id']]);
            $items = $itemsStmt->fetchAll();
        ?>
        <div id="order-<?= $order['order_number'] ?>" style="background:var(--white); border:1px solid var(--border-soft); border-radius:var(--radius-lg); overflow:hidden; transition:var(--transition);" onmouseover="this.style.borderColor='var(--primary)'; this.style.boxShadow='var(--shadow-md)'" onmouseout="this.style.borderColor='var(--border-soft)'; this.style.boxShadow='none'">
            <!-- Order Meta Header -->
            <div style="background:var(--bg-soft); padding:25px 35px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:20px; border-bottom:1px solid var(--border-soft);">
                <div style="display:flex; gap:40px; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Reference ID</div>
                        <div style="font-weight:900; font-family:'Outfit'; font-size:18px; color:var(--text-main);">#<?= $order['order_number'] ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Transaction Date</div>
                        <div style="font-weight:700; color:var(--text-main); font-size:14px;"><?= date('d F Y', strtotime($order['created_at'])) ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Total Settlement</div>
                        <div style="font-weight:900; color:var(--primary); font-family:'Outfit',sans-serif; font-size:16px;"><?= formatPrice($order['final_amount']) ?></div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:16px;">
                    <?= statusBadge($order['status']) ?>
                    <a href="<?= BASE_URL ?>/order-details.php?id=<?= $order['id'] ?>" class="btn btn-outline" style="padding:10px 20px; font-size:12px; border-radius:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Manifest details</a>
                </div>
            </div>

            <div style="padding:35px;">
                <!-- Order Items Grid -->
                <div style="display:flex; flex-direction:column; gap:24px; margin-bottom:35px;">
                    <?php foreach ($items as $item): 
                        $itemImage = getProductImage($pdo, $item['product_id']);
                    ?>
                    <div style="display:flex; gap:24px; align-items:center; position:relative;">
                        <div style="width:100px; height:100px; border-radius:var(--radius-md); overflow:hidden; background:var(--bg-soft); border:1px solid var(--border-soft); flex-shrink:0;">
                            <img src="<?= $itemImage ?>" style="width:100px; height:100px; object-fit:cover; transition:var(--transition);" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                        </div>
                        <div style="flex:1; min-width:0;">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= $item['slug'] ?>" style="font-size:18px; font-weight:800; color:var(--text-main); font-family:'Outfit'; display:block; margin-bottom:6px; transition:var(--transition-fast);" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-main)'"><?= sanitize($item['name']) ?></a>
                            <div style="display:flex; gap:16px; font-size:13px; font-weight:600; color:var(--text-muted);">
                                <span>Quantity: <span style="color:var(--text-main);"><?= $item['quantity'] ?></span></span>
                                <span>Unit Price: <span style="color:var(--text-main);"><?= formatPrice($item['price']) ?></span></span>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-weight:900; font-family:'Outfit'; font-size:18px; color:var(--text-main);"><?= formatPrice($item['total']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Footer details row -->
                <div style="display:flex; align-items:flex-end; justify-content:space-between; flex-wrap:wrap; gap:30px; border-top:1px solid var(--border-soft); padding-top:35px;">
                    <div style="max-width:400px;">
                        <div style="font-size:10px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:12px;">Shipping Destination</div>
                        <div style="font-size:14px; font-weight:700; color:var(--text-main); line-height:1.6; display:flex; gap:12px;">
                            <i class="fas fa-map-marker-alt" style="color:var(--accent); margin-top:4px;"></i>
                            <span>
                                <?= sanitize($order['shipping_name']) ?><br>
                                <span style="font-weight:500; color:var(--text-muted);"><?= sanitize($order['shipping_address']) ?>, <?= sanitize($order['shipping_city']) ?> - <?= sanitize($order['shipping_pincode']) ?></span>
                            </span>
                        </div>
                    </div>

                    <!-- Progress Visualization -->
                    <div style="flex:1; max-width:500px;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                            <div style="font-size:10px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px;">Order Trajectory</div>
                            <div style="font-size:11px; font-weight:700; color:var(--primary); text-transform:uppercase; letter-spacing:1px;"><?= ucfirst($order['status']) ?></div>
                        </div>
                        <div style="display:flex; gap:6px;">
                            <?php
                            $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                            $currentIdx = array_search($order['status'], $statuses);
                            if ($order['status'] === 'cancelled' || $order['status'] === 'returned') $currentIdx = -1;
                            foreach ($statuses as $i => $s):
                                $isActive = $i <= $currentIdx;
                                $isCurrent = $i === $currentIdx;
                            ?>
                            <div style="flex:1; height:4px; background:<?= $isActive ? 'var(--primary)' : 'var(--border-soft)' ?>; border-radius:2px; position:relative;">
                                <?php if($isCurrent): ?>
                                    <div style="position:absolute; top:-4px; left:0; width:12px; height:12px; background:var(--primary); border-radius:50%; border:3px solid white; box-shadow:0 0 0 1px var(--primary);"></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
