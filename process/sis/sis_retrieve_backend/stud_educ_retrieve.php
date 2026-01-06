<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__  . '/../../server/conn.php';
// Rest of your code

$user_id = $_SESSION['sr_code']; // Get the user ID from session

// SQL query to fetch data from tb_emp_education
$sql = "
    SELECT tse.*
    FROM tb_stud_education tse
    JOIN tb_student ts ON tse.stud_ID = ts.stud_ID
    WHERE ts.sr_code = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [
    'first_attend_univ' => '',
    'currently_ojt' => '',
    'ojt_specify' => '',
    'elem_school' => '',
    'elem_yr_grad' => '',
    'elem_awards' => '',
    'hs_school' => '',
    'hs_year_grad' => '',
    'hs_awards' => '',
    'shs_school' => '',
    'shs_yr_grad' => '',
    'shs_awards' => '',
    'voc_trade_school' => '',
    'vt_yr_grad' => '',
    'vt_awards' => '',
    'coll_school' => '',
    'coll_yr_grad' => '',
    'coll_awards' => '',
    'grad_stud_school' => '',
    'gs_yr_grad' => '',
    'gs_awards' => '',
    'post_grad_school' => '',
    'pg_yr_grad' => '',
    'pg_awards' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_ojt = "
    SELECT tso.company_num, tso.company_institutions, tso.hours_per_week, tso.compensation, tso.months_service
    FROM tb_stud_education tse
    JOIN tb_stud_ojt tso ON tse.educ_id = tso.educ_id
    WHERE tse.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";

$result_ojt = mysqli_query($conn, $sql_ojt);

// Initialize an array to hold college data
$ojt = [];

// If query returns results, populate the ojt array
if (mysqli_num_rows($result_ojt) > 0) {
    while ($row = mysqli_fetch_assoc($result_ojt)) {
        $ojt[] = $row;
    }
}
