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
    header('Location: not_authorized.php');
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Check for valid session
if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: not_authorized.php');
    exit();
}

// Set current page for sidebar
$current_page = 'activitylog.php';

// Include database connection
require_once 'process/server/conn.php';
require_once 'process/helpers/user_type_helper.php';

// Create activity_logs table if it doesn't exist
$create_table_sql = "
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    user_type ENUM('CSD', 'SDO', 'Office') NOT NULL,
    campus VARCHAR(100) NOT NULL,
    office_name VARCHAR(100) NULL,
    activity_type ENUM('login', 'logout', 'lock_data', 'unlock_data', 'add_sdo', 'delete_sdo', 'update_sdo', 'assign_indicator', 'delete_assignment', 'add_office', 'delete_office', 'update_office', 'answer_sdg') NOT NULL,
    activity_description TEXT NOT NULL,
    sdg_number VARCHAR(10) NULL,
    indicator_code VARCHAR(20) NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_campus (campus),
    INDEX idx_activity_type (activity_type),
    INDEX idx_timestamp (timestamp)
)";

$conn->query($create_table_sql);

// Retrieve campus and user info from session
$campus = $_SESSION['campus'];
$user_id = $_SESSION['sr_code'] ?? 'unknown';
$user_name = $_SESSION['name'] ?? 'Unknown User';
$user_type = 'Office'; // Default type
$office_name = null;

// Determine user type based on campus using helper function
$user_type_info = determineUserType($campus);
$user_type = $user_type_info['user_type'];
$office_name = $user_type_info['office_name'];

// Get filter parameters
$selected_user_type = $_GET['user_type'] ?? 'All';
$selected_activity = $_GET['activity'] ?? 'All';
// Date filters (range)
$selected_date = $_GET['date'] ?? 'All'; // Backwards compatibility (single date)
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Build query based on user type and permissions
$where_conditions = [];
$params = [];
$param_types = '';

// CSD can see all logs
if ($user_type === 'CSD') {
    $base_query = "SELECT * FROM activity_logs";
} 
// SDO can see their own logs and office logs under them, but only from their main campus
elseif ($user_type === 'SDO') {
    // SDO should see logs only within their own campus (respective office scope) for SDO and Office
    $base_query = "SELECT * FROM activity_logs WHERE campus = ? AND user_type IN ('SDO','Office')";
    $params = [$campus];
    $param_types = 's';
} 
// Office can only see their own logs
else {
    $base_query = "SELECT * FROM activity_logs WHERE campus = ?";
    $params = [$campus];
    $param_types = 's';
}

// Add filters
if ($selected_user_type !== 'All') {
    $where_conditions[] = "user_type = ?";
    $params[] = $selected_user_type;
    $param_types .= 's';
}

if ($selected_activity !== 'All') {
    $where_conditions[] = "activity_type = ?";
    $params[] = $selected_activity;
    $param_types .= 's';
}

// Date range filtering takes precedence if provided
if (!empty($start_date) && !empty($end_date)) {
    $where_conditions[] = "DATE(timestamp) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $param_types .= 'ss';
} elseif (!empty($start_date)) {
    $where_conditions[] = "DATE(timestamp) >= ?";
    $params[] = $start_date;
    $param_types .= 's';
} elseif (!empty($end_date)) {
    $where_conditions[] = "DATE(timestamp) <= ?";
    $params[] = $end_date;
    $param_types .= 's';
} elseif ($selected_date !== 'All') {
    // Fallback to single-date filter if set
    $where_conditions[] = "DATE(timestamp) = ?";
    $params[] = $selected_date;
    $param_types .= 's';
}

// Build final query - need to handle existing WHERE clauses properly
if (!empty($where_conditions)) {
    if (strpos($base_query, 'WHERE') !== false) {
        // Base query already has WHERE clause, add conditions with AND
        $base_query .= " AND " . implode(' AND ', $where_conditions);
    } else {
        // No WHERE clause yet, add one
        $base_query .= " WHERE " . implode(' AND ', $where_conditions);
    }
}

$base_query .= " ORDER BY timestamp DESC LIMIT 1000";

// Execute query
$activity_logs = [];
try {
    // Debug: Log the query being executed
    error_log("Activity Log Query: " . $base_query);
    error_log("Activity Log Params: " . json_encode($params));
    
    $stmt = $conn->prepare($base_query);
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $activity_logs[] = $row;
        }
    }
    
    // Debug: Log the number of results
    error_log("Activity Log Results Count: " . count($activity_logs));
} catch (Exception $e) {
    error_log("Error fetching activity logs: " . $e->getMessage());
    error_log("Failed Query: " . $base_query);
}

// Get unique values for filters
$user_types = ['CSD', 'SDO', 'Office'];
$activity_types = [
    'login' => 'Login',
    'logout' => 'Logout',
    'lock_data' => 'Lock Data',
    'unlock_data' => 'Unlock Data',
    'add_sdo' => 'Add SDO Account',
    'delete_sdo' => 'Delete SDO Account',
    'update_sdo' => 'Update SDO Account',
    'assign_indicator' => 'Assign Indicator',
    'delete_assignment' => 'Delete Assignment',
    'add_office' => 'Add Office Account',
    'delete_office' => 'Delete Office Account',
    'update_office' => 'Update Office Account',
    'answer_sdg' => 'Answer SDG'
];

