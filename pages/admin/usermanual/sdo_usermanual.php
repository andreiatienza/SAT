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
$current_page = 'sdo_usermanual.php';

// Retrieve campus from session
$campus = $_SESSION['campus'];

// Verify this is not CSD user (SDO or Office users)
if ($campus === 'CSD') {
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDO User Manual - Sustainability Assessment Tool</title>
    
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
        
        .sdg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .sdg-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .sdg-item:hover {
            border-color: #800000;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(128, 0, 0, 0.1);
        }
        
        .sdg-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #800000;
            margin-bottom: 5px;
        }
        
        .sdg-title {
            font-size: 0.9rem;
            color: #555;
            line-height: 1.3;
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
            
            .sdg-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
                        SDO User Manual
                    </h1>
                    <p class="page-subtitle">
                        Complete guide for Sustainable Development Office (SDO) and Office users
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
                        <p>As an SDO user, you have access to tools for managing sustainability assessments for your campus. This manual will guide you through all available features and functionalities.</p>
                        
                        <div class="feature-list">
                            <div class="feature-item">
                                <i class="fas fa-tachometer-alt"></i>
                                <span><strong>Dashboard:</strong> Pointing system and tabulation for sustainability activities and progress</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-file-alt"></i>
                                <span><strong>Evidences:</strong> Files that offices will add when answering sustainability questions</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-building"></i>
                                <span><strong>Document Requests:</strong> Manage document requests and submissions</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-tasks"></i>
                                <span><strong>Assign SDG Offices:</strong> Assign SDG indicators to different offices</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-file-pen"></i>
                                <span><strong>SIS and EIS Data:</strong> Edit and manage student and employee information system data</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-building-user"></i>
                                <span><strong>Office Accounts:</strong> Manage office user accounts</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-print"></i>
                                <span><strong>Generate Report:</strong> Edit and Download comprehensive sustainability reports</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-history"></i>
                                <span><strong>Activity Log:</strong> Monitor system activities and user actions in your own campus</span>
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
                
                <!-- Evidence Management -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-file-alt me-2"></i>
                        Evidences
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Managing Evidence Files</h4>
                        <p>Evidence files are documents that offices add when answering sustainability questions:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>View Evidence Files</strong><br>
                                Navigate to Evidences to view all files uploaded by offices when answering sustainability questions.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Monitor Uploads</strong><br>
                                Track which offices have uploaded evidence files and which questions have supporting documentation.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Review Evidence Quality</strong><br>
                                Check uploaded files to ensure they are relevant and properly support the answers provided by offices.
                            </div>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Evidence files are automatically organized by SDG indicator and question when offices upload them during the answering process.
                        </div>
                    </div>
                </div>
                
                <!-- Document Requests -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-building me-2"></i>
                        Document Requests
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Managing Document Requests</h4>
                        <p>The Document Requests section helps you manage sub indicators within offices:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>View Sub Indicators</strong><br>
                                View all sub indicators assigned to different offices within your campus.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Delete Sub Indicators</strong><br>
                                Remove specific sub indicators from offices as needed for reorganization or updates.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Delete All Sub Indicators</strong><br>
                                Remove all sub indicators from offices within your campus for complete reassignment.
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SDG Assignment -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-tasks me-2"></i>
                        SDG Assignment Management
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Assigning SDG Indicators</h4>
                        <p>Assign specific SDG indicators to different offices within your campus:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Select SDG Indicators</strong><br>
                                Choose which SDG indicators to assign to specific offices.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Assign to Offices</strong><br>
                                Assign selected indicators to appropriate offices based on their expertise and responsibilities.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Monitor Progress</strong><br>
                                Track the progress of assigned indicators and provide support as needed.
                            </div>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Best Practice:</strong> Assign indicators to offices that have the most relevant expertise and resources to address them effectively.
                        </div>
                    </div>
                </div>
                
                <!-- SIS and EIS Data Management -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-file-pen me-2"></i>
                        SIS and EIS Data Management
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Managing Student and Employee Data</h4>
                        <p>Edit and manage data from Student Information System (SIS) and Employee Information System (EIS):</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Access Data Systems</strong><br>
                                Navigate to SIS and EIS Data to access student and employee information.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Update Information</strong><br>
                                Make necessary updates to student and employee records as needed.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Validate Data</strong><br>
                                Ensure all data is accurate and up-to-date for sustainability reporting.
                            </div>
                        </div>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Data Integrity:</strong> Always verify information before making changes to ensure data accuracy and consistency.
                        </div>
                    </div>
                </div>
                
                <!-- Office Account Management (SDO Only) -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-building-user me-2"></i>
                        Office Account Management (SDO Users Only)
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Managing Office Accounts</h4>
                        <p>As an SDO user, you can create, modify, and manage office accounts for different offices within your campus:</p>
                        
                        <div class="feature-item">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Adding New Office Accounts</strong><br>
                                Navigate to Office Accounts and click "Add New" to create accounts for different offices within your campus.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Editing Existing Accounts</strong><br>
                                Click on any office account to modify user details.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Account Status Management</strong><br>
                                Delete office accounts as needed for different offices.
                            </div>
                        </div>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Important:</strong> Always verify offices information when creating office accounts to ensure proper data segregation and access control.
                        </div>
                    </div>
                </div>
                
                <!-- SDG Indicators Overview -->
                <div class="manual-card">
                    <h3 class="manual-title">
                        <i class="fas fa-globe me-2"></i>
                        SDG Indicators Overview
                    </h3>
                    
                    <div class="manual-section">
                        <h4>Understanding the 17 Sustainable Development Goals</h4>
                        <p>The United Nations Sustainable Development Goals provide a framework for sustainability assessment:</p>
                        
                        <div class="sdg-grid">
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 1</div>
                                <div class="sdg-title">No Poverty</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 2</div>
                                <div class="sdg-title">Zero Hunger</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 3</div>
                                <div class="sdg-title">Good Health and Well-being</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 4</div>
                                <div class="sdg-title">Quality Education</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 5</div>
                                <div class="sdg-title">Gender Equality</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 6</div>
                                <div class="sdg-title">Clean Water and Sanitation</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 7</div>
                                <div class="sdg-title">Affordable and Clean Energy</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 8</div>
                                <div class="sdg-title">Decent Work and Economic Growth</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 9</div>
                                <div class="sdg-title">Industry, Innovation and Infrastructure</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 10</div>
                                <div class="sdg-title">Reduced Inequalities</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 11</div>
                                <div class="sdg-title">Sustainable Cities and Communities</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 12</div>
                                <div class="sdg-title">Responsible Consumption and Production</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 13</div>
                                <div class="sdg-title">Climate Action</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 14</div>
                                <div class="sdg-title">Life Below Water</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 15</div>
                                <div class="sdg-title">Life on Land</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 16</div>
                                <div class="sdg-title">Peace, Justice and Strong Institutions</div>
                            </div>
                            <div class="sdg-item">
                                <div class="sdg-number">SDG 17</div>
                                <div class="sdg-title">Partnerships for the Goals</div>
                            </div>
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
                        <p>Generate comprehensive reports for sustainability assessments and edit data for your campus or extension campuses:</p>
                        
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
                                Choose the specific campus or extension campuses and year to include in your sustainability report.
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <strong>Edit Data</strong><br>
                                Edit and manage sustainability data for your campus or extension campuses before generating reports to ensure accuracy and completeness.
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
                            <span><strong>Filter by User Type:</strong> View activities by SDO or Office users</span>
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
                            <li><strong>Regular Updates:</strong> Update your sustainability data regularly to maintain accuracy</li>
                            <li><strong>Evidence Collection:</strong> Continuously collect and upload supporting evidence</li>
                            <li><strong>Office Coordination:</strong> Work closely with assigned offices to ensure progress</li>
                            <li><strong>Data Validation:</strong> Regularly review and validate all entered data</li>
                            <li><strong>Progress Monitoring:</strong> Use the dashboard to track progress and identify areas for improvement</li>
                            <li><strong>Documentation:</strong> Maintain comprehensive documentation of all sustainability activities</li>
                        </ul>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Data Lock Notice:</strong> Be aware that CSD may lock data editing during review periods. Plan your updates accordingly.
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
            console.log('SDO User Manual page loaded');
        });
    </script>
</body>
</html>

<?php ob_end_flush(); ?>
