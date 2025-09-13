<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container text-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <i class="fas fa-newspaper fa-5x text-muted mb-4"></i>
                <h1 class="display-4 fw-bold mb-3">404</h1>
                <h3 class="mb-4">Article Not Found</h3>
                <p class="text-muted mb-4">The news article you're looking for might have been removed, renamed, or doesn't exist.</p>
                <div>
                    <a href="/" class="btn btn-primary me-2">
                        <i class="fas fa-home"></i> Go Home
                    </a>
                    <a href="/search" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i> Search Articles
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
