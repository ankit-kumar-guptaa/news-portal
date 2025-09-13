<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$conn = $db->connect();

// Get statistics
$stats = [
    'total_news' => $conn->query("SELECT COUNT(*) FROM news")->fetchColumn(),
    'published_news' => $conn->query("SELECT COUNT(*) FROM news WHERE status = 'published'")->fetchColumn(),
    'draft_news' => $conn->query("SELECT COUNT(*) FROM news WHERE status = 'draft'")->fetchColumn(),
    'total_categories' => $conn->query("SELECT COUNT(*) FROM categories")->fetchColumn()
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .dashboard-stats {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border-radius: 15px;
            color: white;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stats-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="d-flex flex-column p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-newspaper"></i> News Admin
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white active" href="index.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a class="nav-link text-white" href="add-news.php">
                            <i class="fas fa-plus"></i> Add News
                        </a>
                        <a class="nav-link text-white" href="manage-news.php">
                            <i class="fas fa-list"></i> Manage News
                        </a>
                        <a class="nav-link text-white" href="categories.php">
                            <i class="fas fa-folder"></i> Categories
                        </a>
                        <a class="nav-link text-white" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                    <span class="text-muted">Welcome, Admin!</span>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-newspaper fa-2x mb-3"></i>
                            <h3><?php echo $stats['total_news']; ?></h3>
                            <p>Total News</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-check-circle fa-2x mb-3"></i>
                            <h3><?php echo $stats['published_news']; ?></h3>
                            <p>Published</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-edit fa-2x mb-3"></i>
                            <h3><?php echo $stats['draft_news']; ?></h3>
                            <p>Drafts</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-folder fa-2x mb-3"></i>
                            <h3><?php echo $stats['total_categories']; ?></h3>
                            <p>Categories</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <a href="add-news.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-plus"></i> Add New Article
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="manage-news.php" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-list"></i> Manage News
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="categories.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-folder"></i> Categories
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
