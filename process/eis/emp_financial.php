<?php

header('Content-Type: application/json');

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

            // Fetch the form data
            $campus = $_POST['emp_campus'];
            $status = $_POST['emp_status_employment'];
            $status = $_POST['emp_status_employment'] ?? "Others";
            $otherstats = $_POST['emp_status_other'] ?? "N/A";

            if ($status != "Others") {
                $otherstats = "N/A";
            }

            // Setting N/A if faculty rank is not applicable
            $no_rank = isset($_POST['emp_teaching_not_applicable']) ? true : false;
            if ($no_rank) {
                $facultrank = "N/A";
            } else {
                $facultrank = $_POST['emp_faculty_rank'];
            }

            $subjects = $_POST['subjects'] ?? []; // Get selected subjects array
            $subjects_list = implode(", ", $subjects); // Convert the array into a comma-separated string

            $famincome = $_POST['emp_financial_info'];
            $mem4ps = $_POST['emp_4Ps'];
            $scholar = $_POST['emp_scholarship'];
            $scholar = $_POST['emp_scholarship'] ?? "No";
            $scholarfund = $_POST['emp_scholar'] ?? "N/A";

            if ($scholar === "No") {
                $scholarfund = "N/A";
            }

            $otheremployed = $_POST['emp_working_stud'];

            $living = $_POST['living'];
            $living = $_POST['living'] ?? "Others";
            $otherliving = $_POST['other'] ?? "N/A";

            if ($scholar != "Others") {
                $otherliving = "N/A";
            }

            $address = $_POST['living-add'];
            $telno = $_POST['tel-no'];
            $landlord = $_POST['land-lady'];
            $housematerial = $_POST['materials'];
            $naturaldisas = $_POST['disaster'];
            $transport = $_POST['travel'];
            $transport = $_POST['travel'] ?? "Others";
            $othertransport = $_POST['transport'] ?? "N/A";

            if ($scholar != "Others") {
                $othertransport = "N/A";
            }

            $fare = $_POST['fare'];
            $gas = $_POST['gas'];

            // Step 2: Check if an education record already exists for the user
            $sql_check = "SELECT emp_finan_id FROM tb_emp_financial WHERE faculty_ID = ?";
            $stmt = $conn->prepare($sql_check);
            $stmt->bind_param("i", $faculty_ID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing record
                $sql_update = "UPDATE tb_emp_financial SET emp_campus = ?, emp_status_employ = ?, emp_status_spec = ?, emp_faculty_rank = ?, emp_subjects = ?,
                emp_monthly_income = ?, emp_fourps_member = ?, emp_schor_recep = ?, emp_fund_type = ?, emp_other_employed = ?,
                emp_living_arrangement = ?, emp_other_living = ?, emp_living_address = ?, emp_living_tel = ?, emp_landlady_lord = ?,
                emp_house_materials = ?, emp_prone_disasters = ?, emp_going_school = ?, emp_transport = ?, emp_commute_fare = ?, emp_gas_expenses = ? WHERE faculty_ID = ?";
                $stmt = $conn->prepare($sql_update);
                $stmt->bind_param(
                    "sssssssssssssssssssssi",
                    $campus,
                    $status,
                    $otherstats,
                    $facultrank,
                    $subjects_list,
                    $famincome,
                    $mem4ps,
                    $scholar,
                    $scholarfund,
                    $otheremployed,
                    $living,
                    $otherliving,
                    $address,
                    $telno,
                    $landlord,
                    $housematerial,
                    $naturaldisas,
                    $transport,
                    $othertransport,
                    $fare,
                    $gas,
                    $faculty_ID
                );
                $stmt->execute();

                $emp_finan_id = $result->fetch_assoc()['emp_finan_id'];
            } else {
                // Insert new record and capture the new emp_educ_ids
                $sql_insert = "INSERT INTO tb_emp_financial (faculty_ID, emp_campus, emp_status_employ, emp_status_spec, emp_faculty_rank, emp_subjects,
            emp_monthly_income, emp_fourps_member, emp_schor_recep, emp_fund_type, emp_other_employed,
            emp_living_arrangement, emp_other_living, emp_living_address, emp_living_tel, emp_landlady_lord,
            emp_house_materials, emp_prone_disasters, emp_going_school, emp_transport, emp_commute_fare, emp_gas_expenses) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param(
                    "isssssssssssssssssssss",
                    $faculty_ID,
                    $campus,
                    $status,
                    $otherstats,
                    $facultrank,
                    $subjects_list,
                    $famincome,
                    $mem4ps,
                    $scholar,
                    $scholarfund,
                    $otheremployed,
                    $living,
                    $otherliving,
                    $address,
                    $telno,
                    $landlord,
                    $housematerial,
                    $naturaldisas,
                    $transport,
                    $othertransport,
                    $fare,
                    $gas
                );
                $stmt->execute();
                $emp_finan_id = $conn->insert_id;
            }

            if (isset($_POST['emp_load_number'])) {
                $load_num = $_POST['emp_load_number'];
                $load_college = $_POST['emp_load_college'];
                $load_level = $_POST['emp_load_level'];
                $load_units = $_POST['emp_load_units'];
            
                // Fetch existing records for this emp_finan_id
                $teach_load_record = [];
                $sql_select = "SELECT emp_load_no FROM tb_emp_teaching_load WHERE emp_finan_id = ?";
                $stmt_select = $conn->prepare($sql_select);
                $stmt_select->bind_param("i", $emp_finan_id);
                $stmt_select->execute();
                $result = $stmt_select->get_result();
            
                while ($row = $result->fetch_assoc()) {
                    $teach_load_record[] = $row['emp_load_no'];
                }
            
                // Prepare the UPDATE statement
                $sql_update_teach_load = "UPDATE tb_emp_teaching_load
                    SET emp_load_colleges = ?, emp_load_lvl = ?, emp_load_units = ?
                    WHERE emp_finan_id = ? AND emp_load_no = ?";
                $stmt_update = $conn->prepare($sql_update_teach_load);
            
                // Prepare the INSERT statement
                $sql_insert_teach_load = "INSERT INTO tb_emp_teaching_load (emp_finan_id, emp_load_no, emp_load_colleges, emp_load_lvl, emp_load_units)
                    VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert_teach_load);
            
                for ($i = 0; $i < count($load_num); $i++) {
                    if (in_array($load_num[$i], $teach_load_record)) {
                        // Update if record exists
                        $stmt_update->bind_param("ssiii", $load_college[$i], $load_level[$i], $load_units[$i], $emp_finan_id, $load_num[$i]);
                        $stmt_update->execute();
            
                        // Remove from teach_load_record to track unreferenced records
                        $teach_load_record = array_diff($teach_load_record, [$load_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert->bind_param("iissi", $emp_finan_id, $load_num[$i], $load_college[$i], $load_level[$i], $load_units[$i]);
                        $stmt_insert->execute();
                    }
                }
            
                // Delete unreferenced records
                if (count($teach_load_record) > 0) {
                    $sql_delete_teach_load = "DELETE FROM tb_emp_teaching_load WHERE emp_finan_id = ? AND emp_load_no = ?";
                    $stmt_delete = $conn->prepare($sql_delete_teach_load);
            
                    foreach ($teach_load_record as $load_no_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_finan_id, $load_no_to_delete);
                        $stmt_delete->execute();
                    }
                }
            } else {
                // Handle the case where no teaching load is provided
                $sql_fetch_existing = "SELECT emp_load_no FROM tb_emp_teaching_load WHERE emp_finan_id = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_existing);
                $stmt_fetch->bind_param("i", $emp_finan_id);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();
            
                $teach_load_record = [];
                while ($row = $result->fetch_assoc()) {
                    $teach_load_record[] = $row['emp_load_no'];
                }
            
                // Delete all records if no teaching load is provided
                if (count($teach_load_record) > 0) {
                    $sql_delete_teach_load = "DELETE FROM tb_emp_teaching_load WHERE emp_finan_id = ? AND emp_load_no = ?";
                    $stmt_delete = $conn->prepare($sql_delete_teach_load);
            
                    foreach ($teach_load_record as $load_no_to_delete) {
                        $stmt_delete->bind_param("ii", $emp_finan_id, $load_no_to_delete);
                        $stmt_delete->execute();
                    }
                }
            }
            


            if (isset($_POST['position_number'])) {
                $position_num = $_POST['position_number'];
                $position_campus = $_POST['position_campus'];
                $position_office = $_POST['position_office'];
                $position_post = $_POST['position_position'];
            
                // Fetch existing records for this emp_finan_id
                $position_records = [];
                $sql_select_position = "SELECT position_no FROM tb_emp_position WHERE emp_finan_id = ?";
                $stmt_select_position = $conn->prepare($sql_select_position);
                $stmt_select_position->bind_param("i", $emp_finan_id);
                $stmt_select_position->execute();
                $result_position = $stmt_select_position->get_result();
            
                while ($row = $result_position->fetch_assoc()) {
                    $position_records[] = $row['position_no'];
                }
            
                // Prepare the UPDATE statement
                $sql_update_position = "UPDATE tb_emp_position
                    SET position_campus = ?, position_office = ?, position_position = ?
                    WHERE emp_finan_id = ? AND position_no = ?";
                $stmt_update_position = $conn->prepare($sql_update_position);
            
                // Prepare the INSERT statement
                $sql_insert_position = "INSERT INTO tb_emp_position (emp_finan_id, position_no, position_campus, position_office, position_position)
                    VALUES (?, ?, ?, ?, ?)";
                $stmt_insert_position = $conn->prepare($sql_insert_position);
            
                for ($i = 0; $i < count($position_num); $i++) {
                    if (in_array($position_num[$i], $position_records)) {
                        // Update if record exists
                        $stmt_update_position->bind_param(
                            "sssii",
                            $position_campus[$i],
                            $position_office[$i],
                            $position_post[$i],
                            $emp_finan_id,
                            $position_num[$i]
                        );
                        $stmt_update_position->execute();
            
                        // Remove from position_records to track unreferenced records
                        $position_records = array_diff($position_records, [$position_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_position->bind_param(
                            "iisss",
                            $emp_finan_id,
                            $position_num[$i],
                            $position_campus[$i],
                            $position_office[$i],
                            $position_post[$i]
                        );
                        $stmt_insert_position->execute();
                    }
                }
            
                // Delete unreferenced records
                if (count($position_records) > 0) {
                    $sql_delete_position = "DELETE FROM tb_emp_position WHERE emp_finan_id = ? AND position_no = ?";
                    $stmt_delete_position = $conn->prepare($sql_delete_position);
            
                    foreach ($position_records as $position_no_to_delete) {
                        $stmt_delete_position->bind_param("ii", $emp_finan_id, $position_no_to_delete);
                        $stmt_delete_position->execute();
                    }
                }
            } else {
                // Handle the case where no positions are provided
                $sql_fetch_existing_position = "SELECT position_no FROM tb_emp_position WHERE emp_finan_id = ?";
                $stmt_fetch_position = $conn->prepare($sql_fetch_existing_position);
                $stmt_fetch_position->bind_param("i", $emp_finan_id);
                $stmt_fetch_position->execute();
                $result_position = $stmt_fetch_position->get_result();
            
                $position_records = [];
                while ($row = $result_position->fetch_assoc()) {
                    $position_records[] = $row['position_no'];
                }
            
                // Delete all records if no positions are provided
                if (count($position_records) > 0) {
                    $sql_delete_position = "DELETE FROM tb_emp_position WHERE emp_finan_id = ? AND position_no = ?";
                    $stmt_delete_position = $conn->prepare($sql_delete_position);
            
                    foreach ($position_records as $position_no_to_delete) {
                        $stmt_delete_position->bind_param("ii", $emp_finan_id, $position_no_to_delete);
                        $stmt_delete_position->execute();
                    }
                }
            }
            


            if (isset($_POST['desig_number'])) {
                $desig_num = $_POST['desig_number'];
                $desig_campus = $_POST['desig_campus'];
                $desig_office = $_POST['desig_office'];
                $desig_post = $_POST['desig_position'];
            
                // Fetch existing records for this emp_finan_id
                $designation_records = [];
                $sql_select_designation = "SELECT designation_no FROM tb_emp_designation WHERE emp_finan_id = ?";
                $stmt_select_designation = $conn->prepare($sql_select_designation);
                $stmt_select_designation->bind_param("i", $emp_finan_id);
                $stmt_select_designation->execute();
                $result_designation = $stmt_select_designation->get_result();
            
                while ($row = $result_designation->fetch_assoc()) {
                    $designation_records[] = $row['designation_no'];
                }
            
                // Prepare the UPDATE statement
                $sql_update_designation = "UPDATE tb_emp_designation
                    SET designation_campus = ?, designation_office = ?, designation_designations = ?
                    WHERE emp_finan_id = ? AND designation_no = ?";
                $stmt_update_designation = $conn->prepare($sql_update_designation);
            
                // Prepare the INSERT statement
                $sql_insert_designation = "INSERT INTO tb_emp_designation (emp_finan_id, designation_no, designation_campus, designation_office, designation_designations)
                    VALUES (?, ?, ?, ?, ?)";
                $stmt_insert_designation = $conn->prepare($sql_insert_designation);
            
                for ($i = 0; $i < count($desig_num); $i++) {
                    if (in_array($desig_num[$i], $designation_records)) {
                        // Update if record exists
                        $stmt_update_designation->bind_param(
                            "sssii",
                            $desig_campus[$i],
                            $desig_office[$i],
                            $desig_post[$i],
                            $emp_finan_id,
                            $desig_num[$i]
                        );
                        $stmt_update_designation->execute();
            
                        // Remove from designation_records to track unreferenced records
                        $designation_records = array_diff($designation_records, [$desig_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_designation->bind_param(
                            "iisss",
                            $emp_finan_id,
                            $desig_num[$i],
                            $desig_campus[$i],
                            $desig_office[$i],
                            $desig_post[$i]
                        );
                        $stmt_insert_designation->execute();
                    }
                }
            
                // Delete unreferenced records
                if (count($designation_records) > 0) {
                    $sql_delete_designation = "DELETE FROM tb_emp_designation WHERE emp_finan_id = ? AND designation_no = ?";
                    $stmt_delete_designation = $conn->prepare($sql_delete_designation);
            
                    foreach ($designation_records as $designation_no_to_delete) {
                        $stmt_delete_designation->bind_param("ii", $emp_finan_id, $designation_no_to_delete);
                        $stmt_delete_designation->execute();
                    }
                }
            } else {
                // Handle the case where no designations are provided
                $sql_fetch_existing_designation = "SELECT designation_no FROM tb_emp_designation WHERE emp_finan_id = ?";
                $stmt_fetch_designation = $conn->prepare($sql_fetch_existing_designation);
                $stmt_fetch_designation->bind_param("i", $emp_finan_id);
                $stmt_fetch_designation->execute();
                $result_designation = $stmt_fetch_designation->get_result();
            
                $designation_records = [];
                while ($row = $result_designation->fetch_assoc()) {
                    $designation_records[] = $row['designation_no'];
                }
            
                // Delete all records if no designations are provided
                if (count($designation_records) > 0) {
                    $sql_delete_designation = "DELETE FROM tb_emp_designation WHERE emp_finan_id = ? AND designation_no = ?";
                    $stmt_delete_designation = $conn->prepare($sql_delete_designation);
            
                    foreach ($designation_records as $designation_no_to_delete) {
                        $stmt_delete_designation->bind_param("ii", $emp_finan_id, $designation_no_to_delete);
                        $stmt_delete_designation->execute();
                    }
                }
            }
            




            if (isset($_POST['non_emp_work_load_number'])) {
                $work_expe_num = $_POST['non_emp_work_load_number'];
                $work_expe_details = $_POST['non_emp_inclu_det'];
                $work_expe_post = $_POST['non_emp_pos_title'];
                $work_expe_dept = $_POST['non_emp_dept'];
                $work_expe_month = $_POST['non_emp_montly_sal'];
                $work_expe_slry = $_POST['non_emp_job_sal'];
                $work_expe_stats = $_POST['non_emp_stats_app'];
                $work_expe_gov_service = $_POST['non_emp_goverment'];
            
                // Fetch existing records for this emp_finan_id
                $work_expe_records = [];
                $sql_select_work = "SELECT work_expe_num FROM tb_emp_work_expe WHERE emp_finan_id = ?";
                $stmt_select_work = $conn->prepare($sql_select_work);
                $stmt_select_work->bind_param("i", $emp_finan_id);
                $stmt_select_work->execute();
                $result_work = $stmt_select_work->get_result();
            
                while ($row = $result_work->fetch_assoc()) {
                    $work_expe_records[] = $row['work_expe_num'];
                }
            
                // Prepare the UPDATE statement
                $sql_update_work = "UPDATE tb_emp_work_expe
                    SET work_expe_details = ?, work_expe_position = ?, work_expe_daoc = ?, work_expe_salary = ?, work_expe_pay = ?, work_expe_status = ?, work_expe_gov_service = ?
                    WHERE emp_finan_id = ? AND work_expe_num = ?";
                $stmt_update_work = $conn->prepare($sql_update_work);
            
                // Prepare the INSERT statement
                $sql_insert_work = "INSERT INTO tb_emp_work_expe (emp_finan_id, work_expe_num, work_expe_details, work_expe_position, work_expe_daoc, work_expe_salary, work_expe_pay, work_expe_status, work_expe_gov_service)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt_insert_work = $conn->prepare($sql_insert_work);
            
                for ($i = 0; $i < count($work_expe_num); $i++) {
                    if (in_array($work_expe_num[$i], $work_expe_records)) {
                        // Update if record exists
                        $stmt_update_work->bind_param(
                            "sssiissii",
                            $work_expe_details[$i],
                            $work_expe_post[$i],
                            $work_expe_dept[$i],
                            $work_expe_month[$i],
                            $work_expe_slry[$i],
                            $work_expe_stats[$i],
                            $work_expe_gov_service[$i],
                            $emp_finan_id,
                            $work_expe_num[$i]
                        );
                        $stmt_update_work->execute();
            
                        // Remove from work_expe_records to track unreferenced records
                        $work_expe_records = array_diff($work_expe_records, [$work_expe_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_work->bind_param(
                            "iisssiiss",
                            $emp_finan_id,
                            $work_expe_num[$i],
                            $work_expe_details[$i],
                            $work_expe_post[$i],
                            $work_expe_dept[$i],
                            $work_expe_month[$i],
                            $work_expe_slry[$i],
                            $work_expe_stats[$i],
                            $work_expe_gov_service[$i]
                        );
                        $stmt_insert_work->execute();
                    }
                }
            
                // Delete unreferenced records
                if (count($work_expe_records) > 0) {
                    $sql_delete_work = "DELETE FROM tb_emp_work_expe WHERE emp_finan_id = ? AND work_expe_num = ?";
                    $stmt_delete_work = $conn->prepare($sql_delete_work);
            
                    foreach ($work_expe_records as $work_expe_num_to_delete) {
                        $stmt_delete_work->bind_param("ii", $emp_finan_id, $work_expe_num_to_delete);
                        $stmt_delete_work->execute();
                    }
                }
            } else {
                // Handle the case where no work experience is provided
                $sql_fetch_existing_work = "SELECT work_expe_num FROM tb_emp_work_expe WHERE emp_finan_id = ?";
                $stmt_fetch_work = $conn->prepare($sql_fetch_existing_work);
                $stmt_fetch_work->bind_param("i", $emp_finan_id);
                $stmt_fetch_work->execute();
                $result_work = $stmt_fetch_work->get_result();
            
                $work_expe_records = [];
                while ($row = $result_work->fetch_assoc()) {
                    $work_expe_records[] = $row['work_expe_num'];
                }
            
                // Delete all records if no work experience is provided
                if (count($work_expe_records) > 0) {
                    $sql_delete_work = "DELETE FROM tb_emp_work_expe WHERE emp_finan_id = ? AND work_expe_num = ?";
                    $stmt_delete_work = $conn->prepare($sql_delete_work);
            
                    foreach ($work_expe_records as $work_expe_num_to_delete) {
                        $stmt_delete_work->bind_param("ii", $emp_finan_id, $work_expe_num_to_delete);
                        $stmt_delete_work->execute();
                    }
                }
            }
            
            if (isset($_POST['emp_out_num'])) {
                $emp_outside_num = $_POST['emp_out_num'];
                $emp_outside_name = $_POST['emp_out_name'];
                $emp_outside_hrs = $_POST['emp_out_hrs'];
                $emp_outside_months = $_POST['emp_out_months'];
            
                // Fetch existing records for this emp_finan_id
                $outside_records = [];
                $sql_select_outside = "SELECT outside_no FROM tb_emp_employ_outside WHERE emp_finan_id = ?";
                $stmt_select_outside = $conn->prepare($sql_select_outside);
                $stmt_select_outside->bind_param("i", $emp_finan_id);
                $stmt_select_outside->execute();
                $result_outside = $stmt_select_outside->get_result();
            
                while ($row = $result_outside->fetch_assoc()) {
                    $outside_records[] = $row['outside_no'];
                }
            
                // Prepare the UPDATE statement
                $sql_update_outside = "UPDATE tb_emp_employ_outside
                    SET outside_company = ?, outside_hrs_work = ?, outside_months_service = ?
                    WHERE emp_finan_id = ? AND outside_no = ?";
                $stmt_update_outside = $conn->prepare($sql_update_outside);
            
                // Prepare the INSERT statement
                $sql_insert_outside = "INSERT INTO tb_emp_employ_outside (emp_finan_id, outside_no, outside_company, outside_hrs_work, outside_months_service)
                    VALUES (?, ?, ?, ?, ?)";
                $stmt_insert_outside = $conn->prepare($sql_insert_outside);
            
                for ($i = 0; $i < count($emp_outside_num); $i++) {
                    if (in_array($emp_outside_num[$i], $outside_records)) {
                        // Update if record exists
                        $stmt_update_outside->bind_param(
                            "siiii",
                            $emp_outside_name[$i],
                            $emp_outside_hrs[$i],
                            $emp_outside_months[$i],
                            $emp_finan_id,
                            $emp_outside_num[$i]
                        );
                        $stmt_update_outside->execute();
            
                        // Remove from outside_records to track unreferenced records
                        $outside_records = array_diff($outside_records, [$emp_outside_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert_outside->bind_param(
                            "iisii",
                            $emp_finan_id,
                            $emp_outside_num[$i],
                            $emp_outside_name[$i],
                            $emp_outside_hrs[$i],
                            $emp_outside_months[$i]
                        );
                        $stmt_insert_outside->execute();
                    }
                }
            
                // Delete unreferenced records
                if (count($outside_records) > 0) {
                    $sql_delete_outside = "DELETE FROM tb_emp_employ_outside WHERE emp_finan_id = ? AND outside_no = ?";
                    $stmt_delete_outside = $conn->prepare($sql_delete_outside);
            
                    foreach ($outside_records as $outside_no_to_delete) {
                        $stmt_delete_outside->bind_param("ii", $emp_finan_id, $outside_no_to_delete);
                        $stmt_delete_outside->execute();
                    }
                }
            } else {
                // Handle the case where no outside employment data is provided
                $sql_fetch_existing_outside = "SELECT outside_no FROM tb_emp_employ_outside WHERE emp_finan_id = ?";
                $stmt_fetch_outside = $conn->prepare($sql_fetch_existing_outside);
                $stmt_fetch_outside->bind_param("i", $emp_finan_id);
                $stmt_fetch_outside->execute();
                $result_outside = $stmt_fetch_outside->get_result();
            
                $outside_records = [];
                while ($row = $result_outside->fetch_assoc()) {
                    $outside_records[] = $row['outside_no'];
                }
            
                // Delete all records if no outside employment data is provided
                if (count($outside_records) > 0) {
                    $sql_delete_outside = "DELETE FROM tb_emp_employ_outside WHERE emp_finan_id = ? AND outside_no = ?";
                    $stmt_delete_outside = $conn->prepare($sql_delete_outside);
            
                    foreach ($outside_records as $outside_no_to_delete) {
                        $stmt_delete_outside->bind_param("ii", $emp_finan_id, $outside_no_to_delete);
                        $stmt_delete_outside->execute();
                    }
                }
            }
            

          // After all operations are successful, send a JSON response
            echo json_encode([
                "success" => true,
                "message" => "Record updated successfully"
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Faculty not found."
            ]);
        }
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Error in database connection."
        ]);
    }
} else {
    echo json_encode([
        "success" => false,
        "message" => "No user logged in."
    ]);
}
