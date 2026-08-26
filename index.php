<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FurEverFriends - Pet Care & Hostel</title>
    <style>
        /* =========================================================
COLOR PALETTE: Understated Elegance (Espresso Brown & Antique Gold)
---------------------------------------------------------
--color-primary: #2E1A1A; (Espresso - Main Text/Headers)
--color-accent: #AE8E4E; (Antique Gold - Key Accents/Buttons)
--color-secondary: #9A7B3E; (Darker Gold for Hover/Contrast)
--color-background: #FAF9F6; (Bone White/Ecru - Main BG)
--color-card-bg: #FFFFFF; (Crisp White for Forms/Cards)
--color-border: #E8E2D9; (Soft Brown Border)
--color-text-light: #6B7280; (Neutral Gray Text)
--color-red: #DC2626; (Danger/Error)
--color-red-light: #FEE2E2; (Light Red)
--color-success: #AE8E4E; (Gold for Success)
--color-success-light-bg: #FFF8E1; (Pale Gold/Cream Success BG)
=========================================================
*/
:root {
    --color-primary: #2E1A1A;
    --color-accent: #AE8E4E;
    --color-secondary: #9A7B3E;
    --color-background: #FAF9F6;
    --color-card-bg: #FFFFFF;
    --color-border: #E8E2D9;
    --color-text-light: #6B7280;
    --color-red: #DC2626;
    --color-red-light: #FEE2E2;
    --color-success: #AE8E4E;
    --color-success-light-bg: #FFF8E1;
    
    /* Mapped Variables (Existing Checkout Form Mappings) */
    --primary-accent: var(--color-accent); 
    --dark-accent: var(--color-secondary);
    --light-accent-bg: var(--color-background);
    --pastel-bg: #F5F4F0;
    --off-white: #FEFEFE;
    --cream: var(--color-background);
    --dark-text: var(--color-primary);
    --medium-text: var(--color-text-light); 
    --light-bg: #F9FAFB;
    --border-line: var(--color-border);
    --white: #FFFFFF;
    --red-accent: var(--color-red);
    --orange-accent: #F59E0B;
    
    /* Existing Mappings from previous step (ensured consistency) */
    --primary-green: var(--color-accent); 
    --light-green: var(--color-background); 
    --dark-green: var(--color-secondary); 
    --dark-gray: var(--color-primary); 
    --medium-gray: var(--color-text-light); 
    --light-gray: #F9FAFB;
    --border-color: var(--color-border);
    --success-color: var(--color-accent);
    --warning: #F59E0B;
    --error: var(--color-red);
    --shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 25px 50px rgba(0, 0, 0, 0.15);

    /* Index Page Specific Variable Conversion */
    --p-green: var(--color-accent); /* Primary Accent */
    --d-green: var(--color-secondary); /* Dark Accent */
    --l-green: var(--color-background); /* Light Accent Background */
    --c-gray: var(--color-primary); /* CTA Text Color */
    --c-white: var(--color-white); 
    --f-dark: #1F2937; /* Dark Footer */
    --f-medium: #9CA3AF; /* Footer Text */
    --f-border: #374151; /* Footer Divider */
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Arial', sans-serif;
    /* Background: Cream/Ecru */
    background: linear-gradient(135deg, var(--color-background) 0%, var(--light-bg) 100%);
    color: var(--dark-text); /* Espresso */
    line-height: 1.6;
    min-height: 100vh;
}

/* Header / Navbar */
.navbar {
    position: fixed;
    top: 0;
    width: 100%;
    background: rgba(255, 255, 255, 0.95); /* Crisp White/Glassy */
    backdrop-filter: blur(10px);
    padding: 1rem 0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 2rem;
}

.logo {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--color-primary); /* Espresso */
}

.nav-links {
    display: flex;
    list-style: none;
    gap: 2rem;
}

.nav-links a {
    text-decoration: none;
    color: var(--dark-text);
    font-weight: 500;
    transition: color 0.3s ease;
}

.nav-links a:hover {
    color: var(--color-accent); /* Antique Gold Hover */
}

.nav-auth {
    display: flex;
    gap: 1rem;
}

