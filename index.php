<?php
require_once 'config/config.php';

$db = new Database();
$conn = $db->connect();

// Search and Filter Parameters
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$categorySlug = isset($_GET['category']) ? trim($_GET['category']) : '';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'latest';

// Build WHERE clause
$whereConditions = ["n.status = 'published'"];
$params = [];

if (!empty($searchTerm)) {
    $whereConditions[] = "(n.title LIKE ? OR n.content LIKE ?)";
    $params[] = '%' . $searchTerm . '%';
    $params[] = '%' . $searchTerm . '%';
}

if (!empty($categorySlug)) {
    $whereConditions[] = "c.slug = ?";
    $params[] = $categorySlug;
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Sort options
$orderBy = match($sortBy) {
    'popular' => 'ORDER BY n.views DESC, n.created_at DESC',
    'trending' => 'ORDER BY n.is_trending DESC, n.views DESC, n.created_at DESC',
    'oldest' => 'ORDER BY n.created_at ASC',
    default => 'ORDER BY n.created_at DESC'
};

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$recordsPerPage = NEWS_PER_PAGE;
$offset = ($page - 1) * $recordsPerPage;

// Get total records
$countQuery = "
    SELECT COUNT(*) 
    FROM news n 
    LEFT JOIN categories c ON n.category_id = c.id 
    $whereClause
";
$countStmt = $conn->prepare($countQuery);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Get news with filters
$newsQuery = "
    SELECT n.*, c.name as category_name, c.slug as category_slug
    FROM news n 
    LEFT JOIN categories c ON n.category_id = c.id 
    $whereClause
    $orderBy
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($newsQuery);

// Bind parameters
foreach ($params as $index => $param) {
    $stmt->bindValue($index + 1, $param);
}
$stmt->bindValue(count($params) + 1, $recordsPerPage, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);

$stmt->execute();
$newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get trending news (separate query)
$trendingStmt = $conn->prepare("
    SELECT n.*, c.name as category_name, c.slug as category_slug
    FROM news n 
    LEFT JOIN categories c ON n.category_id = c.id 
    WHERE n.status = 'published' AND n.is_trending = 1 
    ORDER BY n.views DESC 
    LIMIT 4
");
$trendingStmt->execute();
$trendingNews = $trendingStmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter dropdown
$categoriesStmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Latest News";
if (!empty($searchTerm)) {
    $pageTitle = "Search Results for: " . htmlspecialchars($searchTerm);
} elseif (!empty($categorySlug)) {
    $category = array_filter($categories, fn($c) => $c['slug'] === $categorySlug);
    if (!empty($category)) {
        $pageTitle = reset($category)['name'] . " News";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .search-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 0;
            color: white;
        }
        .filter-bar {
            background: #f8f9fa;
            padding: 20px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .news-grid {
            min-height: 400px;
        }
        .sort-pills .btn {
            border-radius: 25px;
            margin: 0 5px 10px 0;
        }
        .category-pills .btn {
            border-radius: 20px;
            margin: 0 5px 5px 0;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Search Hero Section -->
    <section class="search-hero">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h1 class="display-5 fw-bold mb-4">
                        <?php if (!empty($searchTerm)): ?>
                            <i class="fas fa-search"></i> Search Results
                        <?php elseif (!empty($categorySlug)): ?>
                            <i class="fas fa-folder"></i> <?php echo $pageTitle; ?>
                        <?php else: ?>
                            <i class="fas fa-newspaper"></i> Latest News Portal
                        <?php endif; ?>
                    </h1>
                    
                    <?php if (!empty($searchTerm)): ?>
                        <p class="lead">Found <?php echo number_format($totalRecords); ?> results for "<?php echo htmlspecialchars($searchTerm); ?>"</p>
                    <?php endif; ?>
                    
                    <!-- Enhanced Search Form -->
                    <form method="GET" class="row g-3 justify-content-center mt-4">
                        <div class="col-md-6">
                            <div class="input-group input-group-lg">
                                <input type="text" class="form-control" name="search" 
                                       value="<?php echo htmlspecialchars($searchTerm); ?>"
                                       placeholder="Search news articles..." 
                                       style="border-radius: 25px 0 0 25px;">
                                <button class="btn btn-warning" type="submit" style="border-radius: 0 25px 25px 0;">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                        </div>
                        <?php if (!empty($categorySlug)): ?>
                            <input type="hidden" name="category" value="<?php echo $categorySlug; ?>">
                        <?php endif; ?>
                        <?php if ($sortBy !== 'latest'): ?>
                            <input type="hidden" name="sort" value="<?php echo $sortBy; ?>">
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Filter & Sort Bar -->
    <section class="filter-bar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="mb-2">
                        <i class="fas fa-filter text-primary"></i> Filter by Category:
                    </h6>
                    <div class="category-pills">
                        <a href="?" class="btn btn-sm <?php echo empty($categorySlug) ? 'btn-primary' : 'btn-outline-primary'; ?>">
                            All News
                        </a>
                        <?php foreach ($categories as $category): ?>
                            <a href="?category=<?php echo $category['slug']; ?><?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?><?php echo $sortBy !== 'latest' ? '&sort=' . $sortBy : ''; ?>" 
                               class="btn btn-sm <?php echo $categorySlug === $category['slug'] ? 'btn-success' : 'btn-outline-success'; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6 class="mb-2">
                        <i class="fas fa-sort text-warning"></i> Sort by:
                    </h6>
                    <div class="sort-pills">
                        <a href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => 'latest'])); ?>" 
                           class="btn btn-sm <?php echo $sortBy === 'latest' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                            <i class="fas fa-clock"></i> Latest
                        </a>
                        <a href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => 'popular'])); ?>" 
                           class="btn btn-sm <?php echo $sortBy === 'popular' ? 'btn-info' : 'btn-outline-info'; ?>">
                            <i class="fas fa-fire"></i> Popular
                        </a>
                        <a href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => 'trending'])); ?>" 
                           class="btn btn-sm <?php echo $sortBy === 'trending' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                            <i class="fas fa-trending-up"></i> Trending
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- News Grid -->
    <section class="py-5 news-grid">
        <div class="container">
            <?php if (empty($newsList)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h3>No Articles Found</h3>
                    <p class="text-muted mb-4">
                        <?php if (!empty($searchTerm)): ?>
                            No articles found for "<?php echo htmlspecialchars($searchTerm); ?>". Try different keywords.
                        <?php elseif (!empty($categorySlug)): ?>
                            No articles found in this category yet.
                        <?php else: ?>
                            No articles available at the moment.
                        <?php endif; ?>
                    </p>
                    <div>
                        <a href="?" class="btn btn-primary me-2">
                            <i class="fas fa-home"></i> View All News
                        </a>
                        <a href="admin/login.php" class="btn btn-outline-primary">
                            <i class="fas fa-plus"></i> Add News
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Results Summary -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h5 class="mb-0">
                            Showing <?php echo number_format($totalRecords); ?> 
                            <?php echo $totalRecords === 1 ? 'article' : 'articles'; ?>
                            <?php if (!empty($searchTerm) || !empty($categorySlug)): ?>
                                <small class="text-muted">
                                    <?php if (!empty($searchTerm)): ?>
                                        for "<?php echo htmlspecialchars($searchTerm); ?>"
                                    <?php endif; ?>
                                    <?php if (!empty($categorySlug)): ?>
                                        in <?php echo htmlspecialchars($pageTitle); ?>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </h5>
                    </div>
                    
                    <?php if (!empty($searchTerm) || !empty($categorySlug) || $sortBy !== 'latest'): ?>
                        <a href="?" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times"></i> Clear All Filters
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- News Grid -->
                <div class="row">
                    <?php foreach ($newsList as $index => $news): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <article class="card h-100 shadow-sm news-card">
                                <?php if ($news['featured_image']): ?>
                                    <div class="position-relative">
                                        <img src="assets/images/<?php echo $news['featured_image']; ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($news['title']); ?>" 
                                             style="height: 200px; object-fit: cover;">
                                        
                                        <?php if ($news['is_trending']): ?>
                                            <span class="position-absolute top-0 start-0 badge bg-danger m-2">
                                                <i class="fas fa-fire"></i> Trending
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($news['category_name']): ?>
                                            <span class="position-absolute top-0 end-0 badge bg-primary m-2">
                                                <?php echo htmlspecialchars($news['category_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center position-relative" style="height: 200px;">
                                        <i class="fas fa-newspaper fa-3x text-muted"></i>
                                        
                                        <?php if ($news['is_trending']): ?>
                                            <span class="position-absolute top-0 start-0 badge bg-danger m-2">
                                                <i class="fas fa-fire"></i> Trending
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($news['category_name']): ?>
                                            <span class="position-absolute top-0 end-0 badge bg-primary m-2">
                                                <?php echo htmlspecialchars($news['category_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">
                                        <a href="news-detail.php?id=<?php echo $news['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($news['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <p class="card-text flex-grow-1 text-muted">
                                        <?php echo truncateText(strip_tags($news['content']), 120); ?>
                                    </p>
                                    
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-alt"></i> 
                                                <?php echo formatDate($news['created_at'], 'M d, Y'); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-eye"></i> <?php echo number_format($news['views']); ?>
                                            </small>
                                        </div>
                                        
                                        <a href="news-detail.php?id=<?php echo $news['id']; ?>" 
                                           class="btn btn-primary btn-sm w-100">
                                            <i class="fas fa-arrow-right"></i> Read Full Article
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="News pagination" class="mt-5">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="text-muted">
                                Showing <?php echo (($page - 1) * $recordsPerPage) + 1; ?> to 
                                <?php echo min($page * $recordsPerPage, $totalRecords); ?> of 
                                <?php echo number_format($totalRecords); ?> articles
                            </div>
                        </div>
                        
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => $sortBy, 'page' => $page - 1])); ?>">
                                        <i class="fas fa-chevron-left"></i> Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            if ($startPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => $sortBy, 'page' => 1])); ?>">1</a>
                                </li>
                                <?php if ($startPage > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => $sortBy, 'page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => $sortBy, 'page' => $totalPages])); ?>"><?php echo $totalPages; ?></a>
                                </li>
                            <?php endif; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_filter(['search' => $searchTerm, 'category' => $categorySlug, 'sort' => $sortBy, 'page' => $page + 1])); ?>">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Trending Sidebar (if not filtering) -->
    <?php if (empty($searchTerm) && empty($categorySlug) && !empty($trendingNews)): ?>
        <section class="py-5 bg-light">
            <div class="container">
                <h2 class="text-center mb-5">
                    <i class="fas fa-fire text-danger"></i> Trending Now
                </h2>
                <div class="row">
                    <?php foreach ($trendingNews as $trending): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card trending-card border-left-danger">
                                <div class="row g-0">
                                    <div class="col-4">
                                        <?php if ($trending['featured_image']): ?>
                                            <img src="assets/images/<?php echo $trending['featured_image']; ?>" 
                                                 class="img-fluid rounded-start h-100" 
                                                 style="object-fit: cover;" 
                                                 alt="<?php echo htmlspecialchars($trending['title']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center h-100 rounded-start">
                                                <i class="fas fa-fire text-danger fa-2x"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body">
                                            <h6 class="card-title mb-2">
                                                <a href="news-detail.php?id=<?php echo $trending['id']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($trending['title']); ?>
                                                </a>
                                            </h6>
                                            <p class="card-text small text-muted mb-2">
                                                <?php echo truncateText(strip_tags($trending['content']), 80); ?>
                                            </p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar"></i> <?php echo formatDate($trending['created_at'], 'M d'); ?>
                                                </small>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-eye"></i> <?php echo number_format($trending['views']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    
    <script>
        // Enhanced search with auto-suggestions
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.addEventListener('keyup', function(e) {
                    if (e.key === 'Enter') {
                        this.closest('form').submit();
                    }
                });
            }
            
            // Smooth scroll to results
            if (window.location.search.includes('search=') || window.location.search.includes('category=')) {
                document.querySelector('.news-grid').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }
        });
    </script>
</body>
</html>
