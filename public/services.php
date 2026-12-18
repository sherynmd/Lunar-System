<?php require_once dirname(__DIR__) . '/includes/user_nav.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services | LUNAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/services.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav('services'); ?>
<main>
<section class="page-hero services-hero"><p class="eyebrow">PLAN YOUR VISIT</p><h1>OUR <span>SERVICES.</span></h1><p>Everything you need to make your Lunar experience a little easier.</p></section>
<section class="services-list section-wrap">
    <article class="service-row" id="reservations"><div class="service-icon"><i class="fa-solid fa-chair"></i></div><div><p class="eyebrow">01 / PLAN AHEAD</p><h2>TABLE RESERVATIONS</h2><p class="muted">Planning a night out? Get in touch with Lunar to ask about table availability and reservation arrangements.</p><a class="text-link" href="reservation.php">MAKE A RESERVATION <i class="fa-solid fa-arrow-right"></i></a></div></article>
    <article class="service-row" id="preorder"><div class="service-icon"><i class="fa-solid fa-utensils"></i></div><div><p class="eyebrow">02 / GOOD TASTE</p><h2>FOOD & BEVERAGE PRE-ORDERING</h2><p class="muted">Explore food and beverage options and prepare your selections ahead of your visit. Online pre-ordering functionality is part of the planned customer system.</p><a class="text-link" href="order.php">PRE-ORDER FOODS AND DRINKS <i class="fa-solid fa-arrow-right"></i></a></div></article>
    <article class="service-row"><div class="service-icon"><i class="fa-solid fa-ticket"></i></div><div><p class="eyebrow">03 / BE PART OF IT</p><h2>EVENT TICKETING</h2><p class="muted">Find event details and contact Lunar for ticket information. Online ticket purchasing and QR verification are planned features of the website.</p><a class="text-link" href="events.php">BUY TICKETS <i class="fa-solid fa-arrow-right"></i></a></div></article>
</section>
<section class="cta"><p class="eyebrow">LET'S MAKE PLANS</p><h2>YOUR NEXT NIGHT OUT <span>STARTS HERE.</span></h2><a class="button button-fill" href="contact.php">CONTACT LUNAR</a></section>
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