<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'emp_conn.php';

$user_id = $_SESSION['emp_card']; // Get the user ID from session

// SQL query to fetch data from emp_personal_info using a join on faculty_ID in tb_faculty
$sql = "
    SELECT ef.*
    FROM tb_emp_financial ef
    JOIN tb_faculty tf ON ef.faculty_ID = tf.faculty_ID
    WHERE tf.emp_card = '$user_id'
";

// Execute the query
$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = ['emp_campus' => '',
    'emp_status_employ' => '',
    'emp_status_spec' => '',
    'emp_faculty_rank' => '',
    'emp_subjects' => '', // This will contain subjects from the database
    'emp_monthly_income' => '',
    'emp_fourps_member' => '',
    'emp_schor_recep' => '',
    'emp_fund_type' => '',
    'emp_other_employed' => '',
    'emp_living_arrangement' => '',
    'emp_other_living' => '',
    'emp_living_address' => '',
    'emp_living_tel' => '',
    'emp_landlady_lord' => '',
    'emp_house_materials' => '',
    'emp_prone_disasters' => '',
    'emp_going_school' => '',
    'emp_transport' => '',
    'emp_commute_fare' => '',
    'emp_gas_expenses' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);

        // Retrieve and process emp_condition as an array
        if (!empty($data['emp_subjects'])) {
            $data['subjects'] = explode(", ", $data['emp_subjects']);
        } else {
            $data['subjects'] = []; // Set to an empty array if no conditions
        }
}

// Assign variables using the array
extract($data);


// SQL query to fetch teaching load data
$sql_teach_load = "
    SELECT etl.emp_load_no, etl.emp_load_colleges, etl.emp_load_lvl,
    etl.emp_load_units
    FROM tb_emp_financial ef
    JOIN tb_emp_teaching_load etl ON ef.emp_finan_id = etl.emp_finan_id
    WHERE ef.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_teach_load = mysqli_query($conn, $sql_teach_load);

// Initialize an array to hold teaching load data
$teach_load = [];

// If query returns results, populate the teach_load array
if (mysqli_num_rows($result_teach_load) > 0) {
    while ($row = mysqli_fetch_assoc($result_teach_load)) {
        $teach_load[] = $row;
    }
}


// SQL query to fetch position data
$sql_position = "
    SELECT tep.position_no, tep.position_campus, tep.position_office,
    tep.position_position
    FROM tb_emp_financial ef
    JOIN tb_emp_position tep ON ef.emp_finan_id = tep.emp_finan_id
    WHERE ef.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_position = mysqli_query($conn, $sql_position);

// Initialize an array to hold position data
$position = [];

// If query returns results, populate the position array
if (mysqli_num_rows($result_position) > 0) {
    while ($row = mysqli_fetch_assoc($result_position)) {
        $position[] = $row;
    }
}


// SQL query to fetch designation data
$sql_designation = "
    SELECT ted.designation_no, ted.designation_campus, ted.designation_office,
    ted.designation_designations
    FROM tb_emp_financial ef
    JOIN tb_emp_designation ted ON ef.emp_finan_id = ted.emp_finan_id
    WHERE ef.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_designation = mysqli_query($conn, $sql_designation);

// Initialize an array to hold designation data
$designation = [];

// If query returns results, populate the designation array
if (mysqli_num_rows($result_designation) > 0) {
    while ($row = mysqli_fetch_assoc($result_designation)) {
        $designation[] = $row;
    }
}


// SQL query to fetch work experience data
$sql_work_expe = "
    SELECT tewe.work_expe_num, tewe.work_expe_details, tewe.work_expe_position,
    tewe.work_expe_daoc, tewe.work_expe_salary, tewe.work_expe_pay, tewe.work_expe_status,
    tewe.work_expe_gov_service
    FROM tb_emp_financial ef
    JOIN tb_emp_work_expe tewe ON ef.emp_finan_id = tewe.emp_finan_id
    WHERE ef.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_work_expe = mysqli_query($conn, $sql_work_expe);

// Initialize an array to hold work experience data
$work_expe = [];

// If query returns results, populate the work_expe array
if (mysqli_num_rows($result_work_expe) > 0) {
    while ($row = mysqli_fetch_assoc($result_work_expe)) {
        $work_expe[] = $row;
    }
}


// SQL query to fetch work experience data
$sql_emp_outside = "
    SELECT teeo.outside_no, teeo.outside_company, teeo.outside_hrs_work,
    teeo.outside_months_service
    FROM tb_emp_financial ef
    JOIN tb_emp_employ_outside teeo ON ef.emp_finan_id = teeo.emp_finan_id
    WHERE ef.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_emp_outside = mysqli_query($conn, $sql_emp_outside);

// Initialize an array to hold work experience data
$emp_outside = [];

// If query returns results, populate the emp_outside array
if (mysqli_num_rows($result_emp_outside) > 0) {
    while ($row = mysqli_fetch_assoc($result_emp_outside)) {
        $emp_outside[] = $row;
    }
}
