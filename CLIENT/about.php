<?php
include("connection.php");

function getAboutImagePath($image)
{
    $image = trim((string)$image);
    if ($image === '') return '../image/default.jpg';
    $image = preg_replace('#^(\.\./)+#', '', $image);
    if (strpos($image, 'image/') === 0 || strpos($image, 'images/') === 0) return '../' . $image;
    return '../image/' . $image;
}

function aboutEscape($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function aboutFirstRow($con, $table)
{
    $result = mysqli_query($con, "SELECT * FROM `$table` LIMIT 1");
    return $result ? (mysqli_fetch_assoc($result) ?: null) : null;
}

function aboutRows($con, $query)
{
    $result = mysqli_query($con, $query);
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

$hero = aboutFirstRow($con, 'hero_section');
$story = aboutFirstRow($con, 'our_story');
$chefs = aboutRows($con, 'SELECT * FROM chefs');
$information = aboutRows($con, 'SELECT * FROM info_section');
$timeline = aboutRows($con, 'SELECT * FROM timeline ORDER BY year ASC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Hotel Miramar</title>
    <link rel="shortcut icon" href="../images/loho.jpg" type="image/x-icon">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="pagecss/about.css">
</head>
<body class="about-page">
    <?php include('header.php'); ?>

    <main>
        <section class="about-banner">
            <div class="about-banner-inner">
                <span class="about-eyebrow">WELCOME TO HOTEL MIRAMAR</span>
                <h1>Our Story, <em>Our Passion</em></h1>
                <p>Discover the people, flavours and experiences that make every visit memorable.</p>
                <a href="#our-story" class="about-primary-btn">Discover Our Story <i class="fas fa-arrow-down"></i></a>
            </div>
        </section>

        <?php if ($hero): ?>
        <section class="about-section about-intro" id="about-us">
            <div class="about-section-heading">
                <span class="about-kicker">MORE THAN A MEAL</span>
                <h2>Welcome to <em>Hotel Miramar</em></h2>
                <p>Great food, warm hospitality and moments worth remembering.</p>
                <div class="about-divider"><span></span><i class="fas fa-utensils"></i><span></span></div>
            </div>
            <div class="about-welcome-grid">
                <div class="about-brand-card">
                    <div class="about-brand-row">
                        <?php if (!empty($hero['logo_text'])): ?><div class="about-logo-text"><?= aboutEscape($hero['logo_text']) ?></div><?php endif; ?>
                        <div>
                            <span class="about-kicker">WELCOME</span>
                            <h3><?= aboutEscape($hero['hotel_name']) ?></h3>
                            <p class="about-tagline"><?= aboutEscape($hero['tagline']) ?></p>
                        </div>
                    </div>
                    <div class="about-promise">
                        <h4><?= aboutEscape($hero['promise_title']) ?></h4>
                        <p>Fresh ingredients, memories on every plate.</p>
                        <ul>
                            <?php foreach (['promish_1','promish_2','promish_3'] as $field): ?>
                                <?php if (!empty($hero[$field])): ?><li><i class="fas fa-check-circle"></i><?= aboutEscape($hero[$field]) ?></li><?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <aside class="about-award-card">
                    <div class="about-award-icon"><i class="fas fa-award"></i></div>
                    <span class="about-kicker">OUR RECOGNITION</span>
                    <h3><?= aboutEscape($hero['award_title']) ?></h3>
                    <div class="about-award-name"><?= aboutEscape($hero['award_name']) ?></div>
                    <p><?= aboutEscape($hero['award_description']) ?></p>
                </aside>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($story): ?>
        <section class="about-story-section" id="our-story">
            <div class="about-story-grid">
                <div class="about-story-image">
                    <img src="<?= aboutEscape(getAboutImagePath($story['image'] ?? '')) ?>" alt="Hotel Miramar restaurant" loading="lazy" onerror="this.onerror=null;this.src='../image/default.jpg';">
                </div>
                <div class="about-story-text">
                    <span class="about-kicker">GET TO KNOW US</span>
                    <h2><?= aboutEscape($story['title']) ?></h2>
                    <p><?= nl2br(aboutEscape($story['paragraph1'])) ?></p>
                    <div class="about-story-note"><i class="fas fa-heart"></i><p><strong>Why people love us:</strong> we balance authenticity with creativity, serve generous portions, and treat every guest like family.</p></div>
                    <a href="foodmenu.php" class="about-primary-btn">Explore Our Menu <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($chefs): ?>
        <section class="about-section about-chefs">
            <div class="about-section-heading">
                <span class="about-kicker">THE PEOPLE BEHIND THE FLAVOUR</span>
                <h2>Meet Our <em>Chefs</em></h2>
                <p>Get to know the talented people bringing flavour and creativity to every plate.</p>
                <div class="about-divider"><span></span><i class="fas fa-utensils"></i><span></span></div>
            </div>
            <div class="about-chef-grid">
                <?php foreach ($chefs as $chef): ?>
                <article class="about-chef-card">
                    <div class="about-chef-photo"><img src="<?= aboutEscape(getAboutImagePath($chef['photo'] ?? '')) ?>" alt="<?= aboutEscape($chef['name'] ?? 'Chef') ?>" loading="lazy" onerror="this.onerror=null;this.src='../image/default.jpg';"></div>
                    <div class="about-chef-info">
                        <h3><?= aboutEscape($chef['name'] ?? '') ?></h3>
                        <p class="about-chef-role"><?= aboutEscape($chef['role'] ?? '') ?></p>
                        <?php if (!empty($chef['experience'])): ?><p class="about-chef-experience"><i class="fas fa-clock"></i> <?= aboutEscape($chef['experience']) ?></p><?php endif; ?>
                        <?php if (!empty($chef['signature_dish'])): ?><div class="about-signature"><i class="fas fa-utensils"></i> Signature: <?= aboutEscape($chef['signature_dish']) ?></div><?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($information): ?>
        <section class="about-info-section">
            <div class="about-section-heading">
                <span class="about-kicker">WHAT MAKES US SPECIAL</span>
                <h2>The Miramar <em>Experience</em></h2>
            </div>
            <div class="about-info-grid">
                <?php foreach ($information as $index => $info): ?>
                <article class="about-info-card">
                    <div class="about-info-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></div>
                    <h3><?= aboutEscape($info['title'] ?? '') ?></h3>
                    <p><?= aboutEscape($info['description'] ?? '') ?></p>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($timeline): ?>
        <section class="about-section about-timeline-section">
            <div class="about-section-heading">
                <span class="about-kicker">OUR JOURNEY</span>
                <h2>Milestones &amp; <em>Testimonials</em></h2>
                <p>A look at the memorable moments and voices that shape our story.</p>
                <div class="about-divider"><span></span><i class="fas fa-utensils"></i><span></span></div>
            </div>
            <div class="about-timeline-list">
                <?php foreach ($timeline as $entry): ?>
                <article class="about-timeline-item">
                    <div class="about-timeline-dot"></div>
                    <div class="about-timeline-content">
                        <span class="about-timeline-year"><?= aboutEscape($entry['year'] ?? '') ?></span>
                        <h3><?= aboutEscape($entry['event_title'] ?? '') ?></h3>
                        <?php if (!empty($entry['testimonial'])): ?><blockquote>“<?= aboutEscape($entry['testimonial']) ?>”</blockquote><?php endif; ?>
                        <?php if (!empty($entry['person_name'])): ?><p class="about-timeline-person">— <?= aboutEscape($entry['person_name']) ?></p><?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="about-bottom-banner">
            <span>YOUR TABLE IS WAITING</span>
            <h2>Make Your Next Meal Memorable</h2>
            <p>Come together, enjoy delicious food and create beautiful memories at Hotel Miramar.</p>
            <a href="booking.php" class="about-primary-btn">Book Your Table <i class="fas fa-arrow-right"></i></a>
        </section>
    </main>

    <?php include('footer.php'); ?>
</body>
</html>
