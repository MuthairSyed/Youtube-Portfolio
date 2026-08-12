/**
 * PORTFOLIO - VALORANT/CS2 FPS STREAMER & DEVSECOPS THEME SCRIPTS
 * Author: Antigravity for Sanjana "Valkyrie"
 */

document.addEventListener('DOMContentLoaded', () => {
    // Initialize functions
    initParticles();
    initNavigation();
    initScrollObserver();
    initSystemClock();
    initContactForm();
    initVideoModal();
    initHeroGlitch();
    initStatCounters();
    initAboutTypewriter();
});

/* ==========================================
   1. DYNAMIC SYSTEM CLOCK (HUD)
   ========================================== */
function initSystemClock() {
    const clockElement = document.getElementById('clock');
    if (!clockElement) return;

    function updateTime() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        clockElement.textContent = `${hours}:${minutes}:${seconds}`;
    }

    updateTime();
    setInterval(updateTime, 1000);
}

/* ==========================================
   2. INTERACTIVE CANVAS PARTICLES
   ========================================== */
function initParticles() {
    const canvas = document.getElementById('cyber-particles');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    let particlesArray = [];
    let sparklesArray = []; // Glitter trail

    let mouse = {
        x: null,
        y: null
    };

    // Set Canvas size to match the exact hero section dimensions dynamically
    function setCanvasSize() {
        const heroSection = document.querySelector('.hero');
        if (heroSection) {
            const width = heroSection.offsetWidth || window.innerWidth;
            const height = heroSection.offsetHeight || window.innerHeight;
            canvas.width = width;
            canvas.height = height;
            canvas.style.width = width + 'px';
            canvas.style.height = height + 'px';
        } else {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            canvas.style.width = window.innerWidth + 'px';
            canvas.style.height = window.innerHeight + 'px';
        }
    }
    setCanvasSize();
    window.addEventListener('resize', setCanvasSize);
    window.addEventListener('orientationchange', setCanvasSize);
    window.addEventListener('load', () => {
        setCanvasSize();
        if (typeof populateParticles === 'function') {
            populateParticles();
        }
    });

    // Track mouse coordinates
    window.addEventListener('mousemove', (event) => {
        mouse.x = event.clientX;
        mouse.y = event.clientY;

        // Add sparkles on mouse move
        if (Math.random() < 0.4) {
            sparklesArray.push(new Sparkle(mouse.x, mouse.y));
        }
    });

    window.addEventListener('mouseleave', () => {
        mouse.x = null;
        mouse.y = null;
    });

    // Helper functions for custom shapes
    function drawDiamond(x, y, size) {
        ctx.beginPath();
        ctx.moveTo(x, y - size);
        ctx.lineTo(x + size * 0.7, y);
        ctx.lineTo(x, y + size);
        ctx.lineTo(x - size * 0.7, y);
        ctx.closePath();
        ctx.fill();
    }

    function drawStar(x, y, size) {
        ctx.beginPath();
        ctx.moveTo(x, y - size);
        ctx.quadraticCurveTo(x, y, x + size, y);
        ctx.quadraticCurveTo(x, y, x, y + size);
        ctx.quadraticCurveTo(x, y, x - size, y);
        ctx.quadraticCurveTo(x, y, x, y - size);
        ctx.closePath();
        ctx.fill();
    }

    // Interactive Sparkle Trail Blueprint
    class Sparkle {
        constructor(x, y) {
            this.x = x + (Math.random() - 0.5) * 20;
            this.y = y + (Math.random() - 0.5) * 20;
            this.size = Math.random() * 4 + 2;
            this.speedX = (Math.random() - 0.5) * 1;
            this.speedY = (Math.random() - 0.5) * 1 - 0.5;
            this.alpha = 1;
            this.decay = Math.random() * 0.02 + 0.015;
            this.color = Math.random() > 0.5 ? '#3ad3ff' : '#ffffff'; // Jett Cyan or White
        }

        draw() {
            ctx.save();
            ctx.globalAlpha = this.alpha;
            ctx.fillStyle = this.color;
            ctx.shadowBlur = 6;
            ctx.shadowColor = this.color;
            drawStar(this.x, this.y, this.size);
            ctx.restore();
        }

        update() {
            this.x += this.speedX;
            this.y += this.speedY;
            this.alpha -= this.decay;
        }
    }

    // Ambient floating particles
    class Particle {
        constructor(x, y) {
            this.x = x;
            this.y = y;

            // Randomly select type: 'diamond', 'star', 'bubble', or 'text'
            const typeRand = Math.random();
            if (typeRand < 0.20) {
                this.type = 'diamond';
                this.size = Math.random() * 6 + 4;
            } else if (typeRand < 0.40) {
                this.type = 'star';
                this.size = Math.random() * 5 + 3;
            } else if (typeRand < 0.65) {
                this.type = 'text';
                this.size = Math.random() * 3 + 10; // Font size 10 to 13px
                const words = ["WELCOME", "AURORAXYT", "WIND 💨", "DUELIST", "TAILWIND", "UPDRAFT", "CLUTCH", "DAGGERS 🗡️"];
                this.textWord = words[Math.floor(Math.random() * words.length)];
            } else {
                this.type = 'bubble';
                this.size = Math.random() * 3 + 1;
            }

            this.speedX = (Math.random() - 0.5) * 0.3;
            this.speedY = -Math.random() * 0.4 - 0.1; // slow drift upwards
            this.swaySpeed = Math.random() * 0.01 + 0.005;
            this.swayRange = Math.random() * 0.8 + 0.2;
            this.swayTime = Math.random() * 100;

            // Jett themed colors: cyan, ice blue, silver white
            const colorRand = Math.random();
            if (colorRand < 0.5) {
                this.color = 'rgba(58, 211, 255, ' + (Math.random() * 0.3 + 0.2) + ')'; // Jett Cyan
                this.glow = 'rgba(58, 211, 255, 0.4)';
            } else if (colorRand < 0.85) {
                this.color = 'rgba(142, 243, 255, ' + (Math.random() * 0.3 + 0.2) + ')'; // Ice Blue
                this.glow = 'rgba(142, 243, 255, 0.4)';
            } else {
                this.color = 'rgba(240, 246, 252, ' + (Math.random() * 0.3 + 0.2) + ')'; // Silver White
                this.glow = 'rgba(240, 246, 252, 0.4)';
            }

            this.alpha = Math.random() * 0.7 + 0.2;
            this.alphaSpeed = 0.003 + Math.random() * 0.004;
            this.alphaDir = Math.random() > 0.5 ? 1 : -1;
        }

        draw() {
            // Pulse alpha values
            this.alpha += this.alphaSpeed * this.alphaDir;
            if (this.alpha > 0.8 || this.alpha < 0.1) {
                this.alphaDir = -this.alphaDir;
            }

            ctx.save();
            ctx.globalAlpha = this.alpha;
            ctx.fillStyle = this.color;

            if (this.type === 'diamond') {
                ctx.shadowBlur = 6;
                ctx.shadowColor = this.glow;
                drawDiamond(this.x, this.y, this.size);
            } else if (this.type === 'star') {
                ctx.shadowBlur = 6;
                ctx.shadowColor = this.glow;
                drawStar(this.x, this.y, this.size);
            } else if (this.type === 'text') {
                ctx.shadowBlur = 6;
                ctx.shadowColor = this.glow;
                ctx.font = `bold ${this.size}px "Poppins", sans-serif`;
                ctx.fillText(this.textWord, this.x, this.y);
            } else {
                // Soft bubble
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fill();
            }

            ctx.restore();
        }

        update() {
            this.swayTime += this.swaySpeed;
            this.x += this.speedX + Math.sin(this.swayTime) * this.swayRange * 0.2;
            this.y += this.speedY;

            // Recirculate if particle goes off screen
            if (this.y < -20) {
                this.y = canvas.height + 20;
                this.x = Math.random() * canvas.width;
                this.alpha = 0.1;
            }
            if (this.x < -20) this.x = canvas.width + 20;
            if (this.x > canvas.width + 20) this.x = -20;

            // Move away from cursor gently
            if (mouse.x !== null && mouse.y !== null) {
                let dx = mouse.x - this.x;
                let dy = mouse.y - this.y;
                let distance = Math.sqrt(dx * dx + dy * dy);

                if (distance < 120) {
                    const force = (120 - distance) / 120;
                    const dirX = dx / distance;
                    const dirY = dy / distance;
                    this.x -= dirX * force * 1.2;
                    this.y -= dirY * force * 1.2;
                }
            }
        }
    }

    // Populate particles
    function populateParticles() {
        particlesArray = [];
        const limit = Math.min((canvas.width * canvas.height) / 20000, 60); // Cap at 60 for low visual clutter
        for (let i = 0; i < limit; i++) {
            const x = Math.random() * canvas.width;
            const y = Math.random() * canvas.height;
            particlesArray.push(new Particle(x, y));
        }
    }
    populateParticles();
    window.addEventListener('resize', populateParticles);

    // Animation Loop
    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // 1. Render and update sparkles
        for (let i = sparklesArray.length - 1; i >= 0; i--) {
            sparklesArray[i].update();
            sparklesArray[i].draw();
            if (sparklesArray[i].alpha <= 0) {
                sparklesArray.splice(i, 1);
            }
        }

        // 2. Render and update floating particles
        for (let i = 0; i < particlesArray.length; i++) {
            particlesArray[i].update();
            particlesArray[i].draw();
        }

        // 3. Draw a very subtle soft radial cursor halo if mouse active
        if (mouse.x !== null && mouse.y !== null) {
            ctx.save();
            let cursorGlow = ctx.createRadialGradient(mouse.x, mouse.y, 0, mouse.x, mouse.y, 50);
            cursorGlow.addColorStop(0, 'rgba(58, 211, 255, 0.08)');
            cursorGlow.addColorStop(1, 'transparent');
            ctx.fillStyle = cursorGlow;
            ctx.beginPath();
            ctx.arc(mouse.x, mouse.y, 50, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        requestAnimationFrame(animate);
    }
    animate();
}

/* ==========================================
   3. MOBILE NAVIGATION AND SCROLL LOGIC
   ========================================== */
function initNavigation() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    const navLinks = document.querySelectorAll('.nav-link');
    const header = document.querySelector('.cyber-header');
    const backToTop = document.getElementById('backToTop');

    // Toggle menu
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navToggle.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }

    // Close menu when links are clicked (for mobile drawers)
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (navToggle && navMenu) {
                navToggle.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });
    });

    // Scroll modifications
    window.addEventListener('scroll', () => {
        // Sticky Header shrink
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }

        // Show/hide Back to Top button
        if (window.scrollY > 500) {
            backToTop.classList.add('show');
        } else {
            backToTop.classList.remove('show');
        }

        // Scroll Spy link highlight
        const scrollPosition = window.scrollY + 85;
        document.querySelectorAll('section').forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.offsetHeight;
            const sectionId = section.getAttribute('id');

            if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === `#${sectionId}`) {
                        link.classList.add('active');
                    }
                });
            }
        });
    });

    // Scroll back to top event
    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
}

