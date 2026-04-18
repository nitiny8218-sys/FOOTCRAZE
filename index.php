<?php
$pageTitle = 'Home';
$pageDescription = 'Discover premium footwear from FOOTCRAZE. High-end sneakers, formals and sports shoes from curated vendors.';
require_once __DIR__ . '/includes/header.php';

// Fetch featured products
$featuredStmt = $pdo->query("SELECT p.*, v.name as vendor_name FROM products p JOIN vendors v ON p.vendor_id = v.id WHERE p.featured = 1 AND p.status = 'active' AND v.status = 'approved' ORDER BY p.created_at DESC LIMIT 6");
$featuredProducts = $featuredStmt->fetchAll();

// Fetch new arrivals
$newStmt = $pdo->query("SELECT p.*, v.name as vendor_name FROM products p JOIN vendors v ON p.vendor_id = v.id WHERE p.status = 'active' AND v.status = 'approved' ORDER BY p.created_at DESC LIMIT 4");
$newProducts = $newStmt->fetchAll();

// Fetch categories for display
$categories = $pdo->query("SELECT * FROM categories WHERE status = 1 AND parent_id IS NULL ORDER BY sort_order LIMIT 6")->fetchAll();
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-content animate-on-scroll">
            <span class="tagline">The New Collection 2026</span>
            <h1>Performance <br>Meets Comfort</h1>
            <p>Our most advanced running shoe ever. Designed for those who never stop moving, featuring ultra-cloud cushioning and breathability.</p>
            <div style="display:flex; gap:16px; margin-top:20px;">
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary btn-lg">Shop Collection</a>
                <a href="<?= BASE_URL ?>/shop.php?category=sneakers" class="btn btn-outline btn-lg">Explore All</a>
            </div>
        </div>
        <div class="hero-image-wrap">
            <div class="bg-circle"></div>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <img src="<?= BASE_URL ?>/assets/images/hero<?= $i ?>.png" 
                     alt="New Arrival <?= $i ?>" 
                     class="main-shoe hero-slide-img <?= $i === 1 ? 'active' : '' ?>" 
                     data-index="<?= $i ?>">
            <?php endfor; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const images = document.querySelectorAll('.hero-slide-img');
    let currentIndex = 0;

    if (images.length > 1) {
        setInterval(() => {
            images[currentIndex].classList.remove('active');
            currentIndex = (currentIndex + 1) % images.length;
            images[currentIndex].classList.add('active');
        }, 2000);
    }
});
</script>

<!-- Features Row -->
<div style="background:var(--bg-soft); padding:60px 0; border-bottom:1px solid var(--border-soft);">
    <div class="container features-row">
        <div class="animate-on-scroll">
            <i class="fas fa-truck" style="font-size:24px; color:var(--primary); margin-bottom:15px;"></i>
            <h5 style="margin-bottom:5px;">Worldwide Shipping</h5>
            <p style="font-size:14px;">Fast delivery to 150+ countries</p>
        </div>
        <div class="animate-on-scroll">
            <i class="fas fa-sync" style="font-size:24px; color:var(--primary); margin-bottom:15px;"></i>
            <h5 style="margin-bottom:5px;">30-Day Returns</h5>
            <p style="font-size:14px;">Hassle-free exchange policy</p>
        </div>
        <div class="animate-on-scroll">
            <i class="fas fa-lock" style="font-size:24px; color:var(--primary); margin-bottom:15px;"></i>
            <h5 style="margin-bottom:5px;">Secure Payments</h5>
            <p style="font-size:14px;">100% encrypted transactions</p>
        </div>
    </div>
</div>

<!-- Shop by Category -->
<section class="container" style="padding-top: 100px; padding-bottom: 100px;">
    <div class="section-title-wrap animate-on-scroll">
        <div>
            <h4 style="text-transform:uppercase; font-size:12px; letter-spacing:0.15em; color:var(--primary); margin-bottom:8px; font-weight:700; margin-top:0;">Collections</h4>
            <h2 style="font-size:clamp(2rem, 4vw, 3rem); letter-spacing:-0.02em; margin:0;">Shop by Category</h2>
        </div>
        <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline" style="border-radius:var(--radius-full); padding:12px 24px; font-size:14px; font-weight:700;">View All Collections &rarr;</a>
    </div>

    <div class="categories-grid animate-on-scroll">
        <?php 
        $catImages = [
            'sneakers' => 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=800&q=80',
            'formal-shoes' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?w=800&q=80',
            'sports-shoes' => 'https://images.unsplash.com/photo-1606107557195-0e29a4b5b4aa?w=800&q=80',
            'casual-shoes' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=800&q=80',
            'boots' => 'https://images.unsplash.com/photo-1608256246200-53e635b5b65f?w=800&q=80',
            'sandals' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?w=800&q=80',
            'loafers' => 'https://images.unsplash.com/photo-1582897085656-c636d006a246?w=800&q=80',
            'heels' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=800&q=80',
        ];

        foreach ($categories as $cat): 
            $bgImg = $catImages[$cat['slug']] ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80';
        ?>
            <a href="<?= BASE_URL ?>/shop.php?category=<?= $cat['slug'] ?>" class="category-card-new">
                <div class="cat-img-wrap">
                    <img src="<?= $bgImg ?>" alt="<?= sanitize($cat['name']) ?>" loading="lazy">
                    <div class="cat-overlay"></div>
                </div>
                <div class="cat-info">
                    <h3><?= sanitize($cat['name']) ?></h3>
                    <span>Discover Collection &rarr;</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Store -->
