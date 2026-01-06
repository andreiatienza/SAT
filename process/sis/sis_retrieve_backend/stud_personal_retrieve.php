<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__  . '/../../server/conn.php';

$user_id = $_SESSION['sr_code']; // Get the user ID from session

// SQL query to fetch data from emp_personal_info using a join on faculty_ID in tb_faculty
$sql = "
    SELECT tsp.*
    FROM tb_stud_personal tsp
    JOIN tb_student ts ON tsp.stud_ID = ts.stud_ID
    WHERE ts.sr_code = '$user_id'
";

// Execute the query
$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'sr_code' => '',
    'program' => '',
    'birthdate' => '',
    'year' => '',
    'birth_place' => '',
    'sex' => '',
    'civil_stats' => '',
    'citizenship' => '',
    'dual_citizen' => '',
    'country_one' => '',
    'country_two' => '',
    'religion' => '',
    'telephone' => '',
    'mobile' => '',
    'email' => '',
    'gsis' => '',
    'sss' => '',
    'pagibig' => '',
    'philhealth' => '',
    'per_prov' => '',
    'per_city' => '',
    'per_brgy' => '',
    'per_home' => '',
    'pre_prov' => '',
    'pre_city' => '',
    'pre_brgy' => '',
    'pre_home' => '',
    'lgbtq' => '',
    'hand_writing' => '',
    'indigenous_member' => '',
    'indigenous_tribe' => '',
    'internally_displaced' => '',
    'displaced_details' => '',
    'refugee' => '',
    'refugee_type' => '',
    'refugee_country' => '',
    'foreign_student' => '',
    'foreign_country' => '',
    'spouse_name' => '',
    'spouse_birthday' => '',
    'spouse_contact_no' => '',
    'spouse_high_educ_attainment' => '',
    'spouse_work_nature' => '',
    'spouse_employment_location' => '',
    'spouse_marital' => '',
    'solo_parent' => '',
    'solo_parent_id' => '',
    'parent_id_no' => '',
    'father_name' => '',
    'father_age' => '',
    'father_living' => '',
    'father_mobile_no' => '',
    'father_high_educ_attainment' => '',
    'father_work_nature' => '',
    'father_company_business_name' => '',
    'father_office_no' => '',
    'father_loc_employ_business' => '',
    'father_ofw_country' => '',
    'mother_name' => '',
    'mother_age' => '',
    'mother_living' => '',
    'mother_mobile_no' => '',
    'mother_high_educ_attainment' => '',
    'mother_work_nature' => '',
    'mother_company_business' => '',
    'mother_office_no' => '',
    'mother_loc_employ_business' => '',
    'mother_ofw_country' => '',
    'parents_marital_status' => '',
    'guardian_name' => '',
    'guardian_home_address' => '',
    'guardian_phone_no' => '',
    'guardian_mobile_no' => '',
    'guardian_relationship' => ''

];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_child = "
    SELECT tsc.child_num, tsc.child_name, tsc.child_birthday, tsc.child_age,
    tsc.child_school_company, tsc.child_high_educ_attainment
    FROM tb_stud_personal tsp
    JOIN tb_stud_child tsc ON tsp.personal_id = tsc.personal_id
    WHERE tsp.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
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

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_siblings = "
    SELECT tss.siblings_num, tss.siblings_name, tss.siblings_birthday, tss.siblings_age,
    tss.siblings_school_company, tss.siblings_high_educ_attainment
    FROM tb_stud_personal tsp
    JOIN tb_stud_siblings tss ON tsp.personal_id = tss.personal_id
    WHERE tsp.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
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
