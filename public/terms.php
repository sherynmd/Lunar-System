<?php
// Public page: anyone can read it, including people who are not logged in yet.
$back = isset($_SERVER['HTTP_REFERER']) ? '' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/legal.css">
</head>
<body>
<header class="legal-top">
    <a href="landingpage.php"><img src="../assets/img/logonobg_trim.png" alt="Lunar"></a>
    <nav><a href="terms.php" class="on">TERMS</a><a href="privacy.php">PRIVACY</a><a href="javascript:history.back()">&larr; BACK</a></nav>
</header>
<main class="legal">
    <p class="eyebrow">LEGAL</p>
    <h1>Terms and Conditions</h1>
    <p class="updated">Last updated: December 9, 2026</p>
    <h2>1. ACCEPTING THESE TERMS</h2>
    <p>By creating an account or using the LUNAR website, you agree to these Terms and Conditions. If you do not agree, please do not use the website.</p>

    <h2>2. YOUR ACCOUNT</h2>
    <ul>
        <li>You must give correct information (name, email, phone number) when you sign up.</li>
        <li>You are responsible for keeping your password private and for everything done under your account.</li>
        <li>Tell us right away if you think someone else is using your account.</li>
        <li>We may suspend an account that is used to abuse, harm, or cheat the system.</li>
    </ul>

    <h2>3. TABLE RESERVATIONS</h2>
    <ul>
        <li>A reservation is for one table for the whole night of the chosen date.</li>
        <li>The number of guests cannot be more than the seats of the table.</li>
        <li>Reservations are confirmed only after the required payment or approval shown on the website.</li>
        <li>We may move or change a table when needed (for example, for a special event layout). We will try to inform you first.</li>
    </ul>

    <h2>4. FOOD ORDERS</h2>
    <ul>
        <li>Prices and availability can change without notice. The price shown at checkout is the price you pay.</li>
        <li>An item may be unavailable even after you ordered it. We will inform you if this happens.</li>
    </ul>

    <h2>5. EVENT TICKETS</h2>
    <ul>
        <li>Each ticket comes with a QR code that can be used once. Do not share or post it publicly.</li>
        <li>A used ticket cannot be used again, and a copied ticket may be refused at the door.</li>
        <li>Event details, schedules and lineups may change.</li>
    </ul>

    <h2>6. PAYMENTS AND CANCELLATIONS</h2>
    <ul>
        <li>Online payments are processed by PayMongo. We do not see or keep your card or e-wallet details.</li>
        <li>You may cancel a booking from your profile while its status still allows it.</li>
        <li>Refunds, if any, follow the policy of the restaurant at the time of the booking.</li>
    </ul>

    <h2>7. HOUSE RULES</h2>
    <p>Guests must follow the rules of the venue and the instructions of the staff, including age limits for bar and event areas. We may refuse entry or service to anyone who breaks these rules.</p>

    <h2>8. USING THE WEBSITE</h2>
    <p>Do not try to break, overload, or get unauthorized access to the website or to other people's accounts. Do not use the website for anything unlawful.</p>

    <h2>9. CHANGES</h2>
    <p>We may update these Terms. The date at the top shows the latest version. Continuing to use the website after a change means you accept it.</p>

    <h2>10. CONTACT</h2>
    <p>Questions? Send us a message through the Contact page of the website.</p>
    <p class="note">This page was prepared for the LUNAR: Resto, Café and Bar school project (ITSAND 313). The restaurant should have it reviewed before real use.</p>
</main>
<div class="legal-foot">© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</div>
</body>
</html>