// Limit visible user type options for SDO users (hide CSD)
$filter_user_types = ($user_type === 'SDO') ? ['SDO', 'Office'] : $user_types;

// Limit visible activity options for SDO users
if ($user_type === 'SDO') {
    $allowed_activity_keys_for_sdo = [
        'login',
        'logout',
        'assign_indicator',
        'delete_assignment',
        'add_office',
        'delete_office',
        'update_office',
        'answer_sdg'
    ];
    $filter_activity_types = array_intersect_key($activity_types, array_flip($allowed_activity_keys_for_sdo));
} else {
    $filter_activity_types = $activity_types;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log - Sustainability Assessment Tool</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles/admin.css">
    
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
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
        
        .filter-title {
            color: #800000;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 10px;
        }
        
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .table {
            margin-bottom: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e9ecef;
        }
        
        .table th {
            background-color: #800000;
            color: white;
            border: 1px solid #800000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        

        
        .table td {
            vertical-align: middle;
            border: 1px solid #e9ecef;
            padding: 12px;
            background-color: white;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .table tbody tr:last-child td:first-child {
            border-bottom-left-radius: 10px;
        }
        
        .table tbody tr:last-child td:last-child {
            border-bottom-right-radius: 10px;
        }
        
        .activity-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-login { background-color: #28a745; color: white; }
        .badge-logout { background-color: #6c757d; color: white; }
        .badge-lock { background-color: #dc3545; color: white; }
        .badge-unlock { background-color: #28a745; color: white; }
        .badge-add { background-color: #17a2b8; color: white; }
        .badge-delete { background-color: #dc3545; color: white; }
        .badge-update { background-color: #ffc107; color: #212529; }
        .badge-assign { background-color: #6f42c1; color: white; }
        .badge-answer { background-color: #20c997; color: white; }
        
        .user-type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-csd { background-color: #800000; color: white; }
        .badge-sdo { background-color: #fd7e14; color: white; }
        .badge-office { background-color: #6c757d; color: white; }
        
        .form-select, .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 15px;
            transition: border-color 0.3s ease;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: #800000;
            box-shadow: 0 0 0 0.2rem rgba(128, 0, 0, 0.25);
        }
        
        .btn-filter {
            background: #800000;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-filter:hover {
            background: #4A0404;
            color: white;
            transform: translateY(-1px);
        }
        
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: #6c757d;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.5;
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
        
        /* DataTables Custom Styling */
        .dataTables_wrapper {
            font-family: inherit;
        }
        
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            margin-bottom: 15px;
        }
        
        .dataTables_wrapper .row {
            margin: 0;
        }
        
        .dataTables_wrapper .row > div {
            padding: 0 7.5px;
        }
        
        .dataTables_wrapper .dataTables_filter input {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 8px 15px;
            margin-left: 10px;
        }
        
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #800000;
            box-shadow: 0 0 0 0.2rem rgba(128, 0, 0, 0.25);
        }
        
        .dataTables_wrapper .dataTables_length select {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 5px 10px;
            margin: 0 10px;
            min-width: 70px;
            background-color: white;
        }
        
        .dataTables_wrapper .dataTables_length {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .dataTables_wrapper .dataTables_length label {
            margin: 0;
            display: flex;
            align-items: center;
            font-weight: 500;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 6px;
            margin: 0 2px;
            border: 1px solid #dee2e6;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #800000 !important;
            border-color: #800000 !important;
            color: white !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f8f9fa !important;
            border-color: #800000 !important;
            color: #800000 !important;
        }
        
        .dataTables_wrapper .dataTables_info {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .table-striped > tbody > tr:nth-of-type(odd) > td {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 60px;
                padding: 15px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter {
                text-align: center;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <?php include_once 'components/sidebar/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">
                        <i class="fas fa-history me-3"></i>
                        Activity Log
                    </h1>
                    <p class="page-subtitle">
                        Track user activities and system events across all account types
                    </p>
                </div>
				
				<!-- Filters -->
				<div class="filter-card">
					<h3 class="filter-title">
						<i class="fas fa-filter me-2"></i>
						Filters
					</h3>
					<form method="GET" class="row g-3">
						<div class="col-md-3">
							<label for="user_type" class="form-label">Usertype</label>
							<select id="user_type" name="user_type" class="form-select">
								<option value="All" <?php echo ($selected_user_type === 'All') ? 'selected' : ''; ?>>All</option>
								<?php foreach ($filter_user_types as $ut): ?>
									<option value="<?php echo htmlspecialchars($ut); ?>" <?php echo ($selected_user_type === $ut) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ut); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-3">
							<label for="activity" class="form-label">Activity</label>
							<select id="activity" name="activity" class="form-select">
								<option value="All" <?php echo ($selected_activity === 'All') ? 'selected' : ''; ?>>All</option>
								<?php foreach ($filter_activity_types as $key => $label): ?>
									<option value="<?php echo htmlspecialchars($key); ?>" <?php echo ($selected_activity === $key) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-3">
							<label for="start_date" class="form-label">Start Date</label>
							<input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>" />
						</div>
						<div class="col-md-3">
							<label for="end_date" class="form-label">End Date</label>
							<input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>" />
						</div>
						<div class="col-12 d-flex justify-content-end">
							<button type="submit" class="btn btn-filter">
								<i class="fas fa-search me-2"></i>
								Apply Filters
							</button>
						</div>
					</form>
				</div>
				
                
                <!-- Activity Log Table -->
                <div class="table-card">
                    <h3 class="filter-title">
                        <i class="fas fa-table me-2"></i>
                        Activity Log Table
                    </h3>
                    
                    <?php if (empty($activity_logs)): ?>
                        <div class="no-data">
                            <i class="fas fa-inbox"></i>
                            <h4>No Activity Logs Found</h4>
                            <p>No activity logs match your current filter criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table id="activityTable" class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>User Type</th>
                                        <th>Campus/Office</th>
                                        <th>Activity</th>
                                        <th>Description</th>
                                        <th>Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activity_logs as $log): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($log['user_name']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($log['user_id']); ?></small>
                                            </td>
                                            <td>
                                                <span class="activity-badge badge-<?php echo strtolower($log['user_type']); ?>">
                                                    <?php echo $log['user_type']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($log['office_name']): ?>
                                                    <?php echo htmlspecialchars($log['office_name']); ?>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($log['campus']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
								<span class="activity-badge">
									<?php echo $activity_types[$log['activity_type']] ?? $log['activity_type']; ?>
								</span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($log['activity_description']); ?>
                                                <?php if ($log['sdg_number']): ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        SDG <?php echo $log['sdg_number']; ?>
                                                        <?php if ($log['indicator_code']): ?>
                                                            - <?php echo $log['indicator_code']; ?>
                                                        <?php endif; ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted timestamp-display" data-timestamp="<?php echo $log['timestamp']; ?>">
                                                    <?php 
                                                    // Add 8 hours to server time for Philippines timezone
                                                    $philippines_time = date('M j, Y g:i A', strtotime($log['timestamp'] . ' +8 hours'));
                                                    echo $philippines_time;
                                                    ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (required for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    
    <script>
        // Function to convert server time to Philippines time (+8 hours)
        function convertToPhilippinesTime(timestamp) {
            const serverTime = new Date(timestamp);
            // Add 8 hours to the Hostinger server time to get Philippines time
            const philippinesTime = new Date(serverTime.getTime() + (8 * 60 * 60 * 1000));
            
            // Format as "Sep 6, 2025 1:17 AM"
            const options = {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            };
            
            return philippinesTime.toLocaleDateString('en-US', options);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Activity Log page loaded');
            
            // Timestamps are already converted to Philippines time by PHP (+8 hours)
            // No JavaScript conversion needed since PHP handles it server-side
            
            // Initialize DataTables
            <?php if (!empty($activity_logs)): ?>
            $('#activityTable').DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                order: [[5, 'desc']], // Sort by timestamp (last column) descending
                columnDefs: [
                    {
                        targets: [1, 3], // User Type and Activity columns
                        orderable: true,
                        searchable: true
                    },
                    {
                        targets: [5], // Timestamp column
                        type: 'date',
                        render: function(data, type, row) {
                            if (type === 'display') {
                                // Find the timestamp element in this row and convert it
                                const timestampElement = $(row).find('.timestamp-display');
                                if (timestampElement.length > 0) {
                                    const originalTimestamp = timestampElement.attr('data-timestamp');
                                    if (originalTimestamp) {
                                        return convertToPhilippinesTime(originalTimestamp);
                                    }
                                }
                                return data;
                            }
                            // For sorting and filtering, use the original timestamp
                            return data;
                        }
                    }
                ],
                language: {
                    search: '<i class="fas fa-search me-2"></i>Search:',
                    lengthMenu: 'Show _MENU_ entries',
                    info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                    infoEmpty: 'Showing 0 to 0 of 0 entries',
                    infoFiltered: '(filtered from _MAX_ total entries)',
                    paginate: {
                        first: '<i class="fas fa-angle-double-left"></i>',
                        last: '<i class="fas fa-angle-double-right"></i>',
                        next: '<i class="fas fa-angle-right"></i>',
                        previous: '<i class="fas fa-angle-left"></i>'
                    }
                },
                dom: '<"row"<"col-md-6"l><"col-md-6"f>>' +
                     '<"row"<"col-md-12"t>>' +
                     '<"row"<"col-md-5"i><"col-md-7"p>>',
                initComplete: function() {
                    console.log('DataTable initialized');
                }
            });
            <?php endif; ?>
            
            // Filters apply only when "Apply Filters" button is clicked (default form submit)
        });
    </script>
</body>
</html>

<?php ob_end_flush(); ?>
