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

const CATEGORY = 'Juice';

/* HTML ESCAPE */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* IMAGE PATH */

function imagePath($name) {

    $name = trim((string)$name);

    if ($name === '') {
        return '';
    }

    $file = basename(str_replace('\\', '/', $name));

    foreach (['../image/', '../images/'] as $dir) {

        if (is_file(__DIR__ . '/' . $dir . $file)) {
            return $dir . rawurlencode($file);
        }
    }

    return '';
}

/* CSRF TOKEN */

if (empty($_SESSION['juice_csrf'])) {
    $_SESSION['juice_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

/* ADD / UPDATE / DELETE */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['juice_csrf'],
        (string)($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    try {

        $action = $_POST['action'] ?? '';

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        /* DELETE */

        if ($action === 'delete') {

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid item.');
            }

            $stmt = $con->prepare(
                "DELETE FROM foodmenu
                 WHERE id = ? AND category = ?"
            );

            $cat = CATEGORY;

            $stmt->bind_param('is', $id, $cat);

            $stmt->execute();

        }

        /* SAVE */

        elseif ($action === 'save') {

            $name = trim(
                (string)($_POST['itemname'] ?? '')
            );

            $priceInput = trim(
                (string)($_POST['price'] ?? '')
            );

            if ($name === '' || mb_strlen($name) > 200) {
                throw new RuntimeException(
                    'Enter a valid item name.'
                );
            }

            if (
                !is_numeric($priceInput) ||
                (float)$priceInput < 0 ||
                (float)$priceInput > 99999999
            ) {
                throw new RuntimeException(
                    'Enter a valid price.'
                );
            }

            $price = (float)$priceInput;

            $img = null;

            /* IMAGE UPLOAD */

            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        'Image upload failed.'
                    );
                }

                if ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                    throw new RuntimeException(
                        'Image must be 3 MB or less.'
                    );
                }

                $mime = (new finfo(FILEINFO_MIME_TYPE))
                    ->file($_FILES['image']['tmp_name']);

                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                $ext = $allowed[$mime] ?? null;

                if (!$ext) {
                    throw new RuntimeException(
                        'Only JPG, PNG and WEBP images are allowed.'
                    );
                }

                $folder = __DIR__ . '/../image';

                if (
                    !is_dir($folder) &&
                    !mkdir($folder, 0755, true)
                ) {
                    throw new RuntimeException(
                        'Cannot create image directory.'
                    );
                }

                $img = 'juice_' .
                    bin2hex(random_bytes(12)) .
                    '.' . $ext;

                if (!move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $folder . '/' . $img
                )) {
                    throw new RuntimeException(
                        'Could not save image.'
                    );
                }
            }

            $cat = CATEGORY;

            /* UPDATE */

            if ($id && $id > 0) {

                if ($img !== null) {

                    $stmt = $con->prepare(
                        "UPDATE foodmenu SET
                         itemname = ?,
                         price = ?,
                         image = ?
                         WHERE id = ?
                         AND category = ?"
                    );

                    $stmt->bind_param(
                        'sdsis',
                        $name,
                        $price,
                        $img,
                        $id,
                        $cat
                    );

                } else {

                    $stmt = $con->prepare(
                        "UPDATE foodmenu SET
                         itemname = ?,
                         price = ?
                         WHERE id = ?
                         AND category = ?"
                    );

                    $stmt->bind_param(
                        'sdis',
                        $name,
                        $price,
                        $id,
                        $cat
                    );
                }

            }

            /* INSERT */

            else {

                $img = $img ?? '';

                $stmt = $con->prepare(
                    "INSERT INTO foodmenu
                     (category, itemname, price, image)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    'ssds',
                    $cat,
                    $name,
                    $price,
                    $img
                );
            }

            $stmt->execute();

        } else {

            throw new RuntimeException(
                'Invalid action.'
            );
        }

        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'OK';
            exit;
        }
        header('Location: juice.php?success=1', true, 303);
        exit;

    } catch (Throwable $ex) {

        $error = $ex->getMessage();
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            http_response_code(422);
            header('Content-Type: text/plain; charset=utf-8');
            echo $error;
            exit;
        }
    }
}

/* FETCH ITEM FOR EDIT */

$edit = null;

if (isset($_GET['edit'])) {

    $id = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if ($id && $id > 0) {

        $cat = CATEGORY;

        $stmt = $con->prepare(
            "SELECT id, itemname, price, image
             FROM foodmenu
             WHERE id = ? AND category = ?"
        );

        $stmt->bind_param('is', $id, $cat);

        $stmt->execute();

        $edit = $stmt->get_result()->fetch_assoc();
    }
}

/* FETCH ALL JUICE ITEMS */

$cat = CATEGORY;

$stmt = $con->prepare(
    "SELECT id, itemname, price, image
     FROM foodmenu
     WHERE category = ?
     ORDER BY id DESC"
);

$stmt->bind_param('s', $cat);

$stmt->execute();

$items = $stmt->get_result();

$showPopup =
    isset($_GET['add']) ||
    $edit !== null ||
    $error !== '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Juice Menu | Hotel Miramar Admin</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="pagecss/juice.css">

</head>

<body>

<?php include __DIR__ . '/header.php'; ?>

