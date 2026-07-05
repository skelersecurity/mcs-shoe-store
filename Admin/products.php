<?php
/**
 * Admin Products Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/login.php');
}

$pdo = getDB();

// Handle all form actions BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add':
            $name = sanitize($_POST['name']);
            $slug = generateSlug($name);
            $category_id = (int) $_POST['category_id'];
            $description = sanitize($_POST['description']);
            $price = (float) $_POST['price'];
            $original_price = !empty($_POST['original_price']) ? (float) $_POST['original_price'] : null;
            $article_number = sanitize($_POST['article_number']);
            $stock_quantity = (int) $_POST['stock_quantity'];
            $image = sanitize($_POST['image']);
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            // Check if Article Number already exists
            $stmt = $pdo->prepare("SELECT id FROM products WHERE article_number = ?");
            $stmt->execute([$article_number]);
            if ($stmt->fetch()) {
                flash('error', 'Error: A product with this Article Number already exists. Please use a unique Article Number.');
                redirect(baseUrl() . '/Admin/products.php?action=add');
            }

            $stmt = $pdo->prepare("
                INSERT INTO products (name, slug, category_id, description, price, original_price, article_number, stock_quantity, image, is_featured, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $slug, $category_id, $description, $price, $original_price, $article_number, $stock_quantity, $image, $is_featured, $is_active]);
            $productId = $pdo->lastInsertId();
            
            // Save variants if provided
            if (isset($_POST['variants']) && is_array($_POST['variants'])) {
                foreach ($_POST['variants'] as $variant) {
                    if (!empty($variant['size']) || !empty($variant['color'])) {
                        $stmt = $pdo->prepare("
                            INSERT INTO product_variants (product_id, size, color, color_hex, stock_quantity)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $productId,
                            $variant['size'] ?? null,
                            $variant['color'] ?? null,
                            $variant['color_hex'] ?? null,
                            $variant['stock_quantity'] ?? 0
                        ]);
                    }
                }
            }
            
            flash('success', 'Product added successfully!');
            redirect(baseUrl() . '/Admin/products.php');
            break;

        case 'update':
            $id = (int) $_POST['id'];
            $name = sanitize($_POST['name']);
            $slug = generateSlug($name);
            $category_id = (int) $_POST['category_id'];
            $description = sanitize($_POST['description']);
            $price = (float) $_POST['price'];
            $original_price = !empty($_POST['original_price']) ? (float) $_POST['original_price'] : null;
            $article_number = sanitize($_POST['article_number']);
            $stock_quantity = (int) $_POST['stock_quantity'];
            $image = sanitize($_POST['image']);
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            // Check if Article Number already exists for OTHER products
            $stmt = $pdo->prepare("SELECT id FROM products WHERE article_number = ? AND id != ?");
            $stmt->execute([$article_number, $id]);
            if ($stmt->fetch()) {
                flash('error', 'Error: This Article Number is already assigned to another product. Please use a unique Article Number.');
                redirect(baseUrl() . '/Admin/products.php?action=edit&id=' . $id);
            }

            $stmt = $pdo->prepare("
                UPDATE products SET name=?, slug=?, category_id=?, description=?, price=?, original_price=?, article_number=?, stock_quantity=?, image=?, is_featured=?, is_active=?, updated_at=CURRENT_TIMESTAMP
                WHERE id=?
            ");
            $stmt->execute([$name, $slug, $category_id, $description, $price, $original_price, $article_number, $stock_quantity, $image, $is_featured, $is_active, $id]);
            
            // Update variants
            if (isset($_POST['variants']) && is_array($_POST['variants'])) {
                // Delete existing variants
                $stmt = $pdo->prepare("DELETE FROM product_variants WHERE product_id=?");
                $stmt->execute([$id]);
                
                // Add new variants
                foreach ($_POST['variants'] as $variant) {
                    if (!empty($variant['size']) || !empty($variant['color'])) {
                        $stmt = $pdo->prepare("
                            INSERT INTO product_variants (product_id, size, color, color_hex, stock_quantity)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $id,
                            $variant['size'] ?? null,
                            $variant['color'] ?? null,
                            $variant['color_hex'] ?? null,
                            $variant['stock_quantity'] ?? 0
                        ]);
                    }
                }
            }
            
            flash('success', 'Product updated successfully!');
            redirect(baseUrl() . '/Admin/products.php');
            break;

        case 'delete':
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
            $stmt->execute([$id]);
            // Also delete variants
            $stmt = $pdo->prepare("DELETE FROM product_variants WHERE product_id=?");
            $stmt->execute([$id]);
            flash('success', 'Product deleted successfully!');
            redirect(baseUrl() . '/Admin/products.php');
            break;

        case 'toggle_status':
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare("UPDATE products SET is_active = NOT is_active, updated_at=CURRENT_TIMESTAMP WHERE id=?");
            $stmt->execute([$id]);
            flash('success', 'Product status updated!');
            redirect(baseUrl() . '/Admin/products.php');
            break;

        case 'toggle_featured':
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare("UPDATE products SET is_featured = NOT is_featured, updated_at=CURRENT_TIMESTAMP WHERE id=?");
            $stmt->execute([$id]);
            flash('success', 'Product featured status updated!');
            redirect(baseUrl() . '/Admin/products.php');
            break;
    }
}

// Handle GET actions (edit view)
$action = $_GET['action'] ?? 'list';
$editProduct = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int) $_GET['id']]);
    $editProduct = $stmt->fetch();
}

// Get all products
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();

// Get categories
$categories = getCategories();

// Get product variants for edit
$productVariants = [];
if ($action === 'edit' && $editProduct) {
    $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
    $stmt->execute([$editProduct['id']]);
    $productVariants = $stmt->fetchAll();
}

// Now include header (after all logic)
$pageTitle = 'Products';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || ($action === 'edit' && $editProduct)): ?>
<!-- Product Form -->
<div class="w-full">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?= url('Admin/products.php') ?>" class="text-gray-400 hover:text-[#111111] transition-colors">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-2xl font-bold text-[#111111]"><?= $action === 'add' ? 'Add New Product' : 'Edit Product' ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-lg p-6 space-y-6">
        <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : $action ?>">
        <?php if ($action === 'edit'): ?>
        <input type="hidden" name="id" value="<?= $editProduct['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Product Name *</label>
                <input type="text" name="name" required value="<?= $editProduct ? $editProduct['name'] : '' ?>"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Image (Unsplash ID or URL) *</label>
                <input type="text" name="image" required value="<?= $editProduct ? $editProduct['image'] : '' ?>"
                       placeholder="e.g., photo-1543652711-77eeb35ae548"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Article Number *</label>
                <input type="text" name="article_number" required value="<?= $editProduct ? $editProduct['article_number'] : '' ?>"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-600 mb-2">Description</label>
            <textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]"><?= $editProduct ? $editProduct['description'] : '' ?></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Category *</label>
                <select name="category_id" required class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= ($editProduct && $editProduct['category_id'] == $cat['id']) ? 'selected' : '' ?>><?= $cat['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Price (PKR) *</label>
                <input type="number" name="price" required step="0.01" value="<?= $editProduct ? $editProduct['price'] : '' ?>"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Original Price</label>
                <input type="number" name="original_price" step="0.01" value="<?= $editProduct ? ($editProduct['original_price'] ?? '') : '' ?>"
                       placeholder="For showing discount"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-600 mb-2">Stock Quantity *</label>
            <input type="number" name="stock_quantity" required value="<?= $editProduct ? $editProduct['stock_quantity'] : '0' ?>"
                   class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
        </div>

        <div class="flex gap-6">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" <?= ($editProduct && $editProduct['is_featured']) ? 'checked' : '' ?>
                       class="w-5 h-5 text-[#C1121F] rounded border-gray-300 focus:ring-[#C1121F]">
                <span class="text-sm font-medium text-gray-600">Featured Product</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" <?= (!$editProduct || (isset($editProduct['is_active']) && $editProduct['is_active'])) ? 'checked' : '' ?>
                       class="w-5 h-5 text-[#C1121F] rounded border-gray-300 focus:ring-[#C1121F]">
                <span class="text-sm font-medium text-gray-600">Active</span>
            </label>
        </div>

        <!-- Product Variants Section -->
        <div class="border-t border-gray-200 pt-6 mt-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-[#111111]">Product Variants</h3>
                <button type="button" onclick="addVariant()" class="text-sm bg-[#C1121F] text-white px-4 py-2 rounded-lg hover:bg-[#9B0F18] transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Variant
                </button>
            </div>
            
            <div id="variants-container" class="space-y-4">
                <!-- Variants will be added here dynamically -->
            </div>
            
            <p class="text-xs text-gray-500 mt-2">
                <i class="fas fa-info-circle mr-1"></i>
                Add variants for different sizes and colors. Leave fields empty if not applicable.
            </p>
        </div>

        <div class="flex gap-4 pt-4">
            <button type="submit" class="flex-1 bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                <?= $action === 'add' ? 'Add Product' : 'Update Product' ?>
            </button>
            <a href="<?= url('Admin/products.php') ?>" class="px-8 py-3 border-2 border-gray-200 rounded-lg font-semibold hover:bg-gray-50 transition-colors text-center">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- Products List -->
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">All Products</h2>
            <p class="text-gray-500 mt-1"><?= count($products) ?> products in database</p>
        </div>
        <a href="?action=add"
           class="bg-[#C1121F] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors flex items-center gap-2">
            <i class="fas fa-plus"></i>
            Add Product
        </a>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F8F9FB]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Article Number</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($products as $product): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-[#F8F9FB] rounded-lg overflow-hidden">
                                    <img src="<?= getProductImage($product) ?>" alt="<?= $product['name'] ?>" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <p class="font-medium text-[#111111]"><?= $product['name'] ?></p>
                                    <?php if ($product['is_featured']): ?>
                                    <span class="text-xs text-[#C1121F]"><i class="fas fa-star"></i> Featured</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $product['category_name'] ?? 'N/A' ?></td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-600"><?= $product['article_number'] ?></td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-[#111111]"><?= formatPrice($product['price']) ?></span>
                            <?php if ($product['original_price']): ?>
                            <span class="text-sm text-gray-400 line-through ml-2"><?= formatPrice($product['original_price']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="<?= $product['stock_quantity'] > 0 ? 'text-green-600' : 'text-red-600' ?>">
                                <?= $product['stock_quantity'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <!-- Status Toggle -->
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" 
                                            class="px-3 py-1 text-xs font-medium rounded-full transition-colors
                                            <?= $product['is_active'] ? 'bg-green-100 text-green-700 hover:bg-red-100 hover:text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-700' ?>"
                                            title="<?= $product['is_active'] ? 'Click to deactivate' : 'Click to activate' ?>">
                                        <?= $product['is_active'] ? '✓ Active' : '○ Inactive' ?>
                                    </button>
                                </form>
                                <!-- Featured Toggle -->
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="toggle_featured">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" 
                                            class="px-2 py-1 text-xs rounded transition-colors
                                            <?= $product['is_featured'] ? 'text-yellow-500 hover:text-gray-400' : 'text-gray-300 hover:text-yellow-500' ?>"
                                            title="<?= $product['is_featured'] ? 'Click to remove from featured' : 'Click to mark as featured' ?>">
                                        <i class="fas fa-star"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <a href="?action=edit&id=<?= $product['id'] ?>"
                                   class="px-4 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors text-sm font-medium"
                                   title="Edit Product">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to DELETE this product? This action cannot be undone!')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" 
                                            class="px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors text-sm font-medium"
                                            title="Delete Product">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Variant Management Script -->
<script>
let variantIndex = 0;

// Load existing variants for edit
<?php if ($action === 'edit' && !empty($productVariants)): ?>
const existingVariants = <?= json_encode($productVariants) ?>;
existingVariants.forEach(variant => {
    addVariant(variant.size, variant.color, variant.color_hex, variant.stock_quantity);
});
<?php endif; ?>

function addVariant(size = '', color = '', colorHex = '', stock = '0') {
    const container = document.getElementById('variants-container');
    const variantDiv = document.createElement('div');
    variantDiv.className = 'bg-gray-50 p-4 rounded-lg border border-gray-200';
    variantDiv.innerHTML = `
        <div class="flex items-start gap-3">
            <div class="flex-1 grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Size</label>
                    <input type="text" name="variants[${variantIndex}][size]" value="${size || ''}" placeholder="e.g., 8, M, Free" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-[#C1121F]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Color Name</label>
                    <input type="text" name="variants[${variantIndex}][color]" value="${color || ''}" placeholder="e.g., Red" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-[#C1121F]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Color Hex</label>
                    <input type="color" name="variants[${variantIndex}][color_hex]" value="${colorHex || '#000000'}" class="w-full h-[38px] p-1 border border-gray-200 rounded-lg focus:outline-none cursor-pointer">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Stock</label>
                    <input type="number" name="variants[${variantIndex}][stock_quantity]" value="${stock}" min="0" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-[#C1121F]">
                </div>
            </div>
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Remove variant">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(variantDiv);
    variantIndex++;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
