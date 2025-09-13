<?php
require_once 'config/config.php';

$db = new Database();
$conn = $db->connect();

// Get news ID from URL
$newsId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($newsId <= 0) {
    header('Location: index.php');
    exit;
}

// Get news by ID
$stmt = $conn->prepare("
    SELECT n.*, c.name as category_name, c.slug as category_slug 
    FROM news n 
    LEFT JOIN categories c ON n.category_id = c.id 
    WHERE n.id = ? AND n.status = 'published'
");
$stmt->execute([$newsId]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news) {
    header('Location: index.php');
    exit;
}

// Update view count
$updateStmt = $conn->prepare("UPDATE news SET views = views + 1 WHERE id = ?");
$updateStmt->execute([$newsId]);

// Get related news
$relatedStmt = $conn->prepare("
    SELECT * FROM news 
    WHERE category_id = ? AND id != ? AND status = 'published' 
    ORDER BY created_at DESC 
    LIMIT 5
");
$relatedStmt->execute([$news['category_id'], $news['id']]);
$relatedNews = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

// Get popular news
$popularStmt = $conn->prepare("
    SELECT * FROM news 
    WHERE status = 'published' AND id != ?
    ORDER BY views DESC 
    LIMIT 5
");
$popularStmt->execute([$news['id']]);
$popularNews = $popularStmt->fetchAll(PDO::FETCH_ASSOC);

// Get latest news
$latestStmt = $conn->prepare("
    SELECT * FROM news 
    WHERE status = 'published' AND id != ?
    ORDER BY created_at DESC 
    LIMIT 5
");
$latestStmt->execute([$news['id']]);
$latestNews = $latestStmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$categoriesStmt = $conn->prepare("
    SELECT c.*, COUNT(n.id) as news_count 
    FROM categories c 
    LEFT JOIN news n ON c.id = n.category_id AND n.status = 'published'
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY news_count DESC 
    LIMIT 8
");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = $news['title'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars(truncateText(strip_tags($news['content']), 160)); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($news['category_name'] ?? 'news'); ?>, latest news, breaking news">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo htmlspecialchars($news['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars(truncateText(strip_tags($news['content']), 160)); ?>">
    <meta property="og:image" content="<?php echo $news['featured_image'] ? SITE_URL . '/assets/images/' . $news['featured_image'] : ''; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . '/news-detail.php?id=' . $news['id']; ?>">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        /* News Detail Specific Styles */
        .news-detail-hero {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .news-detail-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .news-meta-bar {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        
        .article-content {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #2c3e50;
            text-align: justify;
        }
        
        .article-content p {
            margin-bottom: 1.5rem;
        }
        
        .featured-image {
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            margin-bottom: 25px;
        }
        
        /* Sidebar Styles */
        .news-sidebar {
            background: white;
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .sidebar-widget {
            padding: 25px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .sidebar-widget:last-child {
            border-bottom: none;
        }
        
        .sidebar-widget h5 {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
            position: relative;
        }
        
        .sidebar-widget h5::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 30px;
            height: 2px;
            background: #764ba2;
        }
        
        .news-item-sidebar {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f5f5f5;
            transition: all 0.3s ease;
        }
        
        .news-item-sidebar:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .news-item-sidebar:hover {
            transform: translateX(5px);
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
        }
        
        .news-item-sidebar img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .news-item-content h6 {
            font-size: 0.9rem;
            line-height: 1.4;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        .news-item-content h6 a {
            text-decoration: none;
            color: inherit;
            transition: color 0.3s ease;
        }
        
        .news-item-content h6 a:hover {
            color: #667eea;
        }
        
        .news-item-meta {
            font-size: 0.75rem;
            color: #6c757d;
        }
        
        .category-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 12px 15px;
            margin-bottom: 8px;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .category-item:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateX(5px);
            border-left-color: #ffc107;
        }
        
        .category-count {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: auto;
        }
        
        .share-buttons {
            text-align: center;
            padding: 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .share-buttons .btn {
            margin: 0 5px;
            border-radius: 25px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .share-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .reading-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            z-index: 1050;
            transition: width 0.3s ease;
        }
        
        .sticky-sidebar {
            position: sticky;
            top: 100px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .news-detail-content {
                padding: 20px;
            }
            
            .sidebar-widget {
                padding: 20px;
            }
            
            .sticky-sidebar {
                position: relative;
                top: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Reading Progress Bar -->
    <div class="reading-progress" id="reading-progress"></div>
    
    <?php include 'includes/header.php'; ?>
    
    <!-- Breadcrumb -->
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="index.php"><i class="fas fa-home"></i> Home</a>
                </li>
                <?php if ($news['category_name']): ?>
                    <li class="breadcrumb-item">
                        <a href="index.php?category=<?php echo urlencode($news['category_slug']); ?>">
                            <i class="fas fa-folder"></i> <?php echo htmlspecialchars($news['category_name']); ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page">
                    <?php echo htmlspecialchars(truncateText($news['title'], 50)); ?>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="container my-4">
        <div class="row">
            <!-- Article Content -->
            <div class="col-lg-8">
                <!-- Hero Section -->
                <div class="news-detail-hero">
                    <?php if ($news['category_name']): ?>
                        <span class="badge bg-primary mb-3 fs-6">
                            <i class="fas fa-folder"></i> <?php echo htmlspecialchars($news['category_name']); ?>
                        </span>
                    <?php endif; ?>
                    
                    <h1 class="display-5 fw-bold mb-4 text-dark">
                        <?php echo htmlspecialchars($news['title']); ?>
                    </h1>
                    
                    <div class="news-meta-bar">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-calendar-alt text-primary me-2"></i>
                                    <span class="text-muted">
                                        <?php echo formatDate($news['created_at'], 'F j, Y \a\t g:i A'); ?>
                                    </span>
                                </div>
                                
                                <?php if ($news['updated_at'] && $news['updated_at'] !== $news['created_at']): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-edit text-warning me-2"></i>
                                        <span class="text-muted">
                                            Updated: <?php echo formatDate($news['updated_at'], 'M j, Y'); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-6 text-md-end">
                                <div class="d-flex align-items-center justify-content-md-end">
                                    <i class="fas fa-eye text-info me-2"></i>
                                    <span class="text-muted me-3">
                                        <?php echo number_format($news['views']); ?> views
                                    </span>
                                    
                                    <?php if ($news['is_trending']): ?>
                                        <span class="badge bg-danger fs-6">
                                            <i class="fas fa-fire"></i> Trending
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Featured Image -->
                <?php if ($news['featured_image']): ?>
                    <img src="assets/images/<?php echo htmlspecialchars($news['featured_image']); ?>" 
                         class="img-fluid featured-image w-100" 
                         alt="<?php echo htmlspecialchars($news['title']); ?>"
                         style="max-height: 400px; object-fit: cover;">
                <?php endif; ?>

                <!-- Article Content -->
                <div class="news-detail-content">
                    <div class="article-content">
                        <?php echo nl2br(htmlspecialchars($news['content'])); ?>
                    </div>
                    
                    <!-- Article Footer -->
                    <div class="mt-5 pt-4 border-top">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="fas fa-share-alt"></i> Share this article:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . '/news-detail.php?id=' . $news['id']); ?>" 
                                       class="btn btn-primary btn-sm" target="_blank">
                                        <i class="fab fa-facebook-f"></i> Facebook
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . '/news-detail.php?id=' . $news['id']); ?>&text=<?php echo urlencode($news['title']); ?>" 
                                       class="btn btn-info btn-sm" target="_blank">
                                        <i class="fab fa-twitter"></i> Twitter
                                    </a>
                                    <a href="https://wa.me/?text=<?php echo urlencode($news['title'] . ' - ' . SITE_URL . '/news-detail.php?id=' . $news['id']); ?>" 
                                       class="btn btn-success btn-sm" target="_blank">
                                        <i class="fab fa-whatsapp"></i> WhatsApp
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                                <a href="index.php" class="btn btn-outline-primary">
                                    <i class="fas fa-arrow-left"></i> Back to News
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sticky-sidebar">
                    <!-- Share Widget -->
                    <div class="news-sidebar mb-4">
                        <div class="share-buttons">
                            <h5 class="mb-3"><i class="fas fa-share-alt"></i> Share Article</h5>
                            <div class="d-grid gap-2">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . '/news-detail.php?id=' . $news['id']); ?>" 
                                   class="btn btn-light" target="_blank">
                                    <i class="fab fa-facebook-f text-primary"></i> Share on Facebook
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . '/news-detail.php?id=' . $news['id']); ?>&text=<?php echo urlencode($news['title']); ?>" 
                                   class="btn btn-light" target="_blank">
                                    <i class="fab fa-twitter text-info"></i> Tweet Article
                                </a>
                                <a href="mailto:?subject=<?php echo urlencode($news['title']); ?>&body=<?php echo urlencode('Check out this article: ' . SITE_URL . '/news-detail.php?id=' . $news['id']); ?>" 
                                   class="btn btn-light">
                                    <i class="fas fa-envelope text-secondary"></i> Email Article
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Related Articles -->
                    <?php if (!empty($relatedNews)): ?>
                        <div class="news-sidebar mb-4">
                            <div class="sidebar-widget">
                                <h5><i class="fas fa-newspaper text-primary"></i> Related Articles</h5>
                                <?php foreach ($relatedNews as $related): ?>
                                    <div class="news-item-sidebar">
                                        <?php if ($related['featured_image']): ?>
                                            <img src="assets/images/<?php echo htmlspecialchars($related['featured_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($related['title']); ?>">
                                        <?php else: ?>
                                            <div style="width: 70px; height: 70px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                                                <i class="fas fa-newspaper text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="news-item-content">
                                            <h6>
                                                <a href="news-detail.php?id=<?php echo $related['id']; ?>">
                                                    <?php echo htmlspecialchars(truncateText($related['title'], 60)); ?>
                                                </a>
                                            </h6>
                                            <div class="news-item-meta">
                                                <i class="fas fa-calendar-alt"></i> <?php echo formatDate($related['created_at'], 'M j'); ?>
                                                <i class="fas fa-eye ms-2"></i> <?php echo number_format($related['views']); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Popular Articles -->
                    <?php if (!empty($popularNews)): ?>
                        <div class="news-sidebar mb-4">
                            <div class="sidebar-widget">
                                <h5><i class="fas fa-fire text-danger"></i> Popular Articles</h5>
                                <?php foreach ($popularNews as $popular): ?>
                                    <div class="news-item-sidebar">
                                        <?php if ($popular['featured_image']): ?>
                                            <img src="assets/images/<?php echo htmlspecialchars($popular['featured_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($popular['title']); ?>">
                                        <?php else: ?>
                                            <div style="width: 70px; height: 70px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                                                <i class="fas fa-fire text-danger"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="news-item-content">
                                            <h6>
                                                <a href="news-detail.php?id=<?php echo $popular['id']; ?>">
                                                    <?php echo htmlspecialchars(truncateText($popular['title'], 60)); ?>
                                                </a>
                                            </h6>
                                            <div class="news-item-meta">
                                                <i class="fas fa-eye text-danger"></i> <?php echo number_format($popular['views']); ?> views
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Latest Articles -->
                    <?php if (!empty($latestNews)): ?>
                        <div class="news-sidebar mb-4">
                            <div class="sidebar-widget">
                                <h5><i class="fas fa-clock text-success"></i> Latest Articles</h5>
                                <?php foreach ($latestNews as $latest): ?>
                                    <div class="news-item-sidebar">
                                        <?php if ($latest['featured_image']): ?>
                                            <img src="assets/images/<?php echo htmlspecialchars($latest['featured_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($latest['title']); ?>">
                                        <?php else: ?>
                                            <div style="width: 70px; height: 70px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                                                <i class="fas fa-clock text-success"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="news-item-content">
                                            <h6>
                                                <a href="news-detail.php?id=<?php echo $latest['id']; ?>">
                                                    <?php echo htmlspecialchars(truncateText($latest['title'], 60)); ?>
                                                </a>
                                            </h6>
                                            <div class="news-item-meta">
                                                <i class="fas fa-calendar-alt"></i> <?php echo formatDate($latest['created_at'], 'M j'); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Categories -->
                    <?php if (!empty($categories)): ?>
                        <div class="news-sidebar mb-4">
                            <div class="sidebar-widget">
                                <h5><i class="fas fa-folder text-warning"></i> Categories</h5>
                                <?php foreach ($categories as $category): ?>
                                    <a href="index.php?category=<?php echo urlencode($category['slug']); ?>" class="category-item">
                                        <span>
                                            <i class="fas fa-folder-open me-2"></i>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </span>
                                        <span class="category-count"><?php echo $category['news_count']; ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    
    <script>
        // Reading progress bar
        window.addEventListener('scroll', function() {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            document.getElementById('reading-progress').style.width = Math.min(scrolled, 100) + '%';
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Auto-scroll to content on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading animation
            document.querySelectorAll('.news-item-sidebar').forEach(item => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
            });
            
            setTimeout(() => {
                document.querySelectorAll('.news-item-sidebar').forEach((item, index) => {
                    setTimeout(() => {
                        item.style.transition = 'all 0.5s ease';
                        item.style.opacity = '1';
                        item.style.transform = 'translateY(0)';
                    }, index * 100);
                });
            }, 200);
        });
    </script>
</body>
</html>
