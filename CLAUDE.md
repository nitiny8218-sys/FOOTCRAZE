# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**FOOTCRAZE** is a PHP-based multi-vendor e-commerce platform for selling shoes. It's built with vanilla PHP (no framework) using PDO for database access, Tailwind CSS for styling, and FontAwesome icons.

### Key Characteristics
- Traditional PHP application with flat file structure (not MVC)
- Multi-vendor marketplace with admin, vendor, and user roles
- MySQL database with PDO (prepared statements)
- Session-based authentication
- File upload handling for products, categories, banners, vendor logos, etc.
- Commission-based vendor payouts system
- Review and rating system
- Cart and wishlist functionality
- Order management with multiple statuses

## Directory Structure

```
shoe/
├── admin/                    # Admin panel PHP files
│   ├── index.php            # Dashboard
│   ├── products.php         # Product management
│   ├── vendors.php          # Vendor management
│   ├── categories.php       # Category management
│   ├── orders.php           # Order management
│   ├── users.php            # User management
│   ├── coupons.php          # Coupon management
│   ├── banners.php          # Banner management
│   ├── payouts.php          # Vendor payout management
│   ├── reviews.php          # Review moderation
│   ├── settings.php         # Site settings
│   └── includes/            # Admin-specific includes
├── includes/                # Shared core files
│   ├── db.php               # Database connection (PDO)
│   ├── functions.php        # Utility functions
│   ├── header.php           # Common header template
│   ├── footer.php           # Common footer template
│   ├── auth.php             # Authentication helpers
├── assets/                  # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/                 # Uploaded files (products, vendors, categories, banners, avatars)
│   ├── products/
│   ├── vendors/
│   ├── categories/
│   ├── banners/
│   └── avatars/
├── config/
│   └── config.php          # Main configuration (DB, paths, constants)
├── vendor/                  # Composer dependencies (if any)
├── ajax/                    # AJAX endpoint handlers
├── index.php                # Homepage
├── shop.php                 # Product listing page
├── product.php              # Single product page
├── cart.php                 # Shopping cart
├── wishlist.php             # Wishlist
├── checkout.php             # Checkout process
├── account.php              # User account
├── login.php                # Login page
├── register.php             # Registration page
├── orders.php               # User orders listing
├── order-details.php        # Order details
├── vendor-store.php         # Vendor storefront
└── install.php              # Database installation script

```

## Configuration

### Main Configuration File
- **config/config.php**: Contains all database credentials, base URLs, paths, constants, and environment switches.

### Environment Switching
- Set `$isLocal` variable at the top of `config/config.php`:
  - `1` = Local development (errors displayed, local DB)
  - `0` = Production (errors hidden, production DB)

