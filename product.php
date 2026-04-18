<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) {
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

// Fetch product
$stmt = $pdo->prepare("SELECT p.*, v.name as vendor_name, v.id as vendor_id, v.logo as vendor_logo, cat.name as category_name, cat.slug as category_slug FROM products p JOIN vendors v ON p.vendor_id = v.id JOIN categories cat ON p.category_id = cat.id WHERE p.slug = ? AND p.status = 'active' AND v.status = 'approved'");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container" style="padding:120px 0 60px;"><div class="empty-state"><i class="fas fa-box-open"></i><h3>Product Not Found</h3><p>The product you are looking for does not exist or has been removed.</p><a href="' . BASE_URL . '/shop.php" class="btn btn-primary">Browse Products</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Increment view count
$pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$product['id']]);

// Fetch images
$imgStmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order");
$imgStmt->execute([$product['id']]);
$images = $imgStmt->fetchAll();

// Fetch variants
$varStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color");
$varStmt->execute([$product['id']]);
$variants = $varStmt->fetchAll();

// Get unique sizes and colors
$sizes = array_unique(array_filter(array_column($variants, 'size')));
$colors = array_unique(array_filter(array_column($variants, 'color')));

// Fetch reviews
$reviewStmt = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT 10");
$reviewStmt->execute([$product['id']]);
$reviews = $reviewStmt->fetchAll();

$rating = getProductRating($pdo, $product['id']);
$discount = $product['sale_price'] ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;

// Related products
$relatedStmt = $pdo->prepare("SELECT p.*, v.name as vendor_name FROM products p JOIN vendors v ON p.vendor_id = v.id WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' AND v.status = 'approved' ORDER BY RAND() LIMIT 4");
$relatedStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relatedStmt->fetchAll();

// Check if wishlisted
$isWishlisted = false;
if (isLoggedIn('user')) {
    $wStmt = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
    $wStmt->execute([getLoggedInId('user'), $product['id']]);
    $isWishlisted = (bool) $wStmt->fetch();
}

$pageTitle = $product['name'];
$pageDescription = $product['short_description'] ?: truncate($product['description'], 160);
require_once __DIR__ . '/includes/header.php';

// Primary image
$primaryImage = !empty($images) ? PRODUCT_UPLOAD_URL . '/' . $images[0]['image_path'] : 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&q=80';
?>

<div style="padding-top: clamp(70px, 10vw, 90px);"></div>

