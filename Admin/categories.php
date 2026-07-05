<?php
/**
 * Admin Categories Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/login.php');
}

$pdo = getDB();

// Handle form submissions BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            $name = sanitize($_POST['name']);
            $slug = generateSlug($name);
            $description = sanitize($_POST['description']);
            $image = sanitize($_POST['image']);
            $sort_order = (int) $_POST['sort_order'];

            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image, sort_order) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $description, $image, $sort_order]);
            flash('success', 'Category added successfully!');
            redirect(baseUrl() . '/Admin/categories.php');

        case 'update':
            $id = (int) $_POST['id'];
            $name = sanitize($_POST['name']);
            $slug = generateSlug($name);
            $description = sanitize($_POST['description']);
            $image = sanitize($_POST['image']);
            $sort_order = (int) $_POST['sort_order'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            $stmt = $pdo->prepare("
                UPDATE categories SET name=?, slug=?, description=?, image=?, sort_order=?, is_active=?, updated_at=CURRENT_TIMESTAMP
                WHERE id=?
            ");
            $stmt->execute([$name, $slug, $description, $image, $sort_order, $is_active, $id]);
            flash('success', 'Category updated successfully!');
            redirect(baseUrl() . '/Admin/categories.php');

        case 'delete':
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
            $stmt->execute([$id]);
            flash('success', 'Category deleted successfully!');
            redirect(baseUrl() . '/Admin/categories.php');

        case 'toggle_status':
            $id = (int) $_POST['id'];
            $stmt = $pdo->prepare("UPDATE categories SET is_active = NOT is_active, updated_at=CURRENT_TIMESTAMP WHERE id=?");
            $stmt->execute([$id]);
            flash('success', 'Category status updated!');
            redirect(baseUrl() . '/Admin/categories.php');
    }
}

// Handle GET actions (view switching)
$view = $_GET['action'] ?? 'list';
$editCategory = null;

if ($view === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int) $_GET['id']]);
    $editCategory = $stmt->fetch();
    if (!$editCategory) {
        redirect(baseUrl() . '/Admin/categories.php');
    }
}

// Get all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

// Now include header (after all logic)
$pageTitle = 'Categories';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($view === 'add' || ($view === 'edit' && $editCategory)): ?>
<!-- Add/Edit Category Form -->
<div class="max-w-4xl">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?= url('Admin/categories.php') ?>" class="text-gray-400 hover:text-[#111111] transition-colors">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-2xl font-bold text-[#111111]"><?= $view === 'edit' ? 'Edit Category' : 'Add New Category' ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-lg p-8 space-y-6">
        <input type="hidden" name="action" value="<?= $view === 'edit' ? 'update' : 'add' ?>">
        <?php if ($view === 'edit'): ?>
        <input type="hidden" name="id" value="<?= $editCategory['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Category Name *</label>
                <input type="text" name="name" required value="<?= $editCategory ? $editCategory['name'] : '' ?>"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Image (Unsplash ID or URL) *</label>
                <input type="text" name="image" required value="<?= $editCategory ? $editCategory['image'] : '' ?>"
                       placeholder="e.g., photo-1543652711-77eeb35ae548"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-600 mb-2">Description</label>
            <textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]"><?= $editCategory ? $editCategory['description'] : '' ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-600 mb-2">Sort Order</label>
            <input type="number" name="sort_order" value="<?= $editCategory ? $editCategory['sort_order'] : '0' ?>"
                   class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
        </div>

        <?php if ($view === 'edit'): ?>
        <div class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" id="is_active" <?= $editCategory['is_active'] ? 'checked' : '' ?>
                   class="w-5 h-5 text-[#C1121F] rounded border-gray-300 focus:ring-[#C1121F]">
            <label for="is_active" class="text-sm font-medium text-gray-600">Active</label>
        </div>
        <?php endif; ?>

        <div class="flex gap-4 pt-4">
            <button type="submit" class="flex-1 bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                <?= $view === 'edit' ? 'Update Category' : 'Add Category' ?>
            </button>
            <a href="<?= url('Admin/categories.php') ?>" class="px-8 py-3 border-2 border-gray-200 rounded-lg font-semibold hover:bg-gray-50 transition-colors text-center">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- Categories List -->
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">All Categories</h2>
            <p class="text-gray-500 mt-1"><?= count($categories) ?> categories defined</p>
        </div>
        <a href="?action=add"
           class="bg-[#C1121F] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors flex items-center gap-2">
            <i class="fas fa-plus"></i>
            Add Category
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F8F9FB]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sort Order</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($categories as $cat): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-[#C1121F]/10 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-tag text-[#C1121F] text-xl"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-[#111111]"><?= $cat['name'] ?></p>
                                    <p class="text-xs text-gray-400">Slug: <?= $cat['slug'] ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm text-gray-500 line-clamp-2 max-w-md"><?= $cat['description'] ?></p>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= $cat['sort_order'] ?>
                        </td>
                        <td class="px-6 py-4">
                            <!-- Toggle Status Button -->
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                <button type="submit" 
                                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-colors
                                        <?= $cat['is_active'] ? 'bg-green-100 text-green-700 hover:bg-red-100 hover:text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-700' ?>"
                                        title="<?= $cat['is_active'] ? 'Click to deactivate' : 'Click to activate' ?>">
                                    <?= $cat['is_active'] ? '✓ Active' : '○ Inactive' ?>
                                </button>
                            </form>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <a href="?action=edit&id=<?= $cat['id'] ?>"
                                   class="px-4 py-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors text-sm font-medium">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this category? This will not delete associated products.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="px-4 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors text-sm font-medium">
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
        
        <?php if (empty($categories)): ?>
        <div class="text-center py-20">
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                <i class="fas fa-tag text-gray-400 text-2xl"></i>
            </div>
            <p class="text-gray-500">No categories yet</p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
