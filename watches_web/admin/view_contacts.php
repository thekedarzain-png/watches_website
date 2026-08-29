<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

$conn = connectDb();
if (!$conn) {
    echo '<div class="container py-5"><div class="alert alert-danger">Unable to connect to the database right now.</div></div>';
    include '../includes/footer.php';
    exit;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$search = trim($_GET['search'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $deleteId = null;
    } else {
        $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    }
    if ($deleteId) {
        $deleteStmt = $conn->prepare('DELETE FROM contact_messages WHERE id = ?');
        if ($deleteStmt) {
            $deleteStmt->bind_param('i', $deleteId);
            $deleteStmt->execute();
            $deleteStmt->close();
        }
    }

    $redirectQuery = ['page=' . $page];
    if ($search !== '') {
        $redirectQuery[] = 'search=' . urlencode($search);
    }
    header('Location: view_contacts.php?' . implode('&', $redirectQuery));
    exit;
}

$whereClause = '';
$countSql = 'SELECT COUNT(*) AS total FROM contact_messages';
$countStmt = $conn->prepare($countSql);
$countParams = [];
$countTypes = '';

if ($search !== '') {
    $whereClause = ' WHERE name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?';
    $searchTerm = '%' . $search . '%';
    $countSql = 'SELECT COUNT(*) AS total FROM contact_messages' . $whereClause;
    $countStmt = $conn->prepare($countSql);
    $countParams = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $countTypes = 'ssss';
}

if ($countStmt) {
    if ($countTypes !== '') {
        $countStmt->bind_param($countTypes, ...$countParams);
    }

    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalRows = (int) $countResult->fetch_assoc()['total'];
    $countStmt->close();
} else {
    $totalRows = 0;
}

$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT id, name, email, phone, subject, message, status, created_at FROM contact_messages' . $whereClause . ' ORDER BY id DESC LIMIT ? OFFSET ?';
$stmt = $conn->prepare($sql);
$messages = [];

if ($stmt) {
    if ($search !== '') {
        $searchTerm = '%' . $search . '%';
        $stmt->bind_param('ssssii', $searchTerm, $searchTerm, $searchTerm, $searchTerm, $perPage, $offset);
    } else {
        $stmt->bind_param('ii', $perPage, $offset);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>

<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Contact Messages</h2>
            <p class="text-muted mb-0">Manage customer inquiries with search, pagination, and quick actions.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-dark btn-sm">Back to Dashboard</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 p-3 mb-4">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label mb-1">Search messages</label>
                <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, subject, or message">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-warning text-dark w-100">Search</button>
            </div>
        </form>
    </div>

    <?php if (empty($messages)) : ?>
        <div class="alert alert-info">No contact messages matched your search.</div>
    <?php else : ?>
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $message) : ?>
                            <tr>
                                <td><?php echo (int) $message['id']; ?></td>
                                <td><?php echo htmlspecialchars($message['name']); ?></td>
                                <td><?php echo htmlspecialchars($message['email']); ?></td>
                                <td><?php echo htmlspecialchars($message['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($message['subject'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars(mb_substr($message['message'], 0, 80)); ?><?php echo mb_strlen($message['message']) > 80 ? '…' : ''; ?></td>
                                <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($message['status']); ?></span></td>
                                <td><?php echo htmlspecialchars(date('M j, Y', strtotime($message['created_at']))); ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#messageModal-<?php echo (int) $message['id']; ?>">View</button>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this message?')">
                                            <input type="hidden" name="delete_id" value="<?php echo (int) $message['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <nav class="mt-4" aria-label="Contact messages pagination">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="view_contacts.php?page=<?php echo max(1, $page - 1); ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="view_contacts.php?page=<?php echo $i; ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="view_contacts.php?page=<?php echo min($totalPages, $page + 1); ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php if (!empty($messages)) : ?>
    <?php foreach ($messages as $message) : ?>
        <div class="modal fade" id="messageModal-<?php echo (int) $message['id']; ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Message from <?php echo htmlspecialchars($message['name']); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($message['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($message['phone'] ?? '-'); ?></p>
                        <p><strong>Subject:</strong> <?php echo htmlspecialchars($message['subject'] ?: '-'); ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars($message['status']); ?></p>
                        <hr>
                        <p class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($message['message']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