/* ==========================================
   4. SCROLL INTERSECTION OBSERVERS
   ========================================== */
function initScrollObserver() {
    // 4a. Reveal scroll animations
    const revealElements = document.querySelectorAll('.reveal, .timeline-item');
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                // Optional: Stop observing after reveal if you want it only once
                // revealObserver.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.15,
        rootMargin: "0px 0px -50px 0px"
    });

    revealElements.forEach(el => revealObserver.observe(el));

    // 4b. Skills progress fills animation
    const skillCards = document.querySelectorAll('.skill-card');
    const skillObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const fillBar = entry.target.querySelector('.skill-progress-fill');
                if (fillBar) {
                    const targetPercent = fillBar.getAttribute('data-percent');
                    fillBar.style.width = targetPercent;
                }
            }
        });
    }, {
        threshold: 0.2
    });

    skillCards.forEach(card => skillObserver.observe(card));
}

/* ==========================================
   5. CONTACT FORM AJAX HANDLER
   ========================================== */
function initContactForm() {
    const contactForm = document.getElementById('contactForm');
    const alertBox = document.getElementById('contactAlert');
    const submitBtn = contactForm ? contactForm.querySelector('button[type="submit"]') : null;

    if (!contactForm) return;

    contactForm.addEventListener('submit', (e) => {
        e.preventDefault(); // Stop standard redirect POST behavior

        // Diagnostics visual cue
        if (alertBox) {
            alertBox.style.display = 'none';
            alertBox.className = 'terminal-alert';
        }

        // Validate client fields
        const name = contactForm.querySelector('#name').value.trim();
        const email = contactForm.querySelector('#email').value.trim();
        const subject = contactForm.querySelector('#subject').value.trim();
        const message = contactForm.querySelector('#message').value.trim();

        if (!name || !email || !subject || !message) {
            showDiagnosticAlert('ERROR: ALL FIELDS REQUIRED FOR MESSAGE SENDING.', 'error');
            return;
        }

        if (!validateEmail(email)) {
            showDiagnosticAlert('ERROR: INVALID SENDER EMAIL CHANNELS.', 'error');
            return;
        }

        // Form POST Payload - must capture values BEFORE disabling inputs
        const formData = new FormData(contactForm);

        // Disable elements during transit
        setFormState(true);
        showDiagnosticAlert('SENDING MESSAGE...', 'success');

        // Submit AJAX to backend PHP
        fetch('send-mail.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('NETWORK RES_STATUS: EXCEPTION DETECTED.');
                }
                return response.json();
            })
            .then(data => {
                setFormState(false);
                if (data.status === 'success') {
                    // Hide inline status alert on success to avoid double messages
                    if (alertBox) {
                        alertBox.style.display = 'none';
                    }
                    contactForm.reset();

                    // Trigger Custom Success Modal Popup
                    const contactModal = document.getElementById('contactModal');
                    if (contactModal) {
                        contactModal.classList.add('active');
                    }
                } else {
                    showDiagnosticAlert(`ERROR: ${data.message}`, 'error');
                }
            })
            .catch(error => {
                setFormState(false);
                showDiagnosticAlert(`ERROR: SENDING FAILED. ${error.message || 'SERVER REFUSED COMMS.'}`, 'error');
            });
    });

    // Close contact success modal handlers
    const contactModal = document.getElementById('contactModal');
    const contactModalClose = document.getElementById('contactModalClose');
    const contactModalOkBtn = document.getElementById('contactModalOkBtn');

    function closeContactModal() {
        if (contactModal) {
            contactModal.classList.remove('active');
        }
    }

    if (contactModalClose) {
        contactModalClose.addEventListener('click', closeContactModal);
    }
    if (contactModalOkBtn) {
        contactModalOkBtn.addEventListener('click', closeContactModal);
    }
    if (contactModal) {
        contactModal.addEventListener('click', (e) => {
            if (e.target === contactModal) {
                closeContactModal();
            }
        });
    }

    // Helper functions
    function validateEmail(email) {
        const re = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    }

    function showDiagnosticAlert(text, type) {
        if (!alertBox) return;
        alertBox.textContent = `[STATUS] ${text}`;
        alertBox.className = `terminal-alert ${type}`;
        alertBox.style.display = 'block';
    }

    // Set Form inputs disabled state
    function setFormState(disabled) {
        if (!submitBtn) return;
        submitBtn.disabled = disabled;
        submitBtn.innerHTML = disabled ? '<i class="fa-solid fa-spinner fa-spin"></i> SENDING...' : '<i class="fa-solid fa-heart"></i> SEND MESSAGE';

        const inputs = contactForm.querySelectorAll('.form-input');
        inputs.forEach(input => input.disabled = disabled);
    }
}

