<?php
declare(strict_types=1);

define('ADMIN_USERNAME', 'chapter2');
define('ADMIN_PASSWORD_HASH', '$2y$10$DlNiQ1vhQddbGnbuN/mwG.3Si6OrS.gS.Yb6lfMluAh008aAtI97G');

define('DATA_FILE', __DIR__ . '/../data/products.json');
define('UPLOADS_DIR', __DIR__ . '/../uploads');
define('UPLOADS_URL_PREFIX', '../uploads/');

define('ALLOWED_CATEGORIES', ['kaftan' => 'Kaftan', 'senator' => 'Senator sets', 'occasion' => 'Occasion wear']);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);
define('ALLOWED_IMAGE_MIME', ['image/jpeg', 'image/png', 'image/webp']);
define('MAX_IMAGE_BYTES', 5 * 1024 * 1024);

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
