<?php
$pageTitle = 'Shop';
$pageDescription = 'Browse our complete collection of premium shoes from verified vendors.';
require_once __DIR__ . '/includes/header.php';

// Get filters
$categorySlug = sanitize($_GET['category'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'newest');
$minPrice = (int) ($_GET['min_price'] ?? 0);
$maxPrice = (int) ($_GET['max_price'] ?? 0);
$search = sanitize($_GET['q'] ?? '');
$featured = (int) ($_GET['featured'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["p.status = 'active'", "v.status = 'approved'"];
$params = [];

if ($categorySlug) {
    $where[] = "cat.slug = ?";
    $params[] = $categorySlug;
}
if ($minPrice > 0) {
    $where[] = "COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $minPrice;
}
if ($maxPrice > 0) {
    $where[] = "COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $maxPrice;
}
if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR v.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($featured) {
    $where[] = "p.featured = 1";
}

$whereClause = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_low' => 'COALESCE(p.sale_price, p.price) ASC',
    'price_high' => 'COALESCE(p.sale_price, p.price) DESC',
    'popular' => 'p.views DESC',
    'name_az' => 'p.name ASC',
    'name_za' => 'p.name DESC',
    default => 'p.created_at DESC',
};

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN vendors v ON p.vendor_id = v.id JOIN categories cat ON p.category_id = cat.id WHERE $whereClause");
$countStmt->execute($params);
$totalProducts = $countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $perPage);

// Fetch products
$sql = "SELECT p.*, v.name as vendor_name, cat.name as category_name, cat.slug as category_slug
        FROM products p 
        JOIN vendors v ON p.vendor_id = v.id 
        JOIN categories cat ON p.category_id = cat.id
        WHERE $whereClause 
        ORDER BY $orderBy 
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch all categories for filter
$allCategories = $pdo->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active' WHERE c.status = 1 AND c.parent_id IS NULL GROUP BY c.id ORDER BY c.sort_order, c.name")->fetchAll();

// Get current category name
$currentCategory = '';
if ($categorySlug) {
    foreach ($allCategories as $c) {
        if ($c['slug'] === $categorySlug) {
            $currentCategory = $c['name'];
            break;
        }
    }
}
?>

<!-- Shop Layout Redesign -->
<div class="shop-hero">
    <div class="container animate-on-scroll">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>">Home</a>
            <i class="fas fa-chevron-right"></i>
            <span>Shop</span>
        </div>
        <h1><?= $search ? 'Results for "' . sanitize($search) . '"' : ($currentCategory ?: 'Explore All') ?></h1>
    </div>
</div>

<div class="container" style="padding-bottom: 120px;">
    <!-- Filter Bar -->
    <div class="shop-filters animate-on-scroll">
        <div class="filter-group">
            <span class="filter-label">Collections</span>
            <div class="filter-pills hide-scrollbar">
                <a href="<?= BASE_URL ?>/shop.php" class="pill <?= !$categorySlug ? 'active' : '' ?>">All</a>
                <?php foreach ($allCategories as $c): ?>
                    <a href="<?= BASE_URL ?>/shop.php?category=<?= $c['slug'] ?>" class="pill <?= $categorySlug === $c['slug'] ? 'active' : '' ?>">
                        <?= sanitize($c['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="shop-toolbar">
            <div class="product-count">
                Showing <strong><?= number_format($totalProducts) ?></strong> Premium Products
            </div>
            
            <div class="sort-wrap">
                <label>Sort By</label>
                <select class="minimal-select" onchange="applySortFilter(this.value)" id="sortSelect">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popular</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_az" <?= $sort === 'name_az' ? 'selected' : '' ?>>Name: A-Z</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div class="empty-state animate-on-scroll">
            <div class="empty-icon"><i class="fas fa-search"></i></div>
            <h3>No results found</h3>
            <p>Try refining your search or filter criteria.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Clear All Filters</a>
        </div>
    <?php else: ?>
        <div class="products-grid animate-on-scroll">
            <?php foreach ($products as $product): 
                $productImage = getProductImage($pdo, $product['id']);
                $discount = $product['sale_price'] ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;
            ?>
                <a href="<?= BASE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="product-card-editorial">
                    <div class="pe-img-wrap">
                        <img src="<?= $productImage ?>" alt="<?= sanitize($product['name']) ?>" loading="lazy">
                        <?php if ($discount > 0): ?>
                            <div class="pe-tag" style="background:var(--accent); color:white; border:none; padding:4px 10px; border-radius:4px;">-<?= $discount ?>%</div>
                        <?php endif; ?>
                    </div>
                    <div class="pe-content">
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
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap animate-on-scroll">
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pag-btn"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="pag-btn active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="pag-btn"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pag-btn"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function applySortFilter(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

