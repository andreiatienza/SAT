<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__  . '/../../server/conn.php';
// Rest of your code
$user_id = $_SESSION['sr_code']; // Get the user ID from session

// SQL query to fetch data from tb_emp_education
$sql = "
    SELECT tsf.*
    FROM tb_stud_financial tsf
    JOIN tb_student ts ON tsf.stud_ID = ts.stud_ID
    WHERE ts.sr_code = '$user_id'
";

// Execute the query
$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [
 // This will contain subjects from the database
    'monthly_income' => '',
    'fourps_member' => '',
    'schor_recep' => '',
    'fund_type' => '',
    'working_student' => '',
    'stud_assistant' => '',
    'long_working' => '',
    'hours_per_week' => '',
    'living_arrangement' => '',
    'other_living' => '',
    'living_address' => '',
    'living_tel' => '',
    'landlady_lord' => '',
    'house_materials' => '',
    'prone_disasters' => '',
    'going_school' => '',
    'transport' => '',
    'commute_fare' => '',
    'gas_expenses' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
}

// Assign variables using the array
extract($data);


// SQL query to fetch teaching load data
$sql_work_list = "
    SELECT tsw.work_num, tsw.work_nature, tsw.hours_per_week
    FROM tb_stud_financial tsf
    JOIN tb_stud_worklist tsw ON tsf.finan_id = tsw.finan_id
    WHERE tsf.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";

$result_work_list = mysqli_query($conn, $sql_work_list);

// Initialize an array to hold teaching load data
$work_list = [];

// If query returns results, populate the work_list array
if (mysqli_num_rows($result_work_list) > 0) {
    while ($row = mysqli_fetch_assoc($result_work_list)) {
        $work_list[] = $row;
    }
}

