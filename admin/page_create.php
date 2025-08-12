<?php
require_once '../config/database.php';
requireAuth();

$errors = [];
$success = '';

// Get categories for dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeString($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $categoryId = validateId($_POST['category_id'] ?? 0);
    $slug = sanitizeString($_POST['slug'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['draft', 'published']) ? $_POST['status'] : 'published';
    
    // Validation
    if (empty($title)) {
        $errors[] = 'Title is required.';
    }
    if (empty($content)) {
        $errors[] = 'Content is required.';
    }
    if (!$categoryId) {
        $errors[] = 'Please select a category.';
    }
    
    // Auto-generate slug if empty
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    } else {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug)));
    }
    
    // Check if slug is unique
    $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = :slug");
    $stmt->execute(['slug' => $slug]);
    if ($stmt->fetch()) {
        $slug .= '-' . time(); // Make it unique
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Insert page
            $stmt = $pdo->prepare("INSERT INTO pages (title, content, category_id, slug, author_id, status) 
                                   VALUES (:title, :content, :category_id, :slug, :author_id, :status)");
            $stmt->execute([
                'title' => $title,
                'content' => $content,
                'category_id' => $categoryId,
                'slug' => $slug,
                'author_id' => $_SESSION['user_id'],
                'status' => $status
            ]);
            
            $pageId = $pdo->lastInsertId();
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $imageInfo = getimagesize($_FILES['image']['tmp_name']);
                if ($imageInfo !== false) {
                    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $filename = 'page_' . $pageId . '_' . time() . '.' . $extension;
                    $filepath = $uploadDir . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                        // Resize image if needed (basic resize)
                        resizeImage($filepath, 800, 600);
                        
                        // Save to database
                        $stmt = $pdo->prepare("INSERT INTO images (page_id, filename, original_name, file_size) 
                                               VALUES (:page_id, :filename, :original_name, :file_size)");
                        $stmt->execute([
                            'page_id' => $pageId,
                            'filename' => $filename,
                            'original_name' => $_FILES['image']['name'],
                            'file_size' => filesize($filepath)
                        ]);
                    }
                }
            }
            
            $pdo->commit();
            header('Location: pages.php?created=1');
            exit();
            
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = 'Failed to create page: ' . $e->getMessage();
        }
    }
}

// Simple image resize function
function resizeImage($filepath, $maxWidth, $maxHeight) {
    $imageInfo = getimagesize($filepath);
    if (!$imageInfo) return false;
    
    list($originalWidth, $originalHeight, $imageType) = $imageInfo;
    
    // Calculate new dimensions
    $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
    if ($ratio >= 1) return true; // No resize needed
    
    $newWidth = intval($originalWidth * $ratio);
    $newHeight = intval($originalHeight * $ratio);
    
    // Create image resource
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $sourceImage = imagecreatefromjpeg($filepath);
            break;
        case IMAGETYPE_PNG:
            $sourceImage = imagecreatefrompng($filepath);
            break;
        case IMAGETYPE_GIF:
            $sourceImage = imagecreatefromgif($filepath);
            break;
        default:
            return false;
    }
    
    // Create new image
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Handle transparency for PNG and GIF
    if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resize
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
    
    // Save resized image
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            imagejpeg($newImage, $filepath, 90);
            break;
        case IMAGETYPE_PNG:
            imagepng($newImage, $filepath);
            break;
        case IMAGETYPE_GIF:
            imagegif($newImage, $filepath);
            break;
    }
    
    // Clean up
    imagedestroy($sourceImage);
    imagedestroy($newImage);
    
    return true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Page - Keep Warm Ministries Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">Keep Warm Ministries</a>
            
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="../index.php">Public Site</a>
                <a class="nav-link" href="pages.php">Pages</a>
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

    <div class="container py-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Create New Page</h2>
                    <a href="pages.php" class="btn btn-outline-secondary">← Back to Pages</a>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="draft" <?= ($_POST['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                            <option value="published" <?= ($_POST['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="slug" class="form-label">URL Slug</label>
                                        <input type="text" class="form-control" id="slug" name="slug" 
                                               value="<?= htmlspecialchars($_POST['slug'] ?? '') ?>"
                                               placeholder="Leave blank to auto-generate">
                                        <div class="form-text">This will be used in the URL: /page.php?id=123/your-slug</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Category *</label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?= $category['id'] ?>" 
                                                        <?= ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($category['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content *</label>
                                <textarea class="form-control" id="content" name="content" rows="15" required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label">Featured Image (optional)</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <div class="form-text">Supported formats: JPG, PNG, GIF. Image will be automatically resized.</div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="pages.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">Create Page</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize TinyMCE WYSIWYG editor
        tinymce.init({
            selector: '#content',
            height: 400,
            menubar: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic forecolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | help',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; }'
        });

        // Auto-generate slug from title
        document.getElementById('title').addEventListener('input', function(e) {
            const slugField = document.getElementById('slug');
            if (slugField.value === '') {
                const slug = e.target.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                slugField.value = slug;
            }
        });
    </script>
</body>
</html>