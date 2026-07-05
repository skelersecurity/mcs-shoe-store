<?php
/**
 * Admin Banners Management - Simplified Working Version
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/');
}

$pdo = getDB();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'save') {
            // Validate required fields
            if (empty($_POST['title'])) {
                flash('error', 'Title is required!');
                redirect(baseUrl() . '/Admin/banners.php');
            }
            
            if (empty($_POST['image'])) {
                flash('error', 'Image ID or URL is required!');
                redirect(baseUrl() . '/Admin/banners.php');
            }
            
            $title = sanitize($_POST['title']);
            $subtitle = sanitize($_POST['subtitle'] ?? '');
            $image = sanitize($_POST['image']);
            $images = sanitize($_POST['images'] ?? '');
            $background_color = sanitize($_POST['background_color'] ?? '#F8F9FB');
            $text_color = sanitize($_POST['text_color'] ?? '#111111');
            $button_text = sanitize($_POST['button_text'] ?? '');
            $button_link = sanitize($_POST['button_link'] ?? '');
            $button_color = sanitize($_POST['button_color'] ?? '#C1121F');
            $position = sanitize($_POST['position'] ?? 'home');
            $sort_order = (int) ($_POST['sort_order'] ?? 0);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Validate position
            $validPositions = ['hero', 'home', 'newarrivals', 'category'];
            if (!in_array($position, $validPositions)) {
                $position = 'home';
            }
            
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                // Update existing
                $stmt = $pdo->prepare("
                    UPDATE banners SET 
                        title=?, subtitle=?, image=?, images=?, background_color=?, text_color=?,
                        button_text=?, button_link=?, button_color=?, position=?, sort_order=?, is_active=?,
                        updated_at=CURRENT_TIMESTAMP
                    WHERE id=?
                ");
                $stmt->execute([
                    $title, $subtitle, $image, $images, $background_color, $text_color,
                    $button_text, $button_link, $button_color, $position, $sort_order, $is_active,
                    (int) $_POST['id']
                ]);
                flash('success', 'Banner updated successfully!');
            } else {
                // Create new
                $stmt = $pdo->prepare("
                    INSERT INTO banners (title, subtitle, image, images, background_color, text_color, button_text, button_link, button_color, position, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title, $subtitle, $image, $images, $background_color, $text_color,
                    $button_text, $button_link, $button_color, $position, $sort_order, $is_active
                ]);
                flash('success', 'Banner created successfully!');
            }
            redirect(baseUrl() . '/Admin/banners.php');
            
        } elseif ($_POST['action'] === 'delete') {
            if (!isset($_POST['id']) || empty($_POST['id'])) {
                flash('error', 'Invalid banner ID!');
                redirect(baseUrl() . '/Admin/banners.php');
            }
            $stmt = $pdo->prepare("DELETE FROM banners WHERE id=?");
            $stmt->execute([(int) $_POST['id']]);
            flash('success', 'Banner deleted successfully!');
            redirect(baseUrl() . '/Admin/banners.php');
            
        } elseif ($_POST['action'] === 'toggle') {
            if (!isset($_POST['id']) || empty($_POST['id'])) {
                flash('error', 'Invalid banner ID!');
                redirect(baseUrl() . '/Admin/banners.php');
            }
            $stmt = $pdo->prepare("UPDATE banners SET is_active = NOT is_active WHERE id=?");
            $stmt->execute([(int) $_POST['id']]);
            flash('success', 'Banner status updated!');
            redirect(baseUrl() . '/Admin/banners.php');
        } else {
            flash('error', 'Invalid action!');
            redirect(baseUrl() . '/Admin/banners.php');
        }
    } catch (Exception $e) {
        error_log("Banner Error: " . $e->getMessage());
        flash('error', 'An error occurred. Please try again.');
        redirect(baseUrl() . '/Admin/banners.php');
    }
}

// Get action and edit banner
$action = $_GET['action'] ?? 'list';
$editBanner = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id=?");
    $stmt->execute([(int) $_GET['id']]);
    $editBanner = $stmt->fetch();
}

// Get all banners
$banners = $pdo->query("SELECT * FROM banners ORDER BY sort_order")->fetchAll();

// Popular images with full URLs
$popularImages = [
    'https://images.unsplash.com/photo-1543652711-77eeb35ae548?w=1200&h=600',
    'https://images.unsplash.com/photo-1637437411826-bab0dc76a310?w=1200&h=600',
    'https://images.unsplash.com/photo-1553808373-b2c5b7ddb117?w=1200&h=600',
    'https://images.unsplash.com/photo-1760177379313-57405dcea0ed?w=1200&h=600',
    'https://images.unsplash.com/photo-1759793501020-75fbf108d705?w=1200&h=600',
    'https://images.unsplash.com/photo-1612942910539-9ff28b2e00d3?w=1200&h=600',
    'https://images.unsplash.com/photo-1669762162480-fb67378e307b?w=1200&h=600',
];

$pageTitle = 'Banners';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || ($action === 'edit' && $editBanner)): ?>
<!-- Banner Form -->
<div class="max-w-4xl">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?= url('Admin/banners.php') ?>" class="text-gray-400 hover:text-[#111111]">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-2xl font-bold text-[#111111]"><?= $action === 'add' ? 'Create New Banner' : 'Edit Banner' ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-lg p-6 space-y-6">
        <input type="hidden" name="action" value="save">
        <?php if ($action === 'edit' && $editBanner): ?>
        <input type="hidden" name="id" value="<?= htmlspecialchars($editBanner['id']) ?>">
        <?php endif; ?>

        <!-- Content -->
        <div>
            <h3 class="text-lg font-semibold text-[#111111] mb-4">Content</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Title *</label>
                    <input type="text" name="title" required 
                           value="<?= $editBanner ? htmlspecialchars($editBanner['title']) : '' ?>"
                           placeholder="Mid Season Sale"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Position</label>
                    <select name="position" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                        <option value="hero" <?= ($editBanner && $editBanner['position'] === 'hero') ? 'selected' : '' ?>>Hero Section (Top)</option>
                        <option value="home" <?= ($editBanner && $editBanner['position'] === 'home') ? 'selected' : '' ?>>After Featured</option>
                        <option value="newarrivals" <?= ($editBanner && $editBanner['position'] === 'newarrivals') ? 'selected' : '' ?>>After New Arrivals</option>
                        <option value="category" <?= ($editBanner && $editBanner['position'] === 'category') ? 'selected' : '' ?>>Category Pages</option>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-600 mb-2">Subtitle</label>
                <input type="text" name="subtitle" 
                       value="<?= $editBanner ? htmlspecialchars($editBanner['subtitle']) : '' ?>"
                       placeholder="Up to 50% off on selected items"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
            </div>
        </div>

        <!-- Image -->
        <div>
            <h3 class="text-lg font-semibold text-[#111111] mb-4">Image</h3>
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Main Image (URL or Unsplash ID) *</label>
                <input type="text" name="image" id="image-input" required 
                       value="<?= $editBanner ? htmlspecialchars($editBanner['image']) : 'https://images.unsplash.com/photo-1543652711-77eeb35ae548?w=1200&h=600' ?>"
                       onchange="updatePreview()"
                       placeholder="https://example.com/image.jpg or Unsplash ID"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-600 mb-2">Additional Carousel Images (Comma separated URLs or IDs)</label>
                <textarea name="images" rows="2" 
                       placeholder="img-id-1, https://example.com/img2.jpg"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]"><?= $editBanner ? htmlspecialchars($editBanner['images'] ?? '') : '' ?></textarea>
                <p class="text-xs text-gray-400 mt-1">Leave empty if you don't want an internal carousel for this banner.</p>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-600 mb-2">Quick Select</label>
                <div class="grid grid-cols-4 md:grid-cols-7 gap-2">
                    <?php foreach ($popularImages as $imgUrl): ?>
                    <button type="button" onclick="setImage('<?= htmlspecialchars($imgUrl) ?>')" 
                            class="aspect-square rounded-lg overflow-hidden border-2 border-gray-200 hover:border-[#C1121F]">
                        <img src="<?= htmlspecialchars(str_replace('w=1200', 'w=200', $imgUrl)) ?>" class="w-full h-full object-cover">
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mt-4">
                <img id="image-preview" src="<?= $editBanner ? htmlspecialchars($editBanner['image']) : 'https://images.unsplash.com/photo-1543652711-77eeb35ae548?w=1200&h=600' ?>" 
                     class="w-full h-48 object-cover rounded-lg border border-gray-200">
            </div>
        </div>

        <!-- Colors -->
        <div>
            <h3 class="text-lg font-semibold text-[#111111] mb-4">Colors</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Background</label>
                    <input type="color" name="background_color" value="<?= $editBanner ? $editBanner['background_color'] : '#F8F9FB' ?>"
                           class="w-full h-12 rounded-lg border border-gray-200 cursor-pointer">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Text</label>
                    <input type="color" name="text_color" value="<?= $editBanner ? $editBanner['text_color'] : '#111111' ?>"
                           class="w-full h-12 rounded-lg border border-gray-200 cursor-pointer">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Button</label>
                    <input type="color" name="button_color" value="<?= $editBanner ? $editBanner['button_color'] : '#C1121F' ?>"
                           class="w-full h-12 rounded-lg border border-gray-200 cursor-pointer">
                </div>
            </div>
        </div>

        <!-- Button -->
        <div>
            <h3 class="text-lg font-semibold text-[#111111] mb-4">Button</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium text-gray-600 mb-2">Text</label>
                    <input type="text" name="button_text" 
                           value="<?= $editBanner ? $editBanner['button_text'] : '' ?>"
                           placeholder="Shop Now"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-600 mb-2">Link</label>
                    <input type="text" name="button_link" 
                           value="<?= $editBanner ? $editBanner['button_link'] : '' ?>"
                           placeholder="category.php?slug=men"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                </div>
            </div>
        </div>

        <!-- Settings -->
        <div>
            <h3 class="text-lg font-semibold text-[#111111] mb-4">Settings</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Sort Order</label>
                    <input type="number" name="sort_order" value="<?= $editBanner ? $editBanner['sort_order'] : '0' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-3 cursor-pointer p-4 bg-gray-50 rounded-lg w-full">
                        <input type="checkbox" name="is_active" value="1" 
                               <?= (!$editBanner || (isset($editBanner['is_active']) && $editBanner['is_active'])) ? 'checked' : '' ?>
                               class="w-5 h-5 text-[#C1121F] rounded">
                        <span class="font-medium">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex gap-4 pt-4 border-t">
            <button type="submit" class="flex-1 bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18]">
                <?= $action === 'add' ? 'Create Banner' : 'Save Changes' ?>
            </button>
            <a href="<?= url('Admin/banners.php') ?>" class="px-8 py-3 border-2 border-gray-200 rounded-lg font-semibold hover:bg-gray-50">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
function setImage(url) {
    document.getElementById('image-input').value = url;
    updatePreview();
}

function updatePreview() {
    const val = document.getElementById('image-input').value;
    let finalUrl = val;
    
    if (val && !val.startsWith('http')) {
        finalUrl = 'https://images.unsplash.com/' + val + '?w=1200&h=600&fit=crop&q=80';
    }
    
    document.getElementById('image-preview').src = finalUrl || 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="400" height="225"%3E%3Crect fill="%23ddd" width="400" height="225"/%3E%3C/svg%3E';
}
</script>

<?php else: ?>
<!-- Banners List -->
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">Manage Banners</h2>
            <p class="text-gray-500 mt-1"><?= count($banners) ?> banners</p>
        </div>
        <a href="?action=add" class="bg-[#C1121F] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[#9B0F18] flex items-center gap-2">
            <i class="fas fa-plus"></i>
            Create Banner
        </a>
    </div>

    <div class="space-y-4">
        <?php foreach ($banners as $banner): ?>
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 p-6">
                <!-- Preview -->
                <div class="lg:col-span-2">
                    <div class="rounded-lg overflow-hidden border border-gray-100" style="background-color: <?= htmlspecialchars($banner['background_color']) ?>;">
                        <div class="p-6">
                            <h3 class="text-xl font-bold mb-2" style="color: <?= htmlspecialchars($banner['text_color']) ?>;"><?= htmlspecialchars($banner['title']) ?></h3>
                            <p class="text-gray-600 mb-4"><?= htmlspecialchars($banner['subtitle']) ?></p>
                            <?php if (!empty($banner['button_text'])): ?>
                            <span class="inline-block px-4 py-2 rounded-full text-white text-sm font-medium" style="background-color: <?= htmlspecialchars($banner['button_color']) ?>;">
                                <?= htmlspecialchars($banner['button_text']) ?> <i class="fas fa-arrow-right ml-2"></i>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Position:</span>
                            <span class="px-2 py-1 text-xs rounded-full bg-gray-100"><?= htmlspecialchars(ucfirst($banner['position'])) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Status:</span>
                            <span class="px-2 py-1 text-xs rounded-full <?= $banner['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $banner['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-4">
                        <a href="?action=edit&id=<?= $banner['id'] ?>" class="flex-1 text-center px-4 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 text-sm font-medium">
                            Edit
                        </a>
                        <form method="POST" class="flex-1">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $banner['id'] ?>">
                            <button type="submit" class="w-full px-4 py-2 <?= $banner['is_active'] ? 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100' : 'bg-green-50 text-green-600 hover:bg-green-100' ?> rounded-lg text-sm font-medium">
                                <?= $banner['is_active'] ? 'Disable' : 'Enable' ?>
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Delete this banner?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $banner['id'] ?>">
                            <button type="submit" class="px-4 py-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 text-sm font-medium">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
