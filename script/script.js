// Smooth Scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
            behavior: 'smooth'
        });
    });
});

// Dropdown Toggle
const menuToggle = document.getElementById('menu-toggle');
const dropdown = document.getElementById('dropdown');
menuToggle.addEventListener('click', () => {
    dropdown.classList.toggle('active');
});

// Close dropdown when clicking outside
document.addEventListener('click', (e) => {
    if (!menuToggle.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('active');
    }
});

// Intersection Observer for Scroll Animations
const animateOnScrollElements = document.querySelectorAll('.animate-on-scroll');
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.2 });

animateOnScrollElements.forEach(element => {
    observer.observe(element);
});

// Typing Animation
const phrases = [
    "Haul with ease, move as you please.",
    "From city streets to off-road beats.",
    "Drive with might, deliver right.",
    "Rent, roll, reach every goal.",
    "Cargo secure, journeys pure.",
    "Swift on track, never look back.",
    "Book in a click, wheels that stick."
];

let phraseIndex = 0;
const typingTextElement = document.getElementById('typing-text');

function typePhrase() {
    const currentPhrase = phrases[phraseIndex];
    typingTextElement.textContent = ""; // Clear previous text

    let charIndex = 0;
    const interval = setInterval(() => {
        if (charIndex < currentPhrase.length) {
            typingTextElement.textContent += currentPhrase[charIndex];
            charIndex++;
        } else {
            clearInterval(interval);
            setTimeout(() => {
                phraseIndex = (phraseIndex + 1) % phrases.length; // Next phrase
                typePhrase();
            }, 2000);
        }
    }, 100);
}

document.addEventListener('DOMContentLoaded', () => {
    // Start typing effect
    typePhrase();

    // Scroll Indicator hide/show
    let lastScrollY = window.scrollY;
    const scrollIndicator = document.querySelector('.scroll-indicator');

    window.addEventListener('scroll', () => {
        const currentScrollY = window.scrollY;
        if (currentScrollY > lastScrollY && currentScrollY > 100) {
            scrollIndicator.classList.add('hidden');
        } else {
            scrollIndicator.classList.remove('hidden');
        }
        lastScrollY = currentScrollY;
    });
});

// More Button Logic
const moreVehiclesBtn = document.getElementById('more-vehicles-btn');
const loginModal = document.getElementById('login-modal');
const closeModalBtn = document.getElementById('close-modal-btn');

moreVehiclesBtn.addEventListener('click', () => {
    if (isLoggedIn) {
        window.location.href = 'vehicle.php';
    } else {
        loginModal.classList.remove('hidden');
    }
});

closeModalBtn.addEventListener('click', () => {
    loginModal.classList.add('hidden');
});

loginModal.addEventListener('click', (e) => {
    if (e.target === loginModal) {
        loginModal.classList.add('hidden');
    }
});
document.addEventListener('DOMContentLoaded', () => {
    let lastScrollY = window.scrollY;
    const navbar = document.getElementById('site-navbar');
    const hoverZoneHeight = 80; // عدد البكسلات من أعلى الصفحة التي تُمكّن الـ hover
  
    // مراقبة التمرير
    window.addEventListener('scroll', () => {
      const currentScrollY = window.scrollY;
  
      if (currentScrollY > lastScrollY && currentScrollY > 50) {
        // التمرير لأسفل: أخفِ الشريط
        navbar.classList.add('nav-hidden');
      } else {
        // التمرير لأسفل توقف أو التمرير لأعلى: أظهر الشريط
        navbar.classList.remove('nav-hidden');
      }
  
      lastScrollY = currentScrollY;
    });
  
    // مراقبة حركة الماوس للـ hover في أعلى الصفحة
    window.addEventListener('mousemove', (e) => {
      if (e.clientY <= hoverZoneHeight) {
        // إذا المؤشر في النطاق العلوي: أظهر الشريط
        navbar.classList.remove('nav-hidden');
      }
    });
  });
  