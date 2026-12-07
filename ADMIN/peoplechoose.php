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

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function imageUrl($stored) {
    $stored = trim(str_replace('\\', '/', (string)$stored));
    if ($stored === '') return '';
    $filename = basename($stored);
    foreach (['../image/', '../images/'] as $folder) {
        if (is_file(__DIR__ . '/' . $folder . $filename)) {
            return $folder . rawurlencode($filename);
        }
    }
    return '';
}
function redirectList($message = '') {
    header('Location: peoplechoose.php' . ($message !== '' ? '?msg=' . rawurlencode($message) : ''));
    exit;
}
if (empty($_SESSION['peoplechoose_csrf'])) {
    $_SESSION['peoplechoose_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['peoplechoose_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Refresh and try again.';
    } elseif (isset($_POST['save'])) {
        $rawId = trim((string)($_POST['id'] ?? ''));
        $id = $rawId === '' ? false : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $imageName = null;
        if ($title === '' || $description === '') {
            $error = 'Title and description are required.';
        } elseif (strlen($title) > 255) {
            $error = 'Title is too long.';
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed. Please try again.';
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                $error = 'Image must be 3 MB or smaller.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $error = 'Invalid uploaded file.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $error = 'Only valid JPG, PNG and WEBP images are allowed.';
                } else {
                    $dir = dirname(__DIR__) . '/image';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                        $error = 'Could not create image folder.';
                    } else {
                        $imageName = 'whychoose_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $imageName)) {
                            $error = 'Could not save the uploaded image.';
                        }
                    }
                }
            }
        }
        if ($error === '') {
            try {
                if ($id === false) {
                    $stmt = $con->prepare('INSERT INTO why_choose_us (title, description, image) VALUES (?, ?, ?)');
                    $newImage = $imageName ?? '';
                    $stmt->bind_param('sss', $title, $description, $newImage);
                } elseif ($imageName !== null) {
                    $stmt = $con->prepare('UPDATE why_choose_us SET title=?, description=?, image=? WHERE id=?');
                    $stmt->bind_param('sssi', $title, $description, $imageName, $id);
                } else {
                    $stmt = $con->prepare('UPDATE why_choose_us SET title=?, description=? WHERE id=?');
                    $stmt->bind_param('ssi', $title, $description, $id);
                }
                $stmt->execute();
                $stmt->close();
                redirectList('saved');
            } catch (mysqli_sql_exception $e) {
                error_log('peoplechoose save: ' . $e->getMessage());
                $error = 'Unable to save item. Please check database settings.';
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $error = 'Invalid item.';
        } else {
            $stmt = $con->prepare('DELETE FROM why_choose_us WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            // Keep image files: another record or page may still use them.
            redirectList('deleted');
        }
    }
}
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $stmt = $con->prepare('SELECT id, title, description, image FROM why_choose_us WHERE id=? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}
$showForm = isset($_GET['add']) || isset($_GET['edit']) || (isset($_POST['save']) && $error !== '');
if (isset($_POST['save']) && $error !== '') {
    $edit = ['id' => $_POST['id'] ?? '', 'title' => $_POST['title'] ?? '', 'description' => $_POST['description'] ?? '', 'image' => ''];
}
$items = $con->query('SELECT id, title, description, image FROM why_choose_us ORDER BY id DESC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Why Choose Us | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="pagecss/peoplechoose.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading"><div><span class="eyebrow">HOTEL MIRAMAR / CONTENT MANAGEMENT</span><h1>Why Choose Us</h1><p>Manage the reasons guests love your restaurant.</p></div><a class="add-btn" href="peoplechoose.php?add=1"><i class="fa-solid fa-plus"></i> Add Item</a></div>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><div class="alert success">Item saved successfully.</div><?php endif; ?>
    <?php if (($_GET['msg'] ?? '') === 'deleted'): ?><div class="alert success">Item deleted successfully.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
    <section class="table-card"><div class="table-head"><h2>Why Choose Us Items</h2><span class="count"><?= (int)$items->num_rows ?> Items</span></div><div class="table-scroll"><table class="food-table"><thead><tr><th>Image</th><th>Title</th><th>Description</th><th>Actions</th></tr></thead><tbody>
    <?php while ($row = $items->fetch_assoc()): $url = imageUrl($row['image']); ?>
    <tr><td><?php if ($url): ?><img class="food-img" src="<?= h($url) ?>" alt="<?= h($row['title']) ?>" loading="lazy"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i><small>No image</small></div><?php endif; ?></td><td class="item-title"><?= h($row['title']) ?></td><td class="description-cell"><?= nl2br(h($row['description'])) ?></td><td><div class="action-btns"><a class="update-btn" href="?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a><form method="post" onsubmit="return confirm('Delete this item?')"><input type="hidden" name="csrf" value="<?= h($_SESSION['peoplechoose_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="delete-btn" type="submit" name="delete" value="1"><i class="fa-solid fa-trash"></i> Delete</button></form></div></td></tr>
    <?php endwhile; ?>
    <?php if ($items->num_rows === 0): ?><tr><td colspan="4" class="empty-state">No items yet. Click Add Item to create one.</td></tr><?php endif; ?>
    </tbody></table></div></section>
</main>
<?php if ($showForm): ?>
<div class="popup" id="itemModal"><div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle"><div class="modal-heading"><div><span class="eyebrow">CONTENT MANAGEMENT</span><h2 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Why Choose Us</h2></div><a class="close-btn" href="peoplechoose.php" aria-label="Close">&times;</a></div>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h($_SESSION['peoplechoose_csrf']) ?>"><input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>"><label for="title">Title</label><input id="title" type="text" name="title" maxlength="255" value="<?= h($edit['title'] ?? '') ?>" placeholder="Enter title" required><label for="description">Description</label><textarea id="description" name="description" rows="5" placeholder="Enter description" required><?= h($edit['description'] ?? '') ?></textarea><label for="image">Image <span class="optional">(JPG, PNG, WEBP • max 3 MB)</span></label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="preview-wrap"><img id="imagePreview" alt="Selected image preview" hidden><?php if (!empty($edit['image']) && imageUrl($edit['image'])): ?><img id="existingImage" src="<?= h(imageUrl($edit['image'])) ?>" alt="Current image"><?php endif; ?></div><div class="popup-actions"><a href="peoplechoose.php" class="cancel-btn">Cancel</a><button class="save-btn" type="submit" name="save" value="1"><i class="fa-solid fa-check"></i> Save Item</button></div></form></div></div>

<?php endif; ?>

<script>
// Keep Add/Edit/Save/Delete on this page without adding browser-history entries.
// Server responses are HTML, not JSON. Works with the existing PHP handlers.
(() => {
    const page = 'peoplechoose.php';
    let busy = false;

    async function loadHtml(url, options) {
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', ...options });
        if (response.redirected && response.url.includes('adminlogin.php')) {
            window.location.assign(response.url);
            return null;
        }
        const html = await response.text();
        if (!response.ok || !html.toLowerCase().includes('<!doctype html')) {
            throw new Error('Server returned an error page. Check your PHP error log or admin login.');
        }
        return new DOMParser().parseFromString(html, 'text/html');
    }

    function showDocument(doc) {
        if (!doc) return;
        const nextMain = doc.querySelector('main.main-content');
        const currentMain = document.querySelector('main.main-content');
        if (!nextMain || !currentMain) throw new Error('Page content was not found.');
        currentMain.replaceWith(document.importNode(nextMain, true));
        document.querySelector('#itemModal')?.remove();
        const modal = doc.querySelector('#itemModal');
        if (modal) document.querySelector('main.main-content').insertAdjacentElement('afterend', document.importNode(modal, true));
        // Preserve the current page as the single history entry.
        if (window.location.search) history.replaceState(history.state, '', page);
    }

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || !url.pathname.endsWith('/peoplechoose.php')) return;
        const isModalAction = url.searchParams.has('add') || url.searchParams.has('edit') || link.closest('#itemModal');
        if (!isModalAction) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        try {
            if (url.searchParams.has('add') || url.searchParams.has('edit')) {
                showDocument(await loadHtml(url.href));
            } else {
                document.querySelector('#itemModal')?.remove();
                if (location.search) history.replaceState(history.state, '', page);
            }
        } catch (error) { alert(error.message); }
        finally { busy = false; }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.closest('main.main-content, #itemModal')) return;
        // Inline delete confirmation runs before this listener; respect cancellation.
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        const button = event.submitter;
        if (button) button.disabled = true;
        try {
            const data = new FormData(form);
            if (button && button.name) data.append(button.name, button.value);
            showDocument(await loadHtml(page, { method: 'POST', body: data }));
        } catch (error) {
            alert(error.message);
            if (button) button.disabled = false;
        } finally { busy = false; }
    });

    document.addEventListener('change', (event) => {
        if (event.target?.id !== 'image' || !event.target.closest('#itemModal')) return;
        const preview = document.getElementById('imagePreview');
        const old = document.getElementById('existingImage');
        if (!preview) return;
        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        const file = event.target.files?.[0];
        if (!file) { preview.hidden = true; if (old) old.style.display = ''; return; }
        const url = URL.createObjectURL(file);
        preview.dataset.objectUrl = url;
        preview.src = url;
        preview.hidden = false;
        if (old) old.style.display = 'none';
    });

    // When returning via browser Back/Forward, refresh stale list data.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
})();
</script>

</body>
</html>
