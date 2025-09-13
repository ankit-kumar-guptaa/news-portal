<?php
session_start();
require_once '../config/config.php';

checkAdminAuth();

$db = new Database();
$conn = $db->connect();

// Get news ID
$newsId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$newsId) {
    header('Location: manage-news.php');
    exit;
}

// Get news data
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$newsId]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news) {
    header('Location: manage-news.php');
    exit;
}

$message = '';
$messageType = '';

// Handle form submission
if ($_POST) {
    $title = sanitizeInput($_POST['title']);
    $content = $_POST['content'];
    $category_id = (int)$_POST['category_id'];
    $status = $_POST['status'];
    $is_trending = isset($_POST['is_trending']) ? 1 : 0;
    
    // Handle image upload
    $featured_image = $news['featured_image']; // Keep existing image by default
    
    if ($_FILES['featured_image']['size'] > 0) {
        $uploadResult = uploadImage($_FILES['featured_image']);
        if ($uploadResult['success']) {
            // Delete old image if exists
            if ($featured_image && file_exists('../assets/images/' . $featured_image)) {
                unlink('../assets/images/' . $featured_image);
            }
            $featured_image = $uploadResult['filename'];
        } else {
            $message = $uploadResult['message'];
            $messageType = 'danger';
        }
    }
    
    if (empty($message)) {
        try {
            $stmt = $conn->prepare("
                UPDATE news SET 
                title = ?, content = ?, category_id = ?, featured_image = ?, 
                status = ?, is_trending = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $content, $category_id, $featured_image, 
                $status, $is_trending, $newsId
            ]);
            
            $message = "News updated successfully!";
            $messageType = 'success';
            
            // Refresh news data
            $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
            $stmt->execute([$newsId]);
            $news = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Get categories
$stmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active'");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit News - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .current-image {
            max-width: 200px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (same as other admin pages) -->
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
                    <h2>Edit Article</h2>
                    <div>
                        <a href="manage-news.php" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                        <a href="../news-detail.php?id=<?php echo $news['id']; ?>" class="btn btn-info" target="_blank">
                            <i class="fas fa-eye"></i> Preview
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label">Article Title *</label>
                                        <input type="text" class="form-control" name="title" 
                                               value="<?php echo htmlspecialchars($news['title']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Content *</label>
                                        <textarea name="content" id="editor" class="form-control" rows="15" required><?php echo htmlspecialchars($news['content']); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Category *</label>
                                        <select class="form-control" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>" 
                                                        <?php echo ($category['id'] == $news['category_id']) ? 'selected' : ''; ?>>
                                                    <?php echo $category['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Current Featured Image</label>
                                        <?php if ($news['featured_image']): ?>
                                            <div class="mb-2">
                                                <img src="../assets/images/<?php echo $news['featured_image']; ?>" 
                                                     alt="Current Image" class="img-fluid current-image">
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted">No image uploaded</p>
                                        <?php endif; ?>
                                        
                                        <label class="form-label mt-2">Upload New Image</label>
                                        <input type="file" class="form-control" name="featured_image" accept="image/*">
                                        <small class="text-muted">Leave empty to keep current image</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-control" name="status">
                                            <option value="draft" <?php echo ($news['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                            <option value="published" <?php echo ($news['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                            <option value="archived" <?php echo ($news['status'] == 'archived') ? 'selected' : ''; ?>>Archived</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_trending" 
                                                   id="is_trending" <?php echo $news['is_trending'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_trending">
                                                Mark as Trending
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <strong>Created:</strong> <?php echo formatDate($news['created_at']); ?><br>
                                            <strong>Views:</strong> <?php echo number_format($news['views']); ?><br>
                                            <?php if ($news['updated_at']): ?>
                                                <strong>Last Updated:</strong> <?php echo formatDate($news['updated_at']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success btn-lg w-100">
                                        <i class="fas fa-save"></i> Update Article
                                    </button>
                                    
                                    <a href="manage-news.php" class="btn btn-secondary w-100 mt-2">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        CKEDITOR.replace('editor', {
            height: 400,
            toolbar: [
                ['Bold', 'Italic', 'Underline', 'Strike'],
                ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent'],
                ['Link', 'Unlink'],
                ['Image', 'Table'],
                ['TextColor', 'BGColor'],
                ['Maximize'],
                ['Source']
            ]
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
