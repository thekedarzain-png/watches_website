<?php
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function connectServer()
{
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (Throwable $e) {
        error_log('MySQLi server connection failed: ' . $e->getMessage());
        return null;
    }
}

function connectDb()
{
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (Throwable $e) {
        error_log('MySQLi database connection failed: ' . $e->getMessage());
        return null;
    }
}

function ensureUploadDirectory()
{
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (!is_dir(UPLOAD_DIR)) {
        return false;
    }

    $testFile = UPLOAD_DIR . DIRECTORY_SEPARATOR . '.write-test-' . bin2hex(random_bytes(8));
    $isWritable = @file_put_contents($testFile, '') !== false;
    if ($isWritable) {
        unlink($testFile);
    }

    return $isWritable;
}

function deleteUploadedImageFile($filename)
{
    if (!is_string($filename) || $filename === '') {
        return false;
    }

    $safeFilename = basename($filename);
    if ($safeFilename !== $filename) {
        return false;
    }

    if ($safeFilename === 'watch-placeholder.svg') {
        return false;
    }

    $extension = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
    if (!in_array($extension, UPLOAD_ALLOWED_EXTENSIONS, true)) {
        return false;
    }

    $targetPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFilename;
    if (!is_file($targetPath)) {
        return false;
    }

    return unlink($targetPath);
}

function saveUploadedImage(array $file, string $prefix = 'image', int $maxFileSize = UPLOAD_MAX_SIZE)
{
    if (!isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
        return ['success' => false, 'error' => 'Invalid upload data.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed.'];
    }

    if ($file['size'] <= 0 || $file['size'] > $maxFileSize) {
        return ['success' => false, 'error' => 'Image must be smaller than ' . ($maxFileSize / 1024 / 1024) . 'MB.'];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, UPLOAD_ALLOWED_EXTENSIONS, true)) {
        return ['success' => false, 'error' => 'Only JPG, JPEG, PNG, and WEBP images are allowed.'];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Invalid uploaded file.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, UPLOAD_ALLOWED_MIME_TYPES, true)) {
        return ['success' => false, 'error' => 'Only JPG, JPEG, PNG, and WEBP images are allowed.'];
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
    }
    if (!in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return ['success' => false, 'error' => 'Uploaded file is not a supported image type.'];
    }

    if (!ensureUploadDirectory()) {
        return ['success' => false, 'error' => 'Upload directory is not writable.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/', '', strtolower($prefix));
    if ($safePrefix === '') {
        $safePrefix = 'image';
    }

    do {
        $uniqueName = $safePrefix . '-' . time() . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
        $targetPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $uniqueName;
    } while (file_exists($targetPath));

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Unable to save the uploaded image.'];
    }

    chmod($targetPath, 0644);

    return [
        'success' => true,
        'filename' => $uniqueName,
        'path' => str_replace('\\', '/', UPLOAD_FOLDER . '/' . $uniqueName)
    ];
}

