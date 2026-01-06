<?php
require_once '../../../process/server/conn.php';

// Check if the request is an AJAX call
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the data from the request
    $total_campus_ownership = $_POST['total_campus_ownership'];
    $total_campus_not_owned = $_POST['total_campus_not_owned'];
    $partial_owned = $_POST['partial_owned'];
    $not_owned = $_POST['not_owned'];

    // Prepare the SQL update statement
    $sql = "UPDATE tb_number_campus_spinoff SET 
            total_campus_ownership = ?, 
            total_campus_not_owned = ?, 
            partial_owned = ?, 
            not_owned = ? 
            WHERE sdg_ID = '9'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $total_campus_ownership, $total_campus_not_owned, $partial_owned, $not_owned);

    // Execute the statement and check for success
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }

    $stmt->close();
}
?>