/* ==========================================
   6. YOUTUBE MODAL PLAYER HANDLER
   ========================================== */
function initVideoModal() {
    const modal = document.getElementById('videoModal');
    const iframe = document.getElementById('videoPlayer');
    const closeBtn = document.getElementById('modalClose');
    const videoCards = document.querySelectorAll('.video-card-play');

    if (!modal || !iframe || !closeBtn) return;

    videoCards.forEach(card => {
        card.addEventListener('click', (e) => {
            // Let YouTube link button clicks pass through to open directly on YouTube
            if (e.target.closest('.btn-git')) {
                return;
            }

            e.preventDefault();
            const videoId = card.getAttribute('data-video-id');
            if (videoId) {
                // Autoplay and secure embed settings
                iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
                modal.classList.add('active');
            }
        });
    });

    function closeModal() {
        modal.classList.remove('active');
        iframe.src = ''; // Reset iframe src to stop video audio
    }

    closeBtn.addEventListener('click', closeModal);

    // Close modal on container click
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Close on ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
}

/* ==========================================
   7. CYBERPUNK TEXT GLITCH & SCRAMBLER
   ========================================== */
class TextScrambler {
    constructor(el) {
        this.el = el;
        this.chars = '!<>-_\\/[]{}—=+*^?#________🌸👑🎮';
        this.update = this.update.bind(this);
    }

