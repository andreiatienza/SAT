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
    $income = $_POST['financial-info'];
    $mem4ps = $_POST['4Ps'];
    $scholar = $_POST['scholarship'];
    $workingstud = $_POST['working_stud'];
    $studassistant = $_POST['stud-assis'];
    $living = $_POST['living'];
    $livingadd = $_POST['living-add'];
    $telno = $_POST['tel-no'];
    $landlady = $_POST['land-lady'];
    $materials = $_POST['materials'];
    $pronedisasters = $_POST['disaster'];
    $travel = $_POST['travel'];
    $fare = $_POST['fare'];
    $gas = $_POST['gas'];

    $fundtype = ($scholar === "No") ? "N/A" : ($_POST['scholar'] ?? "N/A");
    $assiswork = ($studassistant === "No") ? "N/A" : ($_POST['assis-work'] ?? "N/A");
    $hrswork = ($studassistant === "No") ? "N/A" : ($_POST['hrs-work'] ?? "N/A");
    $transport = ($travel !== "Others") ? "N/A" : ($_POST['transport'] ?? "N/A");
    $other = ($living !== "Others") ? "N/A" : ($_POST['other'] ?? "N/A");

    // Step 2: Check if a record already exists in tb_stud_financial for this stud_ID
    $sql_check = "SELECT finan_id FROM tb_stud_financial WHERE stud_ID = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("i", $stud_ID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // If record exists, update it
        $sql_update = "UPDATE tb_stud_financial SET 
                        monthly_income = ?, fourps_member = ?, schor_recep = ?, fund_type = ?, 
                        working_student = ?, stud_assistant = ?, long_working = ?, hours_per_week = ?, 
                        living_arrangement = ?, other_living = ?, living_address = ?, living_tel = ?, 
                        landlady_lord = ?, house_materials = ?, prone_disasters = ?, going_school = ?, 
                        transport = ?, commute_fare = ?, gas_expenses = ? 
                      WHERE stud_ID = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("sssssssssssssssssssi", $income, $mem4ps, $scholar, $fundtype, $workingstud, 
                          $studassistant, $assiswork, $hrswork, $living, $other, $livingadd, $telno, 
                          $landlady, $materials, $pronedisasters, $travel, $transport, $fare, $gas, $stud_ID);
        $stmt->execute();

        // Retrieve the financial record ID for use with tb_stud_worklist entries
        $finan_id = $result->fetch_assoc()['finan_id'];
        echo "Data updated successfully!";
    } else {
        // If no record exists, insert a new one
        $sql_insert = "INSERT INTO tb_stud_financial (stud_ID, monthly_income, fourps_member, schor_recep, 
                        fund_type, working_student, stud_assistant, long_working, hours_per_week, 
                        living_arrangement, other_living, living_address, living_tel, landlady_lord, 
                        house_materials, prone_disasters, going_school, transport, commute_fare, gas_expenses) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("isssssssssssssssssss", $stud_ID, $income, $mem4ps, $scholar, $fundtype, 
                          $workingstud, $studassistant, $assiswork, $hrswork, $living, $other, $livingadd, 
                          $telno, $landlady, $materials, $pronedisasters, $travel, $transport, $fare, $gas);
        $stmt->execute();

        // Get the last inserted ID
        $finan_id = $conn->insert_id;
        echo "Data inserted successfully!";
    }

// Insert/update tb_stud_worklist entries
if (isset($_POST['work_num'])) {
    $work_num = $_POST['work_num'];
    $nature_work = $_POST['nature_work'];
    $hrs_week = $_POST['hour_week'];

    // Fetch existing records for this finan_id
    $existing_records = [];
    $sql_select = "SELECT work_num FROM tb_stud_worklist WHERE finan_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $finan_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['work_num'];
    }

    $sql_update_worklist = "UPDATE tb_stud_worklist
                            SET work_nature = ?, hours_per_week = ?
                            WHERE finan_id = ? AND work_num = ?";
    $stmt_update = $conn->prepare($sql_update_worklist);

    $sql_insert_worklist = "INSERT INTO tb_stud_worklist (finan_id, work_num, work_nature, hours_per_week)
                            VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert_worklist);

    for ($i = 0; $i < count($work_num); $i++) {
        if (in_array($work_num[$i], $existing_records)) {
            // Update existing record
            $stmt_update->bind_param("siii", $nature_work[$i], $hrs_week[$i], $finan_id, $work_num[$i]);
            $stmt_update->execute();

            // Remove the updated record from the existing records list
            $existing_records = array_diff($existing_records, [$work_num[$i]]);
        } else {
            // Insert new record
            $stmt_insert->bind_param("iisi", $finan_id, $work_num[$i], $nature_work[$i], $hrs_week[$i]);
            $stmt_insert->execute();
        }
    }

    // Delete any remaining records in the existing records list
    if (count($existing_records) > 0) {
        $sql_delete_worklist = "DELETE FROM tb_stud_worklist WHERE finan_id = ? AND work_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_worklist);

        foreach ($existing_records as $work_num_to_delete) {
            $stmt_delete->bind_param("ii", $finan_id, $work_num_to_delete);
            $stmt_delete->execute();
        }
    }

    echo "Worklist data updated successfully!";
} else {
    // If no worklist data is provided, delete all existing records
    $sql_select = "SELECT work_num FROM tb_stud_worklist WHERE finan_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $finan_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    $existing_records = [];
    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['work_num'];
    }

    if (count($existing_records) > 0) {
        $sql_delete_worklist = "DELETE FROM tb_stud_worklist WHERE finan_id = ? AND work_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_worklist);

        foreach ($existing_records as $work_num_to_delete) {
            $stmt_delete->bind_param("ii", $finan_id, $work_num_to_delete);
            $stmt_delete->execute();
        }
    }
}


} else {
    echo "No student found with the specified email.";
}

// Close connection
$conn->close();