function ensureDatabase()
{
    $serverConn = connectServer();
    if (!$serverConn) {
        return false;
    }

    try {
        $serverConn->query('CREATE DATABASE IF NOT EXISTS ' . DB_NAME);
        $serverConn->select_db(DB_NAME);

    $tables = [
        'CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM("admin","super_admin") NOT NULL DEFAULT "admin",
            status ENUM("active","inactive") NOT NULL DEFAULT "active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        'CREATE TABLE IF NOT EXISTS services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            service_name VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            image VARCHAR(255) NOT NULL DEFAULT "service-placeholder.svg",
            status ENUM("active","inactive") NOT NULL DEFAULT "active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        'CREATE TABLE IF NOT EXISTS watches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            brand VARCHAR(100) NOT NULL,
            category ENUM("Cheapest","Midrange","Premium") NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            description TEXT NOT NULL,
            image_name VARCHAR(255) NOT NULL,
            status ENUM("active","inactive") NOT NULL DEFAULT "active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        'CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            subject VARCHAR(150) DEFAULT NULL,
            message TEXT NOT NULL,
            status ENUM("new","read","replied") NOT NULL DEFAULT "new",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    ];

    foreach ($tables as $sql) {
        $serverConn->query($sql);
    }

    $contactColumnCheck = $serverConn->query("SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'contact_messages' AND column_name = 'phone'");
    if ($contactColumnCheck) {
        $contactColumnCount = (int) $contactColumnCheck->fetch_assoc()['total'];
        if ($contactColumnCount === 0) {
            $serverConn->query('ALTER TABLE contact_messages ADD COLUMN phone VARCHAR(20) DEFAULT NULL');
        }
    }

    $serviceImageCheck = $serverConn->query("SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'services' AND column_name = 'image'");
    if ($serviceImageCheck) {
        $serviceImageCount = (int) $serviceImageCheck->fetch_assoc()['total'];
        if ($serviceImageCount === 0) {
            $serverConn->query('ALTER TABLE services ADD COLUMN image VARCHAR(255) NOT NULL DEFAULT "service-placeholder.svg"');
        }
    }

    $watchStatusCheck = $serverConn->query("SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'watches' AND column_name = 'status'");
    if ($watchStatusCheck) {
        $watchStatusCount = (int) $watchStatusCheck->fetch_assoc()['total'];
        if ($watchStatusCount === 0) {
            $serverConn->query('ALTER TABLE watches ADD COLUMN status ENUM("active","inactive") NOT NULL DEFAULT "active"');
        }
    }

    $watchCheck = $serverConn->query('SELECT COUNT(*) AS total FROM watches');
    $watchCount = $watchCheck ? (int) $watchCheck->fetch_assoc()['total'] : 0;

    if ($watchCount === 0) {
        $sampleWatches = [
            ['Classic Silver', 'Timex', 'Cheapest', 120.00, 'A simple and stylish watch for everyday wear.', 'watch-placeholder.svg'],
            ['Orbit Blue', 'Casio', 'Cheapest', 145.00, 'A modern entry-level watch with a bold dial.', 'watch-placeholder.svg'],
            ['Urban Steel', 'Fossil', 'Midrange', 220.00, 'Perfect for office and casual looks.', 'watch-placeholder.svg'],
            ['Signature Black', 'Tissot', 'Midrange', 310.00, 'Elegant design with strong everyday performance.', 'watch-placeholder.svg'],
            ['Royal Prestige', 'Rolex', 'Premium', 4800.00, 'Luxury craftsmanship with timeless appeal.', 'watch-placeholder.svg'],
            ['Velvet Gold', 'Omega', 'Premium', 6200.00, 'A premium watch that stands out in any setting.', 'watch-placeholder.svg']
        ];

        $seedSql = 'INSERT INTO watches (name, brand, category, price, description, image_name, status) VALUES (?, ?, ?, ?, ?, ?, "active")';
        $stmt = $serverConn->prepare($seedSql);

        if ($stmt) {
            foreach ($sampleWatches as $watch) {
                $stmt->bind_param('sssdss', $watch[0], $watch[1], $watch[2], $watch[3], $watch[4], $watch[5]);
                $stmt->execute();
            }
            $stmt->close();
        }
    }

    $serviceCheck = $serverConn->query('SELECT COUNT(*) AS total FROM services');
    $serviceCount = $serviceCheck ? (int) $serviceCheck->fetch_assoc()['total'] : 0;

    if ($serviceCount === 0) {
        $serviceSql = 'INSERT INTO services (service_name, description, status) VALUES (?, ?, "active")';
        $serviceStmt = $serverConn->prepare($serviceSql);

        if ($serviceStmt) {
            $services = [
                ['Product Consultation', 'Expert guidance to help customers discover the right watch for their style and budget.'],
                ['Warranty Support', 'Reliable support for all watch purchases and service inquiries.'],
                ['Premium Styling', 'Curated accessories and recommendations for a complete luxury experience.']
            ];

            foreach ($services as $service) {
                $serviceStmt->bind_param('ss', $service[0], $service[1]);
                $serviceStmt->execute();
            }

            $serviceStmt->close();
        }
    }

    $adminCheck = $serverConn->query('SELECT COUNT(*) AS total FROM admins');
    $adminCount = $adminCheck ? (int) $adminCheck->fetch_assoc()['total'] : 0;

    if ($adminCount === 0) {
        $adminSql = 'INSERT INTO admins (full_name, email, username, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)';
        $adminStmt = $serverConn->prepare($adminSql);

        if ($adminStmt) {
            $fullName = 'Administrator';
            $email = 'admin@watchstore.com';
            $username = 'admin';
            $passwordHash = password_hash('zainkhant3', PASSWORD_DEFAULT);
            $role = 'admin';
            $status = 'active';
            $adminStmt->bind_param('ssssss', $fullName, $email, $username, $passwordHash, $role, $status);
            $adminStmt->execute();
            $adminStmt->close();
        }
    }

    $legacyHash = '$2y$10$4tD8wM2zS2v8f3sLGs0sUe/FOzdu7Brmxq0qfMbfM8No4Nn5lG8Wu';
    $currentHash = '$2y$10$kz7FWAU0EAf.3OU1AHzRzufWtG/tTuICvrqAtaCEnF65T/R.O95Sq';
    $adminMigration = $serverConn->prepare('UPDATE admins SET password_hash = ?, email = "admin@watchstore.com" WHERE username = "admin" AND password_hash = ?');
    if ($adminMigration) {
        $adminMigration->bind_param('ss', $currentHash, $legacyHash);
        $adminMigration->execute();
        $adminMigration->close();
    }

        $serverConn->close();
        return true;
    } catch (Throwable $e) {
        error_log('Database bootstrap failed: ' . $e->getMessage());
        if ($serverConn) {
            $serverConn->close();
        }
        return false;
    }
}

