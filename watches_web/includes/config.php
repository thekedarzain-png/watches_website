<?php
ob_start();

define('SITE_NAME', 'Watch Store');
define('SITE_URL', 'http://localhost/watches_web');
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'watch_store_db');

define('UPLOAD_FOLDER', 'assets/images/uploads');
define('UPLOAD_DIR', __DIR__ . '/../' . UPLOAD_FOLDER);
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);
define('UPLOAD_ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
?>

