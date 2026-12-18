<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
$events = loadEvents();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events | LUNAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/events.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav('events'); ?>
<main>
<section class="page-hero events-hero"><p class="eyebrow">MUSIC • PEOPLE • MOMENTS</p><h1>UPCOMING <span>EVENTS.</span></h1><p>Find your next reason to celebrate at Lunar.</p></section>
<section class="events-section section-wrap">
    <div class="section-heading"><p class="eyebrow">WHAT'S HAPPENING</p><h2>EXPERIENCES AT LUNAR.</h2><p>Check back for event announcements and details.</p></div>
    <div class="event-grid">
        <?php foreach ($events as $id => $event): ?>
        <article class="event-card"><img src="<?= htmlspecialchars($event['image']) ?>" alt=""><div class="event-content"><span class="tag"><?= date('M d, Y', strtotime($event['date'])) ?> • <?= date('h:i A', strtotime($event['time'])) ?></span><h3><?= htmlspecialchars($event['name']) ?></h3><p><?= htmlspecialchars($event['description']) ?></p><p>₱<?= number_format($event['price'], 2) ?></p><a href="ticket_booking.php?event=<?= (int)$id ?>">BUY TICKETS <i class="fa-solid fa-arrow-right"></i></a></div></article>
        <?php endforeach; ?>
    </div>
    <?php if (!$events): ?><p class="disclaimer">No upcoming events yet. Please check back soon.</p><?php endif; ?>
</section>
</main>
<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-brand">
            <a class="brand" href="homepage.php"><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:56px;width:auto;display:block;object-fit:contain"></a>
            <p>Good food, great drinks, exciting events, and unforgettable nights at Lunar: Resto, Café and Bar.</p>
        </div>
        <div><h4>EXPLORE</h4><a href="homepage.php">Home</a><a href="about.php">About Lunar</a><a href="services.php">Services</a></div>
        <div><h4>PLAN YOUR NIGHT</h4><a href="events.php">Event information</a><a href="services.php#reservations">Reservations</a><a href="contact.php">Contact us</a></div>
        <div><h4>FOLLOW US</h4><div class="socials"><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a></div></div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> LUNAR. ALL RIGHTS RESERVED.</span><span><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></span><span>MADE FOR THE NIGHTS THAT MATTER.</span></div>
</footer><script>
const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav-links');
if (menuButton && nav) {
    menuButton.addEventListener('click', () => {
        nav.classList.toggle('active');
        const icon = menuButton.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-xmark');
    });
}
</script><script src="../assets/js/mobile.js"></script>
</body></html>