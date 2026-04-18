<?php
$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to checkout', 'error');
}

$userId = getLoggedInId('user');

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.sale_price, p.vendor_id,
           pv.price as variant_price, pv.size, pv.color,
           v.name as vendor_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN vendors v ON p.vendor_id = v.id
    LEFT JOIN product_variants pv ON c.variant_id = pv.id
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    redirect(BASE_URL . '/cart.php', 'Your cart is empty', 'error');
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $price = $item['variant_price'] ?? $item['sale_price'] ?? $item['price'];
    $subtotal += $price * $item['quantity'];
}
$shippingCharge = $subtotal >= 1999 ? 0 : 99;
$total = $subtotal + $shippingCharge;

// Get user addresses
$addrStmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$addrStmt->execute([$userId]);
$addresses = $addrStmt->fetchAll();

// Get user info
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();
?>

<div style="padding-top: clamp(70px, 10vw, 90px);"></div>

<div class="container" style="padding: clamp(16px, 3vw, 32px) 0;">
    <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--gray-500);margin-bottom:20px;">
        <a href="<?= BASE_URL ?>" style="color:var(--gray-500);">Home</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <a href="<?= BASE_URL ?>/cart.php" style="color:var(--gray-500);">Cart</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <span style="color:var(--dark);">Checkout</span>
    </div>

    <h2 style="margin-bottom:20px;">Checkout</h2>

    <form id="checkoutForm">
        <div style="display:grid; grid-template-columns:1fr; gap:clamp(16px,3vw,24px);" class="checkout-grid">
            <!-- Shipping Info -->
            <div>
                <div class="card" style="margin-bottom:16px;">
                    <div class="card-body">
                        <h4 style="font-weight:700; margin-bottom:16px;"><i class="fas fa-map-marker-alt" style="color:var(--primary);"></i> Shipping Address</h4>
                        
                        <?php if (!empty($addresses)): ?>
                        <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:16px;">
                            <?php foreach ($addresses as $addr): ?>
                            <label style="display:flex; gap:12px; padding:12px; border:2px solid var(--gray-200); border-radius:var(--radius-md); cursor:pointer; transition:var(--transition-fast);" class="address-option">
                                <input type="radio" name="address_id" value="<?= $addr['id'] ?>" <?= $addr['is_default'] ? 'checked' : '' ?> style="margin-top:2px;">
                                <div>
                                    <div style="font-weight:600; font-size:14px;"><?= sanitize($addr['name']) ?> <span style="font-size:11px; background:var(--gray-100); padding:2px 8px; border-radius:var(--radius-full); font-weight:500;"><?= sanitize($addr['label']) ?></span></div>
                                    <div style="font-size:13px; color:var(--gray-500); margin-top:4px;"><?= sanitize($addr['address_line1']) ?>, <?= sanitize($addr['city']) ?>, <?= sanitize($addr['state']) ?> - <?= sanitize($addr['pincode']) ?></div>
                                    <div style="font-size:12px; color:var(--gray-500);">Phone: <?= sanitize($addr['phone']) ?></div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" onclick="document.getElementById('newAddressForm').style.display='block'" class="btn btn-outline btn-sm" style="margin-bottom:16px;">
                            <i class="fas fa-plus"></i> Add New Address
                        </button>
                        <?php endif; ?>

                        <div id="newAddressForm" style="<?= empty($addresses) ? '' : 'display:none;' ?>">
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="shipping_name" class="form-input" value="<?= sanitize($user['name']) ?>" <?= empty($addresses) ? 'required' : '' ?>>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone *</label>
                                    <input type="tel" name="shipping_phone" class="form-input" value="<?= sanitize($user['phone'] ?? '') ?>" <?= empty($addresses) ? 'required' : '' ?>>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Address *</label>
                                <textarea name="shipping_address" class="form-textarea" rows="2" <?= empty($addresses) ? 'required' : '' ?>></textarea>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="shipping_city" class="form-input" <?= empty($addresses) ? 'required' : '' ?>>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">State *</label>
                                    <input type="text" name="shipping_state" class="form-input" <?= empty($addresses) ? 'required' : '' ?>>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Pincode *</label>
                                    <input type="text" name="shipping_pincode" class="form-input" <?= empty($addresses) ? 'required' : '' ?>>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card">
                    <div class="card-body">
                        <h4 style="font-weight:700; margin-bottom:16px;"><i class="fas fa-credit-card" style="color:var(--primary);"></i> Payment Method</h4>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <label style="display:flex; align-items:center; gap:12px; padding:12px; border:2px solid var(--primary); border-radius:var(--radius-md); cursor:pointer; background:rgba(108,92,231,0.04);">
                                <input type="radio" name="payment_method" value="cod" checked>
                                <i class="fas fa-money-bill-wave" style="font-size:20px; color:var(--success);"></i>
                                <div><div style="font-weight:600; font-size:14px;">Cash on Delivery</div><div style="font-size:12px; color:var(--gray-500);">Pay when you receive your order</div></div>
                            </label>
                            <label style="display:flex; align-items:center; gap:12px; padding:12px; border:2px solid var(--gray-200); border-radius:var(--radius-md); cursor:pointer; opacity:0.6;">
                                <input type="radio" name="payment_method" value="online" disabled>
                                <i class="fas fa-globe" style="font-size:20px; color:var(--primary);"></i>
                                <div><div style="font-weight:600; font-size:14px;">Online Payment</div><div style="font-size:12px; color:var(--gray-500);">Coming soon</div></div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top:16px;">
                    <label class="form-label">Order Notes (Optional)</label>
                    <textarea name="notes" class="form-textarea" rows="2" placeholder="Any special instructions..."></textarea>
                </div>
            </div>

            <!-- Order Summary -->
            <div>
                <div class="card" style="position:sticky; top:80px;">
                    <div class="card-body">
                        <h4 style="font-weight:700; margin-bottom:16px;">Order Summary</h4>
                        <div style="display:flex; flex-direction:column; gap:10px; padding-bottom:16px; border-bottom:1px solid var(--gray-200); max-height:300px; overflow-y:auto;">
                            <?php foreach ($cartItems as $item):
                                $unitPrice = $item['variant_price'] ?? $item['sale_price'] ?? $item['price'];
                                $productImage = getProductImage($pdo, $item['product_id']);
                            ?>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <img src="<?= $productImage ?>" style="width:48px; height:48px; object-fit:cover; border-radius:var(--radius-sm); flex-shrink:0;">
                                <div style="flex:1; min-width:0;">
                                    <div style="font-size:13px; font-weight:500; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= sanitize($item['name']) ?></div>
                                    <div style="font-size:11px; color:var(--gray-500);">Qty: <?= $item['quantity'] ?></div>
                                </div>
                                <div style="font-size:13px; font-weight:600; white-space:nowrap;"><?= formatPrice($unitPrice * $item['quantity']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:8px; padding:12px 0; border-bottom:1px solid var(--gray-200);">
                            <div style="display:flex; justify-content:space-between; font-size:14px;"><span style="color:var(--gray-500);">Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
                            <div style="display:flex; justify-content:space-between; font-size:14px;"><span style="color:var(--gray-500);">Shipping</span><span style="color:<?= $shippingCharge == 0 ? 'var(--success)' : 'inherit' ?>"><?= $shippingCharge == 0 ? 'FREE' : formatPrice($shippingCharge) ?></span></div>
                        </div>
                        <div style="display:flex; justify-content:space-between; padding:16px 0; font-size:clamp(16px,2vw,18px); font-weight:700;">
                            <span>Total</span><span style="color:var(--primary);"><?= formatPrice($total) ?></span>
                        </div>

                        <div id="checkoutError" style="color:var(--danger); font-size:13px; margin-bottom:12px; display:none;"></div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg" id="placeOrderBtn">
                            <i class="fas fa-lock"></i> Place Order - <?= formatPrice($total) ?>
                        </button>
                        <p style="text-align:center; font-size:11px; color:var(--gray-500); margin-top:8px;">
                            <i class="fas fa-shield-alt"></i> Your payment information is secure
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
@media(min-width:768px) {
    .checkout-grid { grid-template-columns: 1fr 380px !important; }
}
.address-option:has(input:checked) { border-color: var(--primary) !important; background: rgba(108,92,231,0.04); }
</style>

<script>
document.getElementById('checkoutForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('placeOrderBtn');
    const errorEl = document.getElementById('checkoutError');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Placing Order...';
    errorEl.style.display = 'none';

    const formData = new FormData(this);
    formData.append('action', 'place_order');

    try {
        const res = await fetch(BASE_URL + '/ajax/orders.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            Toast.show(data.message, 'success');
            setTimeout(() => window.location.href = BASE_URL + '/orders.php', 1000);
        } else {
            errorEl.textContent = data.message;
            errorEl.style.display = 'block';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock"></i> Place Order';
        }
    } catch(err) {
        errorEl.textContent = 'Something went wrong';
        errorEl.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-lock"></i> Place Order';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
