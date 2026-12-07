<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
if (!isset($_SESSION['admin'])) {
    header('Location: adminlogin.php');
    exit;
}
require_once __DIR__ . '/connection.php';

const MENU_CATEGORY = 'Fastfood';
function esc($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function fastfoodImageUrl($stored): string {
    $filename = basename(trim(str_replace('\\', '/', (string)$stored)));
    if ($filename === '' || $filename === '.' || $filename === '..') return '';
    foreach (['../image/', '../images/'] as $folder) {
        if (is_file(__DIR__ . '/' . $folder . $filename)) return $folder . rawurlencode($filename);
    }
    return '';
}
function fastfoodRedirect(string $message): void {
    header('Location: fastfood.php?msg=' . rawurlencode($message));
    exit;
}
if (empty($_SESSION['fastfood_csrf'])) $_SESSION['fastfood_csrf'] = bin2hex(random_bytes(32));
$error = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['fastfood_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } elseif (isset($_POST['save'])) {
        $rawId = trim((string)($_POST['id'] ?? ''));
        $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $itemname = trim((string)($_POST['itemname'] ?? ''));
        $priceInput = trim((string)($_POST['price'] ?? ''));
        $price = filter_var($priceInput, FILTER_VALIDATE_FLOAT);
        $imageName = null;
        if ($id === false) {
            $error = 'Invalid item ID.';
        } elseif ($itemname === '' || mb_strlen($itemname) > 255) {
            $error = 'Enter a valid fastfood name (maximum 255 characters).';
        } elseif ($price === false || !is_finite((float)$price) || $price < 0 || $price > 99999999) {
            $error = 'Enter a valid non-negative price.';
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed.';
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                $error = 'Image must be 3 MB or smaller.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $error = 'Invalid image upload.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $error = 'Only valid JPG, PNG or WEBP images are allowed.';
                } else {
                    $dir = dirname(__DIR__) . '/image';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                        $error = 'Unable to create image directory.';
                    } else {
                        $imageName = 'fastfood_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $imageName)) {
                            $error = 'Unable to save the uploaded image.';
                            $imageName = null;
                        }
                    }
                }
            }
        }
        if ($error === '') {
            try {
                $category = MENU_CATEGORY;
                if ($id === null) {
                    $stmt = $con->prepare('INSERT INTO foodmenu (category, itemname, price, image) VALUES (?, ?, ?, ?)');
                    $imageValue = $imageName ?? '';
                    $stmt->bind_param('ssds', $category, $itemname, $price, $imageValue);
                } elseif ($imageName !== null) {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=?, image=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdsis', $itemname, $price, $imageName, $id, $category);
                } else {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdis', $itemname, $price, $id, $category);
                }
                $stmt->execute();
                $stmt->close();
                fastfoodRedirect('saved');
            } catch (mysqli_sql_exception $e) {
                error_log('fastfood save: ' . $e->getMessage());
                $error = 'Unable to save the item. Check your database connection and table columns.';
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $error = 'Invalid item.';
        } else {
            try {
                $category = MENU_CATEGORY;
                $stmt = $con->prepare('DELETE FROM foodmenu WHERE id=? AND category=?');
                $stmt->bind_param('is', $id, $category);
                $stmt->execute();
                $stmt->close();
                // Image files are retained to avoid breaking references elsewhere.
                fastfoodRedirect('deleted');
            } catch (mysqli_sql_exception $e) {
                error_log('fastfood delete: ' . $e->getMessage());
                $error = 'Unable to delete the item.';
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $category = MENU_CATEGORY;
        $stmt = $con->prepare('SELECT id, itemname, price, image FROM foodmenu WHERE id=? AND category=? LIMIT 1');
        $stmt->bind_param('is', $id, $category);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}
$showForm = isset($_GET['add']) || ($edit !== null) || (isset($_POST['save']) && $error !== '');
if (isset($_POST['save']) && $error !== '') {
    $edit = ['id' => $_POST['id'] ?? '', 'itemname' => $_POST['itemname'] ?? '', 'price' => $_POST['price'] ?? '', 'image' => ''];
}
$category = MENU_CATEGORY;
$stmt = $con->prepare('SELECT id, itemname, price, image FROM foodmenu WHERE category=? ORDER BY id DESC');
$stmt->bind_param('s', $category);
$stmt->execute();
$items = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fast Food Menu | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="header.css">
<link rel="stylesheet" href="pagecss/fastfood.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div><span class="eyebrow">HOTEL MIRAMAR / FOOD MENU</span><h1>Fast Food Menu</h1><p>Manage fastfood items, prices and food images.</p></div>
        <a class="add-btn" href="fastfood.php?add=1"><i class="fa-solid fa-plus"></i> Add Fast Food</a>
    </div>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><div class="alert success">Fast food item saved successfully.</div><?php endif; ?>
    <?php if (($_GET['msg'] ?? '') === 'deleted'): ?><div class="alert success">Fast food item deleted successfully.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>
    <section class="table-card">
        <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> All Fast Food Items</h2><span class="count"><?= (int)$items->num_rows ?> Items</span></div>
        <div class="table-scroll">
            <table class="food-table">
                <thead><tr><th>Image</th><th>Item Name</th><th>Price</th><th>Actions</th></tr></thead>
                <tbody>
                <?php while ($row = $items->fetch_assoc()): $imageUrl = fastfoodImageUrl($row['image']); ?>
                    <tr>
                        <td><?php if ($imageUrl): ?><img class="food-img" src="<?= esc($imageUrl) ?>" alt="<?= esc($row['itemname']) ?>" loading="lazy"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i><small>No image</small></div><?php endif; ?></td>
                        <td class="item-title"><?= esc($row['itemname']) ?></td>
                        <td class="price-cell">₹ <?= number_format((float)$row['price'], 2) ?></td>
                        <td><div class="action-btns">
                            <a class="update-btn" href="fastfood.php?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this fastfood item?')">
                                <input type="hidden" name="csrf" value="<?= esc($_SESSION['fastfood_csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" name="delete" value="1" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
                            </form>
                        </div></td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($items->num_rows === 0): ?><tr><td colspan="4" class="empty-state">No fastfood items yet. Click Add Fast Food to create one.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php if ($showForm): ?>
<div class="popup" id="fastfoodModal">
    <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-heading"><div><span class="eyebrow">FOOD MENU MANAGEMENT</span><h2 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Fast Food Item</h2></div><a href="fastfood.php" class="close-btn" aria-label="Close">&times;</a></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= esc($_SESSION['fastfood_csrf']) ?>">
            <input type="hidden" name="id" value="<?= esc($edit['id'] ?? '') ?>">
            <label for="itemname">Fast Food Name</label>
            <input id="itemname" type="text" name="itemname" maxlength="255" placeholder="Enter fastfood name" value="<?= esc($edit['itemname'] ?? '') ?>" required>
            <label for="price">Price (₹)</label>
            <input id="price" type="number" name="price" min="0" max="99999999" step="0.01" placeholder="Enter price" value="<?= esc($edit['price'] ?? '') ?>" required>
            <label for="image">Image <span class="optional">(JPG, PNG, WEBP • max 3 MB)</span></label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="preview-wrap">
                <img id="imagePreview" alt="Selected image preview" hidden>
                <?php if (!empty($edit['image']) && fastfoodImageUrl($edit['image'])): ?><img id="existingImage" src="<?= esc(fastfoodImageUrl($edit['image'])) ?>" alt="Current fastfood image"><?php endif; ?>
            </div>
            <div class="popup-actions"><a href="fastfood.php" class="cancel-btn">Cancel</a><button type="submit" name="save" value="1" class="save-btn"><i class="fa-solid fa-check"></i> Save Item</button></div>
        </form>
    </div>
</div>

<?php endif; ?>

<script>
// Open Add/Edit dialogs without changing the browser's page history.
async function openFastfoodDialog(url) {
    try {
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
        if (response.redirected && new URL(response.url).pathname.endsWith('/adminlogin.php')) {
            window.location.assign(response.url); return;
        }
        if (!response.ok) throw new Error('Unable to open form.');
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const modal = doc.getElementById('fastfoodModal');
        if (!modal) throw new Error('Form not found. Please refresh the page.');
        document.getElementById('fastfoodModal')?.remove();
        document.body.appendChild(document.importNode(modal, true));
    } catch (err) { alert(err.message); }
}

document.addEventListener('click', function (event) {
    const link = event.target.closest('a[href]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname) return;
    if (link.classList.contains('add-btn') || link.classList.contains('update-btn')) {
        event.preventDefault();
        openFastfoodDialog(url.href);
    } else if (link.classList.contains('close-btn') || link.classList.contains('cancel-btn')) {
        event.preventDefault();
        document.getElementById('fastfoodModal')?.remove();
    }
});

// Handle form submissions without creating POST/redirect history entries.
document.addEventListener('submit', async function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.closest('.main-content, #fastfoodModal')) return;
    event.preventDefault();
    const button = event.submitter;
    if (button) button.disabled = true;
    try {
        const data = new FormData(form);
        if (button?.name) data.set(button.name, button.value);
        const response = await fetch('fastfood.php', {
            method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store'
        });
        if (response.redirected && new URL(response.url).pathname.endsWith('/adminlogin.php')) {
            window.location.assign(response.url); return;
        }
        if (!response.ok) throw new Error('Server error (' + response.status + ').');
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const serverError = doc.querySelector('.alert.error');
        if (serverError) throw new Error(serverError.textContent.trim());
        if (!response.redirected) throw new Error('The server did not confirm the action. Please check the page.');
        // Reload current URL, not a new history entry.
        location.reload();
    } catch (err) {
        alert(err.message || 'Unable to complete action.');
        if (button) button.disabled = false;
    }
});

// Image preview works for dialogs loaded dynamically.
document.addEventListener('change', function (event) {
    if (event.target?.id !== 'image') return;
    const input = event.target;
    const preview = document.getElementById('imagePreview');
    const existing = document.getElementById('existingImage');
    if (!preview) return;
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    const file = input.files?.[0];
    if (!file) { preview.hidden = true; if (existing) existing.style.display = ''; return; }
    const url = URL.createObjectURL(file);
    preview.dataset.objectUrl = url;
    preview.src = url;
    preview.hidden = false;
    if (existing) existing.style.display = 'none';
});

// If an old add/edit URL is loaded directly, normalize it after the dialog renders.
if (location.search && ['add','edit','msg'].some(key => new URLSearchParams(location.search).has(key))) {
    history.replaceState(history.state, '', 'fastfood.php');
}
window.addEventListener('pageshow', function (event) {
    if (event.persisted) location.reload();
});
</script>

</body>
</html>
