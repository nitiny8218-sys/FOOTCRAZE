<?php
/**
 * Category Page - redirects to shop with category filter
 */
require_once __DIR__ . '/config/config.php';
$slug = isset($_GET['slug']) ? htmlspecialchars(trim($_GET['slug']), ENT_QUOTES, 'UTF-8') : '';

if ($slug) {
    header('Location: ' . BASE_URL . '/shop.php?category=' . urlencode($slug));
} else {
    header('Location: ' . BASE_URL . '/shop.php');
}
exit;
