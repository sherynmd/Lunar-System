<?php require_once dirname(__DIR__) . '/includes/user_nav.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About | LUNAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/about.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav('about'); ?>
<main>
<section class="page-hero about-hero"><p class="eyebrow">OUR STORY</p><h1>ABOUT <span>LUNAR.</span></h1><p>A place to connect, celebrate, and make the night yours.</p></section>
<section class="about-layout section-wrap">
    <div class="about-photo"><img src="../assets/img/bg2.jpg" alt="Lunar resto, café and bar atmosphere"></div>
    <div class="about-copy"><p class="eyebrow">WELCOME TO LUNAR</p><h2>MORE THAN A PLACE.<br><span>AN EXPERIENCE.</span></h2><p class="muted">Lunar: Resto, Café and Bar brings together dining, drinks, music, and entertainment in a welcoming nightlife destination.</p><p class="muted">Whether you're meeting friends, celebrating a milestone, attending an event, or enjoying a relaxed evening, Lunar is a place to create memorable moments.</p><a class="button button-fill" href="services.php">DISCOVER OUR SERVICES</a></div>
</section>
<section class="quote-section"><p class="eyebrow">THE LUNAR EXPERIENCE</p><h2>GOOD FOOD. GREAT COMPANY.<br><span>UNFORGETTABLE NIGHTS.</span></h2></section>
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