<main class="main-content">

    <!-- PAGE HEADING -->

    <div class="page-heading">

        <div>

            <span class="eyebrow">
                HOTEL MIRAMAR / MENU MANAGEMENT
            </span>

            <h1>Juice Menu</h1>

            <p>
                Manage juice items, prices and images
                shown on your website.
            </p>

        </div>

        <a href="juice.php?add=1" class="add-btn">

            <i class="fa-solid fa-plus"></i>

            Add Juice Item

        </a>

    </div>

    <!-- ALERTS -->

    <?php if ($error): ?>

        <div class="alert error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>

        <div class="alert success">
            Changes saved successfully.
        </div>

    <?php endif; ?>

    <!-- TABLE CARD -->

    <section class="table-card">

        <div class="table-head">

            <h2>

                <i class="fa-solid fa-utensils"></i>

                All Juice Items

            </h2>

            <span class="count">

                <?= (int)$items->num_rows ?> items

            </span>

        </div>

        <div class="table-scroll">

            <table class="food-table">

                <thead>

                    <tr>

                        <th>Image</th>

                        <th>Item Name</th>

                        <th>Price</th>

                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                <?php while ($row = $items->fetch_assoc()): ?>

                    <tr>

                        <!-- IMAGE -->

                        <td>

                            <?php
                            $src = imagePath($row['image']);
                            ?>

                            <?php if ($src): ?>

                                <img
                                    class="food-img"
                                    src="<?= e($src) ?>"
                                    alt="<?= e($row['itemname']) ?>"
                                >

                            <?php else: ?>

                                <div class="image-placeholder">

                                    <i class="fa-regular fa-image"></i>

                                </div>

                            <?php endif; ?>

                        </td>

                        <!-- NAME -->

                        <td class="item-title">

                            <?= e($row['itemname']) ?>

                        </td>

                        <!-- PRICE -->

                        <td class="price">

                            ₹ <?= e(number_format(
                                (float)$row['price'],
                                2
                            )) ?>

                        </td>

                        <!-- ACTIONS -->

                        <td>

                            <div class="action-btns">

                                <a
                                    class="update-btn"
                                    href="juice.php?edit=<?= (int)$row['id'] ?>"
                                >

                                    <i class="fa-solid fa-pen"></i>

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Delete this juice item?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= e($_SESSION['juice_csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$row['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="delete-btn"
                                    >

                                        <i class="fa-solid fa-trash"></i>

                                        Delete

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endwhile; ?>

                <?php if ($items->num_rows === 0): ?>

                    <tr>

                        <td colspan="4" class="empty-state">

                            No juice items yet.
                            Click "Add Juice Item" to create one.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<!-- ADD / EDIT POPUP -->

<?php if ($showPopup): ?>

<div class="popup" id="juiceModal">

    <div
        class="popup-box"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalTitle"
    >

        <div class="modal-heading">

            <div>

                <span class="eyebrow">
                    HOTEL MIRAMAR / MENU MANAGEMENT
                </span>

                <h3 id="modalTitle">

                    <?= $edit ? 'Update' : 'Add' ?>

                    Juice Item

                </h3>

            </div>

            <a
                class="close-btn"
                href="juice.php"
                aria-label="Close"
            >

                <i class="fa-solid fa-xmark"></i>

            </a>

        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
        >

            <!-- HIDDEN INPUTS -->

            <input
                type="hidden"
                name="csrf"
                value="<?= e($_SESSION['juice_csrf']) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="save"
            >

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id'] ?? '') ?>"
            >

            <!-- JUICE NAME -->

            <label for="itemname">
                Juice Item Name
            </label>

            <input
                id="itemname"
                name="itemname"
                type="text"
                maxlength="200"
                placeholder="e.g. Fresh Orange Juice"
                value="<?= e($edit['itemname'] ?? '') ?>"
                required
            >

            <!-- PRICE -->

            <label for="price">
                Price (₹)
            </label>

            <input
                id="price"
                name="price"
                type="number"
                min="0"
                max="99999999"
                step="0.01"
                placeholder="Enter price"
                value="<?= e($edit['price'] ?? '') ?>"
                required
            >

            <!-- IMAGE -->

            <label for="image">

                Item Image

                <span class="optional">
                    (JPG, PNG, WEBP · max 3 MB)
                </span>

            </label>

            <input
                id="image"
                name="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
            >

            <!-- IMAGE PREVIEW -->

            <div class="preview-wrap">

                <img
                    id="imagePreview"
                    alt="Selected image preview"
                    style="display:none"
                >

                <?php if (
                    $edit &&
                    imagePath($edit['image'])
                ): ?>

                    <img
                        id="existingImage"
                        src="<?= e(imagePath($edit['image'])) ?>"
                        alt="Current item image"
                    >

                <?php endif; ?>

            </div>

            <!-- BUTTONS -->

            <div class="popup-actions">

                <a
                    class="cancel-btn"
                    href="juice.php"
                >

                    Cancel

                </a>

                <button
                    class="save-btn"
                    type="submit"
                >

                    <i class="fa-solid fa-check"></i>

                    Save Item

                </button>

            </div>

        </form>

    </div>

</div>

<script>

const imageInput = document.getElementById('image');

const preview = document.getElementById('imagePreview');

let previewUrl;

imageInput?.addEventListener('change', () => {

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    const file = imageInput.files[0];

    if (!file) {
        preview.style.display = 'none';
        return;
    }

    previewUrl = URL.createObjectURL(file);

    preview.src = previewUrl;

    preview.style.display = 'block';

    const existing = document.getElementById('existingImage');

    if (existing) {
        existing.style.display = 'none';
    }

});

</script>

<?php endif; ?>



<script>
(function () {
    // A modal is an action on this page, not a new browser-history destination.
    const cleanUrl = new URL('juice.php', window.location.href);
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
        if (!(form instanceof HTMLFormElement) || !form.closest('main.main-content, #juiceModal')) return;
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
