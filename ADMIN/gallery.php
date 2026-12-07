<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (empty($_SESSION['admin'])) {
    if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
        http_response_code(401);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Admin session expired. Please log in again.');
    }
    header('Location: adminlogin.php');
    exit;
}
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');

function galleryEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function galleryImagePath($stored) {
    $stored = trim((string)$stored);
    if ($stored === '') return '';
    $filename = basename(str_replace('\\', '/', $stored));
    foreach (['../image/', '../images/'] as $directory) {
        if (is_file(__DIR__ . '/' . $directory . $filename)) {
            return $directory . rawurlencode($filename);
        }
    }
    return '';
}
if (empty($_SESSION['gallery_csrf'])) {
    $_SESSION['gallery_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['gallery_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Invalid request token.');
    }
    $uploadedFile = null;
    try {
        $action = (string)($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'delete') {
            if (!$id || $id < 1) throw new RuntimeException('Invalid gallery image.');
            $stmt = $con->prepare('DELETE FROM gallery WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        } elseif ($action === 'save') {
            if ($id && $id > 0) {
                $stmt = $con->prepare('SELECT id FROM gallery WHERE id=?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                if (!$stmt->get_result()->fetch_assoc()) throw new RuntimeException('Gallery image not found.');
            }
            if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
                throw new RuntimeException('Please select an image.');
            }
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
            if ($file['size'] <= 0 || $file['size'] > 3 * 1024 * 1024) {
                throw new RuntimeException('Image must be 3 MB or less.');
            }
            if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Invalid uploaded file.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $extension = $extensions[$mime] ?? null;
            if (!$extension || !@getimagesize($file['tmp_name'])) {
                throw new RuntimeException('Only valid JPG, PNG and WEBP images are allowed.');
            }
            $folder = __DIR__ . '/../image';
            if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                throw new RuntimeException('Could not create image folder.');
            }
            $filename = 'gallery_' . bin2hex(random_bytes(12)) . '.' . $extension;
            $uploadedFile = $folder . '/' . $filename;
            if (!move_uploaded_file($file['tmp_name'], $uploadedFile)) {
                throw new RuntimeException('Could not save the uploaded image.');
            }
            if ($id && $id > 0) {
                $stmt = $con->prepare('UPDATE gallery SET image=? WHERE id=?');
                $stmt->bind_param('si', $filename, $id);
            } else {
                $stmt = $con->prepare('INSERT INTO gallery (image) VALUES (?)');
                $stmt->bind_param('s', $filename);
            }
            $stmt->execute();
        } else {
            throw new RuntimeException('Invalid action.');
        }
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'OK';
            exit;
        }
        header('Location: gallery.php?success=1', true, 303);
        exit;
    } catch (Throwable $exception) {
        if ($uploadedFile !== null && is_file($uploadedFile)) unlink($uploadedFile);
        $error = $exception->getMessage();
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            http_response_code(422);
            header('Content-Type: text/plain; charset=utf-8');
            echo $error;
            exit;
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id && $id > 0) {
        $stmt = $con->prepare('SELECT id,image FROM gallery WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    }
}
$items = $con->query('SELECT id,image FROM gallery ORDER BY id DESC');
$showPopup = isset($_GET['add']) || $edit !== null || $error !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gallery Management | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/gallery.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div>
            <span class="eyebrow">HOTEL MIRAMAR / CONTENT MANAGEMENT</span>
            <h1>Gallery Management</h1>
            <p>Manage the photos displayed in your restaurant gallery.</p>
        </div>
        <a href="gallery.php?add=1" class="add-btn"><i class="fa-solid fa-plus"></i> Add Image</a>
    </div>
    <?php if ($error): ?><div class="alert error"><?= galleryEscape($error) ?></div><?php endif; ?>
    <?php if (isset($_GET['success'])): ?><div class="alert success">Gallery updated successfully.</div><?php endif; ?>
    <section class="table-card">
        <div class="table-head">
            <h2><i class="fa-solid fa-images"></i> All Gallery Images</h2>
            <span class="count"><?= (int)$items->num_rows ?> images</span>
        </div>
        <div class="table-scroll">
            <table class="food-table">
                <thead><tr><th>Image</th><th>File Name</th><th>Actions</th></tr></thead>
                <tbody>
                <?php while ($row = $items->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php $src = galleryImagePath($row['image']); ?>
                            <?php if ($src): ?>
                                <img class="food-img" src="<?= galleryEscape($src) ?>" alt="Gallery image <?= (int)$row['id'] ?>">
                            <?php else: ?>
                                <div class="image-placeholder"><i class="fa-regular fa-image"></i></div>
                            <?php endif; ?>
                        </td>
                        <td class="item-title"><?= galleryEscape(basename(str_replace('\\', '/', $row['image']))) ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="gallery.php?edit=<?= (int)$row['id'] ?>" class="update-btn"><i class="fa-solid fa-pen"></i> Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this gallery image?')">
                                    <input type="hidden" name="csrf" value="<?= galleryEscape($_SESSION['gallery_csrf']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($items->num_rows === 0): ?>
                    <tr><td colspan="3" class="empty-state">No gallery images yet. Click “Add Image” to upload one.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php if ($showPopup): ?>
<div class="popup" id="galleryModal">
    <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-heading">
            <div>
                <span class="eyebrow">HOTEL MIRAMAR / CONTENT MANAGEMENT</span>
                <h3 id="modalTitle"><?= $edit ? 'Update' : 'Add' ?> Gallery Image</h3>
            </div>
            <a class="close-btn" href="gallery.php" aria-label="Close"><i class="fa-solid fa-xmark"></i></a>
        </div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= galleryEscape($_SESSION['gallery_csrf']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= galleryEscape($edit['id'] ?? '') ?>">
            <label for="image">Gallery Image <span class="optional">(JPG, PNG, WEBP · max 3 MB)</span></label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
            <div class="preview-wrap">
                <img id="imagePreview" alt="Selected image preview" style="display:none">
                <?php if ($edit && galleryImagePath($edit['image'])): ?>
                    <img id="existingImage" src="<?= galleryEscape(galleryImagePath($edit['image'])) ?>" alt="Current gallery image">
                <?php endif; ?>
            </div>
            <div class="popup-actions">
                <a class="cancel-btn" href="gallery.php">Cancel</a>
                <button class="save-btn" type="submit"><i class="fa-solid fa-check"></i> Save Image</button>
            </div>
        </form>
    </div>
</div>
<script>
const imageInput = document.getElementById('image');
const preview = document.getElementById('imagePreview');
let previewUrl;
imageInput?.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = imageInput.files[0];
    if (!file) { preview.style.display = 'none'; return; }
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.style.display = 'block';
    const existing = document.getElementById('existingImage');
    if (existing) existing.style.display = 'none';
});
</script>
<?php endif; ?>

<script>
(function () {
    // A modal is an action on this page, not a new browser-history destination.
    const cleanUrl = new URL('gallery.php', window.location.href);
    if (new URLSearchParams(window.location.search).has('success')) {
        window.history.replaceState(window.history.state, '', cleanUrl.href);
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== cleanUrl.pathname) return;
        if (!(url.searchParams.has('add') || url.searchParams.has('edit') || link.classList.contains('close-btn') || link.classList.contains('cancel-btn'))) return;
        event.preventDefault();
        window.location.replace(url.href);
    });

    // Submit in-place: avoid creating a POST/history entry and avoid JSON parsing.
    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.closest('main.main-content, #galleryModal')) return;
        if (event.defaultPrevented) return; // respects the existing delete confirmation
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        try {
            const response = await fetch(cleanUrl.href, {
                method: 'POST',
                body: new FormData(form),
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
                cache: 'no-store',
                redirect: 'follow'
            });
            const message = (await response.text()).trim();
            if (response.status === 401) {
                window.location.replace('adminlogin.php');
                return;
            }
            if (!response.ok || message !== 'OK') {
                throw new Error(message && message.length < 300 && !message.startsWith('<')
                    ? message : 'Unable to save changes. Check your PHP error log.');
            }
            window.location.replace(cleanUrl.href);
        } catch (error) {
            alert(error.message || 'Unable to complete the request.');
            if (button) button.disabled = false;
        }
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
})();
</script>

</body>
</html>
