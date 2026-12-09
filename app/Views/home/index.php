
    <!-- Professional Navigation Bar -->
    <header class="site-header">
        <div class="header-container">
            <a href="<?= e(url('/')) ?>" class="logo">
                <span class="logo-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
                    </svg>
                </span>
                Home<span>Fix</span>
            </a>

            <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Open menu" aria-controls="siteNavMenu" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>

            <nav class="site-nav">
                <ul class="nav-menu" id="siteNavMenu">
                    <li><a href="#services" class="nav-link">Services</a></li>
                    <li><a href="#how-it-works" class="nav-link">How It Works</a></li>
                    <li><a href="#why-homefix" class="nav-link">Why Choose Us</a></li>
                    <li><a href="<?= e(url('/technician/signup')) ?>" class="nav-link">Join as Technician</a></li>
                </ul>
            </nav>

            <div class="header-actions">
                <a href="<?= e(url('/select-role')) ?>" class="btn btn-outline btn-sm">Sign In</a>
                <a href="<?= e(url('/customer/signup')) ?>" class="btn btn-primary btn-sm">Request Service</a>
                <a href="<?= e(url('/admin/login')) ?>" class="btn btn-outline-primary btn-sm" title="Admin Portal" style="padding: 7px 10px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    <!-- Large Hero Section -->
    <section class="hero-section">
        <div class="hero-container">
            <div class="hero-content">
                <div class="hero-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                    </svg>
                    Certified & Trusted Technicians
                </div>
                <h1 class="hero-title">Find Trusted Professionals for Every <span>Home Repair</span></h1>
                <p class="hero-desc">
                    Connect with skilled technicians, compare offers, and book the right professional for your home maintenance with confidence and guaranteed quality.
                </p>

                <!-- Prominent Service Search -->
                <div class="hero-search-box">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5A6D85" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left:8px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="serviceSearchInput" class="hero-search-input" placeholder="What do you need help with? (e.g. Plumbing, AC, Electrical...)" autocomplete="off">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="filterServicesFromHero()">Search</button>
                </div>

                <div class="hero-quick-tags">
                    <span>Popular:</span>
                    <a href="#services" class="hero-tag-link" onclick="quickSelectCategory('Plumbing')">Plumbing</a>
                    <a href="#services" class="hero-tag-link" onclick="quickSelectCategory('Electrical')">Electrical</a>
                    <a href="#services" class="hero-tag-link" onclick="quickSelectCategory('HVAC')">HVAC & AC</a>
                    <a href="#services" class="hero-tag-link" onclick="quickSelectCategory('Painting')">Painting</a>
                    <a href="#services" class="hero-tag-link" onclick="quickSelectCategory('Carpentry')">Carpentry</a>
                </div>
            </div>

            <div class="hero-image-wrapper">
                <div class="hero-image-card">
                    <img src="<?= e(asset('images/hero-technician.jpg')) ?>" alt="Professional HomeFix Technician">
                </div>
                <div class="hero-floating-stat">
                    <div class="floating-icon accent">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="floating-text-num">4.9 / 5.0</div>
                        <div class="floating-text-lbl">Customer Satisfaction</div>
                    </div>
                </div>

                <div class="hero-floating-stat-top">
                    <div class="floating-icon success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="floating-text-num">100% Verified</div>
                        <div class="floating-text-lbl">Skilled Specialists</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Service Categories Section -->
    <section class="section" id="services">
        <div class="section-container">
            <div class="section-header">
                <div class="section-kicker">Our Expertise</div>
                <h2 class="section-heading">Popular Service Categories</h2>
                <p class="section-subheading">Choose from our top-rated service specialties delivered by vetted local professionals.</p>
            </div>

            <div class="services-grid" id="servicesGrid">
                <!-- Plumbing -->
                <div class="service-card" data-category="Plumbing">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12h5a2 2 0 0 0 2-2V7a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v3a2 2 0 0 0 2 2h5"></path>
                            <path d="M12 5V2"></path>
                            <path d="M12 17v5"></path>
                            <circle cx="12" cy="14" r="3"></circle>
                        </svg>
                    </div>
                    <h3 class="service-card-title">Plumbing</h3>
                    <p class="service-card-desc">Leak repairs, pipe installations, drain cleaning, water heaters, faucets, and bathroom fittings.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>

                <!-- Electrical -->
                <div class="service-card" data-category="Electrical">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                        </svg>
                    </div>
                    <h3 class="service-card-title">Electrical Repairs</h3>
                    <p class="service-card-desc">Wiring, circuit breaker panels, lighting, ceiling fans, switches, and electrical troubleshooting.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>

                <!-- HVAC (Heating & Cooling) -->
                <div class="service-card" data-category="HVAC">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2"></path>
                        </svg>
                    </div>
                    <h3 class="service-card-title">Air Conditioning & HVAC</h3>
                    <p class="service-card-desc">AC servicing, refrigerant recharge, compressor repair, thermostat setup, and duct inspection.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>

                <!-- Carpentry -->
                <div class="service-card" data-category="Carpentry">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <h3 class="service-card-title">Carpentry</h3>
                    <p class="service-card-desc">Custom cabinetry, furniture repair, door locks, door/window frame adjustments, and woodwork.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>

                <!-- Painting -->
                <div class="service-card" data-category="Painting">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18.37 2.63L14 7l-1.59-1.59a2 2 0 0 0-2.82 0L8 7l9 9 1.59-1.59a2 2 0 0 0 0-2.82L17 10l4.37-4.37a2.12 2.12 0 1 0-3-3z"></path>
                            <path d="M9 8c-2 3-4 3.5-7 4l8 8c1.5-3 2-5 4-7"></path>
                            <path d="M14.5 17.5L4.5 7.5"></path>
                        </svg>
                    </div>
                    <h3 class="service-card-title">Painting</h3>
                    <p class="service-card-desc">Interior & exterior wall painting, drywall plastering, wallpaper installation, and surface finishes.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>

                <!-- General Maintenance -->
                <div class="service-card" data-category="General Maintenance">
                    <div class="service-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <h3 class="service-card-title">General Maintenance</h3>
                    <p class="service-card-desc">Home appliance repair, fixture replacements, general handyman tasks, and routine upkeep.</p>
                    <a href="<?= e(url('/customer/login')) ?>" class="service-card-link">Request Service &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="section" id="how-it-works" style="background-color: var(--bg-surface);">
        <div class="section-container">
            <div class="section-header">
                <div class="section-kicker">Simple 3-Step Process</div>
                <h2 class="section-heading">How HomeFix Works</h2>
                <p class="section-subheading">From reporting your home issue to a seamless fix in three straightforward steps.</p>
            </div>

            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">1</div>
                    <h3 class="step-title">Submit Your Request</h3>
                    <p class="step-desc">Describe your repair needs, select your service category, and submit the request directly through your customer dashboard.</p>
                </div>

                <div class="step-card">
                    <div class="step-num">2</div>
                    <h3 class="step-title">Matched with Specialists</h3>
                    <p class="step-desc">Certified local technicians in your specialty review your request, accept the job, and coordinate directly with you.</p>
                </div>

                <div class="step-card">
                    <div class="step-num">3</div>
                    <h3 class="step-title">Get It Fixed Reliably</h3>
                    <p class="step-desc">The technician completes the job professionally and efficiently. Track status updates and request history in real time.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us / Trust Badges Section -->
    <section class="section benefits-section" id="why-homefix">
        <div class="section-container">
            <div class="section-header">
                <div class="section-kicker">Quality & Trust</div>
                <h2 class="section-heading">Why Homeowners Trust HomeFix</h2>
                <p class="section-subheading">Built on reliability, verified expertise, and a dedication to stress-free maintenance.</p>
            </div>

            <div class="benefits-grid">
                <div class="benefit-card">
                    <div class="benefit-icon blue">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <h4 class="benefit-title">Verified Technicians</h4>
                    <p class="benefit-desc">Every technician is registered with verified specialty skills and credentials.</p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon orange">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <h4 class="benefit-title">Fast Response Time</h4>
                    <p class="benefit-desc">Prompt reviews and quick technician response times for your urgent repair needs.</p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon green">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </div>
                    <h4 class="benefit-title">Transparent Management</h4>
                    <p class="benefit-desc">Track every request from pending to accepted and completed on your personal dashboard.</p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon navy">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <h4 class="benefit-title">Dedicated Support</h4>
                    <p class="benefit-desc">Our administrative team oversees platform operations and ensures top service delivery.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Dual Call to Action Section -->
    <section class="section">
        <div class="section-container">
            <div class="cta-dual-grid">
                <!-- For Customers -->
                <div class="cta-box cta-box-customer">
                    <h3>Need a Repair in Your Home?</h3>
                    <p>Submit your repair request in under 2 minutes and let verified local specialists handle the rest.</p>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <a href="<?= e(url('/customer/signup')) ?>" class="btn btn-accent">Request a Service</a>
                        <a href="<?= e(url('/customer/login')) ?>" class="btn btn-outline" style="border-color: rgba(255,255,255,0.4); color: #fff;">Customer Login</a>
                    </div>
                </div>

                <!-- For Technicians -->
                <div class="cta-box cta-box-technician">
                    <h3>Are You a Skilled Technician?</h3>
                    <p>Grow your client base, browse available jobs matching your trade, and manage repair work with ease.</p>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <a href="<?= e(url('/technician/signup')) ?>" class="btn btn-primary" style="background:#2563EB;">Join as Technician</a>
                        <a href="<?= e(url('/technician/login')) ?>" class="btn btn-outline" style="border-color: rgba(255,255,255,0.3); color: #fff;">Technician Login</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Professional Footer -->
    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-top">
                <div class="footer-brand">
                    <div class="logo">
                        <span class="logo-badge-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
                            </svg>
                        </span>
                        Home<span style="color:var(--accent);">Fix</span>
                    </div>
                    <p>The premier home-services marketplace connecting homeowners with certified technicians for quality maintenance and repairs.</p>
                </div>

                <div>
                    <h4 class="footer-col-title">Services</h4>
                    <ul class="footer-links">
                        <li><a href="#services" onclick="quickSelectCategory('Plumbing')">Plumbing</a></li>
                        <li><a href="#services" onclick="quickSelectCategory('Electrical')">Electrical Repairs</a></li>
                        <li><a href="#services" onclick="quickSelectCategory('HVAC')">Air Conditioning</a></li>
                        <li><a href="#services" onclick="quickSelectCategory('Carpentry')">Carpentry & Woodwork</a></li>
                        <li><a href="#services" onclick="quickSelectCategory('Painting')">Painting & Decor</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="footer-col-title">User Portals</h4>
                    <ul class="footer-links">
                        <li><a href="<?= e(url('/customer/login')) ?>">Customer Login</a></li>
                        <li><a href="<?= e(url('/customer/signup')) ?>">Customer Sign Up</a></li>
                        <li><a href="<?= e(url('/technician/login')) ?>">Technician Login</a></li>
                        <li><a href="<?= e(url('/technician/signup')) ?>">Technician Registration</a></li>
                        <li><a href="<?= e(url('/admin/login')) ?>">Admin Portal</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="footer-col-title">About HomeFix</h4>
                    <ul class="footer-links">
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#why-homefix">Why Choose Us</a></li>
                        <li><a href="<?= e(url('/select-role')) ?>">Account Selection</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <div>&copy; <?= date('Y') ?> HomeFix Technologies. All rights reserved.</div>
                <div style="display:flex; gap:16px;">
                    <a href="<?= e(url('/select-role')) ?>">Portal Directory</a>
                    <span>&middot;</span>
                    <a href="<?= e(url('/admin/login')) ?>">Administrator Access</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Interactive Client-side Script -->
    <script>
        function filterServicesFromHero() {
            const input = document.getElementById('serviceSearchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('#servicesGrid .service-card');
            let found = false;

            cards.forEach(card => {
                const category = card.getAttribute('data-category').toLowerCase();
                const text = card.textContent.toLowerCase();
                if (!input || category.includes(input) || text.includes(input)) {
                    card.style.display = 'flex';
                    found = true;
                } else {
                    card.style.display = 'none';
                }
            });

            const servicesSection = document.getElementById('services');
            if (servicesSection) {
                servicesSection.scrollIntoView({ behavior: 'smooth' });
            }
        }

        function quickSelectCategory(cat) {
            document.getElementById('serviceSearchInput').value = cat;
            filterServicesFromHero();
        }

        // Mobile navigation toggle (below 768px the nav menu is hidden by default)
        (function () {
            const toggle = document.getElementById('mobileNavToggle');
            const menu = document.getElementById('siteNavMenu');
            toggle.addEventListener('click', function () {
                const open = menu.classList.toggle('open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            menu.addEventListener('click', function (e) {
                if (e.target.closest('a')) {
                    menu.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        })();

        document.getElementById('serviceSearchInput').addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                filterServicesFromHero();
            }
        });
    </script>
