<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Get vendor ID
$vendorId = (int) ($_GET['id'] ?? 0);

if (!$vendorId) {
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

// Fetch vendor details
$stmt = $pdo->prepare("SELECT * FROM vendors WHERE id = ? AND status = 'approved'");
$stmt->execute([$vendorId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    $pageTitle = 'Vendor Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container" style="padding:120px 0 60px;"><div class="empty-state"><i class="fas fa-store-slash"></i><h3>Vendor Not Found</h3><p>The vendor you are looking for does not exist or is not currently active.</p><a href="' . BASE_URL . '/shop.php" class="btn btn-primary">Browse All Vendors</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch vendor products
$prodStmt = $pdo->prepare("SELECT p.*, cat.name as category_name 
                           FROM products p 
                           JOIN categories cat ON p.category_id = cat.id 
                           WHERE p.vendor_id = ? AND p.status = 'active' 
                           ORDER BY p.created_at DESC");
$prodStmt->execute([$vendorId]);
$products = $prodStmt->fetchAll();

$pageTitle = $vendor['name'] . ' Store';
$pageDescription = $vendor['description'] ?: 'Shop exclusive collection from ' . $vendor['name'];
require_once __DIR__ . '/includes/header.php';

// Paths for logo and banner
$vendorLogo = $vendor['logo'] ? VENDOR_UPLOAD_URL . '/' . $vendor['logo'] : 'https://ui-avatars.com/api/?name=' . urlencode($vendor['name']) . '&size=200&background=1A1A1A&color=fff';
$vendorBanner = $vendor['banner'] ? BANNER_UPLOAD_URL . '/' . $vendor['banner'] : 'https://images.unsplash.com/photo-1556740738-b6a63e27c4df?w=1600&q=80';
?>

<div style="padding-top: clamp(60px, 8vw, 80px);"></div>

<!-- Vendor Hero Section -->
<section class="vendor-hero" style="position:relative; overflow:hidden;">
    <div class="vendor-banner" style="height:350px; position:relative;">
        <img src="<?= $vendorBanner ?>" alt="<?= sanitize($vendor['name']) ?> Banner" style="width:100%; height:100%; object-fit:cover; filter: brightness(0.7);">
        <div style="position:absolute; bottom:0; left:0; right:0; height:150px; background:linear-gradient(to top, rgba(0,0,0,0.8), transparent);"></div>
    </div>
    
    <div class="container" style="position:relative; margin-top:-100px; padding-bottom:60px; z-index:10;">
        <div class="vendor-profile-card" style="background:white; padding:clamp(20px, 4vw, 40px); border-radius:var(--radius-lg); box-shadow:var(--shadow-lg); display:flex; gap:30px; align-items:flex-end; flex-wrap:wrap;">
            <div class="vendor-logo-wrap" style="width:160px; height:160px; border-radius:var(--radius-md); overflow:hidden; border:5px solid white; box-shadow:var(--shadow-soft); margin-top:-100px; background:white;">
                <img src="<?= $vendorLogo ?>" alt="<?= sanitize($vendor['name']) ?> Logo" style="width:100%; height:100%; object-fit:cover;">
            </div>
            
            <div class="vendor-info-details" style="flex:1; min-width:300px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
                    <div>
                        <h1 style="font-size:clamp(1.8rem, 4vw, 2.5rem); margin:0; line-height:1.2; font-weight:800;"><?= sanitize($vendor['name']) ?></h1>
                        <p style="color:var(--gray-500); display:flex; align-items:center; gap:8px; margin-top:8px;">
                            <i class="fas fa-map-marker-alt" style="color:var(--primary);"></i> <?= sanitize($vendor['address'] ?: 'Global Partner') ?>
                        </p>
                    </div>
                    <div style="display:flex; gap:12px;">
                        <a href="mailto:<?= $vendor['email'] ?>" class="btn btn-outline" title="Contact Email">
                            <i class="far fa-envelope"></i>
                        </a>
                        <?php if ($vendor['phone']): ?>
                        <a href="tel:<?= $vendor['phone'] ?>" class="btn btn-outline" title="Call Vendor">
                            <i class="fas fa-phone"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div style="margin-top:24px; max-width:800px;">
                    <p style="color:var(--dark-light); line-height:1.6; font-size:15px;"><?= nl2br(sanitize($vendor['description'] ?: 'No description available for this vendor.')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Vendor Products Section -->
<section class="container" style="padding-bottom:120px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:40px; border-bottom:1px solid var(--border-soft); padding-bottom:20px;">
        <h2 style="font-size:1.8rem; font-weight:700;">Articles from this Vendor</h2>
        <span style="background:var(--bg-soft); padding:6px 16px; border-radius:var(--radius-full); font-size:14px; font-weight:600; color:var(--primary);">
            <?= count($products) ?> Products Found
        </span>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h3>No Products Yet</h3>
            <p>This vendor hasn't listed any products yet. Check back soon!</p>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): 
                $productImage = getProductImage($pdo, $product['id']);
                $discount = $product['sale_price'] ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;
            ?>
                <div class="product-card-editorial">
                    <a href="<?= BASE_URL ?>/product.php?slug=<?= $product['slug'] ?>" style="display:block; text-decoration:none; color:inherit;">
                        <div class="pe-img-wrap">
                            <img src="<?= $productImage ?>" alt="<?= sanitize($product['name']) ?>" loading="lazy">
                            <?php if ($discount > 0): ?>
                                <div class="pe-tag" style="background:var(--accent); color:white; border:none; padding:4px 10px; border-radius:4px;">-<?= $discount ?>%</div>
                            <?php endif; ?>
                        </div>
                        <div class="pe-content">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
                                <span style="font-size:12px; text-transform:uppercase; letter-spacing:0.05em; color:var(--gray-500); font-weight:700;"><?= sanitize($product['category_name']) ?></span>
                                <div style="display:flex; align-items:center; gap:4px; font-size:12px; font-weight:600;">
                                    <?php if ($product['stock'] > 10): ?>
                                        <i class="fas fa-check-circle" style="color:var(--success);"></i> <span style="color:var(--success);">In Stock (<?= $product['stock'] ?>)</span>
                                    <?php elseif ($product['stock'] > 0): ?>
                                        <i class="fas fa-exclamation-triangle" style="color:var(--warning);"></i> <span style="color:var(--warning);">Only <?= $product['stock'] ?> Left</span>
                                    <?php else: ?>
                                        <i class="fas fa-times-circle" style="color:var(--danger);"></i> <span style="color:var(--danger);">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <h3><?= sanitize($product['name']) ?></h3>
                            <div class="pe-footer">
                                <div class="pe-price-box">
                                    <span class="pe-price"><?= formatPrice($product['sale_price'] ?? $product['price']) ?></span>
                                    <?php if ($product['sale_price']): ?>
                                        <span class="pe-old-price"><?= formatPrice($product['price']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="pe-plus" onclick="event.preventDefault(); Cart.add(<?= $product['id'] ?>)"><i class="fas fa-plus"></i></div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<style>
@media (max-width: 768px) {
    .vendor-profile-card {
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-top: -60px !important;
    }
    .vendor-logo-wrap {
        margin-top: -80px !important;
        width: 120px !important;
        height: 120px !important;
    }
    .vendor-info-details {
        text-align: center;
    }
    .vendor-info-details > div {
        justify-content: center !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
