<?php
ob_start(); // Start output buffering

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 1800);
    session_set_cookie_params(1800);
    session_start();
}



// Check if session has expired
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    // Session has expired, destroy it
    session_unset();
    session_destroy();
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Ensure `$current_page` is set to avoid undefined variable errors
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
}

// Check for valid session
if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}

// Retrieve campus from session
$campus = $_SESSION['campus'];

// Define campus logos
$campusLogos = [
    'ALANGILAN' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/alangilan-logo.png',
    'ARASOF-NASUGBU' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/arasof-nasugbu-logo.png',
    'BALAYAN' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png',
    'CSD' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/csd-logo.png',
    'JPLPC-MALVAR' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/jplpc-malvar-logo.png',
    'LEMERY' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png',
    'LIPA' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/lipa-logo.png',
    'LOBO' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png',
    'MABINI' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png',
    'PABLO BORBON' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/pablo-borbon-logo.png',
    'ROSARIO' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png',
    'SAN JUAN' => '/Sustainability-Assessment-Tool-main/assets/images/campuses/batstateu-logo.png'
];

// Default logo
$defaultLogo = '/Sustainability-Assessment-Tool-main/assets/images/sdo/SDO-LOGO.png';
$logoSrc = isset($campusLogos[$campus]) ? $campusLogos[$campus] : $defaultLogo;
?>

