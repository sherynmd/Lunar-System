<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$subjects = ['General inquiry', 'Table reservation', 'Event ticket inquiry', 'Food and beverage inquiry'];
$errors = [];
$form = ['name' => '', 'email' => '', 'subject' => $subjects[0], 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $field => $default) {
        $form[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }

    if ($form['name'] === '' || strlen($form['name']) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($form['subject'], $subjects, true)) {
        $errors[] = 'Please choose a subject.';
    }
    if (strlen($form['message']) < 5 || strlen($form['message']) > 4000) {
        $errors[] = 'Please write a message of 5 to 4,000 characters.';
    }

    // The "website" box is hidden from people; only spam programs fill it in
    $isSpam = ($_POST['website'] ?? '') !== '';

    if (!$errors && !$isSpam) {
        try {
            // Limit repeated messages
            $recent = query(
                'SELECT COALESCE(SUM(CASE WHEN email = :email THEN 1 ELSE 0 END), 0) AS mine,
                        COUNT(*) AS total
                 FROM contact_messages WHERE created_at > :since',
                ['email' => $form['email'], 'since' => date('Y-m-d H:i:s', time() - 600)]
            )->fetch();

            if ($recent['mine'] >= 3 || $recent['total'] >= 30) {
                $errors[] = 'Too many messages were sent. Please try again in a few minutes.';
            } else {
                $row = $form + ['created' => date('Y-m-d H:i:s')];

                try {
                    // Remember the account so the reply can reach the notification bell
                    query(
                        'INSERT INTO contact_messages (user_id, fullname, email, subject, message, created_at)
                         VALUES (:user, :name, :email, :subject, :message, :created)',
                        $row + ['user' => ($_SESSION['role'] ?? '') === 'customer' ? (int)$_SESSION['user_id'] : null]
                    );
                } catch (PDOException $noColumn) {
                    // lunar_update8.sql has not been run yet: save the message the old way
                    query(
                        'INSERT INTO contact_messages (fullname, email, subject, message, created_at)
                         VALUES (:name, :email, :subject, :message, :created)',
                        $row
                    );
                }
            }
        } catch (PDOException $problem) {
            error_log($problem->getMessage());
            $errors[] = 'Your message could not be sent. Please try again later.';
        }
    }

    if (!$errors) {
        $_SESSION['contact_sent'] = true;
        header('Location: contact.php#send');
        exit;
    }
} elseif (isset($_SESSION['user_id'])) {
    try {
        $user = currentUser();
        $form['name'] = $user['fullname'];
        $form['email'] = $user['email'];
    } catch (PDOException $problem) {
        error_log($problem->getMessage());
    }
}

$sent = !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact | LUNAR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/contact.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav('contact'); ?>
<main>
<section class="page-hero contact-hero"><p class="eyebrow">WE'D LOVE TO HEAR FROM YOU</p><h1>CONTACT <span>LUNAR.</span></h1><p>Questions, reservations, or event inquiries? Send us a message.</p></section>
<section class="contact-layout section-wrap">
    <div class="contact-info"><p class="eyebrow">GET IN TOUCH</p><h2>LET'S PLAN<br><span>YOUR NIGHT.</span></h2><p class="muted">Reach out to Lunar for questions about table reservations, events, and food and beverage options.</p>
        <div class="contact-detail"><i class="fa-solid fa-location-dot"></i><div><h3>LOCATION</h3><p>Visit Lunar: Resto, Café and Bar<br><small>Please add the official business address.</small></p></div></div>
        <div class="contact-detail"><i class="fa-solid fa-envelope"></i><div><h3>EMAIL</h3><p>Please add Lunar's official email address.</p></div></div>
        <div class="contact-detail"><i class="fa-brands fa-facebook"></i><div><h3>SOCIAL MEDIA</h3><p>Follow Lunar's official social media pages for updates.</p></div></div>
    </div>
    <form class="contact-form" id="send" action="contact.php#send" method="post">
        <h2>SEND A MESSAGE</h2>
        <?php if ($sent): ?>
            <p class="form-note success" role="status">Thank you! Your message was sent.</p>
        <?php endif; ?>
        <?php foreach ($errors as $error): ?>
            <p class="form-note error" role="alert"><?= e($error) ?></p>
        <?php endforeach; ?>
        <label for="name">FULL NAME</label><input id="name" name="name" type="text" placeholder="Enter your name" maxlength="120" required value="<?= e($form['name']) ?>">
        <label for="email">EMAIL ADDRESS</label><input id="email" name="email" type="email" placeholder="Enter your email" maxlength="150" required value="<?= e($form['email']) ?>">
        <label for="subject">SUBJECT</label><select id="subject" name="subject"><?php foreach ($subjects as $option): ?><option <?= $form['subject'] === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select>
        <label for="message">MESSAGE</label><textarea id="message" name="message" rows="5" placeholder="Write your message..." minlength="5" maxlength="4000" required><?= e($form['message']) ?></textarea>
        <div class="extra-field" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <button class="button button-fill" type="submit">SEND MESSAGE <i class="fa-solid fa-paper-plane"></i></button>
    </form>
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