<?php
$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to view your cart', 'error');
}

$userId = getLoggedInId('user');
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, c.variant_id,
           p.id as product_id, p.name, p.slug, p.price, p.sale_price, p.stock,
           pv.size, pv.color, pv.price as variant_price, pv.stock as variant_stock,
           v.name as vendor_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN vendors v ON p.vendor_id = v.id
    LEFT JOIN product_variants pv ON c.variant_id = pv.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$subtotal = 0;
foreach ($cartItems as $item) {
    $price = $item['variant_price'] ?? $item['sale_price'] ?? $item['price'];
    $subtotal += $price * $item['quantity'];
}

$shippingCharge = $subtotal >= 1999 ? 0 : 99;
$total = $subtotal + $shippingCharge;
?>

<div style="padding-top: clamp(70px, 10vw, 90px);"></div>

<div class="container" style="padding: clamp(16px, 3vw, 32px) 0;">
    <!-- Breadcrumb -->
    <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--gray-500);margin-bottom:20px;">
        <a href="<?= BASE_URL ?>" style="color:var(--gray-500);">Home</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <span style="color:var(--dark);">Shopping Cart</span>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h3>Your Cart is Empty</h3>
            <p>Looks like you haven't added any products yet.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>
    <div style="display:grid; grid-template-columns:1fr; gap:clamp(16px,3vw,24px);" class="cart-page-grid">
        <!-- Cart Items -->
        <div>
            <h2 style="margin-bottom:16px; font-size:clamp(1.2rem,3vw,1.5rem);">Shopping Cart (<?= count($cartItems) ?> items)</h2>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($cartItems as $item):
                    $unitPrice = $item['variant_price'] ?? $item['sale_price'] ?? $item['price'];
                    $lineTotal = $unitPrice * $item['quantity'];
                    $productImage = getProductImage($pdo, $item['product_id']);
                ?>
                <div class="card" id="cartItem_<?= $item['cart_id'] ?>">
                    <div class="card-body" style="display:flex; gap:clamp(12px,2vw,16px); align-items:start;">
                        <a href="<?= BASE_URL ?>/product.php?slug=<?= $item['slug'] ?>">
                            <img src="<?= $productImage ?>" alt="<?= sanitize($item['name']) ?>" style="width:clamp(80px,18vw,100px); height:clamp(80px,18vw,100px); object-fit:cover; border-radius:var(--radius-md); flex-shrink:0;">
                        </a>
                        <div style="flex:1; min-width:0;">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= $item['slug'] ?>" style="font-weight:600; font-size:clamp(14px,1.8vw,16px); color:var(--dark); display:block; margin-bottom:4px;"><?= sanitize($item['name']) ?></a>
                            <div style="font-size:12px; color:var(--gray-500); margin-bottom:4px;">Sold by: <?= sanitize($item['vendor_name']) ?></div>
                            <?php if ($item['size'] || $item['color']): ?>
                            <div style="font-size:12px; color:var(--gray-500); margin-bottom:8px;">
                                <?php if($item['size']): ?>Size: <?= $item['size'] ?><?php endif; ?>
                                <?php if($item['color']): ?> | Color: <?= $item['color'] ?><?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <div style="font-size:clamp(16px,2vw,18px); font-weight:700; color:var(--primary); margin-bottom:8px;"><?= formatPrice($unitPrice) ?></div>
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div class="cart-qty-control">
                                    <button onclick="updateCartQty(<?= $item['cart_id'] ?>, <?= $item['quantity'] - 1 ?>)">−</button>
                                    <span><?= $item['quantity'] ?></span>
                                    <button onclick="updateCartQty(<?= $item['cart_id'] ?>, <?= $item['quantity'] + 1 ?>)">+</button>
                                </div>
                                <button onclick="removeCartItem(<?= $item['cart_id'] ?>)" style="background:none; border:none; color:var(--danger); cursor:pointer; font-size:13px; font-weight:500;">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            </div>
                        </div>
                        <div style="text-align:right; font-weight:700; font-size:clamp(14px,1.8vw,16px); white-space:nowrap;">
                            <?= formatPrice($lineTotal) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Order Summary -->
        <div>
            <div class="card" style="position:sticky; top:80px;">
                <div class="card-body">
                    <h4 style="font-weight:700; margin-bottom:16px;">Order Summary</h4>
                    <div style="display:flex; flex-direction:column; gap:12px; padding-bottom:16px; border-bottom:1px solid var(--gray-200);">
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="color:var(--gray-500);">Subtotal</span>
                            <span style="font-weight:600;"><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="color:var(--gray-500);">Shipping</span>
                            <span style="font-weight:600; color:<?= $shippingCharge == 0 ? 'var(--success)' : 'var(--dark)' ?>;"><?= $shippingCharge == 0 ? 'FREE' : formatPrice($shippingCharge) ?></span>
                        </div>
                        <?php if ($shippingCharge > 0): ?>
                        <div style="font-size:12px; color:var(--success); background:rgba(0,184,148,0.08); padding:6px 10px; border-radius:var(--radius-sm);">
                            <i class="fas fa-truck"></i> Add Rs. <?= number_format(1999 - $subtotal, 2) ?> more for free shipping
                        </div>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:16px 0; font-size:clamp(16px,2vw,18px); font-weight:700;">
                        <span>Total</span>
                        <span style="color:var(--primary);"><?= formatPrice($total) ?></span>
                    </div>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block btn-lg">
                        Proceed to Checkout <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/shop.php" style="display:block; text-align:center; margin-top:12px; color:var(--primary); font-size:14px; font-weight:500;">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
@media(min-width:768px) {
    .cart-page-grid { grid-template-columns: 1fr 360px !important; }
}
</style>

<script>
async function updateCartQty(cartId, qty) {
    const data = await Cart.update(cartId, qty);
    if (data && data.success) location.reload();
}
async function removeCartItem(cartId) {
    const data = await Cart.remove(cartId);
    if (data && data.success) location.reload();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
