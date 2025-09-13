<?php
session_start();
require_once '../config/config.php';

checkAdminAuth();

$db = new Database();
$conn = $db->connect();

$message = '';
$messageType = '';

// Handle Add Category
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = sanitizeInput($_POST['name']);
    $description = isset($_POST['description']) ? sanitizeInput($_POST['description']) : ''; // Fix undefined key
    $slug = createSlug($name);
    
    if (empty($name)) {
        $message = "Category name is required!";
        $messageType = 'danger';
    } else {
        try {
            // Check if slug already exists
            $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
            $stmt->execute([$slug]);
            
            if ($stmt->fetchColumn() > 0) {
                $slug .= '-' . time(); // Make unique
            }
            
            $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, status, created_at) VALUES (?, ?, ?, 'active', NOW())");
            $stmt->execute([$name, $slug, $description]);
            
            $message = "Category added successfully!";
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = "Error adding category: " . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Handle Edit Category
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $name = sanitizeInput($_POST['name']);
    $description = isset($_POST['description']) ? sanitizeInput($_POST['description']) : ''; // Fix undefined key
    $status = isset($_POST['status']) ? $_POST['status'] : 'active'; // Fix undefined key
    
    try {
        $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $description, $status, $id]);
        
        $message = "Category updated successfully!";
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = "Error updating category: " . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle Delete Category
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    
    try {
        // Check if category has news
        $stmt = $conn->prepare("SELECT COUNT(*) FROM news WHERE category_id = ?");
        $stmt->execute([$deleteId]);
        $newsCount = $stmt->fetchColumn();
        
        if ($newsCount > 0) {
            $message = "Cannot delete category. It has $newsCount news articles. Move or delete those articles first.";
            $messageType = 'warning';
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$deleteId]);
            
            $message = "Category deleted successfully!";
            $messageType = 'success';
        }
    } catch (PDOException $e) {
        $message = "Error deleting category: " . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get all categories with news count
$stmt = $conn->prepare("
    SELECT c.*, 
           COUNT(n.id) as news_count,
           SUM(CASE WHEN n.status = 'published' THEN 1 ELSE 0 END) as published_count
    FROM categories c 
    LEFT JOIN news n ON c.id = n.category_id 
    GROUP BY c.id 
    ORDER BY c.name
");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .category-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .category-card:hover {
            transform: translateY(-5px);
        }
        .stats-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 5px 12px;
            font-size: 0.8rem;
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
                        <a class="nav-link text-white" href="manage-news.php">
                            <i class="fas fa-list"></i> Manage News
                        </a>
                        <a class="nav-link text-white active" href="categories.php">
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
                    <h2><i class="fas fa-folder text-primary"></i> Categories Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus"></i> Add New Category
                    </button>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Categories Overview -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-folder fa-2x mb-2"></i>
                                <h3><?php echo count($categories); ?></h3>
                                <small>Total Categories</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <h3><?php echo count(array_filter($categories, fn($c) => $c['status'] === 'active')); ?></h3>
                                <small>Active Categories</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <i class="fas fa-newspaper fa-2x mb-2"></i>
                                <h3><?php echo array_sum(array_column($categories, 'news_count')); ?></h3>
                                <small>Total Articles</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <i class="fas fa-eye fa-2x mb-2"></i>
                                <h3><?php echo array_sum(array_column($categories, 'published_count')); ?></h3>
                                <small>Published Articles</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Categories Grid -->
                <?php if (empty($categories)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-folder-open fa-4x text-muted mb-4"></i>
                        <h3>No Categories Found</h3>
                        <p class="text-muted mb-4">Start organizing your content by creating your first category.</p>
                        <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="fas fa-plus"></i> Create First Category
                        </button>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($categories as $category): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="category-card card h-100 position-relative">
                                    <div class="stats-badge">
                                        <i class="fas fa-newspaper"></i> <?php echo $category['news_count']; ?>
                                    </div>
                                    
                                    <div class="card-header bg-transparent border-0 pt-4">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h5 class="card-title mb-1">
                                                    <i class="fas fa-folder text-primary"></i> 
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </h5>
                                                <small class="text-muted">
                                                    <i class="fas fa-link"></i> <?php echo htmlspecialchars($category['slug']); ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-<?php echo $category['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($category['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="card-body pt-0">
                                        <p class="card-text text-muted">
                                            <?php 
                                            // Fixed: Use isset() to check if description key exists
                                            echo isset($category['description']) && !empty($category['description']) 
                                                ? htmlspecialchars($category['description']) 
                                                : 'No description available'; 
                                            ?>
                                        </p>
                                        
                                        <div class="row text-center mb-3">
                                            <div class="col-6">
                                                <small class="text-muted">Total</small>
                                                <div class="fw-bold text-info"><?php echo $category['news_count']; ?></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Published</small>
                                                <div class="fw-bold text-success"><?php echo $category['published_count']; ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-transparent border-0">
                                        <div class="btn-group w-100" role="group">
                                            <button class="btn btn-outline-primary btn-sm" 
                                                    onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            
                                            <a href="../category/<?php echo $category['slug']; ?>/" 
                                               class="btn btn-outline-info btn-sm" target="_blank">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            
                                            <?php if ($category['news_count'] == 0): ?>
                                                <a href="?delete=<?php echo $category['id']; ?>" 
                                                   class="btn btn-outline-danger btn-sm"
                                                   onclick="return confirm('Are you sure you want to delete this category?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus text-primary"></i> Add New Category
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name *</label>
                            <input type="text" class="form-control" name="name" required 
                                   placeholder="e.g., Technology, Sports, Entertainment">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Brief description of this category..."></textarea>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            URL slug will be automatically generated from the category name.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit text-warning"></i> Edit Category
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_category_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name *</label>
                            <input type="text" class="form-control" name="name" id="edit_category_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_category_description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status" id="edit_category_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-save"></i> Update Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCategory(category) {
            document.getElementById('edit_category_id').value = category.id;
            document.getElementById('edit_category_name').value = category.name;
            // Fix: Check if description exists before setting value
            document.getElementById('edit_category_description').value = category.description || '';
            document.getElementById('edit_category_status').value = category.status || 'active';
            
            new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
        }
    </script>
</body>
</html>
