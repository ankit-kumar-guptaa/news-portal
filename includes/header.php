<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Latest News Portal - Stay updated with breaking news">
    <meta name="keywords" content="news, breaking news, updates, current affairs">
    <meta name="author" content="News Portal">
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - News Portal' : 'News Portal - Latest Updates'; ?></title>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-newspaper"></i> NewsPortal
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    
                    <?php
                    // Get categories for navigation
                    try {
                        $db = new Database();
                        $conn = $db->connect();
                        $stmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active' LIMIT 5");
                        $stmt->execute();
                        $navCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach($navCategories as $category) {
                            echo '<li class="nav-item">';
                            echo '<a class="nav-link" href="category.php?slug=' . $category['slug'] . '">' . ucfirst($category['name']) . '</a>';
                            echo '</li>';
                        }
                    } catch(Exception $e) {
                        // Silent error handling for navigation
                    }
                    ?>
                </ul>
                
                <!-- Search Form -->
                <form class="d-flex me-3" method="GET" action="search.php">
                    <input class="form-control me-2" type="search" name="q" placeholder="Search news..." aria-label="Search">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                
                <!-- Admin Login Link -->
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="admin/login.php">
                            <i class="fas fa-user-shield"></i> Admin
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
