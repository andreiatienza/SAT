<?php
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

require_once '../../process/server/conn.php';

// Define campus logos
$campusLogos = [
    'ALANGILAN' => '../../assets/images/campuses/alangilan-logo.png',
    'ARASOF-NASUGBU' => '../../assets/images/campuses/arasof-nasugbu-logo.png',
    'BALAYAN' => '../../assets/images/campuses/batstateu-logo.png',
    'CSD' => '../../assets/images/campuses/csd-logo.png',
    'JPLPC-MALVAR' => '../../assets/images/campuses/jplpc-malvar-logo.png',
    'LEMERY' => '../../assets/images/campuses/batstateu-logo.png',
    'LIPA' => '../../assets/images/campuses/lipa-logo.png',
    'LOBO' => '../../assets/images/campuses/batstateu-logo.png',
    'MABINI' => '../../assets/images/campuses/batstateu-logo.png',
    'PABLO BORBON' => '../../assets/images/campuses/pablo-borbon-logo.png',
    'ROSARIO' => '../../assets/images/campuses/batstateu-logo.png',
    'SAN JUAN' => '../../assets/images/campuses/batstateu-logo.png'
];

// Default logo
$defaultLogo = '../../assets/images/sdo/sdo-logo.png';
$logoSrc = isset($campusLogos[$_SESSION['campus']]) ? $campusLogos[$_SESSION['campus']] : $defaultLogo;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Office Dashboard | SDG Indicators</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-hover: #1d4ed8;
            --secondary-color: #64748b;
            --accent-color: #0ea5e9;
            --light-bg: #f1f5f9;
            --dark-text: #1e293b;
            --light-text: #f8fafc;
            --border-radius: 12px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--dark-text);
            line-height: 1.6;
            padding-bottom: 2rem;
        }

        /* Header styling */
        header.navbar {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 0.75rem 1.5rem;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
        }

        .navbar-brand img {
            height: 40px;
            width: auto;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            text-align: right;
            line-height: 1.2;
        }

        .user-name {
            display: block;
            font-weight: 600;
            color: var(--dark-text);
        }

        .user-campus {
            font-size: 0.85rem;
            color: var(--secondary-color);
        }

        .btn-logout {
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            border: 1px solid #ef4444;
            color: #ef4444;
            background: transparent;
        }

        .btn-logout:hover {
            background-color: #fee2e2;
        }

        /* Main content styling */
        main.container {
            padding: 1.5rem;
            max-width: 1280px;
        }

        .note {
            background-color: #e0f2fe;
            border-left: 4px solid var(--accent-color);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .note i {
            font-size: 1.2rem;
            min-width: 24px;
        }

        /* Card styling */
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            transition: var(--transition);
            animation: fadeIn 0.5s ease-out forwards;
            animation-delay: calc(var(--animation-order) * 0.1s);
            opacity: 0;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .card-img-top {
            height: 140px;
            object-fit: cover;
            transition: var(--transition);
        }

        .card-body {
            padding: 1.25rem;
        }

        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--dark-text);
            display: -webkit-box;
            
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-text {
            color: var(--secondary-color);
            font-size: 0.95rem;
            display: -webkit-box;
            
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 4.5rem;
        }

        .card-footer {
            background-color: white;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: var(--border-radius);
            padding: 0.6rem 1rem;
            transition: var(--transition);
            width: 100%;
            font-weight: 500;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-2px);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            max-width: 500px;
            margin: 0 auto;
        }

        .check-indicator {
            width: 120px;
            height: 120px;
            object-fit: contain;
            opacity: 0.8;
            margin-bottom: 1.5rem;
        }

        .btn-update {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: var(--transition);
            cursor: pointer;
        }

        .btn-update:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Toast styling */
        .toast-container {
            z-index: 1060;
        }

        .toast {
            color: white;
            border-radius: var(--border-radius);
            padding: 0.25rem;
        }

        .bg-success {
            background-color: #10b981 !important;
        }

        .bg-info {
            background-color: #0ea5e9 !important;
        }

        .bg-danger {
            background-color: #ef4444 !important;
        }

        .toast-body {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
        }

        /* Responsive styles */
        @media (max-width: 768px) {
            .navbar-brand span {
                font-size: 0.9rem;
            }
            
            .card-container {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }

        @media (max-width: 576px) {
            .navbar {
                padding: 0.5rem 1rem;
            }
            
            .navbar-brand img {
                height: 32px;
            }
            
            .navbar-brand span {
                font-size: 0.8rem;
            }
            
            .user-name {
                font-size: 0.85rem;
            }
            
            .user-campus {
                font-size: 0.75rem;
            }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand">
                <img src="<?php echo htmlspecialchars($logoSrc); ?>" alt="Campus Logo">
                <span>Office SDG Indicators Dashboard</span>
            </a>
            <div class="header-actions">
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['office_role']); ?></span>
                    <span class="user-campus"><?php echo htmlspecialchars($_SESSION['campus']); ?></span>
                </div>
                <div class="d-flex align-items-center">
                    <a href="/Sustainability-Assessment-Tool-main/assets/SAT2-BSU-USER-MANUAL.pdf" download class="btn btn-warning fw-semibold d-flex align-items-center" style="color:#000;">
                        <i class="fas fa-download me-2"></i> User Manual
                    </a>
                </div>
                <a href="../../process/logout/logout_office.php" class="btn-logout" id="logoutBtn">
                    <i class="fa-solid fa-right-from-bracket me-1"></i>
                    <span class="d-none d-sm-inline">Logout</span>
                </a>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="container">
        <div class="note">
            <i class="fas fa-info-circle text-primary"></i>
            <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['office_role']); ?></strong> from
                <strong><?php echo htmlspecialchars($_SESSION['campus']); ?></strong>! Click on an SDG to view and
                respond to the assigned indicators.</span>
        </div>
        
        <div class="card-container">
            <?php
            $office_role = mysqli_real_escape_string($conn, $_SESSION['office_role']);
            $campus = mysqli_real_escape_string($conn, $_SESSION['campus']);
            $sdg_query = "SELECT sdg_ID, sdg_name, sdg_img FROM tb_sdgs";
            $sdg_result = mysqli_query($conn, $sdg_query);

            if ($sdg_result && mysqli_num_rows($sdg_result) > 0) {
                $animationOrder = 0;
                $hasIndicators = false;

                while ($sdg = mysqli_fetch_assoc($sdg_result)) {
                    $indicator_query = "SELECT DISTINCT
                        tb_saved_indicators.saved_indicators, 
                        tb_subindicators.file_name 
                    FROM tb_saved_indicators
                    JOIN tb_subindicators ON tb_saved_indicators.saved_indicators = tb_subindicators.subindicator_desc 
                    JOIN tb_saved_office ON tb_saved_indicators.saved_officeID = tb_saved_office.saved_officeID 
                    WHERE 
                        tb_saved_office.saved_offices = ? 
                        AND tb_saved_office.sdg_ID = ? 
                        AND tb_saved_office.campus = ? 
                        AND tb_saved_indicators.isSubmitted = 0";

                    $stmt = mysqli_prepare($conn, $indicator_query);
                    mysqli_stmt_bind_param($stmt, "sis", $office_role, $sdg['sdg_ID'], $campus);
                    mysqli_stmt_execute($stmt);
                    $indicator_result = mysqli_stmt_get_result($stmt);

                    if ($indicator_result && mysqli_num_rows($indicator_result) > 0) {
                        $hasIndicators = true;
                        $indicators = array();

                        while ($indicator = mysqli_fetch_assoc($indicator_result)) {
                            // Extract indicator number for sorting and URL
                            $indicatorNumber = "";
                            $indicatorFolder = "";
                            if (preg_match('/^(\d+)\.(\d+)\.(\d+)/', $indicator['saved_indicators'], $matches)) {
                                $indicatorNumber = "{$matches[1]}.{$matches[2]}.{$matches[3]}";
                                $indicatorFolder = "{$matches[1]}.{$matches[2]}";
                            }

                            $sdgId = $sdg['sdg_ID'];
                            // Override for specific indicators
                            if ($indicator['saved_indicators'] === '7.3.2.1 (Electricity Consumption)') {
                                $formPath = "../../components/forms/sdgs/indicators/SDG7/7.3/7.3.2.1.php";
                            } elseif ($indicator['saved_indicators'] === '7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)') {
                                $formPath = "../../components/forms/sdgs/indicators/SDG7/7.3/7.3.2.2.php";
                            } else {
                                $formPath = "../../components/forms/sdgs/indicators/SDG{$sdgId}/{$indicatorFolder}/{$indicatorNumber}.php";
                            }

                            $indicators[] = array(
                                'indicator_number' => $indicatorNumber,
                                'saved_indicators' => $indicator['saved_indicators'],
                                'form_url' => $formPath,
                                'sdg_id' => $sdg['sdg_ID'],
                                'sdg_name' => $sdg['sdg_name']
                            );
                        }

                        // Sort indicators by their numeric part
                        usort($indicators, function ($a, $b) {
                            return version_compare($a['indicator_number'], $b['indicator_number']);
                        });

                        // Display sorted indicators
                        foreach ($indicators as $indicator) {
                            ?>
                            <div class="card" data-sdg="<?php echo htmlspecialchars($indicator['sdg_name']); ?>" data-status="active"
                                style="--animation-order: <?php echo $animationOrder; ?>">
                                <div class="card-img-link">
                                    <img src="../../assets/images/sdg-icons/E_SDG_inverted_CMYK-<?php echo str_pad($indicator['sdg_id'], 2, '0', STR_PAD_LEFT); ?>.jpg"
                                        class="card-img-top" alt="<?php echo htmlspecialchars($indicator['sdg_name']); ?>"
                                        loading="lazy">
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title sdg-title"
                                        data-sdg-id="<?php echo htmlspecialchars($indicator['sdg_id']); ?>">
                                        <?php echo htmlspecialchars($indicator['sdg_name']); ?>
                                    </h5>
                                    <p class="card-text"><?php echo htmlspecialchars($indicator['saved_indicators']); ?></p>
                                </div>
                                <div class="card-footer">
                                    <a href="<?php echo $indicator['form_url']; ?>" class="btn btn-primary">
                                        <i class="fas fa-pen me-2"></i> Respond
                                    </a>
                                </div>
                            </div>
                            <?php
                            $animationOrder++;
                        }
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            if (!isset($hasIndicators) || !$hasIndicators) {
                echo '</div>'; // Close card-container
                echo '<div class="empty-state">';
                echo '<img src="../../assets/images/check.png" alt="No Indicators" class="check-indicator">';
                echo '<h3 class="text-muted">No SDGs Assigned</h3>';
                echo '<p class="text-secondary">Your office currently has no Sustainable Development Goals indicators assigned.</p>';
                echo '<button class="btn-update mt-3" id="checkUpdatesBtn"><i class="fas fa-sync-alt me-2"></i>Check for Updates</button>';
                echo '</div>';
            } else {
                echo '</div>'; // Close card-container
            }
            ?>
    </main>
    
    <!-- Toast Notifications Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="logoutModalLabel">Confirm Logout</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            Are you sure you want to logout?
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <a href="../../process/logout/logout_office.php" class="btn btn-danger" id="confirmLogoutBtn">Logout</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap JS and Dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showToast(message, type = 'info') {
            const toastContainer = document.querySelector('.toast-container');
            const toast = document.createElement('div');
            toast.className = `toast align-items-center border-0 bg-${type}`;
            toast.setAttribute('role', 'alert');
            toast.innerHTML = `
                 <div class="d-flex">
                     <div class="toast-body">
                         <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>${message}
                     </div>
                     <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                 </div>
             `;
            toastContainer.appendChild(toast);
            new bootstrap.Toast(toast, { animation: true, autohide: true, delay: 3000 }).show();
            toast.addEventListener('hidden.bs.toast', () => toast.remove());
        }

        document.getElementById('checkUpdatesBtn')?.addEventListener('click', function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Checking...';

            let lastIndicatorCount = localStorage.getItem('lastIndicatorCount') || 0;

            fetch('../../pages/office/check_updates.php')
                .then(response => response.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Check for Updates';

                    if (data.success) {
                        if (data.count > lastIndicatorCount) {
                            showToast('New indicators found! Refreshing...', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showToast('No new indicators found.', 'info');
                        }
                        localStorage.setItem('lastIndicatorCount', data.count);
                    } else {
                        showToast('Failed to check updates.', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Check for Updates';
                    showToast('Failed to check updates.', 'danger');
                });
        });

        // Logout confirmation modal
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutModal'));
            logoutModal.show();
        });

        // Add subtle hover effect to cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.querySelector('.card-img-top').style.opacity = '0.9';
            });
            
            card.addEventListener('mouseleave', function() {
                this.querySelector('.card-img-top').style.opacity = '1';
            });
        });
    </script>
</body>

</html>