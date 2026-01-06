<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


include '../server/conn.php';


// Assume you have a way to identify the logged-in user, e.g., their email stored in the session
$loggedInUsersrcode = $_SESSION['emp_card'] ?? null; // Use the null coalescing operator to check if it's set

if ($loggedInUsersrcode) {
    // Step 1: Fetch the faculty_ID from tb_faculty table using a prepared statement
    $sql_fetch_id = "SELECT faculty_ID FROM tb_faculty WHERE emp_card = ?";
    $stmt = $conn->prepare($sql_fetch_id);

    if ($stmt) {
        // Bind parameters and execute
        $stmt->bind_param("s", $loggedInUsersrcode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $faculty_ID = $row['faculty_ID']; // Get the faculty_ID

            // Fetch data from POST
            $empeducattainment = $_POST['emp_educational_attainment'];
            $empelemschool = $_POST['emp_elem_school'];
            $empelemyeargrad = $_POST['emp_elem_year_grad'];
            $empelemawards = $_POST['emp_elem_award'];
            $empjuniorchool = $_POST['emp_junior_school'];
            $empjunioryeargrad = $_POST['emp_junior_year_grad'];
            $empjuniorawards = $_POST['emp_junior_award'];
            $empundergradlicense = $_POST['emp_undergrad_license'];

            $emp_notSHS = isset($_POST['emp_notApplicableSHS']) ? true : false;
            $empshsschool = $emp_notSHS ? "N/A" : $_POST['emp_senior_school'];
            $empshsyr = $emp_notSHS ? "N/A" : $_POST['emp_senior_year_grad'];
            $empshsaward = $emp_notSHS ? "N/A" : $_POST['emp_senior_award'];

            $emp_notvoctra = isset($_POST['emp_notApplicableVoctra']) ? true : false;
            $empvoctra = $emp_notvoctra ? "N/A" : $_POST['emp_vocational_school'];
            $empvoctrayrgrad = $emp_notvoctra ? "N/A" : $_POST['emp_vocational_year_grad'];
            $empvoctraaward = $emp_notvoctra ? "N/A" : $_POST['emp_vocational_award'];

            $empacquirelicense = $_POST['emp_acquired_license'] ?? "No";
            $emplicenseid = $empacquirelicense === "No" ? "N/A" : $_POST['emp_license_id'];

            $empcivilservice = $_POST['emp_civil_service'] ?? "No";
            $empleveleligibility = $empcivilservice === "No" ? "N/A" : $_POST['emp_level_eligibility'];

            // Step 2: Check if an education record already exists for the user
            $sql_check = "SELECT emp_educ_id FROM tb_emp_education WHERE faculty_ID = ?";
            $stmt = $conn->prepare($sql_check);
            $stmt->bind_param("s", $faculty_ID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing record

                $sql_update = "UPDATE tb_emp_education SET 
                emp_high_education = ?, emp_elem_school = ?, emp_elem_yr_grad = ?, 
                emp_elem_awards = ?, emp_hs_school = ?, emp_hs_year_grad = ?, emp_hs_awards = ?, 
                emp_shs_school = ?, emp_shs_yr_grad = ?, emp_shs_awards = ?, emp_voc_trade_school = ?,
                emp_vt_yr_grad = ?, emp_vt_awards = ?,  emp_license_exam = ?, emp_accquire_license = ?,
                emp_license_id = ?, emp_civil_service = ?, emp_eligibility = ? WHERE faculty_ID = ?";
                $stmt = $conn->prepare($sql_update);
                $stmt->bind_param(
                    "ssississississsssss",
                    $empeducattainment,
                    $empelemschool,
                    $empelemyeargrad,
                    $empelemawards,
                    $empjuniorchool,
                    $empjunioryeargrad,
                    $empjuniorawards,
                    $empshsschool,
                    $empshsyr,
                    $empshsaward,
                    $empvoctra,
                    $empvoctrayrgrad,
                    $empvoctraaward,
                    $empundergradlicense,
                    $empacquirelicense,
                    $emplicenseid,
                    $empcivilservice,
                    $empleveleligibility,
                    $faculty_ID
                );
                $stmt->execute();
                // Update the last inserted ID to the educ_id fetched
                $emp_educ_id = $result->fetch_assoc()['emp_educ_id'];
                echo "Record updated successfully for education ID: $emp_educ_id.<br>";
            } else {
                // Insert new record and capture the new emp_emp_educ_id
                $sql_insert = "INSERT INTO tb_emp_education (faculty_ID, emp_high_education, emp_elem_school, emp_elem_yr_grad, emp_elem_awards, 
                emp_hs_school, emp_hs_year_grad, emp_hs_awards, emp_shs_school, emp_shs_yr_grad, emp_shs_awards, emp_voc_trade_school, emp_vt_yr_grad, 
                emp_vt_awards, emp_license_exam, emp_accquire_license, emp_license_id, emp_civil_service, emp_eligibility) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param(
                    "sssississississssss",
                    $faculty_ID,
                    $empeducattainment,
                    $empelemschool,
                    $empelemyeargrad,
                    $empelemawards,
                    $empjuniorchool,
                    $empjunioryeargrad,
                    $empjuniorawards,
                    $empshsschool,
                    $empshsyr,
                    $empshsaward,
                    $empvoctra,
                    $empvoctrayrgrad,
                    $empvoctraaward,
                    $empundergradlicense,
                    $empacquirelicense,
                    $emplicenseid,
                    $empcivilservice,
                    $empleveleligibility
                );
                $stmt->execute();

                $emp_educ_id = $conn->insert_id;
            }

            // Step 3: Insert, Update, or Delete college data
            if (isset($_POST['emp_college_num'])) {
                $college_num = $_POST['emp_college_num'];
                $college_name = $_POST['emp_college_school'];
                $college_degree = $_POST['emp_college_degree'];
                $college_year = $_POST['emp_college_year'];
                $college_awards = $_POST['emp_college_awards'];

                // Fetch existing records for this emp_educ_id
                $college_records = [];
                $sql_select_college = "SELECT emp_college_num FROM tb_emp_college WHERE emp_educ_id = ?";
                $stmt_select_college = $conn->prepare($sql_select_college);
                $stmt_select_college->bind_param("i", $emp_educ_id);
                $stmt_select_college->execute();
                $result_college = $stmt_select_college->get_result();

                while ($row = $result_college->fetch_assoc()) {
                    $college_records[] = $row['emp_college_num'];
                }

                // Prepare the UPDATE statement
                $sql_update_college = "UPDATE tb_emp_college
        SET emp_college_school = ?, emp_college_degree = ?, emp_college_years = ?, emp_college_awards = ?
        WHERE emp_educ_id = ? AND emp_college_num = ?";
                $stmt_update_college = $conn->prepare($sql_update_college);

                // Prepare the INSERT statement
                $sql_insert_college = "INSERT INTO tb_emp_college (emp_educ_id, emp_college_num, emp_college_school, emp_college_degree, emp_college_years, emp_college_awards)
        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_insert_college = $conn->prepare($sql_insert_college);

                for ($i = 0; $i < count($college_num); $i++) {
                    if (in_array($college_num[$i], $college_records)) {
                        // Update if record exists
                        $stmt_update_college->bind_param(
                            "ssisii",
                            $college_name[$i],
                            $college_degree[$i],
                            $college_year[$i],
                            $college_awards[$i],
                            $emp_educ_id,
                            $college_num[$i]
                        );
                        $stmt_update_college->execute();

                        // Remove from college_records to track unreferenced records
                        $college_records = array_diff($college_records, [$college_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_college->bind_param(
                            "iissis",
                            $emp_educ_id,
                            $college_num[$i],
                            $college_name[$i],
                            $college_degree[$i],
                            $college_year[$i],
                            $college_awards[$i]
                        );
                        $stmt_insert_college->execute();
                    }
                }

                // Delete unreferenced records
                if (count($college_records) > 0) {
                    $sql_delete_college = "DELETE FROM tb_emp_college WHERE emp_educ_id = ? AND emp_college_num = ?";
                    $stmt_delete_college = $conn->prepare($sql_delete_college);

                    foreach ($college_records as $college_num_to_delete) {
                        $stmt_delete_college->bind_param("ii", $emp_educ_id, $college_num_to_delete);
                        $stmt_delete_college->execute();
                    }
                }
            } else {
                // Handle case where no college data is submitted
                $sql_fetch_existing_college = "SELECT emp_college_num FROM tb_emp_college WHERE emp_educ_id = ?";
                $stmt_fetch_college = $conn->prepare($sql_fetch_existing_college);
                $stmt_fetch_college->bind_param("i", $emp_educ_id);
                $stmt_fetch_college->execute();
                $result_college = $stmt_fetch_college->get_result();

                $college_records = [];
                while ($row = $result_college->fetch_assoc()) {
                    $college_records[] = $row['emp_college_num'];
                }

                // Delete all records if no college data is provided
                if (count($college_records) > 0) {
                    $sql_delete_college = "DELETE FROM tb_emp_college WHERE emp_educ_id = ? AND emp_college_num = ?";
                    $stmt_delete_college = $conn->prepare($sql_delete_college);

                    foreach ($college_records as $college_num_to_delete) {
                        $stmt_delete_college->bind_param("ii", $emp_educ_id, $college_num_to_delete);
                        $stmt_delete_college->execute();
                    }
                }
            }



            // Step: Insert, Update, or Delete graduate studies data
            if (isset($_POST['emp_grad_num'])) {
                $grad_num = $_POST['emp_grad_num'];
                $grad_name = $_POST['emp_grad_school'];
                $grad_degree = $_POST['emp_grad_degree'];
                $grad_year = $_POST['emp_grad_year'];
                $grad_awards = $_POST['emp_grad_awards'];

                // Fetch existing records for this emp_educ_id
                $grad_records = [];
                $sql_select_grad = "SELECT emp_grad_num FROM tb_emp_grad_stud WHERE emp_educ_id = ?";
                $stmt_select_grad = $conn->prepare($sql_select_grad);
                $stmt_select_grad->bind_param("i", $emp_educ_id);
                $stmt_select_grad->execute();
                $result_grad = $stmt_select_grad->get_result();

                while ($row = $result_grad->fetch_assoc()) {
                    $grad_records[] = $row['emp_grad_num'];
                }

                // Prepare the UPDATE statement
                $sql_update_grad = "UPDATE tb_emp_grad_stud
        SET emp_grad_school = ?, emp_grad_degree = ?, emp_grad_years = ?, emp_grad_awards = ?
        WHERE emp_educ_id = ? AND emp_grad_num = ?";
                $stmt_update_grad = $conn->prepare($sql_update_grad);

                // Prepare the INSERT statement
                $sql_insert_grad = "INSERT INTO tb_emp_grad_stud (emp_educ_id, emp_grad_num, emp_grad_school, emp_grad_degree, emp_grad_years, emp_grad_awards)
        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_insert_grad = $conn->prepare($sql_insert_grad);

                for ($i = 0; $i < count($grad_num); $i++) {
                    if (in_array($grad_num[$i], $grad_records)) {
                        // Update if record exists
                        $stmt_update_grad->bind_param(
                            "ssisii",
                            $grad_name[$i],
                            $grad_degree[$i],
                            $grad_year[$i],
                            $grad_awards[$i],
                            $emp_educ_id,
                            $grad_num[$i]
                        );
                        $stmt_update_grad->execute();

                        // Remove from grad_records to track unreferenced records
                        $grad_records = array_diff($grad_records, [$grad_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_grad->bind_param(
                            "iissis",
                            $emp_educ_id,
                            $grad_num[$i],
                            $grad_name[$i],
                            $grad_degree[$i],
                            $grad_year[$i],
                            $grad_awards[$i]
                        );
                        $stmt_insert_grad->execute();
                    }
                }

                // Delete unreferenced records
                if (count($grad_records) > 0) {
                    $sql_delete_grad = "DELETE FROM tb_emp_grad_stud WHERE emp_educ_id = ? AND emp_grad_num = ?";
                    $stmt_delete_grad = $conn->prepare($sql_delete_grad);

                    foreach ($grad_records as $grad_num_to_delete) {
                        $stmt_delete_grad->bind_param("ii", $emp_educ_id, $grad_num_to_delete);
                        $stmt_delete_grad->execute();
                    }
                }
            } else {
                // Handle case where no graduate studies data is submitted
                $sql_fetch_existing_grad = "SELECT emp_grad_num FROM tb_emp_grad_stud WHERE emp_educ_id = ?";
                $stmt_fetch_grad = $conn->prepare($sql_fetch_existing_grad);
                $stmt_fetch_grad->bind_param("i", $emp_educ_id);
                $stmt_fetch_grad->execute();
                $result_grad = $stmt_fetch_grad->get_result();

                $grad_records = [];
                while ($row = $result_grad->fetch_assoc()) {
                    $grad_records[] = $row['emp_grad_num'];
                }

                // Delete all records if no graduate studies data is provided
                if (count($grad_records) > 0) {
                    $sql_delete_grad = "DELETE FROM tb_emp_grad_stud WHERE emp_educ_id = ? AND emp_grad_num = ?";
                    $stmt_delete_grad = $conn->prepare($sql_delete_grad);

                    foreach ($grad_records as $grad_num_to_delete) {
                        $stmt_delete_grad->bind_param("ii", $emp_educ_id, $grad_num_to_delete);
                        $stmt_delete_grad->execute();
                    }
                }
            }


            // Step: Insert, Update, or Delete post-graduate studies data
            if (isset($_POST['emp_post_grad_num'])) {
                $post_num = $_POST['emp_post_grad_num'];
                $post_name = $_POST['emp_post_grad_school'];
                $post_degree = $_POST['emp_post_grad_degree'];
                $post_year = $_POST['emp_post_grad_year'];
                $post_awards = $_POST['emp_post_grad_awards'];

                // Fetch existing records for this emp_educ_id
                $post_grad_records = [];
                $sql_select_post_grad = "SELECT emp_post_num FROM tb_emp_post_grad WHERE emp_educ_id = ?";
                $stmt_select_post_grad = $conn->prepare($sql_select_post_grad);
                $stmt_select_post_grad->bind_param("i", $emp_educ_id);
                $stmt_select_post_grad->execute();
                $result_post_grad = $stmt_select_post_grad->get_result();

                while ($row = $result_post_grad->fetch_assoc()) {
                    $post_grad_records[] = $row['emp_post_num'];
                }

                // Prepare the UPDATE statement
                $sql_update_post_grad = "UPDATE tb_emp_post_grad
        SET emp_post_school = ?, emp_post_degree = ?, emp_post_years = ?, emp_post_awards = ?
        WHERE emp_educ_id = ? AND emp_post_num = ?";
                $stmt_update_post_grad = $conn->prepare($sql_update_post_grad);

                // Prepare the INSERT statement
                $sql_insert_post_grad = "INSERT INTO tb_emp_post_grad (emp_educ_id, emp_post_num, emp_post_school, emp_post_degree, emp_post_years, emp_post_awards)
        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_insert_post_grad = $conn->prepare($sql_insert_post_grad);

                for ($i = 0; $i < count($post_num); $i++) {
                    if (in_array($post_num[$i], $post_grad_records)) {
                        // Update if record exists
                        $stmt_update_post_grad->bind_param(
                            "ssisii",
                            $post_name[$i],
                            $post_degree[$i],
                            $post_year[$i],
                            $post_awards[$i],
                            $emp_educ_id,
                            $post_num[$i]
                        );
                        $stmt_update_post_grad->execute();

                        // Remove from post_grad_records to track unreferenced records
                        $post_grad_records = array_diff($post_grad_records, [$post_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_post_grad->bind_param(
                            "iissis",
                            $emp_educ_id,
                            $post_num[$i],
                            $post_name[$i],
                            $post_degree[$i],
                            $post_year[$i],
                            $post_awards[$i]
                        );
                        $stmt_insert_post_grad->execute();
                    }
                }

                // Delete unreferenced records
                if (count($post_grad_records) > 0) {
                    $sql_delete_post_grad = "DELETE FROM tb_emp_post_grad WHERE emp_educ_id = ? AND emp_post_num = ?";
                    $stmt_delete_post_grad = $conn->prepare($sql_delete_post_grad);

                    foreach ($post_grad_records as $post_num_to_delete) {
                        $stmt_delete_post_grad->bind_param("ii", $emp_educ_id, $post_num_to_delete);
                        $stmt_delete_post_grad->execute();
                    }
                }
            } else {
                // Handle case where no post-graduate data is submitted
                $sql_fetch_existing_post_grad = "SELECT emp_post_num FROM tb_emp_post_grad WHERE emp_educ_id = ?";
                $stmt_fetch_post_grad = $conn->prepare($sql_fetch_existing_post_grad);
                $stmt_fetch_post_grad->bind_param("i", $emp_educ_id);
                $stmt_fetch_post_grad->execute();
                $result_post_grad = $stmt_fetch_post_grad->get_result();

                $post_grad_records = [];
                while ($row = $result_post_grad->fetch_assoc()) {
                    $post_grad_records[] = $row['emp_post_num'];
                }

                // Delete all records if no post-graduate data is provided
                if (count($post_grad_records) > 0) {
                    $sql_delete_post_grad = "DELETE FROM tb_emp_post_grad WHERE emp_educ_id = ? AND emp_post_num = ?";
                    $stmt_delete_post_grad = $conn->prepare($sql_delete_post_grad);

                    foreach ($post_grad_records as $post_num_to_delete) {
                        $stmt_delete_post_grad->bind_param("ii", $emp_educ_id, $post_num_to_delete);
                        $stmt_delete_post_grad->execute();
                    }
                }
            }


        } else {
            echo "No faculty member found with the specified card number.";
        }
        $stmt->close();
    } else {
        echo "Error preparing the SQL statement.";
    }
} else {
    echo "Session error: Faculty card number not found.";
}

$conn->close();
