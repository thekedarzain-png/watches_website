<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: services.php');
    exit;
}

$service = getServiceById($id);
if (!$service) {
    header('Location: services.php');
    exit;
}

$errors = [];
$formData = [
    'service_name' => $service['service_name'],
    'description' => $service['description'],
    'status' => $service['status'],
    'image_name' => $service['image']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Security token mismatch. Please refresh the page and try again.';
    }

    $formData['service_name'] = trim($_POST['service_name'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['status'] = trim($_POST['status'] ?? 'active');

    if (mb_strlen($formData['service_name']) < 2) {
        $errors['service_name'] = 'Service title is required.';
    }
    if (mb_strlen($formData['description']) < 10) {
        $errors['description'] = 'Description must be at least 10 characters.';
    }
    if (!in_array($formData['status'], ['active', 'inactive'], true)) {
        $errors['status'] = 'Invalid status.';
    }

    if (empty($errors)) {
        $imageName = $formData['image_name'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = saveUploadedImage($_FILES['image'], 'service');
            if ($uploadResult['success']) {
                $imageName = $uploadResult['filename'];
            } else {
                $errors['image'] = $uploadResult['error'];
            }
        }

        if (empty($errors)) {
            $updated = updateService($id, [
                'service_name' => $formData['service_name'],
                'description' => $formData['description'],
                'image_name' => $imageName,
                'status' => $formData['status']
            ]);

            if ($updated) {
                header('Location: service_view.php?id=' . $id);
                exit;
            }

            $errors['general'] = 'Could not update the service.';
        }
    }
}
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Edit Service</h2>
        <a href="services.php" class="btn btn-outline-dark btn-sm">Back to Services</a>
    </div>

    <div class="card shadow-sm p-4">
        <?php if (!empty($errors['general'])) : ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?php echo csrfField(); ?>
            <div class="col-md-6">
                <label class="form-label">Title</label>
                <input type="text" name="service_name" class="form-control <?php echo isset($errors['service_name']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['service_name']); ?>" required>
                <?php if (isset($errors['service_name'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['service_name']); ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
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
                <label class="form-label">Image</label>
                <input type="file" name="image" class="form-control <?php echo isset($errors['image']) ? 'is-invalid' : ''; ?>">
                <?php if (isset($errors['image'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['image']); ?></div><?php endif; ?>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-warning text-dark fw-semibold">Update Service</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
