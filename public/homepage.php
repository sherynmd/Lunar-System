<?php require_once dirname(__DIR__) . '/includes/user_nav.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | LUNAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/homepage.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav('home'); ?>
<main>
<section class="hero home-hero" id="home">
    <div class="hero-content">
        <p class="eyebrow"><i class="fa-regular fa-moon"></i> YOUR NIGHT STARTS HERE</p>
        <h1>EXPERIENCE<br>THE <span>NIGHT.</span></h1>
        <p class="lead">More than just a place to unwind. Discover great food, signature drinks, exciting events, and unforgettable moments at Lunar: Resto, Café and Bar.</p>
        <div class="actions"><a class="button button-fill" href="services.php">EXPLORE LUNAR <i class="fa-solid fa-arrow-right"></i></a><a class="button button-outline" href="events.php">UPCOMING EVENTS</a></div>
    </div>
    <div class="hero-note">GOOD VIBES. GREAT NIGHTS. ONLY AT LUNAR.</div>
</section>
<section class="intro section-wrap">
    <div class="intro-image"><img src="../assets/img/bg2.jpg" alt="Lunar atmosphere"></div>
    <div><p class="eyebrow">WELCOME TO LUNAR</p><h2>WHERE EVERY NIGHT BECOMES <span>MEMORABLE.</span></h2><p class="muted">Bring your friends, celebrate a special occasion, or simply enjoy a night out. Lunar brings food, drinks, music, and entertainment together in one destination.</p><a class="text-link" href="about.php">GET TO KNOW US <i class="fa-solid fa-arrow-right"></i></a></div>
</section>
<section class="dark-section">
    <div class="section-heading"><p class="eyebrow">MAKE YOUR RESERVATION</p><h2>YOUR NIGHT, YOUR WAY.</h2><p>Plan your visit with ease. Choose your experience and let us take care of the rest.</p></div>
    <div class="feature-grid">
        <article class="feature-card"><i class="fa-solid fa-ticket"></i><h3>EVENT TICKETS</h3><p>Discover upcoming events and find information about getting your tickets.</p><a href="events.php">EXPLORE EVENTS <i class="fa-solid fa-arrow-right"></i></a></article>
        <article class="feature-card"><i class="fa-solid fa-chair"></i><h3>TABLE RESERVATION</h3><p>Plan ahead and send an inquiry about reserving a table.</p><a href="services.php#reservations">LEARN MORE <i class="fa-solid fa-arrow-right"></i></a></article>
        <article class="feature-card"><i class="fa-solid fa-utensils"></i><h3>FOOD & DRINKS</h3><p>Explore the dining experience and prepare for your visit.</p><a href="services.php#preorder">EXPLORE SERVICES <i class="fa-solid fa-arrow-right"></i></a></article>
    </div>
</section>
<section class="cta"><p class="eyebrow">MAKE TONIGHT DIFFERENT</p><h2>READY FOR A NIGHT <span>AT LUNAR?</span></h2><p>Make plans, gather your people, and get ready for a night worth remembering.</p><a class="button button-fill" href="contact.php">GET IN TOUCH <i class="fa-solid fa-arrow-right"></i></a></section>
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