    setText(newText) {
        const oldText = this.el.innerText;
        const length = Math.max(oldText.length, newText.length);
        const promise = new Promise((resolve) => this.resolve = resolve);
        this.queue = [];

        for (let i = 0; i < length; i++) {
            const from = oldText[i] || '';
            const to = newText[i] || '';
            const start = Math.floor(Math.random() * 25);
            const end = start + Math.floor(Math.random() * 25);
            this.queue.push({ from, to, start, end, char: '' });
        }

        cancelAnimationFrame(this.frameRequest);
        this.frame = 0;
        this.update();
        return promise;
    }

    update() {
        let output = '';
        let plainOutput = '';
        let complete = 0;

        for (let i = 0, n = this.queue.length; i < n; i++) {
            let { from, to, start, end, char } = this.queue[i];

            if (this.frame >= end) {
                complete++;
                output += to;
                plainOutput += to;
            } else if (this.frame >= start) {
                if (!char || Math.random() < 0.28) {
                    char = this.randomChar();
                    this.queue[i].char = char;
                }
                output += `<span class="scramble-char">${char}</span>`;
                plainOutput += char;
            } else {
                output += from;
                plainOutput += from;
            }
        }

        this.el.innerHTML = output;
        this.el.setAttribute('data-text', plainOutput);

        if (complete === this.queue.length) {
            this.resolve();
        } else {
            this.frameRequest = requestAnimationFrame(this.update);
            this.frame++;
        }
    }

