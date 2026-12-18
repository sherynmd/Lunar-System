<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Welcome to Lunar | Resto, Café and Bar</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../css/landingpage.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
</head>

<body>

    <!-- NAVIGATION BAR -->
    <header class="navbar">

        <a href="landingpage.php" class="logo">
            <img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:56px;width:auto;display:block;object-fit:contain">
        </a>

        <nav class="nav-links">
            <a href="#home">HOME</a>
            <a href="#about">ABOUT</a>
            <a href="#experience">EXPERIENCE</a>
        </nav>

        <div class="nav-buttons">
            <a href="login.php" class="login-btn">LOG IN</a>
            <a href="signup.php" class="signup-btn">SIGN UP</a>
        </div>

    </header>


    <!-- LANDING HERO -->
    <main>

        <section class="hero" id="home">

            <div class="hero-content">

                <p class="eyebrow">
                    <span class="line"></span>
                    WELCOME TO LUNAR
                    <span class="line"></span>
                </p>

                <h1>
                    MAKE EVERY<br>
                    NIGHT <span>UNFORGETTABLE.</span>
                </h1>

                <p class="hero-description">
                    Where good food, signature drinks, music, and
                    unforgettable moments come together.

                    Discover the perfect place to relax, celebrate,
                    and make memories that last beyond the night.
                </p>

                <div class="hero-buttons">

                    <a href="signup.php" class="primary-btn">
                        GET STARTED
                        <i class="fas fa-arrow-right"></i>
                    </a>

                    <a href="login.php" class="secondary-btn">
                        I ALREADY HAVE AN ACCOUNT
                    </a>

                </div>

                <div class="hero-note">
                    <i class="fas fa-moon"></i>
                    YOUR NIGHT. YOUR MOMENT. YOUR LUNAR.
                </div>

            </div>


            <!-- DECORATIVE SIDE TEXT -->
            <div class="side-text">
                GOOD VIBES <span>•</span> GREAT NIGHTS
            </div>


            <!-- SCROLL INDICATOR -->
            <a href="#about" class="scroll-indicator">
                <span>SCROLL TO DISCOVER</span>
                <i class="fas fa-chevron-down"></i>
            </a>

        </section>


        <!-- ABOUT SECTION -->
        <section class="about-section" id="about">

            <div class="about-content">

                <p class="section-label">MORE THAN JUST A NIGHT OUT</p>

                <h2>
                    YOUR PLACE TO<br>
                    <span>CONNECT & CELEBRATE.</span>
                </h2>

                <p>
                    Lunar is a place where every visit becomes an
                    experience. Whether you're enjoying delicious
                    food, sharing drinks with friends, or celebrating
                    special occasions, there's always something
                    waiting for you.
                </p>

            </div>

            <div class="about-icon">
                <i class="fas fa-moon"></i>
                <span>LUNAR</span>
                <small>RESTO • CAFÉ • BAR</small>
            </div>

        </section>


        <!-- EXPERIENCE SECTION -->
        <section class="experience-section" id="experience">

            <div class="experience-heading">
                <p class="section-label">EXPERIENCE LUNAR</p>
                <h2>EVERYTHING YOU NEED FOR A <span>PERFECT NIGHT.</span></h2>
            </div>

            <div class="experience-grid">

                <div class="experience-card">
                    <i class="fas fa-calendar-check"></i>
                    <h3>TABLE RESERVATION</h3>
                    <p>
                        Reserve your preferred table in advance
                        and enjoy a hassle-free visit.
                    </p>
                </div>

                <div class="experience-card">
                    <i class="fas fa-ticket"></i>
                    <h3>EVENT TICKETING</h3>
                    <p>
                        Discover upcoming events and secure
                        your tickets online.
                    </p>
                </div>

                <div class="experience-card">
                    <i class="fas fa-utensils"></i>
                    <h3>FOOD & DRINK PRE-ORDER</h3>
                    <p>
                        Choose your food and drinks ahead of time
                        so everything is ready for your visit.
                    </p>
                </div>

            </div>

            <a href="register.php" class="experience-btn">
                START YOUR LUNAR EXPERIENCE
                <i class="fas fa-arrow-right"></i>
            </a>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="footer">

        <a href="landingpage.php" class="footer-logo"><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:56px;width:auto;display:block;object-fit:contain"></a>

        <p>GOOD VIBES. GREAT FOOD. UNFORGETTABLE NIGHTS.</p>

        <div class="footer-links">
            <a href="#home">HOME</a>
            <a href="#about">ABOUT</a>
            <a href="#experience">EXPERIENCE</a>
            <a href="login.php">LOG IN</a>
            <a href="terms.php">TERMS</a>
            <a href="privacy.php">PRIVACY</a>
        </div>

        <div class="footer-line"></div>

        <small>© 2026 LUNAR RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</small>

    </footer>

<script src="../assets/js/mobile.js"></script>
</body>
</html>