function getFallbackWatches()
{
    return [
        ['id' => 1, 'name' => 'Classic Silver', 'brand' => 'Timex', 'category' => 'Cheapest', 'price' => 120.00, 'description' => 'A simple and stylish watch for everyday wear.', 'image_name' => 'watch-placeholder.svg'],
        ['id' => 2, 'name' => 'Orbit Blue', 'brand' => 'Casio', 'category' => 'Cheapest', 'price' => 145.00, 'description' => 'A modern entry-level watch with a bold dial.', 'image_name' => 'watch-placeholder.svg'],
        ['id' => 3, 'name' => 'Urban Steel', 'brand' => 'Fossil', 'category' => 'Midrange', 'price' => 220.00, 'description' => 'Perfect for office and casual looks.', 'image_name' => 'watch-placeholder.svg'],
        ['id' => 4, 'name' => 'Signature Black', 'brand' => 'Tissot', 'category' => 'Midrange', 'price' => 310.00, 'description' => 'Elegant design with strong everyday performance.', 'image_name' => 'watch-placeholder.svg'],
        ['id' => 5, 'name' => 'Royal Prestige', 'brand' => 'Rolex', 'category' => 'Premium', 'price' => 4800.00, 'description' => 'Luxury craftsmanship with timeless appeal.', 'image_name' => 'watch-placeholder.svg'],
        ['id' => 6, 'name' => 'Velvet Gold', 'brand' => 'Omega', 'category' => 'Premium', 'price' => 6200.00, 'description' => 'A premium watch that stands out in any setting.', 'image_name' => 'watch-placeholder.svg']
    ];
}

function getAllWatches()
{
    $conn = connectDb();
    if (!$conn) {
        return getFallbackWatches();
    }

    $sql = 'SELECT id, name, brand, category, price, description, image_name FROM watches WHERE status = \'active\' ORDER BY FIELD(category, "Cheapest", "Midrange", "Premium"), id ASC';
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $watches = [];
        while ($row = $result->fetch_assoc()) {
            $watches[] = $row;
        }
        $conn->close();
        return $watches;
    }

    $conn->close();
    return getFallbackWatches();
}

function countWatches()
{
    $conn = connectDb();
    if (!$conn) {
        return count(getFallbackWatches());
    }

    $sql = 'SELECT COUNT(*) AS total FROM watches';
    $result = $conn->query($sql);
    $count = 0;

    if ($result) {
        $count = (int) $result->fetch_assoc()['total'];
        $result->close();
    }

    $conn->close();
    return $count;
}

