<?php
require_once __DIR__ . '/../includes/init.php';
requireAdminLogin();

$name = trim($_GET['name'] ?? '');
$brand = trim($_GET['brand'] ?? '');
$category = trim($_GET['category'] ?? '');
$minPrice = trim($_GET['min_price'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');

$conn = connectDb();
if (!$conn) {
    echo '<tr><td colspan="7">Unable to connect to the database.</td></tr>';
    exit;
}

$sql = 'SELECT id, name, brand, category, price, status FROM watches WHERE 1=1';
$params = [];
$types = '';

if ($name !== '') {
    $sql .= ' AND name LIKE ?';
    $params[] = '%' . $name . '%';
    $types .= 's';
}

if ($brand !== '') {
    $sql .= ' AND brand LIKE ?';
    $params[] = '%' . $brand . '%';
    $types .= 's';
}

if (in_array($category, ['Cheapest', 'Midrange', 'Premium'], true)) {
    $sql .= ' AND category = ?';
    $params[] = $category;
    $types .= 's';
}

if ($minPrice !== '' && is_numeric($minPrice)) {
    $sql .= ' AND price >= ?';
    $params[] = (float) $minPrice;
    $types .= 'd';
}

if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $sql .= ' AND price <= ?';
    $params[] = (float) $maxPrice;
    $types .= 'd';
}

$sql .= ' ORDER BY id DESC';

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo '<tr><td colspan="7">Unable to prepare the search query.</td></tr>';
    $conn->close();
    exit;
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($watch = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . (int) $watch['id'] . '</td>';
        echo '<td>' . htmlspecialchars($watch['name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($watch['brand'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($watch['category'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>$' . number_format((float) $watch['price'], 2) . '</td>';
        echo '<td>' . htmlspecialchars($watch['status'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' .
                '<div class="btn-group btn-group-sm">' .
                '<a href="watch_view.php?id=' . (int) $watch['id'] . '" class="btn btn-outline-primary">View</a>' .
                '<a href="watch_edit.php?id=' . (int) $watch['id'] . '" class="btn btn-outline-secondary">Edit</a>' .
                '</div>' .
             '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="7" class="text-center">No watches found matching your search criteria.</td></tr>';
}

$stmt->close();
$conn->close();
