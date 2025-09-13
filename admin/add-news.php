<?php
session_start();
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use Intervention\Image\ImageManagerStatic as Image;

if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$conn = $db->connect();

$message = '';
$messageType = '';

if($_POST) {
    $title = trim($_POST['title']);
    $content = $_POST['content'];
    $category_id = $_POST['category_id'];
    $status = $_POST['status'];
    $is_trending = isset($_POST['is_trending']) ? 1 : 0;
    
    // Handle image upload
    $featured_image = '';
    if($_FILES['featured_image']['size'] > 0) {
        $uploadDir = '../assets/images/';
        $filename = time() . '_' . $_FILES['featured_image']['name'];
        $filepath = $uploadDir . $filename;
        
        try {
            // Resize and optimize image
            $img = Image::make($_FILES['featured_image']['tmp_name']);
            $img->resize(800, 600, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
            $img->save($filepath, 85);
            $featured_image = $filename;
        } catch(Exception $e) {
            $message = "Image upload failed: " . $e->getMessage();
            $messageType = 'danger';
        }
    }
    
    if(empty($message)) {
        try {
            $stmt = $conn->prepare("INSERT INTO news (title, content, category_id, featured_image, status, is_trending, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$title, $content, $category_id, $featured_image, $status, $is_trending, $_SESSION['admin_id']]);
            
            $message = "News added successfully!";
            $messageType = 'success';
        } catch(PDOException $e) {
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
    <title>Add News - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Include Sidebar (same as dashboard) -->
            
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Add New Article</h2>
                    <a href="manage-news.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>

                <?php if($message): ?>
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
                                        <input type="text" class="form-control" name="title" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Content *</label>
                                        <textarea name="content" id="editor" class="form-control" rows="10" required></textarea>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Category *</label>
                                        <select class="form-control" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Featured Image</label>
                                        <input type="file" class="form-control" name="featured_image" accept="image/*">
                                        <small class="text-muted">Recommended: 800x600px</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-control" name="status">
                                            <option value="draft">Draft</option>
                                            <option value="published">Published</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_trending" id="is_trending">
                                            <label class="form-check-label" for="is_trending">
                                                Mark as Trending
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="fas fa-save"></i> Publish Article
                                    </button>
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
                ['Bold', 'Italic', 'Underline'],
                ['NumberedList', 'BulletedList'],
                ['Link', 'Unlink'],
                ['Image'],
                ['Source']
            ]
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