<div class="container" style="padding: clamp(16px, 3vw, 24px) clamp(12px, 3vw, 24px);">
    <!-- Breadcrumb -->
    <div style="display:flex; align-items:center; gap:8px; font-size:clamp(12px, 1.5vw, 13px); color:var(--gray-500); margin-bottom:clamp(12px, 2vw, 20px); flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>" style="color:var(--gray-500);">Home</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <a href="<?= BASE_URL ?>/shop.php" style="color:var(--gray-500);">Shop</a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <a href="<?= BASE_URL ?>/category.php?slug=<?= $product['category_slug'] ?>" style="color:var(--gray-500);"><?= sanitize($product['category_name']) ?></a>
        <i class="fas fa-chevron-right" style="font-size:9px;"></i>
        <span style="color:var(--dark);"><?= sanitize(truncate($product['name'], 30)) ?></span>
    </div>

    <!-- Product Detail -->
    <div style="display:grid; grid-template-columns: 1fr; gap:clamp(20px, 4vw, 40px);" class="product-detail-grid">
        <!-- Image Gallery -->
        <div>
            <!-- Main Image -->
            <div style="position:relative; border-radius:var(--radius-lg); overflow:hidden; background:var(--gray-100); aspect-ratio:1; margin-bottom:12px;">
                <img id="mainImage" src="<?= $primaryImage ?>" alt="<?= sanitize($product['name']) ?>" style="width:100%; height:100%; object-fit:cover; transition: var(--transition);">
                <?php if ($discount > 0): ?>
                    <span class="sale-badge" style="font-size:14px; padding:4px 14px;">-<?= $discount ?>%</span>
                <?php endif; ?>
            </div>
            <!-- Thumbnails -->
            <?php if (count($images) > 1): ?>
            <div style="display:flex; gap:8px; overflow-x:auto; padding:4px 0;">
                <?php foreach ($images as $i => $img): ?>
                <button onclick="document.getElementById('mainImage').src='<?= PRODUCT_UPLOAD_URL . '/' . $img['image_path'] ?>'" style="width:clamp(56px, 12vw, 72px); height:clamp(56px, 12vw, 72px); border-radius:var(--radius-sm); overflow:hidden; border:2px solid <?= $i === 0 ? 'var(--primary)' : 'var(--gray-200)' ?>; cursor:pointer; padding:0; background:var(--gray-100); flex-shrink:0;">
                    <img src="<?= PRODUCT_UPLOAD_URL . '/' . $img['image_path'] ?>" alt="Thumb" style="width:100%; height:100%; object-fit:cover;">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div>
            <!-- Enhanced Vendor Badge -->
            <a href="<?= BASE_URL ?>/vendor-store.php?id=<?= $product['vendor_id'] ?>" class="seller-badge-container" style="text-decoration:none;">
                <div class="seller-badge" style="display:flex; align-items:center; gap:12px; background:var(--bg-soft); padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-soft); transition:var(--transition); margin-bottom:16px;">
                    <div class="seller-logo" style="width:48px; height:48px; border-radius:var(--radius-sm); overflow:hidden; background:white; border:1px solid var(--border-soft); flex-shrink:0;">
                        <?php 
                        $vLogo = $product['vendor_logo'] ? VENDOR_UPLOAD_URL . '/' . $product['vendor_logo'] : 'https://ui-avatars.com/api/?name=' . urlencode($product['vendor_name']) . '&background=random';
                        ?>
                        <img src="<?= $vLogo ?>" alt="<?= sanitize($product['vendor_name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                    </div>
                    <div style="flex:1;">
                        <span style="display:block; font-size:12px; text-transform:uppercase; color:var(--gray-500); font-weight:700; letter-spacing:0.05em; margin-bottom:2px;">Sold by</span>
                        <span style="display:block; font-size:15px; font-weight:700; color:var(--dark);"><?= sanitize($product['vendor_name']) ?></span>
                    </div>
                    <div class="visit-store-cta" style="color:var(--primary); font-size:13px; font-weight:700; display:flex; align-items:center; gap:4px;">
                        Visit Store <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                    </div>
                </div>
            </a>

            <style>
            .seller-badge-container:hover .seller-badge {
                border-color: var(--primary);
                background: white;
                box-shadow: var(--shadow-soft);
                transform: translateY(-2px);
            }
            .seller-badge-container:hover .visit-store-cta {
                gap: 8px;
            }
            </style>

            <h1 style="font-size:clamp(1.3rem, 4vw, 2rem); font-weight:700; margin-bottom:8px; line-height:1.2;"><?= sanitize($product['name']) ?></h1>

            <!-- Rating -->
            <?php if ($rating['total'] > 0): ?>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <?= starRating($rating['average'], 'text-base') ?>
                <span style="font-weight:600; font-size:14px;"><?= $rating['average'] ?></span>
                <span style="color:var(--gray-500); font-size:13px;">(<?= $rating['total'] ?> reviews)</span>
            </div>
            <?php endif; ?>

            <!-- Price -->
            <div style="display:flex; align-items:baseline; gap:12px; margin-bottom:clamp(16px, 3vw, 24px); flex-wrap:wrap;">
                <span style="font-size:clamp(1.5rem, 4vw, 2rem); font-weight:800; color:var(--dark);"><?= formatPrice($product['sale_price'] ?? $product['price']) ?></span>
                <?php if ($product['sale_price']): ?>
                    <span style="font-size:clamp(1rem, 2.5vw, 1.2rem); color:var(--gray-500); text-decoration:line-through;"><?= formatPrice($product['price']) ?></span>
                    <span style="background:var(--accent); color:white; padding:2px 10px; border-radius:var(--radius-full); font-size:13px; font-weight:700;"><?= $discount ?>% OFF</span>
                <?php endif; ?>
            </div>

            <!-- Short Description -->
            <?php if ($product['short_description']): ?>
            <p style="color:var(--dark-light); font-size:clamp(14px, 1.8vw, 15px); margin-bottom:clamp(16px, 3vw, 24px); line-height:1.7;">
                <?= sanitize($product['short_description']) ?>
            </p>
            <?php endif; ?>

            <!-- Variants: Sizes -->
            <?php if (!empty($sizes)): ?>
            <div style="margin-bottom:clamp(12px, 2vw, 20px);">
                <label style="font-weight:600; font-size:14px; margin-bottom:8px; display:block;">Size</label>
                <div style="display:flex; gap:8px; flex-wrap:wrap;" id="sizeSelector">
                    <?php foreach ($sizes as $size): ?>
                    <button class="size-btn" data-size="<?= $size ?>" onclick="selectSize(this)" style="min-width:44px; height:44px; border:2px solid #ccc; border-radius:var(--radius-md); background:white; cursor:pointer; font-weight:600; font-size:14px; transition:var(--transition-fast); font-family:inherit;">
                        <?= $size ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Variants: Colors -->
            <?php if (!empty($colors)): ?>
            <div style="margin-bottom:clamp(12px, 2vw, 20px);">
                <label style="font-weight:600; font-size:14px; margin-bottom:8px; display:block;">Color</label>
                <div style="display:flex; gap:8px; flex-wrap:wrap;" id="colorSelector">
                    <?php foreach ($colors as $color): ?>
                    <button class="color-btn" data-color="<?= $color ?>" onclick="selectColor(this)" style="padding:6px 16px; border:2px solid #ccc; border-radius:var(--radius-full); background:white; cursor:pointer; font-weight:500; font-size:13px; transition:var(--transition-fast); font-family:inherit;">
                        <?= $color ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quantity + Add to Cart -->
            <div style="display:flex; gap:12px; align-items:center; margin-bottom:clamp(16px, 3vw, 24px); flex-wrap:wrap;">
                <div class="qty-selector">
                    <button onclick="updateQty(-1)">−</button>
                    <input type="number" id="productQty" value="1" min="1" max="<?= $product['stock'] ?>" readonly>
                    <button onclick="updateQty(1)">+</button>
                </div>
                <button onclick="addProductToCart()" class="btn btn-primary btn-lg" style="flex:1; min-width:200px;" id="addToCartBtn">
                    <i class="fas fa-shopping-bag"></i> Add to Cart
                </button>
                <button onclick="Wishlist.toggle(<?= $product['id'] ?>, this)" class="btn <?= $isWishlisted ? 'btn-accent' : 'btn-outline' ?>" style="padding:14px 18px;" title="Wishlist">
                    <i class="<?= $isWishlisted ? 'fas' : 'far' ?> fa-heart"></i>
                </button>
            </div>

            <!-- Stock Info -->
            <div style="display:flex; align-items:center; gap:6px; font-size:13px; margin-bottom:16px;">
                <?php if ($product['stock'] > 0): ?>
                    <i class="fas fa-check-circle" style="color:var(--success);"></i>
                    <span style="color:var(--success); font-weight:500;">In Stock (<?= $product['stock'] ?> available)</span>
                <?php else: ?>
                    <i class="fas fa-times-circle" style="color:var(--danger);"></i>
                    <span style="color:var(--danger); font-weight:500;">Out of Stock</span>
                <?php endif; ?>
            </div>

            <!-- Meta Info -->
            <div style="border-top:1px solid var(--gray-200); padding-top:16px; display:flex; flex-direction:column; gap:6px; font-size:13px; color:var(--gray-500);">
                <span><strong style="color:var(--dark);">SKU:</strong> <?= sanitize($product['sku'] ?: 'N/A') ?></span>
                <span><strong style="color:var(--dark);">Category:</strong> <a href="<?= BASE_URL ?>/category.php?slug=<?= $product['category_slug'] ?>" style="color:var(--primary);"><?= sanitize($product['category_name']) ?></a></span>
            </div>
        </div>
    </div>

    <!-- Tabs: Description & Reviews -->
    <div class="tabs-container" style="margin-top:clamp(24px, 4vw, 48px);">
        <div class="tabs">
            <button class="tab active" data-tab="tabDescription">Description</button>
            <button class="tab" data-tab="tabReviews">Reviews (<?= $rating['total'] ?>)</button>
        </div>

        <div class="tab-content active" id="tabDescription" style="padding:clamp(16px, 3vw, 24px) 0;">
            <div style="line-height:1.8; color:var(--dark-light); font-size:clamp(14px, 1.8vw, 15px);">
                <?= nl2br(sanitize($product['description'] ?: 'No description available.')) ?>
            </div>
        </div>

        <div class="tab-content" id="tabReviews" style="padding:clamp(16px, 3vw, 24px) 0;">
            <?php if (empty($reviews)): ?>
                <div class="empty-state" style="padding:24px;">
                    <i class="fas fa-comments" style="font-size:40px;"></i>
                    <h4>No Reviews Yet</h4>
                    <p>Be the first to review this product</p>
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <?php foreach ($reviews as $review): ?>
                    <div class="card">
                        <div class="card-body">
                            <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:8px;">
                                <div>
                                    <strong style="font-size:14px;"><?= sanitize($review['user_name']) ?></strong>
                                    <div><?= starRating($review['rating']) ?></div>
                                </div>
                                <span style="font-size:12px; color:var(--gray-500);"><?= timeAgo($review['created_at']) ?></span>
                            </div>
                            <p style="color:var(--dark-light); font-size:14px; line-height:1.6;"><?= sanitize($review['comment']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Write Review Form -->
            <?php if (isLoggedIn('user')): ?>
            <div class="card" style="margin-top:24px;">
                <div class="card-body">
                    <h4 style="margin-bottom:16px;">Write a Review</h4>
                    <form id="reviewForm">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <div class="form-group">
                            <label class="form-label">Rating</label>
                            <div style="display:flex; gap:4px;" id="ratingStars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="button" onclick="setRating(<?= $i ?>)" style="background:none; border:none; cursor:pointer; font-size:24px; color:var(--gray-300); transition:var(--transition-fast);" data-star="<?= $i ?>">
                                    <i class="fas fa-star"></i>
                                </button>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="ratingValue" value="5">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Your Review</label>
                            <textarea class="form-textarea" name="comment" rows="3" placeholder="Share your experience..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
    <section style="padding:clamp(24px, 4vw, 48px) 0;">
        <div class="section-header">
            <h2>You May Also Like</h2>
        </div>
        <div class="products-grid">
            <?php foreach ($relatedProducts as $rp):
                $rpImage = getProductImage($pdo, $rp['id']);
                $rpDiscount = $rp['sale_price'] ? round((($rp['price'] - $rp['sale_price']) / $rp['price']) * 100) : 0;
            ?>
            <a href="<?= BASE_URL ?>/product.php?slug=<?= $rp['slug'] ?>" class="product-card-editorial">
                <div class="pe-img-wrap">
                    <img src="<?= $rpImage ?>" alt="<?= sanitize($rp['name']) ?>" loading="lazy">
                    <?php if ($rpDiscount > 0): ?><div class="pe-tag" style="background:var(--accent); color:white; border:none; padding:4px 10px; border-radius:4px;">-<?= $rpDiscount ?>%</div><?php endif; ?>
                </div>
                <div class="pe-content">
                    <h3><?= sanitize($rp['name']) ?></h3>
                    <div class="pe-footer">
                        <span class="pe-price"><?= formatPrice($rp['sale_price'] ?? $rp['price']) ?></span>
                        <div class="pe-plus"><i class="fas fa-plus"></i></div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<style>
@media (min-width: 768px) {
    .product-detail-grid {
        grid-template-columns: 1fr 1fr !important;
    }
}
.size-btn.active, .color-btn.active {
    border-color: var(--primary) !important;
    background: var(--primary) !important;
    color: white !important;
}
</style>

<script>
let selectedVariantId = null;

const variants = <?= json_encode($variants) ?>;

function selectSize(btn) {
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    findVariant();
}

function selectColor(btn) {
    document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    findVariant();
}

function findVariant() {
    const size = document.querySelector('.size-btn.active')?.dataset.size;
    const color = document.querySelector('.color-btn.active')?.dataset.color;
    
    const variant = variants.find(v => {
        let match = true;
        if (size && v.size) match = match && v.size === size;
        if (color && v.color) match = match && v.color === color;
        return match;
    });

    if (variant) {
        selectedVariantId = variant.id;
    }
}

function updateQty(change) {
    const input = document.getElementById('productQty');
    let val = parseInt(input.value) + change;
    val = Math.max(1, Math.min(val, parseInt(input.max)));
    input.value = val;
}

function addProductToCart() {
    const qty = parseInt(document.getElementById('productQty').value);
    Cart.add(<?= $product['id'] ?>, qty, selectedVariantId);
}

function setRating(value) {
    document.getElementById('ratingValue').value = value;
    document.querySelectorAll('#ratingStars button').forEach((btn, i) => {
        btn.style.color = i < value ? '#FDCB6E' : 'var(--gray-300)';
    });
}

// Init rating stars
setRating(5);

// Review form
document.getElementById('reviewForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'submit');
    try {
        const res = await fetch(BASE_URL + '/ajax/reviews.php', { method: 'POST', body: formData });
        const data = await res.json();
        Toast.show(data.message, data.success ? 'success' : 'error');
        if (data.success) this.reset();
    } catch(err) {
        Toast.show('Something went wrong', 'error');
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
