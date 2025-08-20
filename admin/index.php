<?php
ob_start(); // Prevent output issues
session_start();

// Regenerate session ID to prevent fixation
if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* General Styles */
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1E3A8A 0%, #60A5FA 100%);
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        /* Particles.js Background */
        #particles-js {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
        }

        /* Container */
        .container {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 2rem 1rem;
        }

        /* Heading */
        h1 {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(to right, #ffffff, #60A5FA);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 1.5rem;
        }

        /* Motivational Quote */
        #quote-text {
            font-size: 1.5rem;
            font-weight: 400;
            color: #ffffff;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 2rem;
            min-height: 4rem;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }

        #quote-text.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Login Button */
        .login-btn {
            background: linear-gradient(45deg, #2563EB, #10B981);
            color: white;
            padding: 12px 24px;
            border-radius: 9999px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        .login-btn::after {
            content: '\2192';
            margin-left: 8px;
            font-size: 1rem;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }

        /* Animations */
        .animate-fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .animate-scale {
            transition: all 0.3s ease;
        }

        .animate-scale:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        /* Scroll Indicator */
        

      
        /* Responsive Design */
        @media (max-width: 768px) {
            h1 {
                font-size: 2.5rem;
            }
            #quote-text {
                font-size: 1.2rem;
            }
            .login-btn {
                padding: 10px 20px;
            }
        }

        @media (max-width: 480px) {
            h1 {
                font-size: 2rem;
            }
            #quote-text {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Particles.js Canvas -->
    <div id="particles-js"></div>

    <div class="container">
        <h1 class="animate-fade-in">Welcome, E-TRUCK Admin!</h1>
        <p id="quote-text" class="quote-text">Empower your team, drive success!</p>
        <a href="admin_login.php" class="login-btn animate-fade-in animate-scale" style="animation-delay: 0.2s;">Login to Dashboard</a>
    </div>

   

    <!-- Particles.js Script -->
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    <script>
        // Initialize Particles.js
        particlesJS('particles-js', {
            particles: {
                number: { value: 80, density: { enable: true, value_area: 800 } },
                color: { value: '#ffffff' },
                shape: { type: 'circle' },
                opacity: { value: 0.5, random: false },
                size: { value: 3, random: true },
                line_linked: { enable: true, distance: 150, color: '#ffffff', opacity: 0.4, width: 1 },
                move: { enable: true, speed: 6, direction: 'none', random: false, straight: false, out_mode: 'out', bounce: false }
            },
            interactivity: {
                detect_on: 'canvas',
                events: { onhover: { enable: true, mode: 'repulse' }, onclick: { enable: true, mode: 'push' }, resize: true },
                modes: { grab: { distance: 400, line_linked: { opacity: 1 } }, bubble: { distance: 400, size: 40, duration: 2, opacity: 8, speed: 3 }, repulse: { distance: 200, duration: 0.4 }, push: { particles_nb: 4 }, remove: { particles_nb: 2 } }
            },
            retina_detect: true
        });

        // Motivational Quotes Rotation
        const quotes = [
            "Empower your team, drive success!",
            "Lead with vision, achieve with passion!",
            "Your decisions shape the future of E-TRUCK!",
            "Inspire, manage, succeed!",
            "Every challenge is an opportunity to grow!"
        ];

        let currentQuoteIndex = 0;
        const quoteText = document.getElementById('quote-text');

        function displayNextQuote() {
            quoteText.classList.remove('visible');
            setTimeout(() => {
                quoteText.textContent = quotes[currentQuoteIndex];
                quoteText.classList.add('visible');
                currentQuoteIndex = (currentQuoteIndex + 1) % quotes.length;
            }, 500); // Match transition duration
        }

        // Initial display
        quoteText.classList.add('visible');

        // Rotate quotes every 5 seconds
        setInterval(displayNextQuote, 5000);
    </script>
</body>
</html>
<?php ob_end_flush(); ?>