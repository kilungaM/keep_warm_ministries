<?php
require_once 'config/database.php';

// Get all categories for navigation
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get recent pages for homepage display
$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM pages p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.status = 'published' 
                     ORDER BY p.created_at DESC LIMIT 6");
$recentPages = $stmt->fetchAll();

// Handle search
$searchResults = [];
$searchTerm = '';
$selectedCategory = '';

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchTerm = sanitizeString($_GET['search']);
    $selectedCategory = isset($_GET['category']) ? validateId($_GET['category']) : '';
    
    $sql = "SELECT p.*, c.name as category_name FROM pages p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'published' AND p.title LIKE :search";
    
    $params = ['search' => "%$searchTerm%"];
    
    if ($selectedCategory) {
        $sql .= " AND p.category_id = :category";
        $params['category'] = $selectedCategory;
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $searchResults = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keep Warm Ministries - CMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
            text-align: center;
        }
        .card {
            transition: transform 0.2s;
            height: 100%;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .navbar-brand {
            font-weight: bold;
        }
        .category-nav {
            background-color: #f8f9fa;
            padding: 15px 0;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Keep Warm Ministries</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin/pages.php">Manage Pages</a></li>
                                <li><a class="dropdown-item" href="admin/categories.php">Categories</a></li>
                                <li><a class="dropdown-item" href="admin/volunteers.php">Volunteers</a></li>
                                <li><a class="dropdown-item" href="admin/events.php">Events</a></li>
                                <li><a class="dropdown-item" href="admin/blankets.php">Blankets</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <!-- Search Form -->
                <form class="d-flex me-3" method="GET">
                    <select class="form-select form-select-sm me-2" name="category" style="width: auto;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $selectedCategory == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input class="form-control form-control-sm" type="search" name="search" 
                           placeholder="Search..." value="<?= htmlspecialchars($searchTerm) ?>">
                    <button class="btn btn-outline-light btn-sm" type="submit">Search</button>
                </form>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <span class="navbar-text me-2">Hello, <?= htmlspecialchars($_SESSION['username']) ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Category Navigation -->
    <div class="category-nav">
        <div class="container">
            <div class="row">
                <div class="col">
                    <h6 class="mb-2">Browse by Category:</h6>
                    <?php foreach ($categories as $category): ?>
                        <a href="?category=<?= $category['id'] ?>" class="btn btn-outline-secondary btn-sm me-2 mb-2">
                            <?= htmlspecialchars($category['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($searchTerm)): ?>
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="container">
                <h1 class="display-4 mb-4">Keep Warm Ministries</h1>
                <p class="lead mb-4">Spreading warmth through faith and community service</p>
                <a href="#content" class="btn btn-light btn-lg">Explore Our Ministry</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container my-5" id="content">
        <?php if (!empty($searchTerm)): ?>
            <div class="row mb-4">
                <div class="col">
                    <h2>Search Results</h2>
                    <p class="text-muted">
                        Found <?= count($searchResults) ?> results for "<?= htmlspecialchars($searchTerm) ?>"
                        <?= $selectedCategory ? ' in selected category' : '' ?>
                    </p>
                </div>
            </div>
            
            <div class="row">
                <?php if (empty($searchResults)): ?>
                    <div class="col">
                        <div class="alert alert-info">
                            <h5>No results found</h5>
                            <p>Try searching with different keywords or browse our categories above.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($searchResults as $page): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($page['title']) ?></h5>
                                    <p class="card-text"><?= htmlspecialchars(substr($page['content'], 0, 150)) ?>...</p>
                                    <p class="text-muted small">
                                        Category: <?= htmlspecialchars($page['category_name']) ?><br>
                                        <?= date('M d, Y', strtotime($page['created_at'])) ?>
                                    </p>
                                    <a href="page.php?id=<?= $page['id'] ?>" class="btn btn-primary">Read More</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Recent Content -->
            <div class="row mb-4">
                <div class="col">
                    <h2>Recent Updates</h2>
                    <p class="text-muted">Stay up to date with our latest ministry activities</p>
                </div>
            </div>
            
            <div class="row">
                <?php foreach ($recentPages as $page): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($page['title']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars(substr($page['content'], 0, 150)) ?>...</p>
                                <p class="text-muted small">
                                    Category: <?= htmlspecialchars($page['category_name']) ?><br>
                                    <?= date('M d, Y', strtotime($page['created_at'])) ?>
                                </p>
                                <a href="page.php?id=<?= $page['id'] ?>" class="btn btn-primary">Read More</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Keep Warm Ministries</h5>
                    <p>Spreading warmth and hope through Christian service in Winnipeg, Manitoba.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>&copy; <?= date('Y') ?> Keep Warm Ministries. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>