    randomChar() {
        return this.chars[Math.floor(Math.random() * this.chars.length)];
    }
}

function initHeroGlitch() {
    const heroTitle = document.getElementById('heroGlitchTitle');
    const footerTitle = document.getElementById('footerGlitchTitle');
    const phrases = ['SANJANA', 'AURORA'];

    if (heroTitle) {
        const heroScrambler = new TextScrambler(heroTitle);
        let heroCounter = 0;
        const nextHero = () => {
            heroTitle.classList.add('is-glitching');
            heroCounter = (heroCounter + 1) % phrases.length;
            heroScrambler.setText(phrases[heroCounter]).then(() => {
                heroTitle.classList.remove('is-glitching');
            });
            setTimeout(nextHero, 4500);
        };
        setTimeout(nextHero, 4500);
    }

    if (footerTitle) {
        const footerScrambler = new TextScrambler(footerTitle);
        let footerCounter = 0;
        const nextFooter = () => {
            footerTitle.classList.add('is-glitching');
            footerCounter = (footerCounter + 1) % phrases.length;
            footerScrambler.setText(phrases[footerCounter]).then(() => {
                footerTitle.classList.remove('is-glitching');
            });
            setTimeout(nextFooter, 4500);
        };
        setTimeout(nextFooter, 4700); // offset slightly for a more organic feel
    }
}

