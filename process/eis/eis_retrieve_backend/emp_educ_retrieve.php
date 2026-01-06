<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'emp_conn.php';
// Rest of your code

$user_id = $_SESSION['emp_card']; // Get the user ID from session

// SQL query to fetch data from tb_emp_education
$sql = "
    SELECT epi.*
    FROM tb_emp_education epi
    JOIN tb_faculty tf ON epi.faculty_ID = tf.faculty_ID
    WHERE tf.emp_card = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [ 'emp_high_education' => '',
'emp_elem_school' => '',
'emp_elem_yr_grad' => '',
'emp_elem_awards' => '',
'emp_hs_school' => '',
'emp_hs_year_grad' => '',
'emp_hs_awards' => '',
'emp_shs_school' => '',
'emp_shs_yr_grad' => '',
'emp_shs_awards' => '',
'emp_voc_trade_school' => '',
'emp_vt_yr_grad' => '',
'emp_vt_awards' => '',
'emp_license_exam' => '',
'emp_accquire_license' => '',
'emp_license_id' => '',
'emp_civil_service' => '',
'emp_eligibility' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_colleges = "
    SELECT ec.emp_college_num, ec.emp_college_school, ec.emp_college_degree, ec.emp_college_years, ec.emp_college_awards
    FROM tb_emp_education ee
    JOIN tb_emp_college ec ON ee.emp_educ_id = ec.emp_educ_id
    WHERE ee.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_colleges = mysqli_query($conn, $sql_colleges);

// Initialize an array to hold college data
$colleges = [];

// If query returns results, populate the colleges array
if (mysqli_num_rows($result_colleges) > 0) {
    while ($row = mysqli_fetch_assoc($result_colleges)) {
        $colleges[] = $row;
    }
}

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_grad_stud = "
    SELECT eg.emp_grad_num, eg.emp_grad_school, eg.emp_grad_degree, eg.emp_grad_years, eg.emp_grad_awards
    FROM tb_emp_education ee
    JOIN tb_emp_grad_stud eg ON ee.emp_educ_id = eg.emp_educ_id
    WHERE ee.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_grad_stud = mysqli_query($conn, $sql_grad_stud);

// Initialize an array to hold college data
$grad_stud = [];

// If query returns results, populate the grad_stud array
if (mysqli_num_rows($result_grad_stud) > 0) {
    while ($row = mysqli_fetch_assoc($result_grad_stud)) {
        $grad_stud[] = $row;
    }
}

// SQL query to fetch Post Graduate data
// SQL query to fetch Post Graduate data without joining on faculty_ID
$sql_post_grad = "
    SELECT epg.emp_post_num, epg.emp_post_school, epg.emp_post_degree, epg.emp_post_years, epg.emp_post_awards
    FROM tb_emp_education ee
    JOIN tb_emp_post_grad epg ON ee.emp_educ_id = epg.emp_educ_id
    WHERE ee.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_post_grad = mysqli_query($conn, $sql_post_grad);

// Initialize an array to hold Post Graduate data
$post_grads = [];

// If query returns results, populate the post_grad array
if (mysqli_num_rows($result_post_grad) > 0) {
    while ($row = mysqli_fetch_assoc($result_post_grad)) {
        $post_grads[] = $row;
    }
}