<section style="background:var(--bg-dark); padding:120px 0; color:white; overflow:hidden;">
    <div class="container animate-on-scroll">
        <div style="text-align:center; margin-bottom:80px; position:relative;">
            <div style="position:absolute; top:-40px; left:50%; transform:translateX(-50%); color:rgba(255,255,255,0.03); font-size:120px; font-weight:900; white-space:nowrap; z-index:1; font-family:'Outfit',sans-serif;">PREMIUM SERIES</div>
            <div style="position:relative; z-index:2;">
                <h4 style="color:var(--accent); text-transform:uppercase; letter-spacing:0.2em; font-size:14px; margin-bottom:20px; font-weight:700;">The Elite Selection</h4>
                <h2 style="color:white; margin-bottom:24px; font-size:clamp(2rem, 5vw, 4rem); letter-spacing:-0.03em;">The Ultimate Step</h2>
                <p style="color:rgba(255,255,255,0.5); max-width:650px; margin:0 auto; font-size:18px; line-height:1.6;">Our hand-picked selection of the world's most comfortable sneakers. Engineered for performance, designed for lifestyle.</p>
            </div>
        </div>
        
        <div class="products-grid">
            <?php foreach (array_slice($featuredProducts, 0, 4) as $product): 
                $productImage = getProductImage($pdo, $product['id']);
            ?>
                <a href="<?= BASE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="product-card-premium">
                    <div class="p-img-container">
                        <img src="<?= $productImage ?>" alt="<?= sanitize($product['name']) ?>" class="p-img">
                    </div>
                    <div class="p-details">
                        <h4><?= sanitize($product['name']) ?></h4>
                        <div class="p-price-row">
                            <span class="p-price-val"><?= formatPrice($product['sale_price'] ?? $product['price']) ?></span>
                            <span class="p-view-link">View Detail</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- New Arrivals - Editorial Style -->
<section class="container" style="padding-top: 120px; padding-bottom: 120px;">
    <div class="section-title-wrap animate-on-scroll" style="margin-bottom:80px;">
        <div style="max-width:600px;">
            <h4 style="text-transform:uppercase; font-size:12px; letter-spacing:0.15em; color:var(--primary); margin-bottom:12px; font-weight:700;">Wait is over</h4>
            <h2 style="font-size:clamp(2rem, 4vw, 3rem); letter-spacing:-0.02em; margin-bottom:20px;">The New Arrivals</h2>
            <p style="color:var(--text-muted); font-size:16px;">Step into the future with our latest drop. Performance meets pure aesthetic in every stitch.</p>
        </div>
        <a href="<?= BASE_URL ?>/shop.php?sort=newest" class="btn btn-primary" style="border-radius:var(--radius-full); padding:16px 32px;">Shop New Collection</a>
    </div>

    <div class="products-grid animate-on-scroll">
        <?php foreach ($newProducts as $product): 
            $productImage = getProductImage($pdo, $product['id']);
            $rating = getProductRating($pdo, $product['id']);
        ?>
            <a href="<?= BASE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="product-card-editorial">
                <div class="pe-img-wrap">
                    <img src="<?= $productImage ?>" alt="<?= sanitize($product['name']) ?>">
                </div>
                <div class="pe-content">
                    <h3><?= sanitize($product['name']) ?></h3>
                    <div class="pe-footer">
                        <span class="pe-price"><?= formatPrice($product['sale_price'] ?? $product['price']) ?></span>
                        <div class="pe-plus"><i class="fas fa-plus"></i></div>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Newsletter Overlay -->
<section style="padding:120px 0; background:var(--bg-soft);">
    <div class="container animate-on-scroll" style="max-width:800px; text-align:center;">
        <h2 style="margin-bottom:20px;">Join the Club</h2>
        <p style="margin-bottom:40px; font-size:18px;">Sign up for early access to drops, exclusive offers and more.</p>
        <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
            <input type="email" placeholder="Email Address"
                style="flex:1; min-width:300px; padding:18px 24px; border-radius:var(--radius-full); border:1px solid var(--border); outline:none; font-family:inherit;">
            <button class="btn btn-primary btn-lg">Subscribe</button>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>