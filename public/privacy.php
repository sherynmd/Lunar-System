<?php
// Public page: anyone can read it, including people who are not logged in yet.
$back = isset($_SERVER['HTTP_REFERER']) ? '' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/legal.css">
</head>
<body>
<header class="legal-top">
    <a href="landingpage.php"><img src="../assets/img/logonobg_trim.png" alt="Lunar"></a>
    <nav><a href="terms.php">TERMS</a><a href="privacy.php" class="on">PRIVACY</a><a href="javascript:history.back()">&larr; BACK</a></nav>
</header>
<main class="legal">
    <p class="eyebrow">LEGAL</p>
    <h1>Privacy Policy</h1>
    <p class="updated">Last updated: December 9, 2026</p>
    <h2>1. WHO WE ARE</h2>
    <p>LUNAR: Resto, Café and Bar ("LUNAR", "we") runs this website. We respect your privacy and handle personal data according to the Data Privacy Act of 2012 (Republic Act No. 10173) of the Philippines.</p>

    <h2>2. WHAT WE COLLECT</h2>
    <ul>
        <li><strong>Account details:</strong> full name, email address, phone number, and your password (stored only in a scrambled, hashed form).</li>
        <li><strong>Bookings and orders:</strong> table reservations, food orders, event tickets, guest counts, dates and payment status.</li>
        <li><strong>Messages:</strong> what you send through the Contact page and our replies.</li>
        <li><strong>Technical data:</strong> login attempts and session information used to keep the website secure.</li>
    </ul>

    <h2>3. HOW WE USE IT</h2>
    <ul>
        <li>To create and manage your account and to let you log in.</li>
        <li>To process reservations, orders and tickets, and to show you their status and notifications.</li>
        <li>To send emails you need, such as password reset links and booking updates.</li>
        <li>To answer your messages and to protect the website from abuse.</li>
    </ul>

    <h2>4. PAYMENTS</h2>
    <p>Online payments are handled by PayMongo. Your card or e-wallet details go directly to PayMongo and are not stored by LUNAR. We keep only the payment status and reference of your order.</p>

    <h2>5. WHO CAN SEE YOUR DATA</h2>
    <p>Only authorized LUNAR staff and the administrator can see your data, and only as needed for their work. We do not sell your personal data. We share it only with service providers needed to run the service (such as PayMongo for payment and the email provider) or when the law requires it.</p>

    <h2>6. HOW LONG WE KEEP IT</h2>
    <p>We keep your account data while your account is active. Booking, order and sales records are kept as long as the restaurant needs them for its business and accounting records.</p>

    <h2>7. SECURITY</h2>
    <p>We use hashed passwords, protected forms, login attempt limits and role-based access to protect your data. No website is perfectly secure, so please keep your password private.</p>

    <h2>8. YOUR RIGHTS</h2>
    <p>You may ask to see, correct, or delete your personal data, or object to how it is used. You can update your name and phone number on your Profile page. For other requests, contact us through the Contact page.</p>

    <h2>9. COOKIES</h2>
    <p>We use a session cookie to keep you logged in and to protect forms. We do not use it for advertising.</p>

    <h2>10. CHANGES</h2>
    <p>We may update this policy. The date at the top shows the latest version.</p>
    <p class="note">This page was prepared for the LUNAR: Resto, Café and Bar school project (ITSAND 313). The restaurant should have it reviewed before real use.</p>
</main>
<div class="legal-foot">© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</div>
</body>
</html>
