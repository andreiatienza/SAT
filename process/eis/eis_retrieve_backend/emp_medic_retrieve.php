<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'emp_conn.php';

$user_id = $_SESSION['emp_card']; // Get the user ID from session

// SQL query to fetch data from tb_emp_medical
$sql = "
    SELECT tem.*
    FROM tb_emp_medical tem
    JOIN tb_faculty tf ON tem.faculty_ID = tf.faculty_ID
    WHERE tf.emp_card = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = ['emp_height' => '',
    'emp_weight' => '',
    'emp_blood_type' => '',
    'emp_person_with_disability' => '',
    'emp_disability' => '',
    'emp_all_disability' => '',
    'emp_pwd_id' => '',
    'emp_pwd_id_no' => '',
    'emp_past_med_treatment' => '',
    'emp_curr_med_condition' => '',
    'emp_condition_spec' => '',
    'emp_med_history' => '',
    'emp_history_spec' => '',
    'emp_curr_take_med' => '',
    'emp_child_adole' => '',
    'emp_fam_abuse' => '',
    'emp_type_fam' => '',
    'emp_fam_others' => '',
    'emp_fam_report' => '',
    'emp_partner_abuse' => '',
    'emp_type_partner' => '',
    'emp_partner_other' => '',
    'emp_partner_report' => '',
    'emp_people_abuse' => '',
    'emp_type_people' => '',
    'emp_people_other' => '',
    'emp_people_report' => '',
    'emp_confide' => '',
    'emp_sexually_active' => '',
    'emp_tested_hiv_aids' => '',
    'emp_month_tested_hiv' => '',
    'emp_get_hiv_result' => '',
    'emp_where_hiv_test' => '',
    'emp_hiv_others_specify' => '',
    'emp_pregnant' => '',
    'emp_preg_months' => '',
    'emp_given_birth' => '',
    'emp_time_given_birth' => '',
    'emp_pregnancy_loss' => '',
    'emp_impregnated' => '',
    'emp_cut_skip' => '',
    'emp_eat_less' => '',
    'emp_did_not_eat' => '',
    'emp_lose_weight' => '',
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_all_disability'])) {
        $data['emp_condition'] = explode(", ", $data['emp_all_disability']);
    } else {
        $data['emp_condition'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_child_adole'])) {
        $data['problem[]'] = explode(", ", $data['emp_child_adole']);
    } else {
        $data['problem[]'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process emp_condition as an array
    if(!empty($data['emp_type_fam'])) {
        $data['emp_fam_abuse_type[]'] = explode(", ", $data['emp_type_fam']);
    } else {
        $data['emp_fam_abuse_type[]'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_type_partner'])) {
        $data['emp_partner_abuse_type[]'] = explode(", ", $data['emp_type_partner']);
    } else {
        $data['emp_partner_abuse_type[]'] = []; // Set to an empty array if no conditions
    }

        // Retrieve and process emp_condition as an array
        if (!empty($data['emp_type_people'])) {
            $data['emp_people_abuse_type[]'] = explode(", ", $data['emp_type_people']);
        } else {
            $data['emp_people_abuse_type[]'] = []; // Set to an empty array if no conditions
        }
}

// Assign variables using the array
extract($data);

// SQL query to fetch treatment data
$sql_treatment = "
    SELECT tet.emp_condition_num, tet.emp_condition_name, tet.emp_age, tet.emp_year, tet.emp_hospital_clinic, tet.emp_status
    FROM tb_emp_medical ed
    JOIN tb_emp_treatment tet ON ed.emp_medic_id = tet.emp_medic_id
    WHERE ed.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_treatment = mysqli_query($conn, $sql_treatment);

// Initialize an array to hold treatment data
$treatment = [];

// If query returns results, populate the treatment array
if (mysqli_num_rows($result_treatment) > 0) {
    while ($row = mysqli_fetch_assoc($result_treatment)) {
        $treatment[] = $row;
    }
}

// SQL query to fetch medication list data
$sql_medlist = "
    SELECT teml.emp_medication_num, teml.emp_medication_name, teml.emp_dosage, teml.emp_frequency
    FROM tb_emp_medical ed
    JOIN tb_emp_med_list teml ON ed.emp_medic_id = teml.emp_medic_id
    WHERE ed.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
    )
";

$result_medlist = mysqli_query($conn, $sql_medlist);

// Initialize an array to hold medication list data
$medlist = [];

// If query returns results, populate the medlist array
if (mysqli_num_rows($result_medlist) > 0) {
    while ($row = mysqli_fetch_assoc($result_medlist)) {
        $medlist[] = $row;
    }
}