<!-- Sidebar -->
<nav class="col-auto col-md-2 min-vh-100 d-flex flex-column sidebar" style="position: sticky; top: 0px; left: 0px; z-index: 1000;">
    <div class="py-3 px-3 text-center">
        <img src="<?= htmlspecialchars($logoSrc) ?>" alt="Campus Logo" id="campusLogo" class="img-fluid mb-2"
            style="max-width: 70%; height: auto;">
        <h2 class="text-white mb-0 fs-6" id="current-date-time"></h2>

        <?php if ($campus): ?>
            <br>
            <h3 class="text-white mb-0 fs-6">
                <?= htmlspecialchars($campus === 'CSD' ? 'Center for Sustainable Development' : $campus) ?>
            </h3>
        <?php else: ?>
            <h3 class="text-white mb-0 fs-6">Campus not set</h3>
        <?php endif; ?>
    </div>

    <ul class="nav nav-pills flex-column mt-3 flex-grow-1" style="overflow: visible; flex-shrink: 0;">
        <?php
        // Define menu items
        $menu_items = [
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/admin-dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/admin_files.php', 'icon' => 'fas fa-file-alt', 'label' => 'Evidences'],
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/admin-offices.php', 'icon' => 'fas fa-building', 'label' => 'Document Requests'],
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/admin-assign.php', 'icon' => 'fas fa-tasks', 'label' => 'Assign SDG Offices'],
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/edit_data/admin_edit.php', 'icon' => 'fas fa-file-pen', 'label' => 'SIS and EIS Data'],
        ];

        // Remove "Evidences" and "Document Requests" if campus is CSD
        if ($campus === 'CSD') {
            $menu_items = array_filter($menu_items, function ($item) {
                return $item['label'] !== 'Evidences' && $item['label'] !== 'Document Requests'&& $item['label'] !== 'Assign SDG Offices' && $item['label'] !== 'SIS and EIS Data';
            });
        }

        // Render menu items
        foreach ($menu_items as $item) {
            if ($item['label'] === 'Dashboard') {
                $is_dashboard_page = (basename($_SERVER['PHP_SELF']) == 'admin-dashboard.php');
                $is_tabulation_page = (basename($_SERVER['PHP_SELF']) == 'tabulation.php');
                $submenu_expanded = false;
                if ($is_tabulation_page || (isset($_GET['show_tab']) && $_GET['show_tab'] == '1')) {
                    $submenu_expanded = true;
                }
                if ($is_dashboard_page || $is_tabulation_page) {
                    echo '<li class="nav-item">';
                    echo '<a href="#dashboardSubmenu" class="nav-link active" data-bs-toggle="collapse" aria-expanded="' . ($submenu_expanded ? 'true' : 'false') . '" onclick="toggleTabulationMenu(event)">';
                    echo '<i class="' . $item['icon'] . ' me-2"></i>';
                    echo '<span class="fs-6">' . $item['label'] . '</span>';
                    echo '<i class="fas fa-chevron-down float-end" style="display:inline;"></i>';
                    echo '</a>';
                    echo '<ul class="collapse list-unstyled' . ($submenu_expanded ? ' show' : '') . '" id="dashboardSubmenu">';
                    echo '<li class="nav-item">';
                    echo '<a href="/Sustainability-Assessment-Tool-main/pages/admin/tabulation.php" class="nav-link submenu-link ' . ($is_tabulation_page ? 'active' : '') . '">';
                    echo '<i class="fas fa-table me-2"></i> Tabulation';
                    echo '</a>';
                    echo '</li>';
                    echo '</ul>';
                    echo '</li>';
                } else {
                    $activeClass = ($current_page == basename($item['link'])) ? 'active' : '';
                    echo '<li class="nav-item">';
                    echo '<a href="' . $item['link'] . '" class="nav-link ' . $activeClass . '">';
                    echo '<i class="' . $item['icon'] . ' me-2"></i>';
                    echo '<span class="fs-6">' . $item['label'] . '</span>';
                    echo '<i class="fas fa-chevron-down float-end" style="display:inline;"></i>';
                    echo '</a>';
                    echo '</li>';
                }
            } else {
                $activeClass = ($current_page == basename($item['link'])) ? 'active' : '';
                echo '<li class="nav-item">
                        <a href="' . $item['link'] . '" class="nav-link ' . $activeClass . '">
                            <i class="' . $item['icon'] . ' me-2"></i>
                            <span class="fs-6">' . $item['label'] . '</span>
                        </a>
                      </li>';
            }
        }

        // Add SDO Accounts or Office Accounts module
        if ($campus === 'CSD') {
            echo '<li class="nav-item">';
            echo '<a href="/Sustainability-Assessment-Tool-main/pages/admin/user_management/sdo_accounts.php" class="nav-link' . ($current_page == 'sdo_accounts.php' ? ' active' : '') . '">';
            echo '<i class="fas fa-users me-2"></i>';
            echo '<span class="fs-6">SDO Accounts</span>';
            echo '</a>';
            echo '</li>';
            
            // Add Lock Edit Data module for CSD
            echo '<li class="nav-item">';
            echo '<a href="/Sustainability-Assessment-Tool-main/pages/admin/lockdata.php" class="nav-link' . ($current_page == 'lockdata.php' ? ' active' : '') . '">';
            echo '<i class="fas fa-lock me-2"></i>';
            echo '<span class="fs-6">Lock Edit Data</span>';
            echo '</a>';
            echo '</li>';
        } else {
            echo '<li class="nav-item">';
            echo '<a href="/Sustainability-Assessment-Tool-main/pages/admin/user_management/office_accounts.php" class="nav-link' . ($current_page == 'office_accounts.php' ? ' active' : '') . '">';
            echo '<i class="fas fa-building-user me-2"></i>';
            echo '<span class="fs-6">Office Accounts</span>';
            echo '</a>';
            echo '</li>';
        }

        // Remaining items
        $remaining_items = [
            ['link' => '/Sustainability-Assessment-Tool-main/pages/admin/sdg_reports/report.php', 'icon' => 'fas fa-print', 'label' => 'Generate Report'],
        ];

        foreach ($remaining_items as $item) {
            // More robust active state checking
            $item_basename = basename($item['link']);
            $current_basename = basename($_SERVER['PHP_SELF']);
            $activeClass = ($current_basename == $item_basename) ? 'active' : '';
            echo '<li class="nav-item">
                    <a href="' . $item['link'] . '" class="nav-link ' . $activeClass . '">
                        <i class="' . $item['icon'] . ' me-2"></i>
                        <span class="fs-6">' . $item['label'] . '</span>
                    </a>
                  </li>';
        }

        // Add Activity Log
        $activity_log_active = ($current_page == 'activitylog.php') ? 'active' : '';
        echo '<li class="nav-item">
                <a href="/Sustainability-Assessment-Tool-main/activitylog.php" class="nav-link ' . $activity_log_active . '">
                    <i class="fas fa-history me-2"></i>
                    <span class="fs-6">Activity Log</span>
                </a>
              </li>';

        // Add User Manual based on campus type
        if ($campus === 'CSD') {
            $usermanual_active = ($current_page == 'csd_usermanual.php') ? 'active' : '';
            echo '<li class="nav-item">
                    <a href="/Sustainability-Assessment-Tool-main/pages/admin/usermanual/csd_usermanual.php" class="nav-link ' . $usermanual_active . '">
                        <i class="fas fa-book me-2"></i>
                        <span class="fs-6">User Manual</span>
                    </a>
                  </li>';
        } else {
            $usermanual_active = ($current_page == 'sdo_usermanual.php') ? 'active' : '';
            echo '<li class="nav-item">
                    <a href="/Sustainability-Assessment-Tool-main/pages/admin/usermanual/sdo_usermanual.php" class="nav-link ' . $usermanual_active . '">
                        <i class="fas fa-book me-2"></i>
                        <span class="fs-6">User Manual</span>
                    </a>
                  </li>';
        }
        ?>

        <li class="nav-item logout-item">
            <a href="#" class="nav-link text-danger logout-link" onclick="confirmLogout(event)">
                <i class="fas fa-sign-out-alt me-2"></i>
                <span class="fs-6">Logout</span>
            </a>
        </li>
    </ul>