.btn-register {
    /* Primary Button: Gold Accent */
    background: var(--color-accent); 
    color: white;
    padding: 0.5rem 1.5rem;
    border: none;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-register:hover {
    background: var(--color-secondary); /* Darker Gold */
    transform: translateY(-2px);
}

.btn-login {
    background: transparent;
    color: var(--color-primary); /* Espresso Text */
    padding: 0.5rem 1.5rem;
    /* Espresso Border */
    border: 2px solid var(--color-primary);
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-login:hover {
    background: var(--color-primary); /* Solid Espresso BG */
    color: white;
    border-color: var(--color-primary);
}

/* Hero Section */
.hero {
    margin-top: 80px;
    padding: 4rem 0;
    background: linear-gradient(135deg, var(--color-background) 0%, var(--pastel-bg) 100%);
}

.hero-container {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    gap: 3rem;
    padding: 0 2rem;
}

.hero-content h1 {
    font-size: 3rem;
    font-weight: 800;
    color: var(--color-primary); /* Espresso */
    margin-bottom: 1rem;
    line-height: 1.2;
}

.hero-content .tagline {
    font-size: 1.2rem;
    color: var(--color-text-light);
    margin-bottom: 2rem;
}

.hero-cta {
    display: flex;
    gap: 1rem;
}

.btn-primary {
    /* Primary CTA Button: Gold Accent */
    background: var(--color-accent);
    color: white;
    padding: 1rem 2rem;
    border: none;
    border-radius: 30px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-primary:hover {
    background: var(--color-secondary); /* Darker Gold */
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(174, 142, 78, 0.4); /* Gold Shadow */
}

.btn-secondary {
    background: transparent;
    color: var(--color-primary); /* Espresso Text */
    padding: 1rem 2rem;
    border: 2px solid var(--color-primary); /* Espresso Border */
    border-radius: 30px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-secondary:hover {
    background: var(--color-primary); /* Solid Espresso BG */
    color: white;
    border-color: var(--color-primary);
}

.hero-image {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
}

.hero-circle {
    width: 400px;
    height: 400px;
    border-radius: 50%;
    /* Swapping bright colors for muted, elegant brown/gold/cream */
    background: linear-gradient(135deg, var(--color-border) 0%, var(--pastel-bg) 50%, var(--color-accent) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 8rem;
    animation: float 3s ease-in-out infinite;
    color: var(--color-primary); /* Espresso Icon */
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
}

.paw-prints {
    position: absolute;
    font-size: 2rem;
    color: var(--color-accent); /* Antique Gold Prints */
    opacity: 0.6;
}

.paw-1 { top: 10%; left: 10%; animation: float 2s ease-in-out infinite; }
.paw-2 { top: 20%; right: 10%; animation: float 2.5s ease-in-out infinite; }
.paw-3 { bottom: 10%; left: 20%; animation: float 3s ease-in-out infinite; }

/* Features Section */
.features {
    padding: 4rem 0;
    background: var(--white);
}

.features-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    text-align: center;
}

.features h2 {
    font-size: 2.5rem;
    color: var(--color-primary); /* Espresso */
    margin-bottom: 3rem;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.feature-card {
    background: var(--light-bg); /* Light Gray/Cream Background */
    padding: 2rem;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
    border: 1px solid var(--color-border);
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.3); /* Gold Hover Shadow */
}

.feature-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: var(--color-accent); /* Antique Gold Icon */
}

.feature-card h3 {
    color: var(--color-primary); /* Espresso */
    margin-bottom: 1rem;
    font-size: 1.3rem;
}

.feature-card p {
    color: var(--medium-gray);
}

/* How It Works Section */
.how-it-works {
    padding: 4rem 0;
    /* Converting light blue to a pale, elegant cream/beige */
    background: var(--pastel-bg);
}

.how-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    text-align: center;
}

.how-it-works h2 {
    color: var(--color-primary); /* Espresso */
    margin-bottom: 3rem;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 2rem;
}

.step {
    text-align: center;
}

.step-number {
    width: 60px;
    height: 60px;
    background: var(--color-accent); /* Antique Gold Circle */
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    margin: 0 auto 1rem;
}

.step h3 {
    color: var(--color-primary); /* Espresso */
    margin-bottom: 0.5rem;
}

.step p {
    color: var(--medium-gray);
}

/* Testimonials Section */
.testimonials {
    padding: 4rem 0;
    background: var(--white);
}

.testimonials h2 {
    color: var(--color-primary); /* Espresso */
    margin-bottom: 3rem;
}

.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.testimonial {
    background: var(--light-bg); /* Light Gray/Cream Background */
    padding: 2rem;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    border: 1px solid var(--color-border);
}

.testimonial-avatar {
    width: 60px;
    height: 60px;
    /* Muted Gradient for Avatar BG */
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    border-radius: 50%;
    margin: 0 auto 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--color-primary); /* Espresso Icon */
}

.testimonial p {
    font-style: italic;
    color: var(--medium-gray);
    margin-bottom: 1rem;
}

.testimonial-author {
    color: var(--color-primary); /* Espresso */
    font-weight: 600;
}

/* CTA Section */
.cta-section {
    padding: 4rem 0;
    background: var(--color-primary); /* Solid Espresso Background */
    text-align: center;
}

.cta-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 2rem;
}

.cta-section h2 {
    color: var(--color-accent); /* Antique Gold Title */
    margin-bottom: 1rem;
}

.cta-section p {
    color: rgba(255,255,255,0.9);
    margin-bottom: 2rem;
}

