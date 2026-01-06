<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json'); // Set the response type to JSON

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    $year = $_POST['year'] ?? "";
    // Retrieve POST data
    $total_mentoring_schemes = $_POST['total_mentoring_schemes'];
    $total_female_participants = $_POST['total_female_participants'];
    $percentage_female_participants = $_POST['percentage_participation'];

    $ppa_title_stud = $_POST['ppa_title_stud'] ?? [];
    $ppa_desc_stud = $_POST['ppa_description_stud'] ?? [];
    $total_cost_stud = $_POST['total_cost_stud'] ?? [];
    $fund_source_stud = $_POST['fund_source_stud'] ?? [];

    $total_mentoring_schemes_emp = $_POST['total_mentoring_schemes_female_employees'];
    $percentage_participation_emp = $_POST['percentage_participation_female_employees'];
    $total_emp_participating = $_POST['total_female_employees_participating'];

    $ppa_title_emp = $_POST['ppa_title_emp'] ?? [];
    $ppa_desc_emp = $_POST['ppa_desc_emp'] ?? [];
    $total_cost_emp = $_POST['total_cost_emp'] ?? [];
    $fund_source_emp = $_POST['fund_source_emp'] ?? [];

    $office_role = $_SESSION['office_role'];

    $conn->begin_transaction();

    try {
        // Insert into tb_women_mentor_scheme_count
        $sqlStudQuery = "INSERT INTO tb_women_mentor_scheme_count (mentor_scheme_count, created_year, campus) VALUES (?, ?, ?)";
        $stmtStudQuery = $conn->prepare($sqlStudQuery);
        $stmtStudQuery->bind_param("iss", $total_mentoring_schemes, $year, $campus);

        if (!$stmtStudQuery->execute()) {
            throw new Exception("Error inserting into tb_women_mentor_scheme_count: " . $stmtStudQuery->error);
        }

        $mentor_scheme_count_ID = $conn->insert_id;

        // Insert into tb_women_mentor_schemes
        $sqlStudSchemeQuery = "INSERT INTO tb_women_mentor_schemes (mentor_scheme_id, total_female_studs_participate, percent_number_female_participate, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtStudSchemeQuery = $conn->prepare($sqlStudSchemeQuery);
        $stmtStudSchemeQuery->bind_param("iidss", $mentor_scheme_count_ID, $total_female_participants, $percentage_female_participants, $year, $campus);

        if (!$stmtStudSchemeQuery->execute()) {
            throw new Exception("Error inserting into tb_women_mentor_schemes: " . $stmtStudSchemeQuery->error);
        }

        $mentor_scheme_ppa_ID = $conn->insert_id;

        // Insert into tb_women_mentor_schemes_ppa
        $sqlStudPPAStud = "INSERT INTO tb_women_mentor_schemes_ppa (women_schemes_id, title_ppa, short_description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtStudPPAStud = $conn->prepare($sqlStudPPAStud);

        foreach ($ppa_title_stud as $index => $ppaTitleStud) {
            $ppaDescStud = $ppa_desc_stud[$index];
            $totalCostStud = (float)$total_cost_stud[$index]; // Validate cost as float
            $fundSourceStud = $fund_source_stud[$index];

            $stmtStudPPAStud->bind_param("issssss", $mentor_scheme_ppa_ID, $ppaTitleStud, $ppaDescStud, $totalCostStud, $fundSourceStud, $year, $campus);

            if (!$stmtStudPPAStud->execute()) {
                throw new Exception("Error inserting into tb_women_mentor_schemes_ppa for entry $index: " . $stmtStudPPAStud->error);
            }
        }

        // Insert into tb_women_mentor_scheme_emp_count
        $sqlEmpQuery = "INSERT INTO tb_women_mentor_scheme_emp_count (mentor_scheme_count, created_year, campus) VALUES (?, ?, ?)";
        $stmtEmpQuery = $conn->prepare($sqlEmpQuery);
        $stmtEmpQuery->bind_param("iss", $total_mentoring_schemes_emp, $year, $campus);

        if (!$stmtEmpQuery->execute()) {
            throw new Exception("Error inserting into tb_women_mentor_scheme_emp_count: " . $stmtEmpQuery->error);
        }

        $mentor_scheme_emp_count_ID = $conn->insert_id;

        // Insert into tb_women_mentor_schemes_emp
        $sqlEmpSchemeQuery = "INSERT INTO tb_women_mentor_schemes_emp (mentor_scheme_id, total_female_studs_participate, percent_number_female_participate, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtEmpSchemeQuery = $conn->prepare($sqlEmpSchemeQuery);
        $stmtEmpSchemeQuery->bind_param("iidss", $mentor_scheme_emp_count_ID, $total_emp_participating, $percentage_participation_emp, $year, $campus);

        if (!$stmtEmpSchemeQuery->execute()) {
            throw new Exception("Error inserting into tb_women_mentor_schemes_emp: " . $stmtEmpSchemeQuery->error);
        }

        $mentor_scheme_ppa_emp_ID = $conn->insert_id;

        // Insert into tb_women_mentor_schemes_emp_ppa
        $sqlEmpPPAQuery = "INSERT INTO tb_women_mentor_schemes_emp_ppa (women_schemes_id, title_ppa, short_description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtEmpPPAQuery = $conn->prepare($sqlEmpPPAQuery);

        foreach ($ppa_title_emp as $index => $ppaTitleEmp) {
            $ppaDescEmp = $ppa_desc_emp[$index];
            $totalCostEmp = (float)$total_cost_emp[$index];
            $fundSourceEmp = $fund_source_emp[$index];

            $stmtEmpPPAQuery->bind_param("issssss", $mentor_scheme_ppa_emp_ID, $ppaTitleEmp, $ppaDescEmp, $totalCostEmp, $fundSourceEmp, $year, $campus);

            if (!$stmtEmpPPAQuery->execute()) {
                throw new Exception("Error inserting into tb_women_mentor_schemes_emp_ppa for entry $index: " . $stmtEmpPPAQuery->error);
            }
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.6.8 Women’s mentoring schemes'";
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
            $description = "Submitted data for SDG 5.6.8 - Women's mentoring schemes for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '5',
                '5.6.8',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        $stmtStudPPAStud->close();
        $stmtEmpPPAQuery->close();
        $stmtUpdateOffice->close();
        $conn->close();
    }
}
