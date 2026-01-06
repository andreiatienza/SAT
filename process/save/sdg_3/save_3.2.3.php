<?php
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $share_facilities = $_POST['share_facilities'] ?? "";
    $total_approved_requests = $_POST['total_approved_requests'] ?? 0;

    // Ensure these are arrays to prevent errors
    $facility_type = $_POST['facility_type'] ?? [];
    $community_level = $_POST['community_level'] ?? [];
    $event_title = $_POST['event_title'] ?? [];
    $number_of_hours = $_POST['number_of_hours'] ?? [];
    $is_paid = isset($_POST['is_paid']) ? (array)$_POST['is_paid'] : [];

    // Ensure numeric values default to zero
    $total_guest_male = (int) ($_POST['total_guest_male'] ?? 0);
    $total_guest_female = (int) ($_POST['total_guest_female'] ?? 0);
    $total_guest = $total_guest_male + $total_guest_female;
    $amount_generated = (float) ($_POST['amount_generated'] ?? 0);
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];

    // Count "Paid" entries in the is_paid array
    $paidCount = count(array_filter($is_paid, fn($status) => $status === "Paid"));

    // Cap total points at 10
    $totalPoints = min($paidCount, 10);

    $conn->begin_transaction();

    try {
        // Insert into shared sport facility table
        $sqlQuery = "INSERT INTO tb_shared_sport_facility (campus_share_school_facility, total_approved_request, 
            total_guest_free_access, male_guest, female_guest, amount_generated, total_points, created_year, campus) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param(
            "siiiiiiss",
            $share_facilities,
            $total_approved_requests,
            $total_guest,
            $total_guest_male,
            $total_guest_female,
            $amount_generated,
            $totalPoints,
            $year,
            $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_shared_sport_facility: " . $stmtQuery->error);
        }

        $facility_ID = $conn->insert_id;

        // Insert facility details
        $sqlFacility = "INSERT INTO tb_facility (facility_id, facility_type, level_community, title_type_event, hrs_work, compensation, created_year, campus) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtFacility = $conn->prepare($sqlFacility);

        foreach ($facility_type as $index => $facilityType) {
            // Ensure array indices exist to prevent errors
            $communityLevel = $community_level[$index] ?? "";
            $eventTitle = $event_title[$index] ?? "";
            $hoursWork = $number_of_hours[$index] ?? 0;
            $compensation = $is_paid[$index] ?? "Unpaid";

            $stmtFacility->bind_param(
                "isssisss", 
                $facility_ID, 
                $facilityType, 
                $communityLevel, 
                $eventTitle, 
                $hoursWork, 
                $compensation, 
                $year,
                $campus
            );

            if (!$stmtFacility->execute()) {
                throw new Exception("Error inserting into tb_facility: " . $stmtFacility->error);
            }
        }

        $sdg_id = 3;
        $indicator_id = 23;

        // Check if points exist
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '3.2.3 Shared sport facilities'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        $conn->commit();
        
        // Log the activity
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            
            // Since this is an office form, the user type is always 'Office'
            $user_type = 'Office';
            $office_name = $office_role; // Use the office role as office name
            
            // Create the description
            $description = "Submitted data for SDG 3.2.3 - Shared sport facilities for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '3',
                '3.2.3',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Transaction failed: " . $e->getMessage()); // Log error
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtFacility)) $stmtFacility->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}