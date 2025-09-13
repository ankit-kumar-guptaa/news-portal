<?php
/**
 * Common Functions for News Portal
 */

// Sanitize input data
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Enhanced createSlug function for SEO URLs
function createSlug($text, $id = null) {
    // Convert to lowercase
    $slug = strtolower($text);
    
    // Remove special characters and replace spaces with hyphens
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // Limit length to 100 characters
    $slug = substr($slug, 0, 100);
    $slug = rtrim($slug, '-');
    
    // Add ID prefix for uniqueness if provided
    if ($id) {
        $slug = $id . '-' . $slug;
    }
    
    return $slug;
}

// Generate unique slug for database
function generateUniqueSlug($conn, $title, $id = null, $existingSlug = null) {
    $baseSlug = createSlug($title);
    $slug = $baseSlug;
    $counter = 1;
    
    // Check if slug exists (excluding current record if editing)
    while (true) {
        $checkQuery = "SELECT COUNT(*) FROM news WHERE slug = ?";
        $params = [$slug];
        
        if ($id && $existingSlug && $slug === $existingSlug) {
            // If editing and slug hasn't changed, it's okay
            break;
        }
        
        if ($id) {
            $checkQuery .= " AND id != ?";
            $params[] = $id;
        }
        
        $stmt = $conn->prepare($checkQuery);
        $stmt->execute($params);
        
        if ($stmt->fetchColumn() == 0) {
            break;
        }
        
        // Generate new slug with counter
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

// Get news by slug
function getNewsBySlug($conn, $slug) {
    $stmt = $conn->prepare("
        SELECT n.*, c.name as category_name, c.slug as category_slug 
        FROM news n 
        LEFT JOIN categories c ON n.category_id = c.id 
        WHERE n.slug = ? AND n.status = 'published'
    ");
    $stmt->execute([$slug]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
// Format date for display
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

// Truncate text with ellipsis
function truncateText($text, $length = 150) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

// Upload image with validation
function uploadImage($file, $uploadDir = 'assets/images/') {
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF allowed.'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size too large. Maximum 5MB allowed.'];
    }
    
    $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', $file['name']);
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file.'];
}

// Check admin authentication
function checkAdminAuth() {
    if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Get news by category
function getNewsByCategory($conn, $categorySlug, $limit = 10) {
    $stmt = $conn->prepare("
        SELECT n.*, c.name as category_name, c.slug as category_slug 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        WHERE c.slug = ? AND n.status = 'published' 
        ORDER BY n.created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$categorySlug, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get related news
function getRelatedNews($conn, $currentNewsId, $categoryId, $limit = 4) {
    $stmt = $conn->prepare("
        SELECT * FROM news 
        WHERE category_id = ? AND id != ? AND status = 'published' 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$categoryId, $currentNewsId, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Update news views count
function updateNewsViews($conn, $newsId) {
    $stmt = $conn->prepare("UPDATE news SET views = views + 1 WHERE id = ?");
    $stmt->execute([$newsId]);
}

// Search news
function searchNews($conn, $query, $limit = 20) {
    $searchTerm = '%' . $query . '%';
    $stmt = $conn->prepare("
        SELECT n.*, c.name as category_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        WHERE (n.title LIKE ? OR n.content LIKE ?) AND n.status = 'published' 
        ORDER BY n.created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$searchTerm, $searchTerm, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Generate pagination
function generatePagination($currentPage, $totalPages, $baseUrl) {
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">Previous</a></li>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = ($i == $currentPage) ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">Next</a></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

// Generate breadcrumb
function generateBreadcrumb($items) {
    $html = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
    $html .= '<li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home"></i> Home</a></li>';
    
    foreach ($items as $item) {
        if (isset($item['url'])) {
            $html .= '<li class="breadcrumb-item"><a href="' . $item['url'] . '">' . $item['title'] . '</a></li>';
        } else {
            $html .= '<li class="breadcrumb-item active" aria-current="page">' . $item['title'] . '</li>';
        }
    }
    
    $html .= '</ol></nav>';
    return $html;
}

// Display alert messages
function displayAlert($message, $type = 'info') {
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">
                ' . $message . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
}
?>
