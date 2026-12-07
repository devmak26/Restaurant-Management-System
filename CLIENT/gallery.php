<?php
include("connection.php");

function getGalleryImagePath($image)
{
    $image = trim(str_replace('\\', '/', (string)$image));
    if ($image === '') return '../image/default.jpg';
    if (preg_match('~^(?:https?://|//|data:)~i', $image) || strpos($image, '..') !== false) {
        return '../image/default.jpg';
    }
    $image = ltrim($image, '/');
    if (strpos($image, 'image/') === 0 || strpos($image, 'images/') === 0) {
        return '../' . $image;
    }
    return '../image/' . $image;
}

$galleryImages = [];
$galleryError = false;
$query = "SELECT * FROM gallery ORDER BY id ASC";
$result = mysqli_query($con, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        if (!empty($row['image'])) {
            $galleryImages[] = $row;
        }
    }
} else {
    $galleryError = true;
    error_log('Gallery query error: ' . mysqli_error($con));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fff8ef">
    <title>Photo Gallery | Hotel Miramar</title>
    <link rel="shortcut icon" href="../images/loho.jpg" type="image/x-icon">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="pagecss/gallery.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="miramar-gallery">
        <section class="gallery-hero">
            <div class="gallery-hero-inner">
                <span class="gallery-eyebrow">WELCOME TO HOTEL MIRAMAR</span>
                <h1>Moments Worth <em>Remembering</em></h1>
                <p>Explore our beautiful spaces, delicious dining and the special moments that make every visit memorable.</p>
                <a class="gallery-hero-btn" href="#gallery-photos">Explore Gallery <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
            </div>
        </section>

        <section class="gallery-intro" id="gallery-photos">
            <span class="gallery-kicker">A GLIMPSE OF MIRAMAR</span>
            <h2>Our Photo <em>Gallery</em></h2>
            <p>Discover the elegance of Hotel Miramar through our collection of beautiful moments and delicious experiences.</p>
            <div class="gallery-divider"><span></span><i class="fas fa-camera" aria-hidden="true"></i><span></span></div>
        </section>

        <section class="gallery-container" aria-label="Hotel Miramar photos">
            <?php if ($galleryError): ?>
                <div class="gallery-empty"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><h3>Gallery is temporarily unavailable</h3><p>Please try again later.</p></div>
            <?php elseif (empty($galleryImages)): ?>
                <div class="gallery-empty"><i class="fas fa-images" aria-hidden="true"></i><h3>Gallery Coming Soon</h3><p>We are preparing beautiful moments to share with you.</p></div>
            <?php else: ?>
                <div class="gallery-grid">
                    <?php foreach ($galleryImages as $index => $row):
                        $imagePath = getGalleryImagePath($row['image']);
                        $imageAlt = 'Hotel Miramar Gallery Photo ' . ($index + 1);
                    ?>
                        <button class="gallery-card" type="button" data-image="<?php echo htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'); ?>" data-alt="<?php echo htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8'); ?>" aria-label="View photo <?php echo $index + 1; ?>">
                            <img src="<?php echo htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" onerror="this.onerror=null;this.src='../image/default.jpg';">
                            <span class="gallery-card-overlay"><span><i class="fas fa-expand-alt" aria-hidden="true"></i> View Photo</span></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="gallery-cta">
            <span>YOUR NEXT GREAT MEMORY STARTS HERE</span>
            <h2>Experience Hotel Miramar</h2>
            <p>Join us for delicious food and moments worth sharing.</p>
            <a href="booking.php">Book Your Table <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </section>
    </main>

    <div class="gallery-lightbox" id="galleryLightbox" role="dialog" aria-modal="true" aria-label="Gallery image preview" aria-hidden="true">
        <button class="gallery-lightbox-close" type="button" aria-label="Close photo preview">&times;</button>
        <img id="galleryLightboxImage" src="" alt="">
    </div>

    <?php include 'footer.php'; ?>

    <script>
        (function () {
            const lightbox = document.getElementById('galleryLightbox');
            const preview = document.getElementById('galleryLightboxImage');
            const closeButton = lightbox.querySelector('.gallery-lightbox-close');
            let lastFocused = null;

            function closeGallery() {
                lightbox.classList.remove('open');
                lightbox.setAttribute('aria-hidden', 'true');
                preview.removeAttribute('src');
                document.body.style.overflow = '';
                if (lastFocused) lastFocused.focus();
            }

            document.querySelectorAll('.gallery-card').forEach(function (card) {
                card.addEventListener('click', function () {
                    lastFocused = card;
                    preview.src = card.dataset.image;
                    preview.alt = card.dataset.alt;
                    lightbox.classList.add('open');
                    lightbox.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                    closeButton.focus();
                });
            });

            closeButton.addEventListener('click', closeGallery);
            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) closeGallery();
            });
            document.addEventListener('keydown', function (event) {
                if (!lightbox.classList.contains('open')) return;
                if (event.key === 'Escape') closeGallery();
                if (event.key === 'Tab') {
                    event.preventDefault();
                    closeButton.focus();
                }
            });
        })();
    </script>
</body>
</html>
