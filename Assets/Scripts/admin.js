 const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const overlay = document.getElementById('overlay');
        const navLinks = document.querySelectorAll('.nav-link');
        const pageTitle = document.getElementById('pageTitle');

        // Toggle sidebar
        hamburger.addEventListener('click', () => {
            const isMobile = window.innerWidth <= 768;
            
            if (isMobile) {
                sidebar.classList.toggle('visible');
                overlay.classList.toggle('active');
            } else {
                sidebar.classList.toggle('hidden');
                mainContent.classList.toggle('expanded');
            }
        });

        // Close sidebar when clicking overlay
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('visible');
            overlay.classList.remove('active');
        });

        // Handle responsive behavior
        window.addEventListener('resize', () => {
            const isMobile = window.innerWidth <= 768;
            
            if (!isMobile) {
                sidebar.classList.remove('visible');
                overlay.classList.remove('active');
            }
        });

        // Navigation functionality
        navLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Remove active class from all links
                navLinks.forEach(l => l.classList.remove('active'));
                
                // Add active class to clicked link
                link.classList.add('active');
                
                // Get section name
                const section = link.getAttribute('data-section');
                
                // Update page title
                const linkText = link.textContent.trim();
                pageTitle.textContent = linkText;
                
                // Hide all content sections
                const allSections = document.querySelectorAll('[id$="-content"]');
                allSections.forEach(section => {
                    section.style.display = 'none';
                });
                
                // Show selected section
                const targetSection = document.getElementById(section + '-content');
                if (targetSection) {
                    targetSection.style.display = 'block';
                }
                
                // Close sidebar on mobile after selection
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('visible');
                    overlay.classList.remove('active');
                }
            });
        });

        // Add some interactive hover effects
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0) scale(1)';
            });
        });