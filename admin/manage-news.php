<?php
session_start();
require_once '../config/config.php';

checkAdminAuth();

$db = new Database();
$conn = $db->connect();

$message = '';
$messageType = '';

// Handle delete operation
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    try {
        // Get image filename before deleting
        $stmt = $conn->prepare("SELECT featured_image FROM news WHERE id = ?");
        $stmt->execute([$deleteId]);
        $news = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
        $stmt->execute([$deleteId]);
        
        // Delete image file if exists
        if ($news && $news['featured_image'] && file_exists('../assets/images/' . $news['featured_image'])) {
            unlink('../assets/images/' . $news['featured_image']);
        }
        
        $message = "News deleted successfully!";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Error deleting news: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Handle status change
if (isset($_GET['toggle_status'])) {
    $newsId = (int)$_GET['toggle_status'];
    try {
        $stmt = $conn->prepare("UPDATE news SET status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = ?");
        $stmt->execute([$newsId]);
        $message = "Status updated successfully!";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Error updating status: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Search and filter functionality
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Build WHERE clause
$whereConditions = [];
$params = [];

if (!empty($searchTerm)) {
    $whereConditions[] = "(n.title LIKE ? OR n.content LIKE ?)";
    $params[] = '%' . $searchTerm . '%';
    $params[] = '%' . $searchTerm . '%';
}

if (!empty($statusFilter)) {
    $whereConditions[] = "n.status = ?";
    $params[] = $statusFilter;
}

if ($categoryFilter > 0) {
    $whereConditions[] = "n.category_id = ?";
    $params[] = $categoryFilter;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Pagination - FIXED PDO LIMIT/OFFSET Error
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$recordsPerPage = ADMIN_RECORDS_PER_PAGE;
$offset = ($page - 1) * $recordsPerPage;

// Get total records with filters
$countQuery = "SELECT COUNT(*) FROM news n LEFT JOIN categories c ON n.category_id = c.id $whereClause";
$countStmt = $conn->prepare($countQuery);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Get news with pagination - FIXED: Use PDO::PARAM_INT for LIMIT/OFFSET
$query = "
    SELECT n.*, c.name as category_name 
    FROM news n 
    LEFT JOIN categories c ON n.category_id = c.id 
    $whereClause
    ORDER BY n.created_at DESC 
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);

// Bind search parameters first
foreach ($params as $index => $param) {
    $stmt->bindValue($index + 1, $param);
}

// Bind LIMIT and OFFSET as integers - THIS FIXES THE ERROR
$stmt->bindValue(count($params) + 1, $recordsPerPage, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);

$stmt->execute();
$newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter dropdown
$categoriesStmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage News - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
        .action-buttons .btn {
            margin: 0 2px;
            padding: 0.25rem 0.5rem;
        }
        .news-thumbnail {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 5px;
        }
        .search-filters {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stats-row {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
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
                        <a class="nav-link text-white" href="index.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a class="nav-link text-white" href="add-news.php">
                            <i class="fas fa-plus"></i> Add News
                        </a>
                        <a class="nav-link text-white active" href="manage-news.php">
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
                    <h2><i class="fas fa-newspaper text-primary"></i> Manage News</h2>
                    <a href="add-news.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Article
                    </a>
                </div>

                <!-- Stats Row -->
                <div class="stats-row">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h4><?php echo number_format($totalRecords); ?></h4>
                            <small>Total Articles</small>
                        </div>
                        <div class="col-md-3">
                            <h4><?php echo $conn->query("SELECT COUNT(*) FROM news WHERE status = 'published'")->fetchColumn(); ?></h4>
                            <small>Published</small>
                        </div>
                        <div class="col-md-3">
                            <h4><?php echo $conn->query("SELECT COUNT(*) FROM news WHERE status = 'draft'")->fetchColumn(); ?></h4>
                            <small>Drafts</small>
                        </div>
                        <div class="col-md-3">
                            <h4><?php echo $conn->query("SELECT SUM(views) FROM news")->fetchColumn() ?: 0; ?></h4>
                            <small>Total Views</small>
                        </div>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Search & Filter Panel -->
                <div class="search-filters">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label"><i class="fas fa-search"></i> Search Articles</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($searchTerm); ?>" 
                                   placeholder="Search by title or content...">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label"><i class="fas fa-filter"></i> Status</label>
                            <select class="form-control" name="status">
                                <option value="">All Status</option>
                                <option value="published" <?php echo $statusFilter === 'published' ? 'selected' : ''; ?>>Published</option>
                                <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="archived" <?php echo $statusFilter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label"><i class="fas fa-folder"></i> Category</label>
                            <select class="form-control" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="d-grid w-100">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (!empty($searchTerm) || !empty($statusFilter) || $categoryFilter > 0): ?>
                        <div class="mt-3">
                            <a href="manage-news.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times"></i> Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- News Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($newsList)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                                <h4>No Articles Found</h4>
                                <p class="text-muted">
                                    <?php if (!empty($searchTerm) || !empty($statusFilter) || $categoryFilter > 0): ?>
                                        Try adjusting your search filters or <a href="manage-news.php">view all articles</a>.
                                    <?php else: ?>
                                        Start by <a href="add-news.php">adding your first article</a>.
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Image</th>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Views</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($newsList as $news): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($news['featured_image']): ?>
                                                        <img src="../assets/images/<?php echo $news['featured_image']; ?>" 
                                                             alt="Thumbnail" class="news-thumbnail">
                                                    <?php else: ?>
                                                        <div class="news-thumbnail bg-light d-flex align-items-center justify-content-center">
                                                            <i class="fas fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars(truncateText($news['title'], 50)); ?></strong>
                                                    <?php if ($news['is_trending']): ?>
                                                        <span class="badge bg-warning ms-1">Trending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $news['category_name'] ?? 'Uncategorized'; ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $statusClass = $news['status'] == 'published' ? 'success' : ($news['status'] == 'draft' ? 'warning' : 'secondary');
                                                    ?>
                                                    <span class="badge bg-<?php echo $statusClass; ?> status-badge">
                                                        <?php echo ucfirst($news['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <i class="fas fa-eye text-muted"></i> <?php echo number_format($news['views']); ?>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo formatDate($news['created_at'], 'M d, Y'); ?>
                                                    </small>
                                                </td>
                                                <td class="action-buttons">
                                                    <a href="../news-detail.php?id=<?php echo $news['id']; ?>" 
                                                       class="btn btn-sm btn-info" target="_blank" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    <a href="edit-news.php?id=<?php echo $news['id']; ?>" 
                                                       class="btn btn-sm btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <a href="?toggle_status=<?php echo $news['id']; ?><?php echo http_build_query(array_filter(['search' => $searchTerm, 'status' => $statusFilter, 'category' => $categoryFilter])); ?>" 
                                                       class="btn btn-sm btn-<?php echo $news['status'] == 'published' ? 'secondary' : 'success'; ?>" 
                                                       title="Toggle Status"
                                                       onclick="return confirm('Are you sure you want to change the status?')">
                                                        <i class="fas fa-<?php echo $news['status'] == 'published' ? 'eye-slash' : 'eye'; ?>"></i>
                                                    </a>
                                                    
                                                    <a href="?delete=<?php echo $news['id']; ?>" 
                                                       class="btn btn-sm btn-danger" title="Delete"
                                                       onclick="return confirm('Are you sure you want to delete this news? This action cannot be undone.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <div class="mt-4 d-flex justify-content-between align-items-center">
                                    <div class="text-muted">
                                        Showing <?php echo (($page - 1) * $recordsPerPage) + 1; ?> to 
                                        <?php echo min($page * $recordsPerPage, $totalRecords); ?> of 
                                        <?php echo number_format($totalRecords); ?> articles
                                    </div>
                                    
                                    <nav aria-label="Page navigation">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter(['search' => $searchTerm, 'status' => $statusFilter, 'category' => $categoryFilter])); ?>">
                                                        <i class="fas fa-chevron-left"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter(['search' => $searchTerm, 'status' => $statusFilter, 'category' => $categoryFilter])); ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter(['search' => $searchTerm, 'status' => $statusFilter, 'category' => $categoryFilter])); ?>">
                                                        <i class="fas fa-chevron-right"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>
