<?php
session_start();
include '../server/conn.php';

// Assume you have a way to identify the logged-in user, e.g., their email stored in the session
$loggedInUsersrcode = $_SESSION['sr_code'];

// Step 1: Fetch the stud_ID from tb_student table
$sql_fetch_id = "SELECT stud_ID FROM tb_student WHERE sr_code = ?";
$stmt = $conn->prepare($sql_fetch_id);
$stmt->bind_param("s", $loggedInUsersrcode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $stud_ID = $row['stud_ID'];

    // Get form data
    $firstmem = $_POST['first_member_family'];
    $elemschool = $_POST['elem_school'];
    $elemyeargrad = $_POST['elem_year_grad'];
    $elemawards = $_POST['elem_award'];
    $juniorchool = $_POST['junior_school'];
    $junioryeargrad = $_POST['junior_year_grad'];
    $juniorawards = $_POST['junior_award'];
    $currojt = $_POST['internship'] ?? "No";
    $ojtspe = ($currojt === "No") ? "N/A" : ($_POST['intern_value'] ?? "N/A");

    $seniorschool = isset($_POST['not_senior']) ? "N/A" : $_POST['senior_school'];
    $senioryeargrad = isset($_POST['not_senior']) ? "N/A" : $_POST['senior_year_grad'];
    $senioraward = isset($_POST['not_senior']) ? "N/A" : $_POST['senior_award'];

    $voctraschool = isset($_POST['not_vocational']) ? "N/A" : $_POST['vocational_school'];
    $voctrayeargrad = isset($_POST['not_vocational']) ? "N/A" : $_POST['vocational_year_grad'];
    $voctraaward = isset($_POST['not_vocational']) ? "N/A" : $_POST['vocational_award'];

    $collegeschool = isset($_POST['not_college']) ? "N/A" : $_POST['college_school'];
    $collegeyeargrad = isset($_POST['not_college']) ? "N/A" : $_POST['college_year_grad'];
    $collegeaward = isset($_POST['not_college']) ? "N/A" : $_POST['college_award'];

    $gradstudschool = isset($_POST['not_graduate']) ? "N/A" : ($_POST['graduate_school'] ?? "N/A");
    $gradstudyeargrad = isset($_POST['not_graduate']) ? "N/A" : ($_POST['graduate_year_grad'] ?? "N/A");
    $gradstudaward = isset($_POST['not_graduate']) ? "N/A" : ($_POST['graduate_award'] ?? "N/A");

    $postgradschool = isset($_POST['not_post_grad']) ? "N/A" : $_POST['post_grad_school'];
    $postgradyeargrad = isset($_POST['not_post_grad']) ? "N/A" : $_POST['post_year_grad'];
    $postgradaward = isset($_POST['not_post_grad']) ? "N/A" : $_POST['post_award'];

    // Step 2: Check if a record already exists in tb_stud_education for this stud_ID
    $sql_check = "SELECT educ_id FROM tb_stud_education WHERE stud_ID = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("i", $stud_ID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // If record exists, update it
        $sql_update = "UPDATE tb_stud_education SET 
                        first_attend_univ = ?, currently_ojt = ?, ojt_specify = ?, 
                        elem_school = ?, elem_yr_grad = ?, elem_awards = ?, 
                        hs_school = ?, hs_year_grad = ?, hs_awards = ?, 
                        shs_school = ?, shs_yr_grad = ?, shs_awards = ?, 
                        voc_trade_school = ?, vt_yr_grad = ?, vt_awards = ?, 
                        coll_school = ?, coll_yr_grad = ?, coll_awards = ?, 
                        grad_stud_school = ?, gs_yr_grad = ?, gs_awards = ?, 
                        post_grad_school = ?, pg_yr_grad = ?, pg_awards = ?
                      WHERE stud_ID = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param(
            "ssssssssssssssssssssssssi",
            $firstmem,
            $currojt,
            $ojtspe,
            $elemschool,
            $elemyeargrad,
            $elemawards,
            $juniorchool,
            $junioryeargrad,
            $juniorawards,
            $seniorschool,
            $senioryeargrad,
            $senioraward,
            $voctraschool,
            $voctrayeargrad,
            $voctraaward,
            $collegeschool,
            $collegeyeargrad,
            $collegeaward,
            $gradstudschool,
            $gradstudyeargrad,
            $gradstudaward,
            $postgradschool,
            $postgradyeargrad,
            $postgradaward,
            $stud_ID
        );
        $stmt->execute();

        // Update the last inserted ID to the educ_id fetched
        $educ_id = $result->fetch_assoc()['educ_id'];

    } else {
        // If no record exists, insert a new one
        $sql_insert = "INSERT INTO tb_stud_education (stud_ID, first_attend_univ, currently_ojt, ojt_specify, 
                        elem_school, elem_yr_grad, elem_awards, hs_school, hs_year_grad, hs_awards, 
                        shs_school, shs_yr_grad, shs_awards, voc_trade_school, vt_yr_grad, vt_awards, 
                        coll_school, coll_yr_grad, coll_awards, grad_stud_school, gs_yr_grad, gs_awards, 
                        post_grad_school, pg_yr_grad, pg_awards) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param(
            "issssssssssssssssssssssss",
            $stud_ID,
            $firstmem,
            $currojt,
            $ojtspe,
            $elemschool,
            $elemyeargrad,
            $elemawards,
            $juniorchool,
            $junioryeargrad,
            $juniorawards,
            $seniorschool,
            $senioryeargrad,
            $senioraward,
            $voctraschool,
            $voctrayeargrad,
            $voctraaward,
            $collegeschool,
            $collegeyeargrad,
            $collegeaward,
            $gradstudschool,
            $gradstudyeargrad,
            $gradstudaward,
            $postgradschool,
            $postgradyeargrad,
            $postgradaward
        );
        $stmt->execute();

        // Get the last inserted id
        $educ_id = $conn->insert_id;
    }

    // Insert/update tb_stud_ojt entries
    if (isset($_POST['company_num'])) {
        $company_num = $_POST['company_num'];
        $company_names = $_POST['company_name'];
        $hrs_work = $_POST['hours_work'];
        $compensation = $_POST['compensation'];
        $month_services = $_POST['months_service'];

        // Fetch existing records for this educ_id
        $existing_records = [];
        $sql_select = "SELECT company_num FROM tb_stud_ojt WHERE educ_id = ?";
        $stmt_select = $conn->prepare($sql_select);
        $stmt_select->bind_param("i", $educ_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();

        while ($row = $result->fetch_assoc()) {
            $existing_records[] = $row['company_num'];
        }

        $sql_update_ojt = "UPDATE tb_stud_ojt
                       SET company_institutions = ?, hours_per_week = ?, compensation = ?, months_service = ?
                       WHERE educ_id = ? AND company_num = ?";
        $stmt_update = $conn->prepare($sql_update_ojt);

        $sql_insert_ojt = "INSERT INTO tb_stud_ojt (educ_id, company_num, company_institutions, hours_per_week, compensation, months_service)
                       VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert_ojt);

        for ($i = 0; $i < count($company_num); $i++) {
            if (in_array($company_num[$i], $existing_records)) {
                // Update existing record
                $stmt_update->bind_param("sisiii", $company_names[$i], $hrs_work[$i], $compensation[$i], $month_services[$i], $educ_id, $company_num[$i]);
                $stmt_update->execute();

                // Remove the updated record from the existing records list
                $existing_records = array_diff($existing_records, [$company_num[$i]]);
            } else {
                // Insert new record
                $stmt_insert->bind_param("iisiss", $educ_id, $company_num[$i], $company_names[$i], $hrs_work[$i], $compensation[$i], $month_services[$i]);
                $stmt_insert->execute();
            }
        }

        // Delete any remaining records in the existing records list
        if (count($existing_records) > 0) {
            $sql_delete_ojt = "DELETE FROM tb_stud_ojt WHERE educ_id = ? AND company_num = ?";
            $stmt_delete = $conn->prepare($sql_delete_ojt);

            foreach ($existing_records as $company_num_to_delete) {
                $stmt_delete->bind_param("ii", $educ_id, $company_num_to_delete);
                $stmt_delete->execute();
            }
        }
    } else {
        // If no OJT records are provided, delete all existing records
        $sql_select = "SELECT company_num FROM tb_stud_ojt WHERE educ_id = ?";
        $stmt_select = $conn->prepare($sql_select);
        $stmt_select->bind_param("i", $educ_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();

        $existing_records = [];
        while ($row = $result->fetch_assoc()) {
            $existing_records[] = $row['company_num'];
        }

        if (count($existing_records) > 0) {
            $sql_delete_ojt = "DELETE FROM tb_stud_ojt WHERE educ_id = ? AND company_num = ?";
            $stmt_delete = $conn->prepare($sql_delete_ojt);

            foreach ($existing_records as $company_num_to_delete) {
                $stmt_delete->bind_param("ii", $educ_id, $company_num_to_delete);
                $stmt_delete->execute();
            }
        }
    }


    echo "Data saved successfully.<br>";
} else {
    echo "No student found with the specified email.<br>";
}

// Close connection
$conn->close();