### Key Constants
- **BASE_PATH**: Absolute server path to project root
- **BASE_URL**: Site URL (http://localhost/shoes or production URL)
- **DB_HOST**, **DB_NAME**, **DB_USER**, **DB_PASS**: Database credentials
- **UPLOAD_PATH**, **PRODUCT_UPLOAD_PATH**, etc.: Filesystem paths
- **PRODUCT_UPLOAD_URL**, etc.: Public URLs for uploads
- **PRODUCTS_PER_PAGE**, **ORDERS_PER_PAGE**, etc.: Pagination settings
- **CURRENCY**: Currency symbol (Rs.)
- **SITE_NAME**, **ADMIN_EMAIL**: Site constants

## Database Setup

### Installation
1. Create a MySQL database
2. Update credentials in `config/config.php`
3. Access `install.php` in browser or run via CLI to create tables and seed initial data
   - Example: `php install.php`
4. Installer creates all tables and seeds:
   - Default admin account
   - Default categories (Sneakers, Formals, Sports, etc.)
   - Site settings

### Database Schema
Key tables:
- **admins**: Administrator accounts
- **vendors**: Vendor/seller accounts with commission rates
- **users**: Customer accounts
- **categories**: Product categories (hierarchical)
- **products**: Product catalog with vendor_id, category_id, pricing, stock
- **product_images**: Multiple images per product (is_primary flag)
- **orders**: Order headers with status, totals, addresses
- **order_items**: Individual items in orders
- **reviews**: Product reviews with rating and status
- **cart**: Shopping cart items
- **wishlists**: Saved products
- **settings**: Key-value site settings
- **banners**: Homepage promotional banners
- **coupons**: Discount codes
- **payouts**: Vendor payment records

## Common Development Tasks

### Setting Up Locally
1. Clone/copy project to web server directory (e.g., XAMPP htdocs, MAMP, or local PHP server)
2. Create MySQL database
3. Set `$isLocal = 1` in `config/config.php`
4. Configure local DB credentials (DB_NAME, DB_USER, DB_PASS)
5. Ensure `uploads/` directory is writable (chmod 755 or 775)
6. Access `http://localhost/shoes/install.php` to set up database
7. Access `http://localhost/shoes/admin` to log in

### Running in Production
1. Set `$isLocal = 0` in `config/config.php`
2. Update DB credentials and BASE_URL for production
3. Ensure `uploads/` directory is writable by web server
4. Run `install.php` if database not yet created (it's safe to re-run)
5. Secure/delete `install.php` after installation (optional but recommended)

### PHP Built-in Server (Development)
```bash
cd /Users/ace/Downloads/shoe
php -S localhost:8000
```
Then visit http://localhost:8000

### Database Operations
- Create backup: `mysqldump -u username -p u495121931_shoemulti > backup.sql`
- Restore: `mysql -u username -p u495121931_shoemulti < backup.sql`
- Or use provided SQL file: `u495121931_shoemulti.sql`

### File Permissions
```bash
chmod 755 uploads
chmod 755 uploads/*
```

## Authentication & Authorization

### Session Variables
- Admin: `$_SESSION['admin_id']`
- Vendor: `$_SESSION['vendor_id']`
- User: `$_SESSION['user_id']`

### Helper Functions (includes/functions.php)
- `isLoggedIn($type = 'user')`: Check if user/admin/vendor is logged in
- `getLoggedInId($type = 'user')`: Get current user's ID
- `redirect($url, $message, $type)`: Redirect with flash message
- `getFlashMessage()`: Retrieve and clear flash message
- `jsonResponse($success, $message, $data)`: Return JSON for AJAX
- `sanitize($data)`: Sanitize input for output
- `uploadFile($file, $dest_dir, $allowed_types)`: Handle file uploads
- `formatPrice($amount)`: Format with currency symbol
- `getProductImage($pdo, $productId)`: Get product's primary image URL
- `statusBadge($status)`: Generate HTML status badge
- `getProductRating($pdo, $productId)`: Get average rating and count

## Important Patterns

### Database Access
- Uses PDO with prepared statements everywhere
- Connection created in `includes/db.php` and available as `$pdo`
- Fetch mode: `PDO::FETCH_ASSOC`
- Error mode: `PDO::ERRMODE_EXCEPTION`

### Page Structure
Each page typically:
1. Starts with `$pageTitle` (optional)
2. Includes `header.php` (which starts output buffering, includes config, connects to DB)
3. Fetches data with PDO queries
4. Outputs HTML (mixed with PHP)
5. Includes `footer.php` (which displays flash messages)

### URL Patterns
- Admin pages: `/admin/*.php`
- Vendor pages: `/vendor-*.php` (e.g., vendor-store.php, vendor-dashboard.php if they exist)
- User pages: Normal PHP files in root
- All URLs use absolute paths with `BASE_URL` constant: `<?= BASE_URL ?>/path`

### Image Handling
- Product images: stored in `UPLOAD_PATH/products/`, accessed via `PRODUCT_UPLOAD_URL`
- Vendor logos/banners: `VENDOR_UPLOAD_PATH/`, `VENDOR_UPLOAD_URL`
- Category images: `CATEGORY_UPLOAD_PATH/`, `CATEGORY_UPLOAD_URL`
- Banners: `BANNER_UPLOAD_PATH/`, `BANNER_UPLOAD_URL`
- User avatars: `AVATAR_UPLOAD_PATH/`, `AVATAR_UPLOAD_URL`
- Default placeholder: `IMG_URL.'/placeholder/product.jpg'`

### Order Status Values
Common statuses: `pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`, `returned`, `paid`, `failed`, `refunded`

### Product Status
`active`, `inactive`, `pending`

### Vendor Status
`pending`, `approved`, `rejected`, `suspended`

## Security Notes

1. **Authentication**: Session-based; protect pages by checking session variables
   - Example: `if (!isLoggedIn('admin')) redirect(BASE_URL . '/admin/login.php');`
2. **SQL Injection**: PDO prepared statements are used consistently - maintain this pattern
3. **XSS**: Use `sanitize()` or `htmlspecialchars()` when outputting user data
4. **File Uploads**: `uploadFile()` function validates:
   - File types (jpg, jpeg, png, webp, gif)
   - Max 5MB size
   - Generates unique filenames
5. **Error Reporting**: Disabled in production (`display_errors = 0`)
6. **Admin Panel**: All admin pages check `isLoggedIn('admin')`
7. **Vendor Panel**: Check `isLoggedIn('vendor')`
8. **User Pages**: Check `isLoggedIn('user')` for protected pages

## Testing & Quality

### Current State
- No formal unit testing setup
- Manual testing via browser
- Testing in different environments via `$isLocal` flag

### Manual Testing Checklist
For new features or changes:
1. Test with different user roles (admin, vendor, user)
2. Verify file uploads work and permissions are correct
3. Check database queries use prepared statements
4. Test error cases (empty inputs, invalid data)
5. Verify redirects and flash messages
6. Test on both local and production if applicable

## Debugging

### Enable Debugging (Local Only)
- Already enabled when `$isLocal = 1` in config.php
- Shows all PHP errors/warnings

### Database Debugging
```php
// Temporarily add to any page
echo "<pre>";
var_dump($pdo->errorInfo());
echo "</pre>";
die();
```

### Logging
- No centralized logging - use `error_log()` for debugging
- Database errors shown directly in local mode

## Dependencies

- PHP 7.4+ (tested with mysqli/PDO)
- MySQL 5.7+ (utf8mb4 charset)
- Modern web browser
- Tailwind CSS (via CDN or local assets)
- FontAwesome (icons, likely via CDN)
- jQuery (used in some pages for AJAX/UI)

## Frontend Stack

- Tailwind CSS utility classes throughout (e.g., `grid`, `flex`, `p-4`, `bg-white`)
- FontAwesome for icons (`fas fa-*`)
- Some custom CSS in assets/
- Responsive design with mobile-first approach

## AJAX Endpoints

Located in `/ajax/` directory. These handle asynchronous operations like:
- Cart updates
- Wishlist toggles
- Search suggestions
- Other dynamic UI updates

## Important Gotchas

1. **Mixed PHP/HTML**: Most pages have interleaved PHP logic and HTML. When modifying, preserve the existing pattern.
2. **BASE_PATH vs BASE_URL**: Path for filesystem operations vs URLs for browser. Use the correct one.
3. **Upload Directory Permissions**: Must be writable by web server. Uploads will fail silently if not.
4. **Timezone**: Set to `Asia/Kolkata` - important for date calculations and order timestamps.
5. **Session Start**: `session_start()` is called in `config/config.php` - included in header.php.
6. **Error Reporting**: Production suppresses all errors. Don't rely on error messages in prod.
7. **Admin Routes**: All admin pages require authentication via `includes/auth.php` or manual checks.
8. **Vendor Isolation**: Vendors only see/manage their own products and orders from customers who bought from them.

## Known Issues / Areas of Caution

- No CSRF tokens on forms (relies on session auth checks)
- Some pages may have mixed roles (users vs vendors) - check logic carefully
- Commission calculations in payouts - verify math if modifying
- Order status flow - multiple statuses, ensure transitions are valid
- Product stock management - concurrent updates could cause race conditions
- No API documentation (this is a traditional web app)

## Useful One-Liners

```bash
# Start PHP built-in server
php -S localhost:8000

# Check PHP version
php --version

# Dump database structure (excluding data)
mysqldump -u root -p --no-data footcraze > schema.sql

# Find all PHP files
find . -name "*.php" | head -20

# Search for a function definition
grep -r "function myFunction" --include="*.php"

# Find admin pages
find . -path "./admin/*.php"
```

## Future Improvements (Technical Debt)

- Migrate to a framework (Laravel, Symfony) for better structure
- Add unit tests (PHPUnit)
- Implement CSRF protection
- Add API endpoints for potential mobile app
- Refactor mixed PHP/HTML to better separation
- Add logging system (Monolog)
- Implement queue for email notifications
- Add database migrations management
- Environment-based configuration via .env file
- Cache frequently-queried data (products, settings)

## References

- **Project name**: FOOTCRAZE
- **Database**: u495121931_shoemulti (production), footcraze (local)
- **Production URL**: https://darkcyan-woodpecker-920297.hostingersite.com
- **Local URL**: http://localhost/shoes
- **Admin URL**: /admin/
- **Vendor URL**: /vendor-store.php (and other vendor pages)
- **Default Admin Credentials**: Set during install.php

## Typical Admin Workflow

1. Login at `/admin/login.php`
2. Approve vendor registrations (`vendors.php`)
3. Manage categories (`categories.php`)
4. Create/edit products (`products.php`) - uploaded images go to `/uploads/products/`
5. View orders (`orders.php`) and update statuses
6. Process payouts (`payouts.php`)
7. Moderate reviews (`reviews.php`)
8. Configure site settings (`settings.php`)
9. Manage banners (`banners.php`)
10. Create coupons (`coupons.php`)

## Typical Vendor Workflow

1. Register at vendor registration (if enabled)
2. Login and wait admin approval
3. Once approved:
   - Add products (with images)
   - View incoming orders
   - Request payouts
   - View earnings
4. Products require admin approval before going live

## Typical User Workflow

1. Browse products (`shop.php`, `product.php`)
2. Add to cart (`cart.php`)
3. Add to wishlist (`wishlist.php`)
4. Checkout (`checkout.php`) - creates order
5. View order history (`orders.php`, `order-details.php`)
6. Manage account (`account.php`)
7. Write reviews on purchased products

---

**Note**: This is a custom application with no external framework. Most business logic is embedded directly in page scripts. When making changes, read related files thoroughly to understand the full flow.
