<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../server/conn.php';

$loggedInUsersrcode = $_SESSION['emp_card'] ?? null;

if ($loggedInUsersrcode) {
    // Step 1: Fetch the faculty_ID from tb_faculty table using a prepared statement
    $sql_fetch_id = "SELECT faculty_ID FROM tb_faculty WHERE emp_card = ?";
    $stmt = $conn->prepare($sql_fetch_id);

    if ($stmt) {
        $stmt->bind_param("s", $loggedInUsersrcode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $faculty_ID = $row['faculty_ID'];

            // Get the data from the form submission
            $height = $_POST['emp_height'];
            $weight = $_POST['emp_weight'];
            $bloodtype = $_POST['emp_blood'];
            $disable = $_POST['emp_disability'] ?? "No";
            $disabilitycert = ($disable === "No") ? "No" : ($_POST['emp_med_cert'] ?? "No");

            // Get the selected conditions and convert them into a comma-separated string
            $condition = $_POST['emp_condition'] ?? []; // Default to empty array if no conditions selected
            $condition_list = implode(", ", $condition); // Convert array to comma-separated string

            $pwd = ($disable === "No") ? "No" : ($_POST['emp_pwd_id'] ?? "No");
            $pwdid = ($disable === "No") ? "N/A" : ($_POST['emp_pwd_id_no'] ?? "N/A");

            $medtreat = $_POST['emp_medical_treatment'];
            $med_condition = $_POST['emp_current_medical_condition'];

            $med_condition = $_POST['emp_current_medical_condition'] ?? "No";
            $othercondition = ($med_condition === "No") ? "N/A" : ($_POST['emp-current-medical-condition'] ?? "N/A");

            $famhistory = $_POST['emp_family_medical_history'];
            $famhistory = $_POST['emp_family_medical_history'] ?? "No";
            $otherfamhistory = ($famhistory === "No") ? "N/A" : ($_POST['emp_family_history_details'] ?? "N/A");
            $currmeds = $_POST['emp_current_medications'];

            // Handle position: Convert selected position into a comma-separated string
            $prob_condition = $_POST['problem'] ?? []; // Get selected condition array
            $prob_condition_list = implode(", ", $prob_condition); // Convert the array into a comma-separated string

            // Get the new form data related to family abuse
            $emp_fam_abuse = isset($_POST['emp_fam_abuse']) ? $_POST['emp_fam_abuse'] : 'N/A';
            $fam_abuse = $_POST['emp_fam_abuse_type'] ?? []; // Get selected condition array
            $fam_abuse_list = implode(", ", $fam_abuse); // Convert the array into a comma-separated string
            $emp_fam_other = isset($_POST['emp_fam_other']) ? $_POST['emp_fam_other'] : 'N/A';
            $emp_fam_report = isset($_POST['emp_fam_report']) ? $_POST['emp_fam_report'] : 'No';

            // Get the new form data related to family abuse
            $emp_partner_abuse = isset($_POST['emp_partner_abuse']) ? $_POST['emp_partner_abuse'] : 'N/A';

            $partner_abuse = $_POST['emp_partner_abuse_type'] ?? []; // Get selected condition array
            $partner_abuse_list = implode(", ", $partner_abuse); // Convert the array into a comma-separated string
            $emp_partner_other = isset($_POST['emp_partner_other']) ? $_POST['emp_partner_other'] : 'N/A';
            $emp_partner_report = isset($_POST['emp_partner_report']) ? $_POST['emp_partner_report'] : 'No';

            // Get the new form data related to family abuse
            $emp_people_abuse = isset($_POST['emp_people_abuse']) ? $_POST['emp_people_abuse'] : 'N/A';
            // Handle position: Convert selected position into a comma-separated string
            $people_abuse = $_POST['emp_people_abuse_type'] ?? []; // Get selected condition array
            $people_abuse_list = implode(", ", $people_abuse); // Convert the array into a comma-separated string
            
            $emp_people_other = isset($_POST['emp_people_other']) ? $_POST['emp_people_other'] : 'N/A';
            $emp_people_report = isset($_POST['emp_people_report']) ? $_POST['emp_people_report'] : 'No';
            $emp_people_confide = isset($_POST['emp_trusted_person']) ? $_POST['emp_trusted_person'] : 'No';

            $sexactive = $_POST['emp_sex_active'];
            $hivtest = isset($_POST['emp_HIV_AIDS']) ? $_POST['emp_HIV_AIDS'] : 'N/A';
            $hivmonths = isset($_POST['emp_HIV_test']) ? $_POST['emp_HIV_test'] : 'N/A';
            $hivresult = isset($_POST['emp_result']) ? $_POST['emp_result'] : 'No';
            $testloc = isset($_POST['emp_test_loc']) ? $_POST['emp_test_loc'] : 'N/A';
            $otherloc = isset($_POST['emp_other_loc']) ? $_POST['emp_other_loc'] : 'N/A';
            $pregnant = $_POST['emp_pregnant'];
            $pregmonths = isset($_POST['emp_preg_month']) ? $_POST['emp_preg_month'] : 'N/A';
            $givenbirth = $_POST['emp_given_birth'];
            $timesbirth = isset($_POST['emp_birth_times']) ? $_POST['emp_birth_times'] : 'N/A';
            $pregloss = $_POST['emp_preg_loss'];
            $impragnate = $_POST['emp_impregnated'];
            $skipmeals = $_POST['emp_food_security'];
            $eatless = $_POST['emp_eating_less'];
            $noteat = $_POST['emp_hunger'];
            $loseweight = $_POST['emp_weight_loss'];

            // Step 2: Check if a medical record already exists for the user
            $sql_check = "SELECT emp_medic_id FROM tb_emp_medical WHERE faculty_ID = ?";
            $stmt = $conn->prepare($sql_check);
            $stmt->bind_param("i", $faculty_ID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing record

                $sql_update = "UPDATE tb_emp_medical
                                SET emp_height = ?, emp_weight = ?, emp_blood_type = ?, emp_person_with_disability = ?, emp_disability = ?, emp_all_disability = ?, emp_pwd_id = ?, emp_pwd_id_no = ?, emp_past_med_treatment = ?, emp_curr_med_condition = ?, emp_condition_spec = ?, emp_med_history = ?,
                                    emp_history_spec = ?, emp_curr_take_med = ?, emp_child_adole = ?, emp_fam_abuse = ?, emp_type_fam = ?, emp_fam_others = ?, emp_fam_report = ?, emp_partner_abuse = ?,
                                    emp_type_partner = ?, emp_partner_other = ?, emp_partner_report = ?, emp_people_abuse = ?, emp_type_people = ?, emp_people_other = ?, emp_people_report = ?, emp_confide = ?,
                                    emp_sexually_active = ?, emp_tested_hiv_aids = ?, emp_month_tested_hiv = ?, emp_get_hiv_result = ?, emp_where_hiv_test = ?, emp_hiv_others_specify = ?, emp_pregnant = ?,
                                    emp_preg_months = ?, emp_given_birth = ?, emp_time_given_birth = ?, emp_pregnancy_loss = ?, emp_impregnated = ?, emp_cut_skip = ?, emp_eat_less = ?, emp_did_not_eat = ?, emp_lose_weight = ?
                                WHERE faculty_ID = ?";
                $stmt = $conn->prepare($sql_update);
                $stmt->bind_param(
                    "dissssssssssssssssssssssssssssssssssssssssssi",
                    $height,
                    $weight,
                    $bloodtype,
                    $disable,
                    $disabilitycert,
                    $condition_list,
                    $pwd,
                    $pwdid,
                    $medtreat,
                    $med_condition,
                    $othercondition,
                    $famhistory,
                    $otherfamhistory,
                    $currmeds,
                    $prob_condition_list,
                    $emp_fam_abuse,
                    $fam_abuse_list,
                    $emp_fam_other,
                    $emp_fam_report,
                    $emp_partner_abuse,
                    $partner_abuse_list,
                    $emp_partner_other,
                    $emp_partner_report,
                    $emp_people_abuse,
                    $people_abuse_list,
                    $emp_people_other,
                    $emp_people_report,
                    $emp_people_confide,
                    $sexactive,
                    $hivtest,
                    $hivmonths,
                    $hivresult,
                    $testloc,
                    $otherloc,
                    $pregnant,
                    $pregmonths,
                    $givenbirth,
                    $timesbirth,
                    $pregloss,
                    $impragnate,
                    $skipmeals,
                    $eatless,
                    $noteat,
                    $loseweight,
                    $faculty_ID

                );
                $stmt->execute();
                $emp_medic_id = $result->fetch_assoc()['emp_medic_id'];

                echo "Record updated successfully!";
            } else {
                // Insert new record
                $sql_insert = "INSERT INTO tb_emp_medical
                (faculty_ID, emp_height, emp_weight, emp_blood_type, emp_person_with_disability, emp_disability, emp_all_disability, emp_pwd_id, emp_pwd_id_no, emp_past_med_treatment, emp_curr_med_condition, emp_condition_spec, emp_med_history,
                emp_history_spec, emp_curr_take_med, emp_child_adole, emp_fam_abuse, emp_type_fam, emp_fam_others, emp_fam_report, emp_partner_abuse,
                emp_type_partner, emp_partner_other, emp_partner_report, emp_people_abuse, emp_type_people, emp_people_other, emp_people_report, emp_confide,
                emp_sexually_active, emp_tested_hiv_aids, emp_month_tested_hiv, emp_get_hiv_result, emp_where_hiv_test, emp_hiv_others_specify, emp_pregnant,
                emp_preg_months, emp_given_birth, emp_time_given_birth, emp_pregnancy_loss, emp_impregnated, emp_cut_skip, emp_eat_less, emp_did_not_eat, emp_lose_weight)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param(
                    "idissssssssssssssssssssssssssssssssssssssssss",
                    $faculty_ID,
                    $height,
                    $weight,
                    $bloodtype,
                    $disable,
                    $disabilitycert,
                    $condition_list,
                    $pwd,
                    $pwdid,
                    $medtreat,
                    $med_condition,
                    $othercondition,
                    $famhistory,
                    $otherfamhistory,
                    $currmeds,
                    $prob_condition_list,
                    $emp_fam_abuse,
                    $fam_abuse_list,
                    $emp_fam_other,
                    $emp_fam_report,
                    $emp_partner_abuse,
                    $partner_abuse_list,
                    $emp_partner_other,
                    $emp_partner_report,
                    $emp_people_abuse,
                    $people_abuse_list,
                    $emp_people_other,
                    $emp_people_report,
                    $emp_people_confide,
                    $sexactive,
                    $hivtest,
                    $hivmonths,
                    $hivresult,
                    $testloc,
                    $otherloc,
                    $pregnant,
                    $pregmonths,
                    $givenbirth,
                    $timesbirth,
                    $pregloss,
                    $impragnate,
                    $skipmeals,
                    $eatless,
                    $noteat,
                    $loseweight
                );
                $stmt->execute();
                echo "New record inserted successfully!";
                $emp_medic_id = $conn->insert_id;
            }

            if (isset($_POST['emp_condition_num'])) {
                $condition_num = $_POST['emp_condition_num'];
                $condition = $_POST['emp_condition_name'];
                $age = $_POST['emp_age'];
                $year = $_POST['emp_year'];
                $clinic = $_POST['emp_hospital_clinic'];
                $status = $_POST['emp_status'];
            
                // Fetch existing records for this emp_medic_id
                $existing_records = [];
                $sql_select = "SELECT emp_condition_num FROM tb_emp_treatment WHERE emp_medic_id = ?";
                $stmt_select = $conn->prepare($sql_select);
                $stmt_select->bind_param("i", $emp_medic_id);
                $stmt_select->execute();
                $result = $stmt_select->get_result();
            
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_condition_num'];
                }
            
                $sql_update_treatment = "UPDATE tb_emp_treatment
                        SET emp_condition_name = ?, emp_age = ?, emp_year = ?, emp_hospital_clinic = ?, emp_status = ?
                        WHERE emp_medic_id = ? AND emp_condition_num = ?";
                $stmt_update = $conn->prepare($sql_update_treatment);

                $sql_insert_treatment = "INSERT INTO tb_emp_treatment (emp_medic_id, emp_condition_num, emp_condition_name, emp_age, emp_year, emp_hospital_clinic, emp_status)
                                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert_treatment);

                $sql_fetch_existing = "SELECT emp_condition_num FROM tb_emp_treatment WHERE emp_medic_id = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_existing);
                $stmt_fetch->bind_param("i", $emp_medic_id);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();

                $existing_records = [];
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_condition_num'];
                }
                for ($i = 0; $i < count($condition_num); $i++) {
                    if (in_array($condition_num[$i], $existing_records)) {
                        $stmt_update->bind_param("siissii",  $condition[$i], $age[$i], $year[$i], $clinic[$i], $status[$i], $emp_medic_id, $condition_num[$i]);
                        $stmt_update->execute();
                        
                        $existing_records = array_diff($existing_records, [$condition_num[$i]]);
                    } else {
                        $stmt_insert->bind_param("iisiiss", $emp_medic_id, $condition_num[$i], $condition[$i], $age[$i], $year[$i], $clinic[$i], $status[$i]);
                        $stmt_insert->execute();
                    }
                }
                if (count($existing_records) > 0) {
                    $sql_delete_treatment = "DELETE FROM tb_emp_treatment WHERE emp_medic_id = ? AND emp_condition_num = ?";
                    $stmt_delete = $conn->prepare($sql_delete_treatment);
                    
                    foreach ($existing_records as $condition_num_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_medic_id, $condition_num_to_delete);
                        $stmt_delete->execute();
                    }
                }
            }else{
                $sql_fetch_existing = "SELECT emp_condition_num FROM tb_emp_treatment WHERE emp_medic_id = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_existing);
                $stmt_fetch->bind_param("i", $emp_medic_id);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();

                $existing_records = [];
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_condition_num'];
                }
                if (count($existing_records) > 0) {
                    $sql_delete_treatment = "DELETE FROM tb_emp_treatment WHERE emp_medic_id = ? AND emp_condition_num = ?";
                    $stmt_delete = $conn->prepare($sql_delete_treatment);
                    
                    foreach ($existing_records as $condition_num_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_medic_id, $condition_num_to_delete);
                        $stmt_delete->execute();
                    }
                }
            }


            if (isset($_POST['emp_medication_num'])) {
                $medication_num = $_POST['emp_medication_num'];
                $medication = $_POST['emp_medication'];
                $dosage = $_POST['emp_dosage'];
                $frequency = $_POST['emp_frequency'];

                // Fetch existing records for this emp_medic_id
                $existing_records = [];
                $sql_select = "SELECT emp_medication_num FROM tb_emp_med_list WHERE emp_medic_id = ?";
                $stmt_select = $conn->prepare($sql_select);
                $stmt_select->bind_param("i", $emp_medic_id);
                $stmt_select->execute();
                $result = $stmt_select->get_result();
            
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_medication_num'];
                }
            
                $sql_update_treatment = "UPDATE tb_emp_med_list
                        SET emp_medication_name = ?, emp_dosage = ?, emp_frequency = ?
                        WHERE emp_medic_id = ? AND emp_medication_num = ?";
                $stmt_update = $conn->prepare($sql_update_treatment);

                $sql_insert_treatment = "INSERT INTO tb_emp_med_list (emp_medic_id, emp_medication_num, emp_medication_name, emp_dosage, emp_frequency)
                                        VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert_treatment);

                $sql_fetch_existing = "SELECT emp_medication_num FROM tb_emp_med_list WHERE emp_medic_id = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_existing);
                $stmt_fetch->bind_param("i", $emp_medic_id);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();

                $existing_records = [];
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_medication_num'];
                }

                for ($i = 0; $i < count($medication_num); $i++) {
                    if (in_array($medication_num[$i], $existing_records)) {
                       
                        $stmt_update->bind_param("sssii",  $medication[$i], $dosage[$i], $frequency[$i], $emp_medic_id, $medication_num[$i]);
                        $stmt_update->execute();
                        
                        $existing_records = array_diff($existing_records, [$medication_num[$i]]);
                    } else {
                        $stmt_insert->bind_param("iisss", $emp_medic_id, $medication_num[$i], $medication[$i], $dosage[$i], $frequency[$i]);
                        $stmt_insert->execute();
                    }
                }

                if (count($existing_records) > 0) {
                    $sql_delete_treatment = "DELETE FROM tb_emp_med_list WHERE emp_medic_id = ? AND emp_medication_num = ?";
                    $stmt_delete = $conn->prepare($sql_delete_treatment);
                    
                    foreach ($existing_records as $medication_num_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_medic_id, $medication_num_to_delete);
                        $stmt_delete->execute();
                    }
                }

            }else{
                $sql_fetch_existing = "SELECT emp_medication_num FROM tb_emp_med_list WHERE emp_medic_id = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_existing);
                $stmt_fetch->bind_param("i", $emp_medic_id);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();

                $existing_records = [];
                while ($row = $result->fetch_assoc()) {
                    $existing_records[] = $row['emp_medication_num'];
                }

                if (count($existing_records) > 0) {
                    $sql_delete_treatment = "DELETE FROM tb_emp_med_list WHERE emp_medic_id = ? AND emp_medication_num = ?";
                    $stmt_delete = $conn->prepare($sql_delete_treatment);
                    
                    foreach ($existing_records as $medication_num_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_medic_id, $medication_num_to_delete);
                        $stmt_delete->execute();
                    }
                }
            }
            

            
        } else {
            echo "Faculty not found.";
        }
    } else {
        echo "Error in database connection.";
    }
} else {
    echo "No user logged in.";
}
$stmt->close();
$conn->close();
