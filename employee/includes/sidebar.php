<?php
if (!isset($active_page)) {
    $active_page = '';
}
?>
<div class="dashboard-container">
    <aside class="sidebar">
        <nav class="sidebar-nav" id="sidebarNav">
            <div class="sidebar-nav-item">
                <a href="dashboard.php" class="sidebar-nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </div>
            <div class="sidebar-nav-item">
                <a href="my_attendance.php" class="sidebar-nav-link <?php echo $active_page === 'attendance' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    <span>My Attendance</span>
                </a>
            </div>
            <div class="sidebar-nav-item">
                <a href="leave_apply.php" class="sidebar-nav-link <?php echo $active_page === 'leave_apply' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Apply Leave</span>
                </a>
            </div>
            <div class="sidebar-nav-item">
                <a href="leave_status.php" class="sidebar-nav-link <?php echo $active_page === 'leave_status' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Leave Status</span>
                </a>
            </div>
            <div class="sidebar-nav-item">
                <a href="payslips.php" class="sidebar-nav-link <?php echo $active_page === 'payslips' ? 'active' : ''; ?>">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Payslips</span>
                </a>
            </div>
            <div class="sidebar-nav-item mt-auto">
                <a href="../logout.php" class="sidebar-nav-link text-danger" id="logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>
        <div class="sidebar-header" id="sidebarHeader">
            <a href="dashboard.php" class="sidebar-logo">
                <i class="fas fa-briefcase"></i>
                <span>PayrollMS</span>
            </a>
        </div>
    </aside>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle logout confirmation
        const logoutLink = document.getElementById('logout-link');
        if (logoutLink) {
            logoutLink.addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    window.location.href = this.href;
                }
            });
        }

        // Handle mobile menu toggle
        const menuToggle = document.createElement('button');
        menuToggle.className = 'menu-toggle';
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
        document.body.appendChild(menuToggle);

        menuToggle.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('show');
        });

        // Handle scroll animation
        const sidebarNav = document.getElementById('sidebarNav');
        const sidebarHeader = document.getElementById('sidebarHeader');
        const logo = document.querySelector('.sidebar-logo');
        const logoIcon = logo.querySelector('i');

        let lastScrollTop = 0;
        let scrollTimeout;

        sidebarNav.addEventListener('scroll', function() {
            const scrollTop = this.scrollTop;
            const scrollDiff = scrollTop - lastScrollTop;
            
            // Update CSS variable for scroll offset
            document.documentElement.style.setProperty('--scroll-offset', `${-scrollTop}px`);

            // Add animation class based on scroll direction
            if (scrollDiff > 0) {
                sidebarHeader.classList.add('scrolling-down');
                logo.classList.add('scrolling-down');
            } else if (scrollDiff < 0) {
                sidebarHeader.classList.add('scrolling-up');
                logo.classList.add('scrolling-up');
            }

            // Rotate logo icon
            logoIcon.style.transform = `rotate(${scrollTop / 2}deg)`;

            lastScrollTop = scrollTop;

            // Remove animation classes after scroll stops
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                sidebarHeader.classList.remove('scrolling-down', 'scrolling-up');
                logo.classList.remove('scrolling-down', 'scrolling-up');
            }, 150);
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.menu-toggle');
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !toggle.contains(e.target) && 
                sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
    });
    </script>

    <style>
    .menu-toggle {
        display: none;
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        border-radius: 25px;
        background: var(--primary-color);
        color: white;
        border: none;
        cursor: pointer;
        z-index: 1000;
        box-shadow: var(--shadow-lg);
    }

    .menu-toggle i {
        font-size: 1.25rem;
    }

    @media (max-width: 768px) {
        .menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }

    .mt-auto {
        margin-top: auto !important;
    }

    .text-danger {
        color: var(--danger-color) !important;
    }

    .text-danger:hover {
        background: rgba(239, 68, 68, 0.1) !important;
        color: var(--danger-color) !important;
    }

    /* Scroll Animation Styles */
    .sidebar-header {
        transition: transform 0.3s ease;
    }

    .sidebar-logo {
        transition: all 0.3s ease;
    }

    .sidebar-logo i {
        transition: transform 0.3s ease;
    }

    .scrolling-down {
        transform: translateY(-100%);
    }

    .scrolling-up {
        transform: translateY(0);
    }

    @media (max-width: 768px) {
        .scrolling-down,
        .scrolling-up {
            transform: none;
        }
    }
    </style>
</div> 