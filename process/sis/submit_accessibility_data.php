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
    $internet = $_POST['internet_access'];
    $wifi_type = $_POST['wifi_type'] ?? [];
    $wifi_type_list = implode(", ", $wifi_type);
    $gadget_type = $_POST['gadget_type'] ?? [];
    $gadget_type_list = implode(", ", $gadget_type);
    $othergadgets = $_POST['other_gadgets'];
    $net_access = $_POST['net_access'] ?? [];
    $net_access_list = implode(", ", $net_access);
    $othernetacess = $_POST['other_net']; // Corrected to fetch POST data
    $electricity = $_POST['electricity_access'];
    $homegarden = $_POST['land_area'];
    $homegarden = $_POST['land_area'] ?? "No";
    $totalarea = ($homegarden === "No") ? "N/A" : ($_POST['land_area_size'] ?? "N/A");
    $verticalgarden = $_POST['vertical_space'];
    $legalasist = $_POST['legal_assistance'];
    $legalasist = $_POST['legal_assistance'] ?? "No";
    $typeassist = ($legalasist === "No") ? "N/A" : ($_POST['type_assistance'] ?? "N/A");
    $orginbsu = $_POST['internal_org'];
    $orgoutbsu = $_POST['external_org'];
    $person = $_POST['contact_person'];
    $relation = $_POST['contact_relation'];
    $contact = $_POST['contact_number'];
    $address = $_POST['contact_address'];

    // Step 2: Check if a record already exists in tb_stud_accessibility for this stud_ID
    $sql_check = "SELECT access_id FROM tb_stud_accessibility WHERE stud_ID = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("i", $stud_ID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // If record exists, update it
        $sql_update = "UPDATE tb_stud_accessibility SET access_net = ?, other_net = ?, gadget_device = ?, other_gadgets = ?, how_access_net = ?, other_access_net = ?, access_electricity = ?,
        land_for_gardening = ?, land_square_meters = ?, space_vertical_gardenig = ?, need_legal_assist = ?, type_legal_assist = ?, org_in_bsu = ?, org_out_bsu = ?, contact_person = ?, contact_relation = ?,
        contact_number = ?, contact_address = ?
				WHERE stud_ID = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param(
            "ssssssssssssssssssi",
            $internet,
            $wifi_type_list,
            $gadget_type_list,
            $othergadgets,
            $net_access_list,
            $othernetacess,
            $electricity,
            $homegarden,
            $totalarea,
            $verticalgarden,
            $legalasist,
            $typeassist,
            $orginbsu,
            $orgoutbsu,
            $person,
            $relation,
            $contact,
            $address,
            $stud_ID
        );
        $stmt->execute();

        // Retrieve the financial record ID for use with tb_stud_internal entries
        $access_id = $result->fetch_assoc()['access_id'];
        echo "Data updated successfully!";
    } else {
        // If no record exists, insert a new one
        $sql_insert = "INSERT INTO tb_stud_accessibility (stud_ID, access_net, other_net, gadget_device, other_gadgets, how_access_net, other_access_net, access_electricity,
        land_for_gardening, land_square_meters, space_vertical_gardenig, need_legal_assist, type_legal_assist, org_in_bsu, org_out_bsu, contact_person, contact_relation,
        contact_number, contact_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param(
            "issssssssssssssssss",
            $stud_ID,
            $internet,
            $wifi_type_list,
            $gadget_type_list,
            $othergadgets,
            $net_access_list,
            $othernetacess,
            $electricity,
            $homegarden,
            $totalarea,
            $verticalgarden,
            $legalasist,
            $typeassist,
            $orginbsu,
            $orgoutbsu,
            $person,
            $relation,
            $contact,
            $address
        );
        $stmt->execute();

        // Get the last inserted ID
        $access_id = $conn->insert_id;
    }

   // Insert/update tb_stud_internal_org entries
