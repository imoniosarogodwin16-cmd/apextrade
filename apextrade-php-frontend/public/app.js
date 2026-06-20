// ============================================
// ApexTrade — Interactive Features
// ============================================

// ============================================
// Mobile Navigation
// ============================================
document.addEventListener('DOMContentLoaded', function () {

    const navToggle = document.getElementById('navToggle');
    const navMenu   = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });
        navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => navMenu.classList.remove('active'));
        });
    }

    // Close on outside click
    document.addEventListener('click', (e) => {
        if (navMenu && !navMenu.contains(e.target) && !navToggle.contains(e.target)) {
            navMenu.classList.remove('active');
        }
    });

    // ESC to close
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navMenu) navMenu.classList.remove('active');
    });

    // ============================================
    // FAQ Accordion
    // ============================================
    document.querySelectorAll('.faq-question').forEach(btn => {
        btn.addEventListener('click', () => {
            const item   = btn.closest('.faq-item');
            const answer = item.querySelector('.faq-answer');
            const isOpen = item.classList.contains('open');

            // Close all
            document.querySelectorAll('.faq-item.open').forEach(openItem => {
                openItem.classList.remove('open');
                openItem.querySelector('.faq-answer').style.maxHeight = '0';
            });

            // Open clicked (unless it was already open)
            if (!isOpen) {
                item.classList.add('open');
                answer.style.maxHeight = answer.scrollHeight + 'px';
            }
        });
    });

    // ============================================
    // Live Ticker — Simulated Price Flicker
    // ============================================
    const prices = {
        btc:  { base: 67420, el: document.getElementById('btcPrice'),    chEl: document.getElementById('btcChange') },
        eth:  { base: 3521,  el: document.getElementById('ethPrice'),    chEl: document.getElementById('ethChange') },
        bnb:  { base: 412,   el: document.getElementById('bnbPrice'),    chEl: document.getElementById('bnbChange') },
        sol:  { base: 178.9, el: document.getElementById('solPrice'),    chEl: document.getElementById('solChange') },
        xrp:  { base: 0.624, el: document.getElementById('xrpPrice'),    chEl: document.getElementById('xrpChange') },
    };

    function flicker() {
        Object.entries(prices).forEach(([key, data]) => {
            if (!data.el) return;
            const change    = (Math.random() - 0.48) * 0.012;
            data.base       = data.base * (1 + change);
            const pctChange = (change * 100).toFixed(2);
            const isUp      = change >= 0;
            const prefix    = isUp ? '+' : '';

            if (key === 'xrp') {
                data.el.textContent = '$' + data.base.toFixed(4);
            } else if (data.base > 1000) {
                data.el.textContent = '$' + data.base.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            } else {
                data.el.textContent = '$' + data.base.toFixed(2);
            }

            if (data.chEl) {
                data.chEl.textContent = prefix + pctChange + '%';
                data.chEl.className   = 'ticker-change ' + (isUp ? 'up' : 'down');
            }
        });
    }

    setInterval(flicker, 3500);

    // ============================================
    // Portfolio Value Counter Animation
    // ============================================
    const portfolioEl = document.getElementById('portfolioValue');
    if (portfolioEl) {
        let base = 24381.50;
        setInterval(() => {
            base += (Math.random() - 0.3) * 15;
            portfolioEl.textContent = '$' + base.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }, 4000);
    }

    // ============================================
    // Scroll-in Animation
    // ============================================
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity  = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });

    document.querySelectorAll(
        '.stat-card, .step-card, .plan-card, .trader-card, .feature-item, .testimonial-card, .faq-item'
    ).forEach(el => {
        el.style.opacity   = '0';
        el.style.transform = 'translateY(24px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });

    // ============================================
    // Navbar scroll effect
    // ============================================
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                navbar.style.background = 'rgba(8, 12, 20, 0.97)';
            } else {
                navbar.style.background = 'rgba(8, 12, 20, 0.85)';
            }
        });
    }

    // ============================================
    // Contact Form
    // ============================================
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn  = contactForm.querySelector('button[type="submit"]');
            const orig = btn.textContent;
            btn.textContent = 'Sending...';
            btn.disabled    = true;
            await new Promise(r => setTimeout(r, 1200));
            btn.textContent = '✓ Message Sent!';
            btn.style.background = 'var(--primary)';
            setTimeout(() => {
                contactForm.reset();
                btn.textContent = orig;
                btn.disabled    = false;
                btn.style.background = '';
            }, 3000);
        });
    }

    // ============================================
    // Scroll progress indicator
    // ============================================
    const bar = document.createElement('div');
    bar.style.cssText = 'position:fixed;top:0;left:0;height:2px;background:var(--primary);z-index:9999;width:0%;transition:width 0.1s;pointer-events:none;';
    document.body.appendChild(bar);
    window.addEventListener('scroll', () => {
        const pct = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
        bar.style.width = pct + '%';
    });

});
