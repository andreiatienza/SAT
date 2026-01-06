<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__  . '/../../server/conn.php';

// Get the user ID from the session
$user_id = $_SESSION['sr_code'];

// SQL query to fetch data from tb_education
$sql = "
    SELECT tsm.* 
    FROM tb_stud_medical tsm
    JOIN tb_student ts ON tsm.stud_ID = ts.stud_ID
    WHERE ts.sr_code = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [
    'height' => '',
    'weight' => '',
    'blood_type' => '',
    'person_with_disability' => '',
    'disability' => '',
    'pwd_id' => '',
    'pwd_id_no' => '',
    'past_med_treatment' => '',
    'curr_med_condition' => '',
    'condition_spec' => '',
    'med_history' => '',
    'history_spec' => '',
    'curr_take_med' => '',
    'child_adole' => '',
    'fam_abuse' => '',
    'type_fam' => '',
    'fam_others' => '',
    'fam_report' => '',
    'partner_abuse' => '',
    'type_partner' => '',
    'partner_other' => '',
    'partner_report' => '',
    'people_abuse' => '',
    'type_people' => '',
    'people_other' => '',
    'people_report' => '',
    'confide' => '',
    'sexually_active' => '',
    'tested_hiv_aids' => '',
    'month_tested_hiv' => '',
    'get_hiv_result' => '',
    'where_hiv_test' => '',
    'hiv_others_specify' => '',
    'pregnant' => '',
    'preg_months' => '',
    'given_birth' => '',
    'time_given_birth' => '',
    'pregnancy_loss' => '',
    'impregnated' => '',
    'cut_skip' => '',
    'eat_less' => '',
    'did_not_eat' => '',
    'lose_weight' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $data = $row;

    // Retrieve and process emp_condition as an array
    if (!empty($data['all_disability'])) {
        $data['condition'] = explode(", ", $data['all_disability']);
    } else {
        $data['condition'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process condition as an array
    if (!empty($data['child_adole'])) {
        $data['problem'] = explode(", ", $data['child_adole']);
    } else {
        $data['problem'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process condition as an array
    if (!empty($data['type_fam'])) {
        $data['fam_abuse_type'] = explode(", ", $data['type_fam']);
    } else {
        $data['fam_abuse_type'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process condition as an array
    if (!empty($data['type_partner'])) {
        $data['partner_abuse_type'] = explode(", ", $data['type_partner']);
    } else {
        $data['partner_abuse_type'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process condition as an array
    if (!empty($data['type_people'])) {
        $data['people_abuse_type'] = explode(", ", $data['type_people']);
    } else {
        $data['people_abuse_type'] = []; // Set to an empty array if no conditions
    }

}

// Assign variables using the array
extract($data);

// SQL query to fetch conditions
$sql_condition = "
    SELECT tsmc.condition_num, tsmc.condition_name, tsmc.age, tsmc.year, tsmc.hospital_clinic, tsmc.status
    FROM tb_stud_medical tsm
    JOIN tb_stud_medcondition tsmc ON tsm.med_id = tsmc.med_id
    WHERE tsm.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";

$result_condition = mysqli_query($conn, $sql_condition);

// Initialize an array to hold conditions
$condition = [];
while ($row_condition = mysqli_fetch_assoc($result_condition)) {
    $condition[] = $row_condition;
}

// SQL query to fetch medications
$sql_medlist = "
    SELECT tsml.medical_num, tsml.medication_name, tsml.dosage, tsml.frequency
    FROM tb_stud_medical tsm
    JOIN tb_stud_medlist tsml ON tsm.med_id = tsml.med_id
    WHERE tsm.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";

$result_medlist = mysqli_query($conn, $sql_medlist);

// Initialize an array to hold medications
$medlist = [];
while ($row_medlist = mysqli_fetch_assoc($result_medlist)) {
    $medlist[] = $row_medlist;
}
