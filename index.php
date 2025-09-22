<?php
session_start();

function h($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }


$categories = [
    'Electronics',
    'Books',
    'Clothing',
    'Home & Kitchen',
    'Sports',
];

if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'Wireless Mouse',
            'description' => 'Ergonomic 2.4G mouse with USB receiver.',
            'price' => 12.99,
            'category' => 'Electronics',
            'image_url' => 'https://via.placeholder.com/60x60?text=Mouse'
        ],
        [
            'id' => 2,
            'name' => 'Intro to Algorithms',
            'description' => 'A gentle intro book for beginners.',
            'price' => 18.50,
            'category' => 'Books',
            'image_url' => 'https://via.placeholder.com/60x60?text=Book'
        ],
    ];
}
$products = $_SESSION['products']; 


$errors = [];                 
$submittedData = [];          
$success = null;              
$isEditMode = false;          
$editTarget = null;           


if (isset($_GET['edit_id']) && $_GET['edit_id'] !== '') {
    $editId = (int) $_GET['edit_id'];
    foreach ($products as $p) {
        if ((int)$p['id'] === $editId) {
            $isEditMode = true;
            $editTarget = $p;
            break;
        }
    }
    if ($isEditMode) {
        
        $submittedData = [
            'name' => $editTarget['name'],
            'description' => $editTarget['description'],
            'price' => $editTarget['price'],
            'category' => $editTarget['category'],
            'image_url' => $editTarget['image_url'] ?? ''
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteId = (int)($_POST['id'] ?? 0);
    $new = [];
    $deleted = false;
    foreach ($products as $p) {
        if ((int)$p['id'] === $deleteId) {
            $deleted = true;
            continue;
        }
        $new[] = $p;
    }
    $products = $new;
    $_SESSION['products'] = $products;
    $_SESSION['flash_success'] = $deleted ? 'Product deleted successfully.' : 'Product not found.';
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['add','update'], true)) {
    $submittedData = [
        'name'        => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => trim($_POST['price'] ?? ''),
        'category'    => trim($_POST['category'] ?? ''),
        'image_url'   => trim($_POST['image_url'] ?? ''),
    ];

    
    if ($submittedData['name'] === '') {
        $errors['name'] = 'Product name is required.';
    } elseif (mb_strlen($submittedData['name']) < 2) {
        $errors['name'] = 'Name must be at least 2 characters.';
    }

    
    if ($submittedData['description'] === '') {
        $errors['description'] = 'Description is required.';
    } elseif (mb_strlen($submittedData['description']) < 5) {
        $errors['description'] = 'Description must be at least 5 characters.';
    }

    
    if ($submittedData['price'] === '') {
        $errors['price'] = 'Price is required.';
    } elseif (!is_numeric($submittedData['price'])) {
        $errors['price'] = 'Price must be a valid number.';
    } elseif ((float)$submittedData['price'] < 0) {
        $errors['price'] = 'Price cannot be negative.';
    } else {
        $submittedData['price'] = (float)$submittedData['price'];
    }

    
    if ($submittedData['category'] === '') {
        $errors['category'] = 'Please choose a category.';
    } elseif (!in_array($submittedData['category'], $categories, true)) {
        $errors['category'] = 'Invalid category selected.';
    }

    
    if ($submittedData['image_url'] !== '' && !preg_match('~^https?://~i', $submittedData['image_url'])) {
        $errors['image_url'] = 'Image URL must start with http:// or https://';
    }

    
    if (empty($errors)) {
        if (($_POST['action'] ?? '') === 'update') {
            
            $updateId = (int)($_POST['id'] ?? 0);
            $updated = false;
            foreach ($products as &$p) {
                if ((int)$p['id'] === $updateId) {
                    $p['name']        = $submittedData['name'];
                    $p['description'] = $submittedData['description'];
                    $p['price']       = $submittedData['price'];
                    $p['category']    = $submittedData['category'];
                    $p['image_url']   = $submittedData['image_url'];
                    $updated = true;
                    break;
                }
            }
            unset($p);
            $_SESSION['products'] = $products;
            $_SESSION['flash_success'] = $updated ? 'Product updated successfully.' : 'Product not found.';
        } else {
            
            $maxId = 0;
            foreach ($products as $p) { if ($p['id'] > $maxId) $maxId = $p['id']; }
            $newId = $maxId + 1;

            $newProduct = [
                'id'          => $newId,
                'name'        => $submittedData['name'],
                'description' => $submittedData['description'],
                'price'       => $submittedData['price'],
                'category'    => $submittedData['category'],
                'image_url'   => $submittedData['image_url'],
            ];
            $products[] = $newProduct;
            $_SESSION['products'] = $products;
            $_SESSION['flash_success'] = 'Product added successfully.';
        }

        
        $submittedData = [];
        
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    } else {
       
        $_SESSION['flash_error'] = 'Please fix the errors highlighted below.';
    }
}


if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
$topError = null;
if (isset($_SESSION['flash_error'])) {
    $topError = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHP Product Inventory</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous"
    >
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
      defer
    ></script>
</head>
<body class="bg-light">
    <div class="container my-5">
        <div class="row g-4">
            <div class="col-12">
                <h1 class="mb-1">Product Inventory</h1>
                <p class="text-muted mb-3">Lectures 29–41 · Arrays & Forms · Bootstrap</p>

               
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= h($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($topError): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= h($topError) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>

           
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <strong>Product List</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:60px;">#</th>
                                        <th style="width:70px;">Image</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th class="text-end" style="width:120px;">Price</th>
                                        <th class="text-end" style="width:160px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($products)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No products yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <td><?= (int)$p['id'] ?></td>
                                            <td>
                                                <?php if (!empty($p['image_url'])): ?>
                                                    <img src="<?= h($p['image_url']) ?>" alt="img" class="rounded" style="width:60px;height:60px;object-fit:cover;">
                                                <?php else: ?>
                                                    <span class="text-muted small">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= h($p['name']) ?></div>
                                                <div class="text-muted small"><?= h($p['description']) ?></div>
                                            </td>
                                            <td><?= h($p['category']) ?></td>
                                            <td class="text-end">$<?= number_format((float)$p['price'], 2) ?></td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-primary" href="?edit_id=<?= (int)$p['id'] ?>">
                                                    Edit
                                                </a>
                                                <form method="post" class="d-inline"
                                                      onsubmit="return confirm('Delete this product?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer small text-muted">
                        Total: <?= count($products) ?> product(s)
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <strong><?= $isEditMode ? 'Edit Product' : 'Add New Product' ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="post" novalidate>
                            <input type="hidden" name="action" value="<?= $isEditMode ? 'update' : 'add' ?>">
                            <?php if ($isEditMode && $editTarget): ?>
                                <input type="hidden" name="id" value="<?= (int)$editTarget['id'] ?>">
                            <?php endif; ?>

                            <!-- name -->
                            <div class="mb-3">
                                <label for="name" class="form-label">Product Name</label>
                                <input
                                  type="text"
                                  class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                  id="name"
                                  name="name"
                                  value="<?= h($submittedData['name'] ?? '') ?>"
                                  placeholder="e.g., Wireless Keyboard"
                                  required
                                >
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['name']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- description -->
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                  id="description"
                                  name="description"
                                  rows="3"
                                  placeholder="Short details..."
                                  required
                                ><?= h($submittedData['description'] ?? '') ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['description']) ?></div>
                                <?php endif; ?>
                            </div>

                           
                            <div class="mb-3">
                                <label for="price" class="form-label">Price (USD)</label>
                                <input
                                  type="number"
                                  step="0.01"
                                  min="0"
                                  class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                  id="price"
                                  name="price"
                                  value="<?= h($submittedData['price'] ?? '') ?>"
                                  placeholder="e.g., 19.99"
                                  required
                                >
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['price']) ?></div>
                                <?php endif; ?>
                            </div>

                           
                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select
                                  class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                  id="category"
                                  name="category"
                                  required
                                >
                                    <option value="" disabled <?= empty($submittedData['category'] ?? '') ? 'selected' : '' ?>>Choose...</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option
                                          value="<?= h($cat) ?>"
                                          <?= (isset($submittedData['category']) && $submittedData['category'] === $cat) ? 'selected' : '' ?>
                                        ><?= h($cat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['category']) ?></div>
                                <?php endif; ?>
                            </div>

                            
                            <div class="mb-3">
                                <label for="image_url" class="form-label">Image URL (optional)</label>
                                <input
                                  type="url"
                                  class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>"
                                  id="image_url"
                                  name="image_url"
                                  value="<?= h($submittedData['image_url'] ?? '') ?>"
                                  placeholder="https://example.com/image.jpg"
                                >
                                <?php if (isset($errors['image_url'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['image_url']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <?= $isEditMode ? 'Update' : 'Add' ?>
                                </button>
                                <?php if ($isEditMode): ?>
                                    <a href="<?= h(strtok($_SERVER['REQUEST_URI'], '?')) ?>" class="btn btn-outline-secondary">
                                        Cancel
                                    </a>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <div class="card-footer small text-muted">
                        Form uses Bootstrap validation styles & preserves data on error.
                    </div>
                </div>
            </div>
        </div>

        <footer class="mt-5 text-center text-muted small">
            SDEV 2106 · WDMM 2010 · MOBC 2102 — 2024/2025
        </footer>
    </div>
</body>
</html>

