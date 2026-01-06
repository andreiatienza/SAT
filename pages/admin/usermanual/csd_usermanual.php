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

// Check for valid session
if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}

// Set current page for sidebar
$current_page = 'csd_usermanual.php';

// Retrieve campus from session
$campus = $_SESSION['campus'];

// Verify this is CSD user
if ($campus !== 'CSD') {
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSD User Manual - Sustainability Assessment Tool</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../../../styles/admin.css">
    
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #800000 0%, #4A0404 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2);
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .page-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
        }
        
        .manual-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
        
        .manual-title {
            color: #800000;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 10px;
        }
        
        .manual-section {
            margin-bottom: 30px;
        }
        
        .manual-section h4 {
            color: #800000;
            font-weight: 600;
            margin-bottom: 15px;
            padding-left: 10px;
            border-left: 4px solid #FFD700;
        }
        
        .manual-section p {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .manual-section ul {
            color: #555;
            line-height: 1.6;
            padding-left: 20px;
        }
        
        .manual-section li {
            margin-bottom: 8px;
        }
        
        .feature-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 15px 0;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 8px 0;
        }
        
        .feature-item i {
            color: #800000;
            margin-right: 10px;
            width: 20px;
        }
        
        .step-number {
            background: #800000;
            color: white;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
        }
        
        .warning-box i {
            color: #856404;
            margin-right: 8px;
        }
        
        .info-box {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
        }
        
        .info-box i {
            color: #0c5460;
            margin-right: 8px;
        }
        
        /* Fix sidebar scrollability and remove excessive spacing */
        body {
            overflow-x: hidden;
            padding-bottom: 0 !important;
            min-height: unset !important;
            display: block !important;
            align-items: unset !important;
            justify-content: unset !important;
        }
        
        .sidebar {
            position: fixed !important;
            top: 0;
            left: 0;
            height: 100vh !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            z-index: 1000;
            width: 250px;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 60px;
                padding: 15px;
        }
        
            .page-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <?php include_once '../../../components/sidebar/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Page Header -->
        <div class="page-header">
                    <h1 class="page-title">
                        <i class="fas fa-book me-3"></i>
                        CSD User Manual
                    </h1>
                    <p class="page-subtitle">
                        Complete guide for Center for Sustainable Development (CSD) users
                    </p>
                </div>
                
                <!-- Getting Started -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-play-circle me-2"></i>
                        Getting Started
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Welcome to the Sustainability Assessment Tool</h4>
                        <p>As a CSD user, you have access to comprehensive tools for managing sustainability assessments across all campuses. This manual will guide you through all available features and functionalities.</p>
                        
                        <div class="feature-list">
                            <div class="feature-item">
                                <i class="fas fa-tachometer-alt"></i>
                                <span><strong>Dashboard:</strong> Pointing system and tabulation for sustainability activities and progress</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-users"></i>
                                <span><strong>SDO Accounts:</strong> Manage SDO (Sustainable Development Office) accounts</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-lock"></i>
                                <span><strong>Lock Edit Data:</strong> Control data editing permissions across campuses</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-print"></i>
                                <span><strong>Generate Report:</strong> Create comprehensive sustainability reports</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-history"></i>
                                <span><strong>Activity Log:</strong> Monitor all system activities and user actions</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Dashboard Management -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Dashboard Management
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Accessing the Dashboard</h4>
                        <p>The dashboard provides a comprehensive overview of sustainability activities across all campuses with advanced pointing and tabulation systems. Here's how to navigate it:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Main Dashboard View</strong><br>
                                Access the main dashboard to view the pointing system across all campuses and per SDG indicator. The pointing system displays scores and progress for each campus and SDG category.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Tabulation View</strong><br>
                                Click on the dashboard menu to access detailed tabulation of SDG indicators and progress. The tabulation system works with:
                                <ul style="margin-top: 10px; padding-left: 20px;">
                                    <li>Filter options to select specific campuses, years, and SDG indicators</li>
                                    <li>Download functionality to export tabulated data in CSV and Excel formats</li>
                                    <li>Chart view to visualize data and comparisons</li>
                                    <li>Data organization by campus, year, and indicator categories</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Tip:</strong> Use the tabulation view to get detailed breakdowns of sustainability indicators across different campuses and time periods.
                        </div>
                    </div>
                </div>
                
                <!-- SDO Account Management -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-users me-2"></i>
                        SDO Account Management
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Managing SDO Accounts</h4>
                        <p>As a CSD user, you can create, modify, and manage SDO accounts for different campuses:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Adding New SDO Accounts</strong><br>
                                Navigate to SDO Accounts and click "Add New" to create accounts for campus SDO offices.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Editing Existing Accounts</strong><br>
                                Click on any SDO account to modify user details, permissions, or campus assignments.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Account Status Management</strong><br>
                                Delete SDO accounts as needed for different campuses.
                            </div>
                        </div>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Important:</strong> Always verify campus information when creating SDO accounts to ensure proper data segregation and access control.
                        </div>
                    </div>
                </div>
                
                <!-- Data Lock Management -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-lock me-2"></i>
                        Data Lock Management
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Controlling Data Editing</h4>
                        <p>The Lock Edit Data feature allows you to control when campuses can edit their sustainability data:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Locking Data</strong><br>
                                Use the Lock Edit Data feature to prevent campuses from making changes during review periods.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Unlocking Data</strong><br>
                                Unlock data when campuses need to make updates or corrections.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Monitoring Status</strong><br>
                                Check the current lock status for all campuses from the dashboard.
                            </div>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Best Practice:</strong> Lock data during final review periods to ensure data integrity before report generation.
                        </div>
                    </div>
                </div>
                
                <!-- Report Generation -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-print me-2"></i>
                        Report Generation
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Creating Sustainability Reports</h4>
                        <p>Generate comprehensive reports for sustainability assessments and edit data across all campuses:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Access Report Generation</strong><br>
                                Navigate to Generate Report to access the comprehensive sustainability reporting system.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Select Report Parameters</strong><br>
                                Choose the specific campus and year to include in your sustainability report.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Edit Data</strong><br>
                                Edit and manage sustainability data across all campuses before generating reports to ensure accuracy and completeness.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <strong>Generate Report</strong><br>
                                Download the sustainability assessment report with all selected parameters and data.
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Activity Monitoring -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-history me-2"></i>
                        Activity Monitoring
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Tracking System Activities</h4>
                        <p>The Activity Log provides comprehensive tracking of all system activities:</p>
                        
                        <div class="feature-item">
                            <i class="fas fa-list"></i>
                            <span><strong>Show All Activities:</strong> View comprehensive list of all system activities and user actions</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-filter"></i>
                            <span><strong>Filter by User Type:</strong> View activities by CSD, SDO, or Office users</span>
        </div>
        
                        <div class="feature-item">
                            <i class="fas fa-calendar"></i>
                            <span><strong>Date Range Filtering:</strong> Filter activities by specific date ranges</span>
                        </div>
                        
                        <div class="feature-item">
                            <i class="fas fa-search"></i>
                            <span><strong>Activity Type Filtering:</strong> Focus on specific types of activities</span>
            </div>
            
                    </div>
                </div>
                
                <!-- Best Practices -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-star me-2"></i>
                        Best Practices
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Recommended Workflow</h4>
                        <ul>
                            <li><strong>Regular Monitoring:</strong> Check the dashboard daily for updates and progress</li>
                            <li><strong>Data Validation:</strong> Review SDO submissions before locking data</li>
                            <li><strong>Communication:</strong> Use the system to communicate with campus SDO offices</li>
                            <li><strong>Backup:</strong> Generate regular reports as backup documentation</li>
                            <li><strong>Security:</strong> Regularly review user accounts and permissions</li>
                    </ul>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Security Reminder:</strong> Always log out when finished and never share your login credentials with others.
                        </div>
                    </div>
                </div>
                
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('CSD User Manual page loaded');
        });
    </script>
</body>
</html>

<?php ob_end_flush(); ?>