if (isset($_POST['org_number'])) {
    $orgnum = $_POST['org_number'];
    $orgname = $_POST['org_name'];

    // Fetch existing records for this access_id
    $existing_records = [];
    $sql_select = "SELECT inside_org_list FROM tb_stud_internal_org WHERE access_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $access_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['inside_org_list'];
    }

    $sql_update_internal = "UPDATE tb_stud_internal_org
                            SET inside_org_name = ?
                            WHERE access_id = ? AND inside_org_list = ?";
    $stmt_update = $conn->prepare($sql_update_internal);

    $sql_insert_internal = "INSERT INTO tb_stud_internal_org (access_id, inside_org_list, inside_org_name)
                            VALUES (?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert_internal);

    for ($i = 0; $i < count($orgnum); $i++) {
        if (in_array($orgnum[$i], $existing_records)) {
            // Update existing record
            $stmt_update->bind_param("sii", $orgname[$i], $access_id, $orgnum[$i]);
            $stmt_update->execute();

            // Remove the updated record from the existing records list
            $existing_records = array_diff($existing_records, [$orgnum[$i]]);
        } else {
            // Insert new record
            $stmt_insert->bind_param("iis", $access_id, $orgnum[$i], $orgname[$i]);
            $stmt_insert->execute();
        }
    }

    // Delete any remaining records in the existing records list
    if (count($existing_records) > 0) {
        $sql_delete_internal = "DELETE FROM tb_stud_internal_org WHERE access_id = ? AND inside_org_list = ?";
        $stmt_delete = $conn->prepare($sql_delete_internal);

        foreach ($existing_records as $org_to_delete) {
            $stmt_delete->bind_param("ii", $access_id, $org_to_delete);
            $stmt_delete->execute();
        }
    }

    echo "Internal organization data updated successfully!";
} else {
    // If no organization data is provided, delete all existing records
    $sql_select = "SELECT inside_org_list FROM tb_stud_internal_org WHERE access_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $access_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    $existing_records = [];
    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['inside_org_list'];
    }

    if (count($existing_records) > 0) {
        $sql_delete_internal = "DELETE FROM tb_stud_internal_org WHERE access_id = ? AND inside_org_list = ?";
        $stmt_delete = $conn->prepare($sql_delete_internal);

        foreach ($existing_records as $org_to_delete) {
            $stmt_delete->bind_param("ii", $access_id, $org_to_delete);
            $stmt_delete->execute();
        }
    }
}


    // Insert/update tb_stud_external_org entries
if (isset($_POST['org_outside_num'])) {
    $outsidenum = $_POST['org_outside_num'];
    $outname = $_POST['org_outside_name'];
    $ouryear = $_POST['org_outside_year'];

    // Fetch existing records for this access_id
    $existing_records = [];
    $sql_select = "SELECT out_org_list FROM tb_stud_external_org WHERE access_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $access_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['out_org_list'];
    }

    $sql_update_external = "UPDATE tb_stud_external_org
                            SET out_org_name = ?, out_org_year = ?
                            WHERE access_id = ? AND out_org_list = ?";
    $stmt_update = $conn->prepare($sql_update_external);

    $sql_insert_external = "INSERT INTO tb_stud_external_org (access_id, out_org_list, out_org_name, out_org_year)
                            VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert_external);

    for ($i = 0; $i < count($outsidenum); $i++) {
        if (in_array($outsidenum[$i], $existing_records)) {
            // Update existing record
            $stmt_update->bind_param("siii", $outname[$i], $ouryear[$i], $access_id, $outsidenum[$i]);
            $stmt_update->execute();

            // Remove the updated record from the existing records list
            $existing_records = array_diff($existing_records, [$outsidenum[$i]]);
        } else {
            // Insert new record
            $stmt_insert->bind_param("iisi", $access_id, $outsidenum[$i], $outname[$i], $ouryear[$i]);
            $stmt_insert->execute();
        }
    }

    // Delete any remaining records in the existing records list
    if (count($existing_records) > 0) {
        $sql_delete_external = "DELETE FROM tb_stud_external_org WHERE access_id = ? AND out_org_list = ?";
        $stmt_delete = $conn->prepare($sql_delete_external);

        foreach ($existing_records as $org_to_delete) {
            $stmt_delete->bind_param("ii", $access_id, $org_to_delete);
            $stmt_delete->execute();
        }
    }

    echo "External organization data updated successfully!";
} else {
    // If no external organization data is provided, delete all existing records
    $sql_select = "SELECT out_org_list FROM tb_stud_external_org WHERE access_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $access_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    $existing_records = [];
    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['out_org_list'];
    }

    if (count($existing_records) > 0) {
        $sql_delete_external = "DELETE FROM tb_stud_external_org WHERE access_id = ? AND out_org_list = ?";
        $stmt_delete = $conn->prepare($sql_delete_external);

        foreach ($existing_records as $org_to_delete) {
            $stmt_delete->bind_param("ii", $access_id, $org_to_delete);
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
