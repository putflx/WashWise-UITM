
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WASHWISE@UITM</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #faf9ff;
    color: #292442;
}

/* NAVBAR */
nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 22px 8%;
    background: white;
}

.logo img {
    width: 180px;
    height: 75px;
    object-fit: contain;
    display: block;
}

.logo span {
    color: #292442;
}

.nav-links a {
    text-decoration: none;
    color: #514b65;
    margin-left: 25px;
    font-size: 14px;
    font-weight: 500;
}

.login-btn {
    background: #7055c9;
    color: white !important;
    padding: 10px 22px;
    border-radius: 8px;
}

/* HERO */
.hero {
    min-height: 540px;
    padding: 90px 8%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    background: linear-gradient(120deg, #f1edff, #ffffff);
}

.hero-text {
    max-width: 550px;
}

.tag {
    background: #e5dcff;
    color: #7055c9;
    padding: 8px 15px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
}

.hero h1 {
    font-size: 48px;
    line-height: 1.2;
    margin: 25px 0 15px;
}

.hero h1 span {
    color: #7055c9;
}

.hero p {
    color: #777187;
    line-height: 1.8;
    margin-bottom: 30px;
}

.primary-btn {
    display: inline-block;
    background: #7055c9;
    color: white;
    text-decoration: none;
    padding: 14px 28px;
    border-radius: 9px;
    font-weight: 600;
}

.hero-image {
    width: 43%;
    max-width: 460px;
    border-radius: 25px;
    object-fit: cover;
}

/* STATS */
.stats {
    display: flex;
    justify-content: center;
    gap: 80px;
    padding: 35px 20px;
    background: white;
}

.stat h2 {
    color: #7055c9;
    font-size: 25px;
}

.stat p {
    color: #888;
    font-size: 12px;
}

/* FEATURES */
.features {
    padding: 75px 8%;
    text-align: center;
}

.section-title {
    font-size: 30px;
    margin-bottom: 12px;
}

.section-desc {
    color: #888;
    margin-bottom: 40px;
}

.feature-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.feature-card {
    background: white;
    padding: 35px 25px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(70,50,120,0.06);
    text-align: left;
}

.feature-icon {
    font-size: 35px;
    margin-bottom: 18px;
}

.feature-card h3 {
    margin-bottom: 10px;
    font-size: 17px;
}

.feature-card p {
    color: #888;
    font-size: 13px;
    line-height: 1.8;
}

/* CTA */
.cta {
    margin: 30px 8% 70px;
    padding: 55px 25px;
    background: #7055c9;
    color: white;
    border-radius: 20px;
    text-align: center;
}

.cta h2 {
    font-size: 27px;
    margin-bottom: 12px;
}

.cta p {
    font-size: 14px;
    margin-bottom: 25px;
    opacity: 0.9;
}

.cta a {
    background: white;
    color: #7055c9;
    text-decoration: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 600;
}

/* FOOTER */
footer {
    text-align: center;
    padding: 25px;
    background: white;
    color: #888;
    font-size: 12px;
}

@media(max-width: 768px) {
    nav {
        flex-direction: column;
        gap: 20px;
    }

    .nav-links {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 15px;
    }

    .nav-links a {
        margin: 0;
    }

    .hero {
        flex-direction: column;
        text-align: center;
        padding: 65px 7%;
    }

    .hero h1 {
        font-size: 36px;
    }

    .hero-image {
        width: 100%;
    }

    .stats {
        gap: 25px;
        flex-wrap: wrap;
    }

    .feature-container {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav>
    <div class="logo">
        <img src="assets/image/washwise-logo.webp"
             alt="WASHWISE AI Logo">
    </div>

    <div class="nav-links">
        <a href="#">Home</a>
        <a href="#about">About</a>
        <a href="#features">Features</a>
        <a href="#contact">Contact</a>
        <a href="login.php" class="login-btn">Login</a>
    </div>
</nav>

<!-- HERO SECTION -->
<section class="hero" id="about">

    <div class="hero-text">

        <span class="tag">SMART LAUNDRY MANAGEMENT</span>

        <h1>
            Laundry Made
            <span>Smarter & Easier.</span>
        </h1>

        <p>
            Welcome to WASHWISE@UITM!
            A smart laundry management system designed
            to help UiTM students check machine availability,
            book laundry slots and manage their laundry
            schedules effortlessly.
        </p>

        <a href="login.php" class="primary-btn">
            Get Started →
        </a>

    </div>

    <img
        class="hero-image"
        src="https://images.unsplash.com/photo-1604335399105-a0c585fd81a1?w=900"
        alt="Laundry"
    >

</section>

<!-- STATS -->
<section class="stats">

    <div class="stat">
        <h2>24/7</h2>
        <p>System Access</p>
    </div>

    <div class="stat">
        <h2>Smart</h2>
        <p>Booking System</p>
    </div>

    <div class="stat">
        <h2>AI</h2>
        <p>Time Recommendation</p>
    </div>

</section>

<!-- FEATURES -->
<section class="features" id="features">

    <h2 class="section-title">
        Everything You Need
    </h2>

    <p class="section-desc">
        Making laundry management easier for every student.
    </p>

    <div class="feature-container">

        <div class="feature-card">
            <div class="feature-icon">🧺</div>
            <h3>Machine Availability</h3>
            <p>
                Check available washing machines
                and dryers before visiting the laundry room.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📅</div>
            <h3>Smart Booking</h3>
            <p>
                Book your preferred laundry time slot
                conveniently through the system.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🤖</div>
            <h3>AI Recommendation</h3>
            <p>
                Get intelligent suggestions for
                suitable laundry times.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🔔</div>
            <h3>Smart Reminder</h3>
            <p>
                Receive reminders and estimated
                laundry completion times.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3>Booking History</h3>
            <p>
                Keep track of your previous
                laundry bookings.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🌱</div>
            <h3>Support SDG 12</h3>
            <p>
                Encourage responsible consumption
                and efficient laundry management.
            </p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="cta" id="contact">

    <h2>Ready to Make Laundry Smarter?</h2>

    <p>
        Save time, manage your laundry and enjoy
        a smarter laundry experience.
    </p>

    <a href="login.php">Get Started Now</a>

</section>

<!-- FOOTER -->
<footer>

    <p>
        © 2026 WASHWISE@UITM.
        Smart Laundry Management System.
    </p>

    <p>Developed for UiTM Students | SDG 12</p>

</footer>

</body>
</html>
