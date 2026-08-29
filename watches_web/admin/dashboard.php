<?php
require_once '../includes/init.php';
requireAdminLogin();

ensureDatabase();

$conn = connectDb();

$counts = [
    'watches' => 0,
    'services' => 0,
    'messages' => 0,
];

$watchCountResult = $conn->query('SELECT COUNT(*) AS total FROM watches');
if ($watchCountResult) {
    $counts['watches'] = (int) $watchCountResult->fetch_assoc()['total'];
}

$serviceCountResult = $conn->query('SELECT COUNT(*) AS total FROM services');
if ($serviceCountResult) {
    $counts['services'] = (int) $serviceCountResult->fetch_assoc()['total'];
}

$messageCountResult = $conn->query('SELECT COUNT(*) AS total FROM contact_messages');
if ($messageCountResult) {
    $counts['messages'] = (int) $messageCountResult->fetch_assoc()['total'];
}

$latestMessages = [];
$messageResult = $conn->query('SELECT id, name, email, subject, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5');
if ($messageResult) {
    while ($row = $messageResult->fetch_assoc()) {
        $latestMessages[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Watch Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #000; color: #fff; }
        .sidebar a { color: #d1d5db; text-decoration: none; }
        .sidebar a:hover, .sidebar .active { color: #fff; }
        .card-icon { width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; }
        .dashboard-header { background: #000; color: #fff; border-radius: 1rem; padding: 1.5rem; }
        .dashboard-header p, .dashboard-header h2, .dashboard-header .text-light { color: #f8f9fa !important; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-lg-2 sidebar p-3">
            <h4 class="mb-4">Watch Admin</h4>
            <ul class="nav flex-column gap-2">
                <li><a href="dashboard.php" class="nav-link active"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a></li>
                <li><a href="watches.php" class="nav-link"><i class="fa-solid fa-clock me-2"></i>Manage Watches</a></li>
                <li><a href="services.php" class="nav-link"><i class="fa-solid fa-handshake me-2"></i>Manage Services</a></li>
                <li><a href="view_contacts.php" class="nav-link"><i class="fa-solid fa-envelope me-2"></i>Messages</a></li>
                <li><a href="logout.php" class="nav-link"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
        </nav>

        <main class="col-lg-10 p-4">
            <div class="dashboard-header d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Admin Dashboard</h2>
                    <p class="mb-0">Overview of your watch store operations.</p>
                </div>
                <div class="text-light">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Watches</p>
                                    <h3 class="fw-bold mb-0"><?php echo (int) $counts['watches']; ?></h3>
                                </div>
                                <div class="card-icon bg-warning text-dark"><i class="fa-solid fa-clock"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Services</p>
                                    <h3 class="fw-bold mb-0"><?php echo (int) $counts['services']; ?></h3>
                                </div>
                                <div class="card-icon bg-info text-white"><i class="fa-solid fa-handshake"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Messages</p>
                                    <h3 class="fw-bold mb-0"><?php echo (int) $counts['messages']; ?></h3>
                                </div>
                                <div class="card-icon bg-success text-white"><i class="fa-solid fa-envelope"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Latest Contact Messages</h5>
                            <?php if (empty($latestMessages)) : ?>
                                <div class="alert alert-info mb-0">No messages yet.</div>
                            <?php else : ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Subject</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($latestMessages as $message) : ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($message['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($message['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($message['subject']); ?></td>
                                                    <td><?php echo htmlspecialchars(date('M j, Y', strtotime($message['created_at']))); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Quick Actions</h5>
                            <div class="d-grid gap-2">
                                <a href="watches.php" class="btn btn-warning text-dark">Manage Watches</a>
                                <a href="services.php" class="btn btn-outline-dark">Manage Services</a>
                                <a href="view_contacts.php" class="btn btn-outline-dark">Manage Messages</a>
                                <a href="logout.php" class="btn btn-outline-danger">Logout</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>
