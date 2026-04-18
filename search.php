<?php
/**
 * Search Results - redirects to shop with search query
 */
require_once __DIR__ . '/config/config.php';
$q = isset($_GET['q']) ? htmlspecialchars(trim($_GET['q']), ENT_QUOTES, 'UTF-8') : '';
header('Location: ' . BASE_URL . '/shop.php?q=' . urlencode($q));
exit;
