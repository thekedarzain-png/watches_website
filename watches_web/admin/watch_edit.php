<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: watches.php');
    exit;
}

$watch = getWatchById($id);
if (!$watch) {
    header('Location: watches.php');
    exit;
}

$errors = [];
$formData = [
    'name' => $watch['name'],
    'brand' => $watch['brand'],
    'category' => $watch['category'],
    'price' => $watch['price'],
    'description' => $watch['description'],
    'status' => $watch['status'] ?? 'active',
    'image_name' => $watch['image_name'] ?? 'watch-placeholder.svg'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Security token mismatch. Please refresh the page and try again.';
    }

    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['brand'] = trim($_POST['brand'] ?? '');
    $formData['category'] = trim($_POST['category'] ?? '');
    $formData['price'] = trim($_POST['price'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['status'] = trim($_POST['status'] ?? 'active');

    if (mb_strlen($formData['name']) < 2) {
        $errors['name'] = 'Watch name is required.';
    }
    if (mb_strlen($formData['brand']) < 2) {
        $errors['brand'] = 'Brand is required.';
    }
    if (!in_array($formData['category'], ['Cheapest', 'Midrange', 'Premium'], true)) {
        $errors['category'] = 'Invalid category.';
    }
    if (!is_numeric($formData['price']) || (float) $formData['price'] <= 0) {
        $errors['price'] = 'Price must be a positive number.';
    }
    if (mb_strlen($formData['description']) < 10) {
        $errors['description'] = 'Description must be at least 10 characters.';
    }
    if (!in_array($formData['status'], ['active', 'inactive'], true)) {
        $errors['status'] = 'Invalid status.';
    }

    if (empty($errors)) {
        $previousImageName = $formData['image_name'];
        $imageName = $previousImageName;
        $uploadedNewImage = false;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = saveUploadedImage($_FILES['image'], 'watch');
            if ($uploadResult['success']) {
                $imageName = $uploadResult['filename'];
                $uploadedNewImage = true;
            } else {
                $errors['image'] = $uploadResult['error'];
            }
        }

        if (empty($errors)) {
            $updated = updateWatch($id, [
                'name' => $formData['name'],
                'brand' => $formData['brand'],
                'category' => $formData['category'],
                'price' => (float) $formData['price'],
                'description' => $formData['description'],
                'image_name' => $imageName,
                'status' => $formData['status']
            ]);

            if ($updated) {
                if ($uploadedNewImage && $previousImageName && $previousImageName !== $imageName) {
                    deleteUploadedImageFile($previousImageName);
                }
                header('Location: watch_view.php?id=' . $id);
                exit;
            }

            if ($uploadedNewImage && $imageName) {
                deleteUploadedImageFile($imageName);
            }

            $errors['general'] = 'Could not update the watch.';
        }
    }
}
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Edit Watch</h2>
        <a href="watches.php" class="btn btn-outline-dark btn-sm">Back to Watches</a>
    </div>

    <div class="card shadow-sm p-4">
        <?php if (!empty($errors['general'])) : ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?php echo csrfField(); ?>
            <div class="col-md-6">
                <label class="form-label">Watch Name</label>
                <input type="text" name="name" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['name']); ?>" required>
                <?php if (isset($errors['name'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['name']); ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Brand</label>
                <input type="text" name="brand" class="form-control <?php echo isset($errors['brand']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['brand']); ?>" required>
                <?php if (isset($errors['brand'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['brand']); ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <select name="category" class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>" required>
                    <option value="Cheapest" <?php echo $formData['category'] === 'Cheapest' ? 'selected' : ''; ?>>Cheapest</option>
                    <option value="Midrange" <?php echo $formData['category'] === 'Midrange' ? 'selected' : ''; ?>>Midrange</option>
                    <option value="Premium" <?php echo $formData['category'] === 'Premium' ? 'selected' : ''; ?>>Premium</option>
                </select>
                <?php if (isset($errors['category'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['category']); ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control <?php echo isset($errors['price']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['price']); ?>" required>
                <?php if (isset($errors['price'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['price']); ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?php echo $formData['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $formData['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" required><?php echo htmlspecialchars($formData['description']); ?></textarea>
                <?php if (isset($errors['description'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['description']); ?></div><?php endif; ?>
            </div>
            <div class="col-12">
                <label class="form-label">Image Upload</label>
                <input type="file" name="image" class="form-control <?php echo isset($errors['image']) ? 'is-invalid' : ''; ?>">
                <?php if (isset($errors['image'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['image']); ?></div><?php endif; ?>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-warning text-dark fw-semibold">Update Watch</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
