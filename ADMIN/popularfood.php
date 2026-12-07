<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
if (!isset($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
function pf_h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function pf_image($stored) {
    $name = basename(str_replace('\\', '/', trim((string)$stored)));
    if ($name === '' || $name === '.' || $name === '..') return '';
    foreach (['../image/', '../images/'] as $folder) {
        if (is_file(__DIR__ . '/' . $folder . $name)) return $folder . rawurlencode($name);
    }
    return '';
}
function pf_redirect($status) { header('Location: popularfood.php?msg=' . urlencode($status)); exit; }
if (empty($_SESSION['popularfood_csrf'])) $_SESSION['popularfood_csrf'] = bin2hex(random_bytes(32));
$error = '';
$edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['popularfood_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Refresh the page and try again.';
    } elseif (isset($_POST['save'])) {
        $rawId = (string)($_POST['id'] ?? '');
        $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $priceInput = trim((string)($_POST['price'] ?? ''));
        $price = is_numeric($priceInput) ? (float)$priceInput : -1;
        $newImage = null;
        if ($id === false) $error = 'Invalid item ID.';
        elseif ($name === '' || $description === '') $error = 'Name and description are required.';
        elseif (mb_strlen($name) > 255) $error = 'Food name is too long.';
        elseif (!is_finite($price) || $price < 0 || $price > 99999999.99) $error = 'Enter a valid non-negative price.';
        elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) $error = 'Image upload failed.';
            elseif ($file['size'] > 3 * 1024 * 1024) $error = 'Image must be 3 MB or smaller.';
            elseif (!is_uploaded_file($file['tmp_name'])) $error = 'Invalid uploaded file.';
            else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
                if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) $error = 'Upload a valid JPG, PNG or WEBP image.';
                else {
                    $dir = dirname(__DIR__) . '/image';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true)) $error = 'Cannot create image folder.';
                    else {
                        $newImage = 'popular_' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $newImage)) { $newImage = null; $error = 'Could not save image.'; }
                    }
                }
            }
        }
        if ($error === '') {
            try {
                if ($id === null) {
                    $img = $newImage ?? '';
                    $stmt = $con->prepare('INSERT INTO popular_food (name, description, price, image) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('ssds', $name, $description, $price, $img);
                } elseif ($newImage !== null) {
                    $stmt = $con->prepare('UPDATE popular_food SET name=?, description=?, price=?, image=? WHERE id=?');
                    $stmt->bind_param('ssdsi', $name, $description, $price, $newImage, $id);
                } else {
                    $stmt = $con->prepare('UPDATE popular_food SET name=?, description=?, price=? WHERE id=?');
                    $stmt->bind_param('ssdi', $name, $description, $price, $id);
                }
                $stmt->execute(); $stmt->close(); pf_redirect('saved');
            } catch (mysqli_sql_exception $e) {
                error_log('popularfood save: ' . $e->getMessage());
                $error = 'Could not save item. Check database configuration.';
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) $error = 'Invalid item ID.';
        else {
            try {
                $stmt = $con->prepare('DELETE FROM popular_food WHERE id=?');
                $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
                // Do not delete image file: another record might use it.
                pf_redirect('deleted');
            } catch (mysqli_sql_exception $e) { error_log('popularfood delete: ' . $e->getMessage()); $error = 'Could not delete item.'; }
        }
    }
}
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $stmt = $con->prepare('SELECT id, name, description, price, image FROM popular_food WHERE id=? LIMIT 1');
        $stmt->bind_param('i', $id); $stmt->execute(); $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
    }
}
$showForm = isset($_GET['add']) || isset($_GET['edit']) || (isset($_POST['save']) && $error !== '');
if (isset($_POST['save']) && $error !== '') {
    $edit = ['id'=>$_POST['id'] ?? '', 'name'=>$_POST['name'] ?? '', 'description'=>$_POST['description'] ?? '', 'price'=>$_POST['price'] ?? '', 'image'=>''];
}
$items = $con->query('SELECT id, name, description, price, image FROM popular_food ORDER BY id DESC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Popular Food | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="pagecss/popularfood.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div><span class="eyebrow">HOTEL MIRAMAR / MANAGEMENT</span><h1>Popular Food Management</h1><p>Manage popular dishes, prices, descriptions and images shown on your website.</p></div>
        <a href="popularfood.php?add=1" class="add-btn"><i class="fa-solid fa-plus"></i> Add Item</a>
    </div>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><div class="alert success">Item saved successfully.</div><?php endif; ?>
    <?php if (($_GET['msg'] ?? '') === 'deleted'): ?><div class="alert success">Item deleted successfully.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= pf_h($error) ?></div><?php endif; ?>
    <section class="table-card">
        <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> All Popular Foods</h2><span class="count"><?= (int)$items->num_rows ?> items</span></div>
        <div class="table-scroll"><table class="food-table"><thead><tr><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Actions</th></tr></thead><tbody>
        <?php while ($row = $items->fetch_assoc()): $url = pf_image($row['image']); ?>
        <tr>
            <td><?php if ($url): ?><img class="food-img" src="<?= pf_h($url) ?>" alt="<?= pf_h($row['name']) ?>" loading="lazy"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i><small>No image</small></div><?php endif; ?></td>
            <td class="item-title"><?= pf_h($row['name']) ?></td>
            <td class="description-cell"><?= nl2br(pf_h($row['description'])) ?></td>
            <td class="price-cell">₹<?= number_format((float)$row['price'], 2) ?></td>
            <td><div class="action-btns"><a class="update-btn" href="?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a><form method="post" onsubmit="return confirm('Delete this item?')"><input type="hidden" name="csrf" value="<?= pf_h($_SESSION['popularfood_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="delete-btn" type="submit" name="delete" value="1"><i class="fa-solid fa-trash"></i> Delete</button></form></div></td>
        </tr>
        <?php endwhile; ?>
        <?php if ($items->num_rows === 0): ?><tr><td colspan="5" class="empty-state">No popular food items yet. Click Add Item to create one.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</main>
<?php if ($showForm): ?>
<div class="popup" id="itemModal"><div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-heading"><div><span class="eyebrow">FOOD MANAGEMENT</span><h2 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Popular Food</h2></div><a class="close-btn" href="popularfood.php" aria-label="Close">&times;</a></div>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= pf_h($_SESSION['popularfood_csrf']) ?>">
        <input type="hidden" name="id" value="<?= pf_h($edit['id'] ?? '') ?>">
        <label for="name">Food Name</label><input id="name" type="text" name="name" maxlength="255" value="<?= pf_h($edit['name'] ?? '') ?>" placeholder="Enter food name" required>
        <label for="description">Description</label><textarea id="description" name="description" rows="4" placeholder="Enter description" required><?= pf_h($edit['description'] ?? '') ?></textarea>
        <label for="price">Price (₹)</label><input id="price" type="number" name="price" min="0" step="0.01" value="<?= pf_h($edit['price'] ?? '') ?>" placeholder="Enter price" required>
        <label for="image">Food Image <span class="optional">(JPG, PNG, WEBP • max 3 MB)</span></label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <div class="preview-wrap"><img id="imagePreview" alt="Selected image preview" hidden><?php if (!empty($edit['image']) && pf_image($edit['image'])): ?><img id="existingImage" src="<?= pf_h(pf_image($edit['image'])) ?>" alt="Current image"><?php endif; ?></div>
        <div class="popup-actions"><a href="popularfood.php" class="cancel-btn">Cancel</a><button class="save-btn" type="submit" name="save" value="1"><i class="fa-solid fa-check"></i> Save Item</button></div>
    </form>
</div></div>

<?php endif; ?>

<script>
// Keep Add/Edit and Save/Delete out of browser history without JSON parsing.
(function () {
    const basePage = 'popularfood.php';
    let busy = false;

    function closePopup() {
        document.getElementById('itemModal')?.remove();
    }

    function setupPreview(modal) {
        const input = modal.querySelector('#image');
        const preview = modal.querySelector('#imagePreview');
        const existing = modal.querySelector('#existingImage');
        if (!input || !preview) return;
        let objectUrl = null;
        input.addEventListener('change', function () {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            const file = input.files[0];
            if (!file) {
                preview.hidden = true;
                if (existing) existing.style.display = '';
                return;
            }
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
            if (existing) existing.style.display = 'none';
        });
    }

    async function openPopup(url) {
        if (busy) return;
        busy = true;
        try {
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
            if (response.redirected && response.url.includes('adminlogin.php')) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Unable to open the form.');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const modal = doc.getElementById('itemModal');
            if (!modal) throw new Error('Form not found. Please refresh and try again.');
            closePopup();
            document.body.appendChild(modal);
            setupPreview(modal);
        } catch (error) {
            alert(error.message);
        } finally {
            busy = false;
        }
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        const target = new URL(link.href, window.location.href);
        if (target.origin !== window.location.origin || !target.pathname.endsWith('/popularfood.php')) return;
        if (target.searchParams.has('add') || target.searchParams.has('edit')) {
            event.preventDefault();
            openPopup(target.href);
        } else if (link.closest('#itemModal') && !target.search) {
            event.preventDefault();
            closePopup();
        }
    });

    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) return;
        if (!form.closest('#itemModal') && !form.closest('.action-btns')) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        const submitter = event.submitter;
        const data = new FormData(form);
        if (submitter && submitter.name) data.set(submitter.name, submitter.value);
        try {
            const response = await fetch(basePage, { method: 'POST', body: data, credentials: 'same-origin' });
            if (response.redirected && response.url.includes('adminlogin.php')) {
                window.location.assign(response.url);
                return;
            }
            const html = await response.text();
            const returned = new DOMParser().parseFromString(html, 'text/html');
            const message = returned.querySelector('.alert.error')?.textContent?.trim();
            if (message) throw new Error(message);
            if (!response.ok) throw new Error('Unable to save changes. Please check the PHP error log.');
            const finalUrl = new URL(response.url);
            if (!finalUrl.searchParams.has('msg')) {
                throw new Error('Save was not confirmed. Please check the form and try again.');
            }
            // GET refresh only; no POST history entry and no resubmission on Back/Forward.
            window.location.reload();
        } catch (error) {
            alert(error.message);
        } finally {
            busy = false;
        }
    });

    // Initial modal from a directly opened ?add/?edit URL: normalize its history entry.
    if (document.getElementById('itemModal')) {
        history.replaceState(history.state, '', basePage);
        setupPreview(document.getElementById('itemModal'));
    }
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
})();
</script>

</body>
</html>
