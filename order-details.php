<?php
$pageTitle = 'Order Details';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to view order details', 'error');
}

$orderId = (int)($_GET['id'] ?? 0);
$userId = getLoggedInId('user');

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    echo '<div class="container" style="padding:100px 20px; text-align:center;">
            <h2 style="font-family:\'Outfit\';">Order Manifest Not Found</h2>
            <p>The requested transaction record could not be located in our archives.</p>
            <a href="'.BASE_URL.'/orders.php" class="btn btn-primary" style="margin-top:20px;">Return to History</a>
          </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch items
$itemsStmt = $pdo->prepare("SELECT oi.*, p.name, p.slug, v.name as vendor_name 
                            FROM order_items oi 
                            JOIN products p ON oi.product_id = p.id 
                            JOIN vendors v ON oi.vendor_id = v.id
                            WHERE oi.order_id = ?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();
?>

<div style="padding-top: clamp(80px, 12vw, 110px);"></div>

<div class="container" style="padding-bottom: 100px;">
    <!-- Minimalist Breadcrumbs -->
    <div style="display:flex; align-items:center; gap:12px; font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:40px;">
        <a href="<?= BASE_URL ?>" style="transition:var(--transition-fast);">Discovery</a>
        <i class="fas fa-chevron-right" style="font-size:8px; opacity:0.5;"></i>
        <a href="<?= BASE_URL ?>/account.php" style="transition:var(--transition-fast);">Account</a>
        <i class="fas fa-chevron-right" style="font-size:8px; opacity:0.5;"></i>
        <a href="<?= BASE_URL ?>/orders.php" style="transition:var(--transition-fast);">Orders</a>
        <i class="fas fa-chevron-right" style="font-size:8px; opacity:0.5;"></i>
        <span style="color:var(--primary);">Manifest #<?= $order['order_number'] ?></span>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:50px; flex-wrap:wrap; gap:20px;">
        <div>
            <h1 style="font-size:clamp(2rem, 5vw, 3.5rem); letter-spacing:-0.04em; margin:0 0 10px 0;">Order Manifest</h1>
            <p style="font-size:16px; color:var(--text-muted);">Detailed breakdown of your acquisition on <?= date('d F Y', strtotime($order['created_at'])) ?></p>
        </div>
        <div style="display:flex; gap:12px;">
            <button onclick="window.print()" class="btn btn-outline" style="padding:12px 24px; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:1px;">
                <i class="fas fa-print" style="margin-right:8px;"></i> Print Invoice
            </button>
            <?php if($order['status'] === 'pending'): ?>
                <button onclick="cancelOrder(<?= $order['id'] ?>)" class="btn btn-outline" style="border-color:var(--accent); color:var(--accent); padding:12px 24px; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:1px;">
                    Cancel Order
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap:40px;">
        <!-- Left Column: Items and Status -->
        <div style="display:flex; flex-direction:column; gap:40px;">
            <!-- Order Trajectory Card -->
            <div style="background:var(--bg-dark); border-radius:var(--radius-lg); padding:40px; color:white; border:1px solid rgba(255,255,255,0.05);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
                    <h3 style="color:white; margin:0; font-family:'Outfit';">Current Trajectory</h3>
                    <?= statusBadge($order['status']) ?>
                </div>

                <div style="display:flex; flex-direction:column; gap:24px; position:relative;">
                    <?php
                    $statuses = [
                        'pending' => ['label' => 'Order Initiated', 'icon' => 'fas fa-receipt'],
                        'confirmed' => ['label' => 'Payment Verified', 'icon' => 'fas fa-check-shield'],
                        'processing' => ['label' => 'Packaging Phase', 'icon' => 'fas fa-box-open'],
                        'shipped' => ['label' => 'In Transit', 'icon' => 'fas fa-truck-fast'],
                        'delivered' => ['label' => 'Arrival Complete', 'icon' => 'fas fa-house-chimney-check']
                    ];
                    $currentIdx = array_search($order['status'], array_keys($statuses));
                    if ($order['status'] === 'cancelled' || $order['status'] === 'returned') $currentIdx = -1;
                    
                    $i = 0;
                    foreach ($statuses as $key => $s):
                        $isActive = $i <= $currentIdx;
                        $isCurrent = $i === $currentIdx;
                    ?>
                    <div style="display:flex; gap:20px; align-items:center; position:relative; z-index:2;">
                        <div style="width:40px; height:40px; border-radius:50%; background:<?= $isActive ? 'var(--accent)' : 'rgba(255,255,255,0.05)' ?>; display:flex; align-items:center; justify-content:center; color:white; font-size:16px; transition:var(--transition);">
                            <i class="<?= $s['icon'] ?>"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-family:'Outfit'; font-size:15px; color:<?= $isActive ? 'white' : 'rgba(255,255,255,0.3)' ?>;"><?= $s['label'] ?></div>
                            <?php if($isActive): ?>
                                <div style="font-size:12px; color:rgba(255,255,255,0.5); font-weight:600;"><?= $isCurrent ? 'Current Status' : 'Completed' ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if($i < count($statuses)-1): ?>
                        <div style="position:absolute; left:20px; top:<?= ($i*64)+40 ?>px; width:2px; height:24px; background:<?= ($i < $currentIdx) ? 'var(--accent)' : 'rgba(255,255,255,0.05)' ?>; z-index:1;"></div>
                    <?php endif; ?>
                    <?php $i++; endforeach; ?>
                </div>
            </div>

            <!-- Items Manifest Card -->
            <div style="background:white; border:1px solid var(--border-soft); border-radius:var(--radius-lg); padding:40px;">
                <h3 style="font-family:'Outfit'; margin-bottom:30px;">Articles Managed</h3>
                <div style="display:flex; flex-direction:column; gap:24px;">
                    <?php foreach ($items as $item): 
                        $itemImage = getProductImage($pdo, $item['product_id']);
                    ?>
                    <div style="display:flex; gap:24px; align-items:center;">
                        <div style="width:100px; height:100px; border-radius:var(--radius-md); overflow:hidden; background:var(--bg-soft); border:1px solid var(--border-soft);">
                            <img src="<?= $itemImage ?>" style="width:100px; height:100px; object-fit:cover;">
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:10px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;"><?= sanitize($item['vendor_name']) ?></div>
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= $item['slug'] ?>" style="font-size:18px; font-weight:800; color:var(--text-main); font-family:'Outfit'; display:block; margin-bottom:4px;"><?= sanitize($item['name']) ?></a>
                            <div style="font-size:13px; font-weight:600; color:var(--text-muted);">
                                <?= $item['quantity'] ?> units &times; <?= formatPrice($item['price']) ?>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-weight:900; font-family:'Outfit'; font-size:18px; color:var(--text-main);"><?= formatPrice($item['total']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Shipping & Settlement -->
        <div style="display:flex; flex-direction:column; gap:40px;">
            <!-- Shipping Logistics -->
            <div style="background:white; border:1px solid var(--border-soft); border-radius:var(--radius-lg); padding:40px;">
                <h3 style="font-family:'Outfit'; margin-bottom:30px;">Logistics & Destination</h3>
                
                <div style="display:flex; flex-direction:column; gap:24px;">
                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:12px;">Recipient Authority</div>
                        <div style="display:flex; gap:16px; align-items:flex-start;">
                            <div style="width:40px; height:40px; border-radius:12px; background:var(--bg-soft); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <div style="font-weight:800; font-size:16px; color:var(--text-main); font-family:'Outfit';"><?= sanitize($order['shipping_name']) ?></div>
                                <div style="font-size:13px; color:var(--text-muted); font-weight:600;"><?= sanitize($order['shipping_phone']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:12px;">Global Destination Address</div>
                        <div style="display:flex; gap:16px; align-items:flex-start;">
                            <div style="width:40px; height:40px; border-radius:12px; background:var(--bg-soft); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas fa-map-location-dot"></i>
                            </div>
                            <div style="font-size:14px; color:var(--text-main); font-weight:700; line-height:1.6;">
                                <?= sanitize($order['shipping_address']) ?>,<br>
                                <?= sanitize($order['shipping_city']) ?>, <?= sanitize($order['shipping_state']) ?> - <?= sanitize($order['shipping_pincode']) ?>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:12px;">Payment Orchestration</div>
                        <div style="display:flex; gap:16px; align-items:center;">
                            <div style="width:40px; height:40px; border-radius:12px; background:var(--bg-soft); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas <?= $order['payment_method'] === 'cod' ? 'fa-hand-holding-dollar' : 'fa-credit-card' ?>"></i>
                            </div>
                            <div>
                                <div style="font-weight:800; font-size:14px; text-transform:uppercase;"><?= $order['payment_method'] === 'cod' ? 'Collection on Delivery' : 'Online Transaction' ?></div>
                                <div style="font-size:12px; font-weight:700; color:<?= $order['payment_status'] === 'paid' ? 'var(--success)' : 'var(--accent)' ?>;"><?= strtoupper($order['payment_status']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settlement breakdown -->
            <div style="background:var(--bg-soft); border-radius:var(--radius-lg); padding:40px; border:1px solid var(--border-soft);">
                <h3 style="font-family:'Outfit'; margin-bottom:30px;">Settlement Breakdown</h3>
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div style="display:flex; justify-content:space-between; font-weight:600; font-size:14px; color:var(--text-muted);">
                        <span>Subtotal Valuation</span>
                        <span style="color:var(--text-main);"><?= formatPrice($order['total_amount']) ?></span>
                    </div>
                    <?php if($order['discount_amount'] > 0): ?>
                    <div style="display:flex; justify-content:space-between; font-weight:600; font-size:14px; color:var(--accent);">
                        <span>Promotional Concession</span>
                        <span>-<?= formatPrice($order['discount_amount']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between; font-weight:600; font-size:14px; color:var(--text-muted);">
                        <span>Logistics Expenditure</span>
                        <span style="color:var(--text-main);"><?= $order['shipping_amount'] > 0 ? formatPrice($order['shipping_amount']) : 'FREE' ?></span>
                    </div>
                    <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:flex-end;">
                        <span style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Grand Total Liquidation</span>
                        <span style="font-size:32px; font-weight:900; font-family:'Outfit'; color:var(--primary);"><?= formatPrice($order['final_amount']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function cancelOrder(id) {
    if(!confirm('Are you certain you wish to terminate this acquisition manifest? This action is irreversible.')) return;
    const f=new FormData(); f.append('action','cancel_order'); f.append('order_id',id);
    const res=await fetch(BASE_URL+'/ajax/orders.php',{method:'POST',body:f});
    const data=await res.json();
    Toast.show(data.message,data.success?'success':'error');
    if(data.success) setTimeout(()=>location.reload(),800);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
