<?php
header('Content-Type: application/json');

// Include PHPMailer for email sending
require __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Start the session to access session variables
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the incoming data for debugging
error_log("POST data received: " . print_r($_POST, true));

if (isset($_POST['selected_indicators']) && isset($_POST['selected_office'])) {
    // Initialize $selected_offices properly - handle multiple offices
    if (is_array($_POST['selected_office'])) {
        $selected_offices = $_POST['selected_office'];
    } elseif (is_string($_POST['selected_office'])) {
        $selected_offices = [$_POST['selected_office']];
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid office data provided.']);
        exit;
    }

    $selected_indicators = $_POST['selected_indicators'];  // Indicators are already an array

    // Retrieve campus from session
    if (!isset($_SESSION['campus'])) {
        echo json_encode(['status' => 'error', 'message' => 'Campus information is not available.']);
        exit;
    }
    $campus = $_SESSION['campus'];

    // Database connection
include 'server/conn.php';
include 'helpers/activity_logger.php';
include 'helpers/user_type_helper.php';

    // Check if connection is successful
    if ($conn->connect_error) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
        exit;
    }

    // Retrieve the sdg_ID from tb_sdgs
    $stmt_get_sdg_id = $conn->prepare("SELECT sdg_ID FROM tb_sdgs WHERE sdg_ID = ?");
    if ($stmt_get_sdg_id === false) {
        echo json_encode(['status' => 'error', 'message' => 'Error preparing SDG ID statement: ' . $conn->error]);
        exit;
    }
    $stmt_get_sdg_id->bind_param('i', $_POST['sdg_id']);
    $stmt_get_sdg_id->execute();
    $stmt_get_sdg_id->bind_result($sdg_id);
    $stmt_get_sdg_id->fetch();
    $stmt_get_sdg_id->close();

    // Check if sdg_id is set correctly
    if (empty($sdg_id)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid SDG ID provided.']);
        exit;
    }

    // Save each selected office and its indicators
    foreach ($selected_offices as $selected_office) {
        // Save the selected office
        $stmt_save_office = $conn->prepare("INSERT INTO tb_saved_office (saved_offices, campus, sdg_ID) VALUES (?, ?, ?)");
        if ($stmt_save_office === false) {
            echo json_encode(['status' => 'error', 'message' => 'Error preparing office statement: ' . $conn->error]);
            exit;
        }
        $stmt_save_office->bind_param('ssi', $selected_office, $campus, $sdg_id);
        if (!$stmt_save_office->execute()) {
            echo json_encode(['status' => 'error', 'message' => 'Error executing office insert: ' . $stmt_save_office->error]);
            exit;
        }

        // Get the ID of the inserted office
        $saved_officeID = $stmt_save_office->insert_id;
        $stmt_save_office->close();

        // Save each indicator related to this office
        foreach ($selected_indicators as $indicator) {
            $stmt_save_indicator = $conn->prepare("INSERT INTO tb_saved_indicators (saved_indicators, campus, saved_officeID) VALUES (?, ?, ?)");
            if ($stmt_save_indicator === false) {
                echo json_encode(['status' => 'error', 'message' => 'Error preparing indicator statement: ' . $conn->error]);
                exit;
            }
            $stmt_save_indicator->bind_param('ssi', $indicator, $campus, $saved_officeID); // Include campus here
            if (!$stmt_save_indicator->execute()) {
                echo json_encode(['status' => 'error', 'message' => 'Error executing indicator insert: ' . $stmt_save_indicator->error]);
                exit;
            }
            $stmt_save_indicator->close();
        }
    }

    // Log the assignment activity
    try {
        // Get user information from session
        $user_id = $_SESSION['sr_code'] ?? 'unknown';
        $user_name = $_SESSION['name'] ?? 'Unknown User';
        
        // Determine user type using helper function
        $user_type_info = determineUserType($campus);
        $user_type = $user_type_info['user_type'];
        $office_name = $user_type_info['office_name'];
        
        // Get SDG name for logging and email (reused later)
        $sdg_name = '';
        $stmt_get_sdg_name = $conn->prepare("SELECT sdg_name FROM tb_sdgs WHERE sdg_ID = ?");
        if ($stmt_get_sdg_name) {
            $stmt_get_sdg_name->bind_param('i', $sdg_id);
            $stmt_get_sdg_name->execute();
            $result = $stmt_get_sdg_name->get_result();
            if ($row = $result->fetch_assoc()) {
                $sdg_name = $row['sdg_name'];
            }
            $stmt_get_sdg_name->close();
        }
        
        // Create detailed description for each indicator and office combination
        foreach ($selected_offices as $selected_office) {
            foreach ($selected_indicators as $indicator) {
                // Extract indicator code from the indicator name
                $indicator_code = '';
                if (preg_match('/^(\d+\.\d+\.\d+)/', $indicator, $matches)) {
                    $indicator_code = $matches[1];
                }
                
                // Create the description
                $description = "Assigned {$indicator} to {$selected_office}";
                if ($sdg_name) {
                    $description = "Assigned {$indicator} ({$sdg_name}) to {$selected_office}";
                }
                
                // Log the assignment activity
                logActivity(
                    $user_id,
                    $user_name,
                    $user_type,
                    $campus,
                    $office_name,
                    'assign_indicator',
                    $description,
                    $sdg_id,
                    $indicator_code,
                    $conn
                );
            }
        }
    } catch (Exception $e) {
        error_log("Error logging assignment activity: " . $e->getMessage());
    }

    // Send email notifications to offices
    try {
        // Note: $sdg_name is already retrieved above, no need to query again
        
        // Define SDG colors
        $sdgColors = [
            1 => '#E5233D',  // No Poverty
            2 => '#e4b634',  // Zero Hunger
            3 => '#4b9e37',  // Good Health
            4 => '#c41b2d',  // Quality Education
            5 => '#e7412e',  // Gender Equality
            6 => '#2cbadf',  // Clean Water
            7 => '#fbc10d',  // Affordable Energy
            8 => '#a21a43',  // Decent Work
            9 => '#ec692f',  // Industry Innovation
            10 => '#dc1668', // Reduced Inequalities
            11 => '#f49c2c', // Sustainable Cities
            12 => '#c7982c', // Responsible Consumption
            13 => '#3e7e45', // Climate Action
            14 => '#1595d3', // Life Below Water
            15 => '#62b134', // Life on Land
            16 => '#00689d', // Peace and Justice
            17 => '#18486a'  // Partnerships
        ];
        
        // Get the SDG color, default to green if not found
        $sdg_color = isset($sdgColors[$sdg_id]) ? $sdgColors[$sdg_id] : '#4CAF50';

        // Send email to each office
        foreach ($selected_offices as $selected_office) {
            // Get all email addresses for this office role and campus
            $stmt_get_emails = $conn->prepare("SELECT email, name FROM tb_office_heads WHERE office_role = ? AND campus = ?");
            if ($stmt_get_emails) {
                $stmt_get_emails->bind_param('ss', $selected_office, $campus);
                $stmt_get_emails->execute();
                $email_result = $stmt_get_emails->get_result();
                
                $office_emails = [];
                while ($email_row = $email_result->fetch_assoc()) {
                    $office_emails[] = [
                        'email' => $email_row['email'],
                        'name' => $email_row['name']
                    ];
                }
                $stmt_get_emails->close();

                // Send email to each office head
                foreach ($office_emails as $office_info) {
                    try {
                        // Initialize PHPMailer
                        $mail = new PHPMailer(true);
                        
                        // SMTP configuration for Gmail
                        $mail->isSMTP();
                        $mail->SMTPAuth = true;
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;
                        $mail->Username = 'sustainabilityassessmenttool@gmail.com';
                        $mail->Password = 'ahhk nyew vyac jkrr';
                        $mail->isHTML(true);
                        
                        // Email content
                        $mail->setFrom('sdo.lipa@g.batstate-u.edu.ph', 'Sustainability Assessment Tool - SDO Admin');
                        $mail->addAddress($office_info['email'], $office_info['name']);
                        $mail->Subject = "New SDG Indicators Assigned to " . htmlspecialchars($selected_office);
                        
                        // Build indicators list
                        $indicators_list = '<ul>';
                        foreach ($selected_indicators as $indicator) {
                            $indicators_list .= '<li>' . htmlspecialchars($indicator) . '</li>';
                        }
                        $indicators_list .= '</ul>';
                        
                        // Email body with SDG-specific color
                        $mail->Body = '
                            <html>
                            <head>
                                <style>
                                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                                    .header { background-color: ' . $sdg_color . '; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                                    .content { background-color: #f9f9f9; padding: 20px; border-radius: 0 0 5px 5px; }
                                    .info-box { background-color: white; padding: 15px; margin: 15px 0; border-left: 4px solid ' . $sdg_color . '; }
                                    ul { margin: 10px 0; padding-left: 20px; }
                                    li { margin: 5px 0; }
                                    .link-box { text-align: center; margin: 20px 0; }
                                    .sat-link { display: inline-block; background-color: ' . $sdg_color . '; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 10px; }
                                    .sat-link:hover { opacity: 0.9; }
                                    .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
                                </style>
                            </head>
                            <body>
                                <div class="container">
                                    <div class="header">
                                        <h2>New SDG Indicators Assigned</h2>
                                    </div>
                                    <div class="content">
                                        <p>Dear ' . htmlspecialchars($office_info['name']) . ',</p>
                                        <p>You have been assigned new SDG indicators for your office: <strong>' . htmlspecialchars($selected_office) . '</strong>.</p>
                                        
                                        <div class="info-box">
                                            <h3>SDG Information:</h3>
                                            <p><strong>SDG' . ' ' . htmlspecialchars($sdg_id) . ':</strong> ' . htmlspecialchars($sdg_name) . '</p>
                                            <p><strong>Campus:</strong> ' . htmlspecialchars($campus) . '</p>
                                        </div>
                                        
                                        <div class="info-box">
                                            <h3>Assigned Indicators/Sub-indicators:</h3>
                                            ' . $indicators_list . '
                                        </div>
                                        
                                        <p>Please log in to the Sustainability Assessment Tool to view and complete these assignments.</p>
                                        
                                        <div class="link-box">
                                            <p>Please click this link to access the SAT:</p>
                                            <a href="https://sat2-batstateu.org/Sustainability-Assessment-Tool-main/index.php" class="sat-link">Access Sustainability Assessment Tool</a>
                                        </div>
                                        
                                        <p>Thank you for your cooperation.</p>
                                        
                                        <div class="footer">
                                            <p>This is an automated notification from the Sustainability Assessment Tool.</p>
                                        </div>
                                    </div>
                                </div>
                            </body>
                            </html>
                        ';
                        
                        // Send email
                        $mail->send();
                        error_log("Email sent successfully to: " . $office_info['email']);
                    } catch (Exception $e) {
                        // Log email error but don't fail the assignment
                        error_log("Error sending email to " . $office_info['email'] . ": " . $mail->ErrorInfo);
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Log email error but don't fail the assignment
        error_log("Error in email notification process: " . $e->getMessage());
    }

    echo json_encode(['status' => 'success', 'message' => 'SDG indicators have been successfully assigned to the office!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Offices or indicators not set.']);
}