/* ==========================================
   8. NUMERIC STATS COUNT-UP ANIMATION
   ========================================== */
function initStatCounters() {
    const counters = document.querySelectorAll('.stat-counter');
    if (counters.length === 0) return;

    // Helper to format numbers with commas
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    const startCounter = (el) => {
        const targetStr = el.getAttribute('data-target') || '0';

        // Parse target, suffix (K, M), and formatting
        let hasComma = targetStr.includes(',');
        let cleanStr = targetStr.replace(/,/g, '');

        let suffix = '';
        let matchSuffix = cleanStr.match(/[KMB]$/i);
        if (matchSuffix) {
            suffix = matchSuffix[0];
            cleanStr = cleanStr.substring(0, cleanStr.length - 1);
        }

        let targetValue = parseFloat(cleanStr) || 0;
        let startValue = 0;
        let duration = 1500; // 1.5 seconds animation
        let startTime = null;

        const animate = (timestamp) => {
            if (!startTime) startTime = timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);

            // Calculate current value
            let currentValue = startValue + progress * (targetValue - startValue);

            // If it's a decimal, round to 1 decimal place, otherwise round to integer
            let roundedValue = targetValue % 1 === 0 ? Math.floor(currentValue) : currentValue.toFixed(1);

            // Format and output
            let formattedValue = hasComma ? formatNumber(roundedValue) : roundedValue;
            el.textContent = formattedValue + suffix;

            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                el.textContent = targetStr; // Ensure exactly matches the target at the end
            }
        };

        requestAnimationFrame(animate);
    };

    // Intersection Observer to trigger when scrolled into view
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                startCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    counters.forEach(counter => {
        observer.observe(counter);
    });
}

/* ==========================================
   9. ABOUT SECTION SCROLL REVEAL EFFECT (Mitkow Style)
   ========================================== */
function initAboutTypewriter() {
    const aboutTextContainer = document.querySelector('.about-text');
    if (!aboutTextContainer) return;

    const elementsToType = aboutTextContainer.querySelectorAll('h3, p');
    if (elementsToType.length === 0) return;

    let wordIndex = 0;

    // HTML-aware word-wrapping helper
    function wrapWordsInHtml(html) {
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html;

        function processNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                const text = node.textContent;
                const words = text.split(/(\s+)/); // Split keeping spaces
                const fragment = document.createDocumentFragment();

                words.forEach(word => {
                    if (word.trim() === '') {
                        fragment.appendChild(document.createTextNode(word));
                    } else {
                        const wrapper = document.createElement('span');
                        wrapper.className = 'word-wrapper';

                        const content = document.createElement('span');
                        content.className = 'word-content';
                        content.textContent = word;
                        content.style.setProperty('--word-index', wordIndex++);

                        wrapper.appendChild(content);
                        fragment.appendChild(wrapper);
                    }
                });

                node.parentNode.replaceChild(fragment, node);
            } else if (node.nodeType === Node.ELEMENT_NODE) {
                const children = Array.from(node.childNodes);
                children.forEach(child => processNode(child));
            }
        }

        Array.from(tempDiv.childNodes).forEach(child => processNode(child));
        return tempDiv.innerHTML;
    }

    // Apply word-wrapping to headers and paragraphs
    elementsToType.forEach(el => {
        el.innerHTML = wrapWordsInHtml(el.innerHTML);
    });
}

