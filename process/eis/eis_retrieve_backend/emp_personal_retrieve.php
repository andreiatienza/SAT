<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'emp_conn.php';

$user_id = $_SESSION['emp_card']; // Get the user ID from session

// SQL query to fetch data from emp_personal_info using a join on faculty_ID in tb_faculty
$sql = "
    SELECT epi.*
    FROM tb_emp_personal epi
    JOIN tb_faculty tf ON epi.faculty_ID = tf.faculty_ID
    WHERE tf.emp_card = '$user_id'
";

// Execute the query
$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = ['emp_first_name' => '',
    'emp_middle_name' => '',
    'emp_last_name' => '',
    'emp_sr_code' => '',
    'emp_birthdate' => '',
    'emp_birth_place' => '',
    'emp_sex' => '',
    'emp_civil_stats' => '',
    'emp_citizenship' => '',
    'emp_dual_citizen' => '',
    'emp_country_one' => '',
    'emp_country_two' => '',
    'emp_religion' => '',
    'emp_telephone' => '',
    'emp_mobile' => '',
    'emp_email' => '',
    'emp_gsis' => '',
    'emp_sss' => '',
    'emp_pagibig' => '',
    'emp_philhealth' => '',
    'emp_per_prov' => '',
    'emp_per_city' => '',
    'emp_per_brgy' => '',
    'emp_per_home' => '',
    'emp_pre_prov' => '',
    'emp_pre_city' => '',
    'emp_pre_brgy' => '',
    'emp_pre_home' => '',
    'emp_lgbtq' => '',
    'emp_hand_writing' => '',
    'emp_indigenous_member' => '',
    'emp_indigenous_tribe' => '',
    'emp_internally_displaced' => '',
    'emp_displaced_details' => '',
    'emp_refugee' => '',
    'emp_refugee_type' => '',
    'emp_refugee_country' => '',
    'emp_foreign_student' => '',
    'emp_foreign_country' => '',
    'emp_spouse_name' => '',
    'emp_spouse_birthday' => '',
    'emp_spouse_contact_no' => '',
    'emp_spouse_high_educ_attainment' => '',
    'emp_spouse_work_nature' => '',
    'emp_spouse_employment_location' => '',
    'emp_spouse_marital' => '',
    'emp_solo_parent' => '',
    'emp_solo_parent_id' => '',
    'emp_parent_id_no' => '',
    'emp_father_name' => '',
    'emp_father_age' => '',
    'emp_father_living' => '',
    'emp_father_mobile_no' => '',
    'emp_father_high_educ_attainment' => '',
    'emp_father_work_nature' => '',
    'emp_father_company_business_name' => '',
    'emp_father_office_no' => '',
    'emp_father_loc_employ_business' => '',
    'emp_father_ofw_country' => '',
    'emp_mother_name' => '',
    'emp_mother_age' => '',
    'emp_mother_living' => '',
    'emp_mother_mobile_no' => '',
    'emp_mother_high_educ_attainment' => '',
    'emp_mother_work_nature' => '',
    'emp_mother_company_business' => '',
    'emp_mother_office_no' => '',
    'emp_mother_loc_employ_business' => '',
    'emp_mother_ofw_country' => '',
    'emp_parents_marital_status' => '',
    'emp_contact_person' => '',
    'emp_contact_relation' => '',
    'emp_contact_tel' => '',
    'emp_contact_mobile' => '',
    'emp_contact_add' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_siblings = "
    SELECT es.emp_siblings_num, es.emp_siblings_name, es.emp_siblings_birthday, es.emp_siblings_age,
    es.emp_siblings_school_company, es.emp_siblings_high_educ_attainment
    FROM tb_emp_personal ep
    JOIN tb_emp_siblings es ON ep.emp_personal_id = es.emp_personal_id
    WHERE ep.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_siblings = mysqli_query($conn, $sql_siblings);

// Initialize an array to hold college data
$siblings = [];

// If query returns results, populate the siblings array
if (mysqli_num_rows($result_siblings) > 0) {
    while ($row = mysqli_fetch_assoc($result_siblings)) {
        $siblings[] = $row;
    }
}


// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_child = "
    SELECT ec.emp_child_num, ec.emp_child_name, ec.emp_child_birthday, ec.emp_child_age,
    ec.emp_child_school_company, ec.emp_child_high_educ_attainment
    FROM tb_emp_personal ep
    JOIN tb_emp_child ec ON ep.emp_personal_id = ec.emp_personal_id
    WHERE ep.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_child = mysqli_query($conn, $sql_child);

// Initialize an array to hold college data
$child = [];

// If query returns results, populate the child array
if (mysqli_num_rows($result_child) > 0) {
    while ($row = mysqli_fetch_assoc($result_child)) {
        $child[] = $row;
    }
}