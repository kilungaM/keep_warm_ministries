<?php
require_once '../config/database.php';
requireAuth();

$sortBy = $_GET['sort'] ?? 'created_at';
$sortOrder = $_GET['order'] ?? 'DESC';
$allowedSorts = ['title', 'created_at', 'updated_at'];

if (!in_array($sortBy, $allowedSorts)) {
    $sortBy = 'created_at';
}
if (!in_array($sortOrder, ['ASC', 'DESC'])) {
    $sortOrder = 'DESC';
}

// Get all pages with sorting
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, a.username as author_name 
                       FROM pages p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       LEFT JOIN admins a ON p.author_id = a.id 
                       ORDER BY p.$sortBy $sortOrder");
$stmt->execute();
$pages = $stmt->fetchAll();

// Handle delete
if ($_POST['action'] ?? '' === 'delete' && isset($_POST['id'])) {
    $pageId = validateId($_POST['id']);
    if ($pageId) {
        // Delete associated images first
        $stmt = $pdo->prepare("SELECT filename FROM images WHERE page_id = :id");
        $stmt->execute(['id' => $pageId]);
        $images = $stmt->fetchAll();
        
        foreach ($images as $img) {
            if (file_exists("../uploads/" . $img['filename'])) {
                unlink("../uploads/" . $img['filename']);
            }
        }
        
        // Delete from database (foreign key constraints will handle related records)
        $stmt = $pdo->prepare("DELETE FROM images WHERE page_id = :id");
        $stmt->execute(['id' => $pageId]);
        
        $stmt = $pdo->prepare("DELETE FROM comments WHERE page_id = :id");
        $stmt->execute(['id' => $pageId]);
        
        $stmt = $pdo->prepare("DELETE FROM pages WHERE id = :id");
        $stmt->execute(['id' => $pageId]);
        
        header('Location: pages.php?deleted=1');
        exit();
    }
}

function getSortIcon($column, $currentSort, $currentOrder) {
    if ($column === $currentSort) {
        return $currentOrder === 'ASC' ? '▲' : '▼';
    }
    return '';
}

function getSortUrl($column, $currentSort, $currentOrder) {
    if ($column === $currentSort) {
        $newOrder = $currentOrder === 'ASC' ? 'DESC' : 'ASC';
    } else {
        $newOrder = 'ASC';
    }
    return "pages.php?sort=$column&order=$newOrder";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pages - Keep Warm Ministries Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sort-link {
            text-decoration: none;
            color: inherit;
        }
        .sort-link:hover {
            color: #007bff;
        }
        .table th {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">Keep Warm Ministries</a>
            
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="../index.php">Public Site</a>
                <a class="nav-link active" href="pages.php">Pages</a>
                <a class="nav-link" href="categories.php">Categories</a>
                <a class="nav-link" href="volunteers.php">Volunteers</a>
                <a class="nav-link" href="events.php">Events</a>
                <a class="nav-link" href="blankets.php">Blankets</a>
            </div>
            
            <div class="navbar-nav">
                <span class="navbar-text me-2">Hello, <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a class="nav-link" href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Manage Pages</h2>
                    <a href="page_create.php" class="btn btn-success">
                        <i class="bi bi-plus"></i> Create New Page
                    </a>
                </div>

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Page deleted successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['created'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Page created successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['updated'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Page updated successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">All Pages (<?= count($pages) ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($pages)): ?>
                            <div class="text-center py-5">
                                <p class="text-muted">No pages found. <a href="page_create.php">Create your first page</a></p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>
                                                <a href="<?= getSortUrl('title', $sortBy, $sortOrder) ?>" class="sort-link">
                                                    Title <?= getSortIcon('title', $sortBy, $sortOrder) ?>
                                                </a>
                                            </th>
                                            <th>Category</th>
                                            <th>Author</th>
                                            <th>Status</th>
                                            <th>
                                                <a href="<?= getSortUrl('created_at', $sortBy, $sortOrder) ?>" class="sort-link">
                                                    Created <?= getSortIcon('created_at', $sortBy, $sortOrder) ?>
                                                </a>
                                            </th>
                                            <th>
                                                <a href="<?= getSortUrl('updated_at', $sortBy, $sortOrder) ?>" class="sort-link">
                                                    Updated <?= getSortIcon('updated_at', $sortBy, $sortOrder) ?>
                                                </a>
                                            </th>
                                            <th width="200">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pages as $page): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($page['title']) ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars(substr($page['content'], 0, 100)) ?>...
                                                    </small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">
                                                        <?= htmlspecialchars($page['category_name'] ?? 'Uncategorized') ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($page['author_name'] ?? 'Unknown') ?></td>
                                                <td>
                                                    <span class="badge <?= $page['status'] === 'published' ? 'bg-success' : 'bg-warning' ?>">
                                                        <?= ucfirst($page['status']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('M j, Y', strtotime($page['created_at'])) ?></td>
                                                <td><?= date('M j, Y', strtotime($page['updated_at'])) ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../page.php?id=<?= $page['id'] ?>" 
                                                           class="btn btn-outline-primary" title="View">
                                                            View
                                                        </a>
                                                        <a href="page_edit.php?id=<?= $page['id'] ?>" 
                                                           class="btn btn-outline-secondary" title="Edit">
                                                            Edit
                                                        </a>
                                                        <button type="button" class="btn btn-outline-danger" 
                                                                onclick="confirmDelete(<?= $page['id'] ?>, '<?= htmlspecialchars($page['title'], ENT_QUOTES) ?>')"
                                                                title="Delete">
                                                            Delete
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the page "<span id="deletePageTitle"></span>"?</p>
                    <p class="text-danger small">This action cannot be undone. All associated comments and images will also be deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="deletePageId">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(pageId, pageTitle) {
            document.getElementById('deletePageId').value = pageId;
            document.getElementById('deletePageTitle').textContent = pageTitle;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>