function getWatchesPage($page = 1, $perPage = 10)
{
    $conn = connectDb();
    if (!$conn) {
        return array_slice(getFallbackWatches(), ($page - 1) * $perPage, $perPage);
    }

    $offset = max(0, ($page - 1) * $perPage);
    $sql = 'SELECT id, name, brand, category, price, description, image_name, status FROM watches ORDER BY FIELD(category, "Cheapest", "Midrange", "Premium"), id ASC LIMIT ? OFFSET ?';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return [];
    }

    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $watches = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $watches[] = $row;
        }
        $result->close();
    }

    $stmt->close();
    $conn->close();
    return $watches;
}

function countServices()
{
    $conn = connectDb();
    if (!$conn) {
        return 0;
    }

    $sql = 'SELECT COUNT(*) AS total FROM services';
    $result = $conn->query($sql);
    $count = 0;

    if ($result) {
        $count = (int) $result->fetch_assoc()['total'];
        $result->close();
    }

    $conn->close();
    return $count;
}

function getServicesPage($page = 1, $perPage = 10)
{
    $conn = connectDb();
    if (!$conn) {
        return [];
    }

    $offset = max(0, ($page - 1) * $perPage);
    $sql = 'SELECT id, service_name, description, image, status FROM services ORDER BY id DESC LIMIT ? OFFSET ?';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return [];
    }

    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $services = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
        $result->close();
    }

    $stmt->close();
    $conn->close();
    return $services;
}

function getWatchesByCategory($category)
{
    $conn = connectDb();
    if (!$conn) {
        return array_values(array_filter(getFallbackWatches(), function ($watch) use ($category) {
            return $watch['category'] === $category;
        }));
    }

    $sql = 'SELECT id, name, brand, category, price, description, image_name FROM watches WHERE category = ? AND status = \'active\' ORDER BY id ASC';
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param('s', $category);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $watches = [];
            while ($row = $result->fetch_assoc()) {
                $watches[] = $row;
            }
            $stmt->close();
            $conn->close();
            return $watches;
        }

        $stmt->close();
    }

    $conn->close();
    return array_values(array_filter(getFallbackWatches(), function ($watch) use ($category) {
        return $watch['category'] === $category;
    }));
}

function getFilteredWatches($category = '', $search = '', $sort = '')
{
    $conn = connectDb();
    if (!$conn) {
        return array_values(array_filter(getFallbackWatches(), function ($watch) use ($category, $search) {
            if ($category && $watch['category'] !== $category) {
                return false;
            }
            if ($search) {
                $needle = mb_strtolower($search);
                return mb_stripos(mb_strtolower($watch['name']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['brand']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['description']), $needle) !== false;
            }
            return true;
        }));
    }

    $sql = 'SELECT id, name, brand, category, price, description, image_name FROM watches';
    $conditions = ["status = 'active'"];
    $params = [];
    $types = '';

    if ($category) {
        $conditions[] = 'category = ?';
        $types .= 's';
        $params[] = $category;
    }

    if ($search) {
        $conditions[] = '(name LIKE ? OR brand LIKE ? OR description LIKE ?)';
        $types .= 'sss';
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    switch ($sort) {
        case 'price_asc':
            $sql .= ' ORDER BY price ASC';
            break;
        case 'price_desc':
            $sql .= ' ORDER BY price DESC';
            break;
        default:
            $sql .= ' ORDER BY FIELD(category, "Cheapest", "Midrange", "Premium"), id ASC';
            break;
    }

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($types !== '') {
            $bindParams = array_merge([$types], $params);
            $tmp = [];
            foreach ($bindParams as $key => $value) {
                $tmp[$key] = &$bindParams[$key];
            }
            call_user_func_array([$stmt, 'bind_param'], $tmp);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            $watches = [];
            while ($row = $result->fetch_assoc()) {
                $watches[] = $row;
            }
            $result->close();
            $stmt->close();
            $conn->close();
            return $watches;
        }

        $stmt->close();
    }

    $conn->close();
    return array_values(array_filter(getFallbackWatches(), function ($watch) use ($category, $search) {
        if ($category && $watch['category'] !== $category) {
            return false;
        }
        if ($search) {
            $needle = mb_strtolower($search);
            return mb_stripos(mb_strtolower($watch['name']), $needle) !== false
                || mb_stripos(mb_strtolower($watch['brand']), $needle) !== false
                || mb_stripos(mb_strtolower($watch['description']), $needle) !== false;
        }
        return true;
    }));
}

