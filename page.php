<?php
require_once 'config/database.php';

$pageId = validateId($_GET['id'] ?? 0);
if (!$pageId) {
    header('Location: index.php');
    exit();
}

// Get page details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, a.username as author_name 
                       FROM pages p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       LEFT JOIN admins a ON p.author_id = a.id 
                       WHERE p.id = :id AND p.status = 'published'");
$stmt->execute(['id' => $pageId]);
$page = $stmt->fetch();

if (!$page) {
    header('Location: index.php');
    exit();
}

// Get page image if exists
$stmt = $pdo->prepare("SELECT * FROM images WHERE page_id = :page_id LIMIT 1");
$stmt->execute(['page_id' => $pageId]);
$image = $stmt->fetch();

// Get approved comments
$stmt = $pdo->prepare("SELECT * FROM comments WHERE page_id = :page_id AND status = 'approved' ORDER BY created_at DESC");
$stmt->execute(['page_id' => $pageId]);
$comments = $stmt->fetchAll();

// Handle comment submission
$commentError = '';
$commentSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $authorName = sanitizeString($_POST['author_name'] ?? '');
    $content = sanitizeString($_POST['content'] ?? '');
    $captcha = $_POST['captcha'] ?? '';
    
    if (empty($authorName) || empty($content)) {
        $commentError = 'Please fill in all fields.';
    } elseif (empty($captcha) || !isset($_SESSION['captcha']) || strtolower($captcha) !== strtolower($_SESSION['captcha'])) {
        $commentError = 'Invalid CAPTCHA. Please try again.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO comments (page_id, author_name, content, status) VALUES (:page_id, :author_name, :content, 'pending')");
        if ($stmt->execute(['page_id' => $pageId, 'author_name' => $authorName, 'content' => $content])) {
            $commentSuccess = 'Comment submitted successfully! It will be reviewed before being published.';
            unset($_SESSION['captcha']);
        } else {
            $commentError = 'Failed to submit comment. Please try again.';
        }
    }
}

// Generate CAPTCHA
function generateCaptcha() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $captcha = '';
    for ($i = 0; $i < 5; $i++) {
        $captcha .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $captcha;
}

if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = generateCaptcha();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page['title']) ?> - Keep Warm Ministries</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
        }
        .captcha-image {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px;
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 3px;
            text-align: center;
            color: #333;
            border-radius: 5px;
        }
        .comment-box {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin-bottom: 15px;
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
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row">
                <div class="col">
                    <h1><?= htmlspecialchars($page['title']) ?></h1>
                    <p class="mb-0">
                        <span class="badge bg-light text-dark"><?= htmlspecialchars($page['category_name']) ?></span>
                        • By <?= htmlspecialchars($page['author_name'] ?? 'Unknown') ?>
                        • <?= date('F j, Y', strtotime($page['created_at'])) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <article class="mb-5">
                    <?php if ($image): ?>
                        <div class="mb-4">
                            <img src="uploads/<?= htmlspecialchars($image['filename']) ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?= htmlspecialchars($image['original_name']) ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div class="content">
                        <?= nl2br(htmlspecialchars($page['content'])) ?>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                        <div class="mt-4">
                            <a href="admin/page_edit.php?id=<?= $page['id'] ?>" class="btn btn-outline-primary">
                                Edit This Page
                            </a>
                        </div>
                    <?php endif; ?>
                </article>

                <!-- Comments Section -->
                <section class="comments-section">
                    <h3>Comments (<?= count($comments) ?>)</h3>
                    
                    <!-- Comment Form -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Leave a Comment</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($commentError): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($commentError) ?></div>
                            <?php endif; ?>
                            
                            <?php if ($commentSuccess): ?>
                                <div class="alert alert-success"><?= htmlspecialchars($commentSuccess) ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="author_name" class="form-label">Your Name</label>
                                    <input type="text" class="form-control" id="author_name" name="author_name" 
                                           value="<?= htmlspecialchars($_POST['author_name'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="content" class="form-label">Comment</label>
                                    <textarea class="form-control" id="content" name="content" rows="4" required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="captcha" class="form-label">CAPTCHA Verification</label>
                                    <div class="captcha-image mb-2"><?= $_SESSION['captcha'] ?></div>
                                    <input type="text" class="form-control" id="captcha" name="captcha" 
                                           placeholder="Enter the characters above" required>
                                </div>
                                
                                <button type="submit" name="submit_comment" class="btn btn-primary">Submit Comment</button>
                            </form>
                        </div>
                    </div>

                    <!-- Display Comments -->
                    <?php if (empty($comments)): ?>
                        <p class="text-muted">No comments yet. Be the first to comment!</p>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment-box">
                                <h6 class="mb-2"><?= htmlspecialchars($comment['author_name']) ?></h6>
                                <p class="mb-2"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
                                <small class="text-muted">
                                    <?= date('F j, Y \a\t g:i A', strtotime($comment['created_at'])) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Page Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Category:</strong> <?= htmlspecialchars($page['category_name']) ?></p>
                        <p><strong>Author:</strong> <?= htmlspecialchars($page['author_name'] ?? 'Unknown') ?></p>
                        <p><strong>Created:</strong> <?= date('F j, Y', strtotime($page['created_at'])) ?></p>
                        <?php if ($page['updated_at'] !== $page['created_at']): ?>
                            <p><strong>Last Updated:</strong> <?= date('F j, Y', strtotime($page['updated_at'])) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="index.php" class="btn btn-outline-secondary">← Back to Home</a>
                </div>
            </div>
        </div>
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