.btn-cta {
    background: var(--color-accent); /* Antique Gold Button */
    color: var(--color-primary); /* Espresso Text on Gold */
    padding: 1rem 2rem;
    border: none;
    border-radius: 30px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-cta:hover {
    background: var(--color-secondary); /* Darker Gold Hover */
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(174, 142, 78, 0.5);
}

/* Footer */
.footer {
    background: var(--color-primary); /* Dark Espresso Footer */
    color: var(--f-medium); /* Light Text */
    padding: 3rem 0 1rem;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.footer-section h3 {
    color: var(--color-accent); /* Antique Gold Headers */
    margin-bottom: 1rem;
}

.footer-section ul {
    list-style: none;
}

.footer-section ul li {
    margin-bottom: 0.5rem;
}

.footer-section ul li a {
    color: var(--f-medium);
    text-decoration: none;
    transition: color 0.3s ease;
}

.footer-section ul li a:hover {
    color: var(--color-accent); /* Antique Gold Hover */
}

.footer-bottom {
    border-top: 1px solid var(--f-border); /* Darker Divider */
    margin-top: 2rem;
    padding-top: 1rem;
    text-align: center;
}

/* Responsive Design (No color changes here, preserving layout logic) */
@media (max-width: 768px) {
    .hero-container {
        grid-template-columns: 1fr;
        text-align: center;
    }

    .hero-content h1 {
        font-size: 2rem;
    }

    .hero-circle {
        width: 300px;
        height: 300px;
        font-size: 6rem;
    }

    .hero-cta {
        flex-direction: column;
        align-items: center;
    }

    .nav-links {
        display: none;
    }

    .nav-auth {
        flex-direction: column;
        gap: 0.5rem;
    }
}

    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🐾 FurEverFriends</div>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#features">Features</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <div class="nav-auth">
                <a href="registration.php" class="btn-register">Register</a>
                <a href="login.php" class="btn-login">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Welcome to FurEverFriends</h1>
                <p class="tagline">"Manage and showcase your pets easily"</p>
                <div class="hero-cta">
                    <a href="#register" class="btn-primary">Register Now</a>
                    <a href="#login" class="btn-secondary">Login</a>
                </div>
            </div>
            <div class="hero-image">
                <div class="hero-circle">🐕</div>
                <div class="paw-prints paw-1">🐾</div>
                <div class="paw-prints paw-2">🐾</div>
                <div class="paw-prints paw-3">🐾</div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="features-container">
            <h2>Why Choose FurEverFriends?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">⏳</div>
                    <h3>No More Waiting</h3>
                    <p>Book appointments and join queues from your phone. Skip the long waiting lines!</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Easy to Use</h3>
                    <p>Simple registration and login process. Manage everything from one dashboard.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🐾</div>
                    <h3>Pet-Friendly Services</h3>
                    <p>Specialized care for all pets. From grooming to boarding, we've got you covered.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Secure & Safe</h3>
                    <p>OTP and captcha protected login. Your pet's information is always secure.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works">
        <div class="how-container">
            <h2>How It Works</h2>
            <div class="steps-grid">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Register Account</h3>
                    <p>Create your account with simple registration process</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Add Pet Info</h3>
                    <p>Add your beloved pets and their care requirements</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Book Services</h3>
                    <p>Schedule appointments and join service queues</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Get Notified</h3>
                    <p>Receive notifications when it's time for your appointment</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials">
        <div class="testimonials-container">
            <h2>What Pet Parents Say</h2>
            <div class="testimonials-grid">
                <div class="testimonial">
                    <div class="testimonial-avatar">🐕</div>
                    <p>"This app saved my time at the vet! No more waiting in long queues with my anxious dog."</p>
                    <div class="testimonial-author">- Sarah M.</div>
                </div>
                <div class="testimonial">
                    <div class="testimonial-avatar">🐱</div>
                    <p>"Perfect for busy pet parents. I can book grooming appointments while at work!"</p>
                    <div class="testimonial-author">- Mike R.</div>
                </div>
                <div class="testimonial">
                    <div class="testimonial-avatar">🐰</div>
                    <p>"The boarding service is amazing. My pets are always happy and well-cared for."</p>
                    <div class="testimonial-author">- Emma L.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-container">
            <h2>Ready to Give Your Pet the Best Care?</h2>
            <p>Join thousands of happy pet parents who trust FurEverFriends</p>
            <a href="#register" class="btn-cta">Get Started Today</a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>About FurEverFriends</h3>
                <p>Your trusted partner in pet care and management. We make pet parenting easier and more enjoyable.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#register">Register</a></li>
                    <li><a href="#login">Login</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Services</h3>
                <ul>
                    <li><a href="#">Pet Grooming</a></li>
                    <li><a href="#">Pet Boarding</a></li>
                    <li><a href="#">Veterinary Care</a></li>
                    <li><a href="#">Pet Training</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <ul>
                    <li>Email: hello@fureverfriends.com</li>
                    <li>Phone: +91 98765 43210</li>
                    <li>Location: Ahmedabad, Gujarat</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 FurEverFriends - All Rights Reserved</p>
        </div>
    </footer>
</body>
</html>