function countFilteredWatches($category = '', $search = '')
{
    $conn = connectDb();
    if (!$conn) {
        return count(array_filter(getFallbackWatches(), function ($watch) use ($category, $search) {
            if ($category && $watch['category'] !== $category) {
                return false;
            }
            if ($search) {
                $needle = mb_strtolower($search);
                return mb_stripos(mb_strtolower($watch['name']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['brand']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['description']), $needle) !== false;
            }
            return true;
        }));
    }

    $sql = 'SELECT COUNT(*) AS total FROM watches';
    $conditions = ["status = 'active'"];
    $params = [];
    $types = '';

    if ($category) {
        $conditions[] = 'category = ?';
        $types .= 's';
        $params[] = $category;
    }

    if ($search) {
        $conditions[] = '(name LIKE ? OR brand LIKE ? OR description LIKE ?)';
        $types .= 'sss';
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $conn->close();
        return 0;
    }

    if ($types !== '') {
        $bindParams = array_merge([$types], $params);
        $tmp = [];
        foreach ($bindParams as $key => $value) {
            $tmp[$key] = &$bindParams[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $tmp);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $total = 0;
    if ($result) {
        $row = $result->fetch_assoc();
        $total = (int) ($row['total'] ?? 0);
        $result->close();
    }

    $stmt->close();
    $conn->close();
    return $total;
}

function getFilteredWatchesPage($category = '', $search = '', $sort = '', $page = 1, $perPage = 9)
{
    $conn = connectDb();
    if (!$conn) {
        $all = array_values(array_filter(getFallbackWatches(), function ($watch) use ($category, $search) {
            if ($category && $watch['category'] !== $category) {
                return false;
            }
            if ($search) {
                $needle = mb_strtolower($search);
                return mb_stripos(mb_strtolower($watch['name']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['brand']), $needle) !== false
                    || mb_stripos(mb_strtolower($watch['description']), $needle) !== false;
            }
            return true;
        }));

        $offset = max(0, ($page - 1) * $perPage);
        return array_slice($all, $offset, $perPage);
    }

    $sql = 'SELECT id, name, brand, category, price, description, image_name FROM watches';
    $conditions = ["status = 'active'"];
    $params = [];
    $types = '';

    if ($category) {
        $conditions[] = 'category = ?';
        $types .= 's';
        $params[] = $category;
    }

    if ($search) {
        $conditions[] = '(name LIKE ? OR brand LIKE ? OR description LIKE ?)';
        $types .= 'sss';
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    switch ($sort) {
        case 'price_asc':
            $sql .= ' ORDER BY price ASC';
            break;
        case 'price_desc':
            $sql .= ' ORDER BY price DESC';
            break;
        default:
            $sql .= ' ORDER BY FIELD(category, "Cheapest", "Midrange", "Premium"), id ASC';
            break;
    }

    $offset = max(0, ($page - 1) * $perPage);
    $sql .= ' LIMIT ? OFFSET ?';
    $types .= 'ii';
    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($types !== '') {
            $bindParams = array_merge([$types], $params);
            $tmp = [];
            foreach ($bindParams as $key => $value) {
                $tmp[$key] = &$bindParams[$key];
            }
            call_user_func_array([$stmt, 'bind_param'], $tmp);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            $watches = [];
            while ($row = $result->fetch_assoc()) {
                $watches[] = $row;
            }
            $result->close();
            $stmt->close();
            $conn->close();
            return $watches;
        }

        $stmt->close();
    }

    $conn->close();
    return [];
}

function getWatchById($id)
{
    $conn = connectDb();
    if (!$conn) {
        return null;
    }

    $sql = 'SELECT id, name, brand, category, price, description, image_name, status FROM watches WHERE id = ? LIMIT 1';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $watch = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    return $watch;
}

function saveWatch($data)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'INSERT INTO watches (name, brand, category, price, description, image_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $name = $data['name'] ?? '';
    $brand = $data['brand'] ?? '';
    $category = $data['category'] ?? '';
    $price = $data['price'] ?? 0;
    $description = $data['description'] ?? '';
    $imageName = $data['image_name'] ?? 'watch-placeholder.svg';
    $status = $data['status'] ?? 'active';

    $stmt->bind_param('sssdsss', $name, $brand, $category, $price, $description, $imageName, $status);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function updateWatch($id, $data)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'UPDATE watches SET name = ?, brand = ?, category = ?, price = ?, description = ?, image_name = ?, status = ? WHERE id = ?';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $name = $data['name'] ?? '';
    $brand = $data['brand'] ?? '';
    $category = $data['category'] ?? '';
    $price = $data['price'] ?? 0;
    $description = $data['description'] ?? '';
    $imageName = $data['image_name'] ?? 'watch-placeholder.svg';
    $status = $data['status'] ?? 'active';

    $stmt->bind_param('sssdsssi', $name, $brand, $category, $price, $description, $imageName, $status, $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function saveContactMessage($data)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'INSERT INTO contact_messages (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, "new")';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $phone = $data['phone'] ?? '';
    $subject = $data['subject'] ?? '';
    $message = $data['message'] ?? '';

    $stmt->bind_param('sssss', $name, $email, $phone, $subject, $message);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function getAllServices()
{
    $conn = connectDb();
    if (!$conn) {
        return [];
    }

    $sql = 'SELECT id, service_name, description, image, status, created_at FROM services ORDER BY id DESC';
    $result = $conn->query($sql);

    $services = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
    }

    $conn->close();
    return $services;
}

function getActiveServices()
{
    $conn = connectDb();
    if (!$conn) {
        return [];
    }

    $sql = 'SELECT id, service_name, description, image, status FROM services WHERE status = "active" ORDER BY id DESC';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return [];
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $services = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
        $result->close();
    }

    $stmt->close();
    $conn->close();
    return $services;
}

function getServiceById($id)
{
    $conn = connectDb();
    if (!$conn) {
        return null;
    }

    $sql = 'SELECT id, service_name, description, image, status FROM services WHERE id = ? LIMIT 1';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $service = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    return $service;
}

function saveService($data)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'INSERT INTO services (service_name, description, image, status) VALUES (?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $name = $data['service_name'] ?? '';
    $description = $data['description'] ?? '';
    $image = $data['image_name'] ?? 'service-placeholder.svg';
    $status = $data['status'] ?? 'active';

    $stmt->bind_param('ssss', $name, $description, $image, $status);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function updateService($id, $data)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'UPDATE services SET service_name = ?, description = ?, image = ?, status = ? WHERE id = ?';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $name = $data['service_name'] ?? '';
    $description = $data['description'] ?? '';
    $image = $data['image_name'] ?? 'service-placeholder.svg';
    $status = $data['status'] ?? 'active';

    $stmt->bind_param('ssssi', $name, $description, $image, $status, $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function deleteService($id)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $sql = 'DELETE FROM services WHERE id = ?';
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        return false;
    }

    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();

    return $success;
}

function deleteWatch($id)
{
    $conn = connectDb();
    if (!$conn) {
        return false;
    }

    $selectSql = 'SELECT image_name FROM watches WHERE id = ? LIMIT 1';
    $selectStmt = $conn->prepare($selectSql);

    if (!$selectStmt) {
        $conn->close();
        return false;
    }

    $selectStmt->bind_param('i', $id);
    $selectStmt->execute();
    $selectResult = $selectStmt->get_result();
    $watch = $selectResult ? $selectResult->fetch_assoc() : null;
    $selectStmt->close();

    if (!$watch) {
        $conn->close();
        return false;
    }

    $deleteSql = 'DELETE FROM watches WHERE id = ?';
    $deleteStmt = $conn->prepare($deleteSql);

    if (!$deleteStmt) {
        $conn->close();
        return false;
    }

    $deleteStmt->bind_param('i', $id);
    $success = $deleteStmt->execute();
    $deleteStmt->close();
    $conn->close();

    if ($success) {
        deleteUploadedImageFile($watch['image_name'] ?? '');
    }

    return $success;
}
?>