</nav>

<link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
<style>
    :root {
        --primary-maroon: #800000;
        --light-maroon: #A52A2A;
        --dark-maroon: #4A0404;
        --accent-gold: #FFD700;
    }

    .sidebar {
        background: linear-gradient(135deg, var(--primary-maroon) 0%, var(--dark-maroon) 100%);
        box-shadow: 3px 0 10px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        width: 250px;
        flex: 0 0 250px;
        position: fixed;
        height: 100vh;
        overflow-y: visible;
        scrollbar-width: none; /* Firefox */
        -ms-overflow-style: none; /* IE and Edge */
        display: flex;
        flex-direction: column;
    }

    .sidebar::-webkit-scrollbar {
        display: none; /* Chrome, Safari, Opera */
    }

    /* Ensure sidebar content fits without scrolling */
    .sidebar .py-3 {
        padding-top: 0.75rem !important;
        padding-bottom: 0.75rem !important;
        flex-shrink: 0;
    }

    .sidebar .nav {
        flex: 1;
        overflow: visible;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        gap: 2px;
        position: relative;
    }

    .sidebar .nav-item {
        padding: 1px 8px;
        margin: 0;
    }

    .sidebar .nav-link {
        color: #ffffff;
        transition: all 0.3s ease;
        border-radius: 8px;
        padding: 8px 15px;
        margin: 1px 0;
        font-weight: 500;
        position: relative;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        font-size: 0.95rem;
        line-height: 1.3;
    }

    #current-date-time {
        font-size: 0.75rem !important;
        opacity: 0.9;
        letter-spacing: 0.5px;
        color: rgba(255, 255, 255, 0.9);
        margin-top: 5px;
        margin-bottom: 5px;
    }

    .sidebar .nav-link:before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: var(--accent-gold);
        transform: scaleY(0);
        transition: transform 0.2s;
    }

    .sidebar .nav-link:hover:before,
    .sidebar .nav-link.active:before {
        transform: scaleY(1);
    }

    .sidebar .nav-link.active {
        background: rgba(255, 255, 255, 0.1);
        color: var(--accent-gold);
    }

    .sidebar .nav-link i {
        width: 20px;
        text-align: center;
        margin-right: 8px;
        font-size: 1rem;
    }

    .logout-link {
        border: 1px solid rgba(255, 255, 255, 0.2);
        margin-top: auto;
        margin-bottom: 25px;
        position: sticky;
        bottom: 0;
        background: linear-gradient(135deg, var(--primary-maroon) 0%, var(--dark-maroon) 100%);
        z-index: 10;
        border-radius: 12px;
        color: #FF6B8A !important;
        font-weight: 600;
        padding: 12px 15px;
        transition: all 0.3s ease;
    }

    .logout-link:hover {
        background: linear-gradient(135deg, var(--dark-maroon) 0%, var(--primary-maroon) 100%) !important;
        border-color: rgba(255, 107, 138, 0.3);
        color: #FF8FA3 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(255, 107, 138, 0.2);
    }

    /* Ensure proper content distribution */
    .sidebar > div:first-child {
        flex-shrink: 0;
        min-height: auto;
    }

    .sidebar .nav-pills {
        flex: 1;
        min-height: 0;
        overflow: visible;
    }

    .sidebar .nav-item.mt-auto {
        margin-top: auto !important;
        flex-shrink: 0;
    }
    
    .logout-item {
        margin-top: auto !important;
        flex-shrink: 0;
        position: sticky;
        bottom: 0;
        background: transparent;
        z-index: 10;
        padding: 10px 15px;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .sidebar {
            width: 200px;
            flex: 0 0 200px;
        }

        .sidebar .nav-link {
            padding: 10px 12px;
            font-size: 0.9rem;
        }
    }

    @media (max-width: 576px) {
        .sidebar {
            width: 60px;
            flex: 0 0 60px;
        }

        .sidebar .nav-link span,
        #current-date-time {
            display: none;
        }

        .sidebar .nav-link i {
            margin: 0;
            font-size: 1.2rem;
        }

        .sidebar img {
            max-width: 90%;
        }
    }

    .image-container {
        position: relative;
        min-height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .image-placeholder {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 0, 0, 0.05);
        border-radius: 8px;
    }

    .image-container img {
        transition: opacity 0.3s ease;
        opacity: 0;
    }

    .image-container img.loaded {
        opacity: 1;
    }

    .hover-image:hover .image-container {
        transform: scale(1.1);
    }

    /* Logout Modal Styles */
    .logout-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        justify-content: center;
        align-items: center;
    }

    .logout-modal-content {
        background-color: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        max-width: 400px;
        width: 90%;
        text-align: center;
    }

    .logout-modal-buttons {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 20px;
    }

    .logout-modal-buttons button {
        padding: 8px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .logout-modal-buttons .confirm-btn {
        background-color: #dc3545;
        color: white;
    }

    .logout-modal-buttons .cancel-btn {
        background-color: #6c757d;
        color: white;
    }

    .logout-modal-buttons button:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    .sidebar .submenu-link {
        padding-left: 3rem !important;
        font-size: 0.9em !important;
    }

    .sidebar .submenu-link.active {
        background: rgba(255, 255, 255, 0.2) !important;
    }

    .sidebar .nav-link .fa-chevron-down {
        transition: transform 0.3s ease;
    }

    .sidebar .nav-link[aria-expanded="true"] .fa-chevron-down {
        transform: rotate(180deg);
    }
</style>

<!-- Logout Modal -->
<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <h4>Confirm Logout</h4>
        <p>Are you sure you want to log out?</p>
        <div class="logout-modal-buttons">
            <button class="confirm-btn" onclick="performLogout()">Yes, Logout</button>
            <button class="cancel-btn" onclick="closeLogoutModal()">Cancel</button>
        </div>
    </div>
</div>

<script src="../../javascript/currentTimeDay.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // For mobile: Show submenu on hover for small screens
        if (window.innerWidth <= 576) {
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.addEventListener('mouseenter', function () {
                    if (window.innerWidth <= 576) {
                        this.classList.add('hovered');
                    }
                });
                item.addEventListener('mouseleave', function () {
                    if (window.innerWidth <= 576) {
                        this.classList.remove('hovered');
                    }
                });
            });
        }
    });

    function hidePlaceholder(img) {
        const container = img.parentElement;
        const placeholder = container.querySelector('.image-placeholder');
        
        if (placeholder) {
            img.classList.add('loaded');
            placeholder.style.display = 'none';
        }
    }

    // Preload images
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('.image-container img[loading="lazy"]');
        images.forEach(img => {
            const preloadImg = new Image();
            preloadImg.src = img.src;
        });
    });

    function updateDateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        };
        document.getElementById('current-date-time').textContent = now.toLocaleDateString('en-US', options);
    }

    // Update immediately and then every second
    updateDateTime();
    setInterval(updateDateTime, 1000);

    function confirmLogout(event) {
        event.preventDefault();
        document.getElementById('logoutModal').style.display = 'flex';
    }

    function closeLogoutModal() {
        document.getElementById('logoutModal').style.display = 'none';
    }

    function performLogout() {
        // Close the modal
        closeLogoutModal();
        
        // Send a request to destroy the session
        fetch('/Sustainability-Assessment-Tool-main/process/logout/logout_admin.php', {
            method: 'POST',
            credentials: 'same-origin'
        })
        .then(response => {
            // Clear any local storage or session storage if needed
            localStorage.clear();
            sessionStorage.clear();
            
            // Redirect to index page
            window.location.href = '/Sustainability-Assessment-Tool-main/index.php';
        })
        .catch(error => {
            console.error('Logout error:', error);
            // Still redirect even if there's an error
            window.location.href = '/Sustainability-Assessment-Tool-main/index.php';
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('logoutModal');
        if (event.target === modal) {
            closeLogoutModal();
        }
    }

    function toggleTabulationMenu(e) {
        e.preventDefault();
        const url = new URL(window.location.href);
        if (!url.searchParams.has('show_tab')) {
            url.searchParams.set('show_tab', '1');
            window.location.href = url.toString();
        } else {
            url.searchParams.delete('show_tab');
            window.location.href = url.pathname;
        }
    }
</script>
<?php ob_end_flush(); ?>