<?php
session_start();
require_once '../../process/server/conn.php';

if (!isset($_SESSION['office_role'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$office_role = mysqli_real_escape_string($conn, $_SESSION['office_role']);

$query = "SELECT COUNT(*) as count FROM tb_saved_indicators 
          JOIN tb_saved_office ON tb_saved_indicators.saved_officeID = tb_saved_office.saved_officeID 
          WHERE tb_saved_office.saved_offices = ? AND tb_saved_indicators.isSubmitted = 0";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $office_role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

$response = [
    'success' => true,
    'count' => (int)$data['count'],
    'newIndicators' => $data['count'] > 0,
];

echo json_encode($response);
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
