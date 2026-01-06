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
            $faculty_ID = $row['faculty_ID'];
            $internet = $_POST['emp_internet_access'];

            $wifi_type = $_POST['emp_wifi_type'] ?? [];
            $wifi_type_list = implode(", ", $wifi_type);

            $gadget_type = $_POST['emp_gadget_type'] ?? [];
            $gadget_type_list = implode(", ", $gadget_type);

            $othergadget = $_POST['emp_other_gadgets'];

            $access_net = $_POST['emp_net_access'] ?? [];
            $access_net_list = implode(", ", $access_net);

            $othernet = $_POST['emp_other_net'];
            $electricity = $_POST['emp_electricity_access'];
            $gardening = $_POST['emp_land_area'];
            $landsize = isset($_POST['emp_land_area_size']) ? $_POST['emp_land_area_size'] : 'N/A';
            $verticalgarden = $_POST['emp_vertical_space'];
            $legalassist = $_POST['emp_legal_assistance'];
            $typeassist = isset($_POST['emp_type_assistance']) ? $_POST['emp_type_assistance'] : 'N/A';
            $orgbatstate = $_POST['emp_internal_org'];
            $orgoutside = $_POST['emp_external_org'];

            // Step 2: Check if a medical record already exists for the user
            $sql_check = "SELECT emp_access_id FROM tb_emp_accessibility WHERE faculty_ID = ?";
            $stmt = $conn->prepare($sql_check);
            $stmt->bind_param("i", $faculty_ID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing record

                $sql_update = "UPDATE tb_emp_accessibility
                    SET emp_access_net = ?, emp_other_net = ?, emp_gadget_device = ?, emp_other_gadgets = ?, emp_how_access_net = ?,
                    emp_other_access_net = ?, emp_access_electricity = ?, emp_land_for_gardening = ?, emp_land_square_meters = ?, emp_space_vertical_gardenig = ?, emp_need_legal_assist = ?,
                    emp_type_legal_assist = ?, emp_org_in_bsu = ?, emp_org_out_bsu = ?
                                    WHERE faculty_ID = ?";
                $stmt = $conn->prepare($sql_update);
                $stmt->bind_param(
                    "ssssssssssssssi",
                    $internet,
                    $wifi_type_list,
                    $gadget_type_list,
                    $othergadget,
                    $access_net_list,
                    $othernet,
                    $electricity,
                    $gardening,
                    $landsize,
                    $verticalgarden,
                    $legalassist,
                    $typeassist,
                    $orgbatstate,
                    $orgoutside,
                    $faculty_ID
                );
                $stmt->execute();
                $emp_access_id = $result->fetch_assoc()['emp_access_id'];

                echo "Record updated successfully!";
            } else {
                // Insert new record
                $sql_insert = "INSERT INTO tb_emp_accessibility
                    (faculty_ID, emp_access_net, emp_other_net, emp_gadget_device, emp_other_gadgets, emp_how_access_net,
                    emp_other_access_net, emp_access_electricity, emp_land_for_gardening, emp_land_square_meters, emp_space_vertical_gardenig, emp_need_legal_assist,
                    emp_type_legal_assist, emp_org_in_bsu, emp_org_out_bsu)  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param(
                    "issssssssssssss",
                    $faculty_ID,
                    $internet,
                    $wifi_type_list,
                    $gadget_type_list,
                    $othergadget,
                    $access_net_list,
                    $othernet,
                    $electricity,
                    $gardening,
                    $landsize,
                    $verticalgarden,
                    $legalassist,
                    $typeassist,
                    $orgbatstate,
                    $orgoutside
                );
                $stmt->execute();
                echo "New record inserted successfully!";
                $emp_access_id = $conn->insert_id;
            }

            // Insert, Update, or Delete tb_emp_inside_org entries
            if (isset($_POST['emp_org_number'])) {
                $internal_num = $_POST['emp_org_number'];
                $internal_name = $_POST['emp_org_name'];

                // Fetch existing records for this emp_access_id
                $internal_records = [];
                $sql_select = "SELECT emp_inside_org_list FROM tb_emp_inside_org WHERE emp_access_id = ?";
                $stmt_select = $conn->prepare($sql_select);
                $stmt_select->bind_param("i", $emp_access_id);
                $stmt_select->execute();
                $result = $stmt_select->get_result();

                while ($row = $result->fetch_assoc()) {
                    $internal_records[] = $row['emp_inside_org_list'];
                }

                // Prepare the UPDATE statement
                $sql_update_internal = "UPDATE tb_emp_inside_org
            SET emp_inside_org_name = ?
            WHERE emp_access_id = ? AND emp_inside_org_list = ?";
                $stmt_update = $conn->prepare($sql_update_internal);

                // Prepare the INSERT statement
                $sql_insert_internal = "INSERT INTO tb_emp_inside_org (emp_access_id, emp_inside_org_list, emp_inside_org_name)
            VALUES (?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert_internal);

                // Process each submitted internal organization record
                for ($i = 0; $i < count($internal_num); $i++) {
                    if (in_array($internal_num[$i], $internal_records)) {
                        // Update if record exists
                        $stmt_update->bind_param("sii", $internal_name[$i], $emp_access_id, $internal_num[$i]);
                        $stmt_update->execute();

                        // Remove from internal_records to track unreferenced records
                        $internal_records = array_diff($internal_records, [$internal_num[$i]]);
                    } else {
                        // Insert if record does not exist
                        $stmt_insert->bind_param("iis", $emp_access_id, $internal_num[$i], $internal_name[$i]);
                        $stmt_insert->execute();
                    }
                }

                // Delete unreferenced internal organization records
                if (count($internal_records) > 0) {
                    $sql_delete_internal = "DELETE FROM tb_emp_inside_org WHERE emp_access_id = ? AND emp_inside_org_list = ?";
                    $stmt_delete_internal = $conn->prepare($sql_delete_internal);

                    foreach ($internal_records as $internal_num_to_delete) {
                        $stmt_delete_internal->bind_param("ii", $emp_access_id, $internal_num_to_delete);
                        $stmt_delete_internal->execute();
                    }
                }
            } else {
                // Handle case where no internal org data is submitted
                $sql_fetch_existing_internal = "SELECT emp_inside_org_list FROM tb_emp_inside_org WHERE emp_access_id = ?";
                $stmt_fetch_internal = $conn->prepare($sql_fetch_existing_internal);
                $stmt_fetch_internal->bind_param("i", $emp_access_id);
                $stmt_fetch_internal->execute();
                $result_internal = $stmt_fetch_internal->get_result();

                $internal_records = [];
                while ($row = $result_internal->fetch_assoc()) {
                    $internal_records[] = $row['emp_inside_org_list'];
                }

                // Delete all records if no internal organization data is provided
                if (count($internal_records) > 0) {
                    $sql_delete_internal = "DELETE FROM tb_emp_inside_org WHERE emp_access_id = ? AND emp_inside_org_list = ?";
                    $stmt_delete_internal = $conn->prepare($sql_delete_internal);

                    foreach ($internal_records as $internal_num_to_delete) {
                        $stmt_delete_internal->bind_param("ii", $emp_access_id, $internal_num_to_delete);
                        $stmt_delete_internal->execute();
                    }
                }
            }


           // Insert, Update, or Delete tb_emp_outside_org entries
        if (isset($_POST['emp_out_org_num'])) {
            $external_num = $_POST['emp_out_org_num'];
            $external_name = $_POST['emp_out_org_name'];
            $external_year = $_POST['emp_out_org_year'];

            if (isset($_POST['emp_out_org_num'])) {
                if (!is_array($_POST['emp_out_org_num']) || !is_array($_POST['emp_out_org_name']) || !is_array($_POST['emp_out_org_year'])) {
                    die("Error: One of the POST inputs is not an array.");
                }
            }
            

            // Fetch existing records for this emp_access_id
            $external_records = [];
            $sql_select = "SELECT emp_outside_org_list FROM tb_emp_outside_org WHERE emp_access_id = ?";
            $stmt_select = $conn->prepare($sql_select);
            $stmt_select->bind_param("i", $emp_access_id);
            $stmt_select->execute();
            $result = $stmt_select->get_result();

            while ($row = $result->fetch_assoc()) {
                $external_records[] = $row['emp_outside_org_list'];
            }

            // Prepare the UPDATE statement
            $sql_update_external = "UPDATE tb_emp_outside_org
        SET emp_outside_org_name = ?, emp_outside_org_year = ?
        WHERE emp_access_id = ? AND emp_outside_org_list = ?";
            $stmt_update = $conn->prepare($sql_update_external);

            // Prepare the INSERT statement
            $sql_insert_external = "INSERT INTO tb_emp_outside_org (emp_access_id, emp_outside_org_list, emp_outside_org_name, emp_outside_org_year)
        VALUES (?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert_external);

            for ($i = 0; $i < count($external_num); $i++) {
                if (!isset($external_num[$i], $external_name[$i], $external_year[$i])) {
                    die("Error: Missing values at index $i. Arrays might be misaligned.");
                }
            }
            

            // Process each submitted internal organization record
            for ($i = 0; $i < count($external_num); $i++) {
                if (in_array($external_num[$i], $external_records)) {
                    // Update if record exists
                    $stmt_update->bind_param("siii", $external_name[$i], $external_year[$i], $emp_access_id, $external_num[$i]);
                    $stmt_update->execute();

                    // Remove from external_records to track unreferenced records
                    $external_records = array_diff($external_records, [$external_num[$i]]);
                } else {
                    // Insert if record does not exist
                    $stmt_insert->bind_param("iisi", $emp_access_id, $external_num[$i], $external_name[$i], $external_year[$i]);
                    $stmt_insert->execute();
                }
            }

            // Delete unreferenced internal organization records
            if (count($external_records) > 0) {
                $sql_delete_external = "DELETE FROM tb_emp_outside_org WHERE emp_access_id = ? AND emp_outside_org_list = ?";
                $stmt_delete_external = $conn->prepare($sql_delete_external);

                foreach ($external_records as $external_num_to_delete) {
                    $stmt_delete_external->bind_param("ii", $emp_access_id, $external_num_to_delete);
                    $stmt_delete_external->execute();
                }
            }
        } else {
            // Handle case where no internal org data is submitted
            $sql_fetch_existing_external = "SELECT emp_outside_org_list FROM tb_emp_outside_org WHERE emp_access_id = ?";
            $stmt_fetch_external = $conn->prepare($sql_fetch_existing_external);
            $stmt_fetch_external->bind_param("i", $emp_access_id);
            $stmt_fetch_external->execute();
            $result_external = $stmt_fetch_external->get_result();

            $external_records = [];
            while ($row = $result_external->fetch_assoc()) {
                $external_records[] = $row['emp_outside_org_list'];
            }

            // Delete all records if no internal organization data is provided
            if (count($external_records) > 0) {
                $sql_delete_external = "DELETE FROM tb_emp_outside_org WHERE emp_access_id = ? AND emp_outside_org_list = ?";
                $stmt_delete_external = $conn->prepare($sql_delete_external);

                foreach ($external_records as $external_num_to_delete) {
                    $stmt_delete_external->bind_param("ii", $emp_access_id, $external_num_to_delete);
                    $stmt_delete_external->execute();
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