<?php
$pageTitle = 'Wishlist';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn('user')) {
    redirect(BASE_URL . '/login.php', 'Please login to view wishlist', 'error');
}

$userId = getLoggedInId('user');
$stmt = $pdo->prepare("SELECT w.id as wishlist_id, p.*, v.name as vendor_name FROM wishlists w JOIN products p ON w.product_id = p.id JOIN vendors v ON p.vendor_id = v.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();
?>

<!-- Redesigned Wishlist Layout -->
<div class="shop-hero">
    <div class="container animate-on-scroll">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>">Home</a>
            <i class="fas fa-chevron-right"></i>
            <span>Wishlist</span>
        </div>
        <h1>My Favorites (<?= count($wishlistItems) ?>)</h1>
    </div>
</div>

<div class="container" style="padding-bottom: 120px;">
    <?php if (empty($wishlistItems)): ?>
        <div class="empty-state animate-on-scroll">
            <div class="empty-icon"><i class="far fa-heart"></i></div>
            <h3>Your wishlist is empty</h3>
            <p>Explore our collections and save your favorite items for later.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Discover Trends</a>
        </div>
    <?php else: ?>
        <div class="products-grid animate-on-scroll">
            <?php foreach ($wishlistItems as $product):
                $productImage = getProductImage($pdo, $product['id']);
                $discount = $product['sale_price'] ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;
            ?>
            <div id="wish_<?= $product['wishlist_id'] ?>">
                <div class="product-card-editorial">
                    <a href="<?= BASE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="pe-img-wrap">
                        <img src="<?= $productImage ?>" alt="<?= sanitize($product['name']) ?>" loading="lazy">
                        <button class="remove-wish-btn" onclick="event.preventDefault(); removeWishlistItem(<?= $product['id'] ?>, <?= $product['wishlist_id'] ?>)" title="Remove">
                            <i class="fas fa-times"></i>
                        </button>
                        <?php if ($discount > 0): ?>
                            <div class="pe-tag" style="background:var(--accent); color:white; border:none; padding:4px 10px; border-radius:4px;">-<?= $discount ?>%</div>
                        <?php endif; ?>
                    </a>
                    <div class="pe-content">
                        <h3><?= sanitize($product['name']) ?></h3>
                        <div class="pe-footer">
                            <span class="pe-price"><?= formatPrice($product['sale_price'] ?? $product['price']) ?></span>
                            <div class="pe-plus" onclick="event.preventDefault(); Cart.add(<?= $product['id'] ?>)" title="Add to Bag">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                        </div>
                   </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.remove-wish-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 32px;
    height: 32px;
    border-radius: var(--radius-full);
    background: white;
    box-shadow: var(--shadow-sm);
    border: none;
    cursor: pointer;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    color: var(--text-main);
    transition: var(--transition-fast);
}

.remove-wish-btn:hover {
    background: var(--accent);
    color: white;
    transform: rotate(90deg);
}
</style>

<script>
async function removeWishlistItem(productId, wishlistId) {
    if (typeof Wishlist !== 'undefined') {
        const res = await Wishlist.toggle(productId);
        document.getElementById('wish_' + wishlistId)?.remove();
        // Reload page if no items left to show empty state
        if (document.querySelectorAll('.product-card-editorial').length === 0) {
            window.location.reload();
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


<script>
async function removeWishlistItem(productId, wishlistId) {
    await Wishlist.toggle(productId);
    document.getElementById('wish_' + wishlistId)?.remove();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
