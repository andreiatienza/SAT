<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__  . '/../../server/conn.php';
// Rest of your code

$user_id = $_SESSION['sr_code']; // Get the user ID from session

// SQL query to fetch data from tb_emp_education
$sql = "
    SELECT tsa.*
    FROM tb_stud_accessibility tsa
    JOIN tb_student ts ON tsa.stud_ID = ts.stud_ID
    WHERE ts.sr_code = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = [
    'access_net' => '',
    'other_net' => '',
    'gadget_device' => '',
    'other_gadgets' => '',
    'how_access_net' => '',
    'other_access_net' => '',
    'access_electricity' => '',
    'land_for_gardening' => '',
    'land_square_meters' => '',
    'space_vertical_gardenig' => '',
    'need_legal_assist' => '',
    'type_legal_assist' => '',
    'org_in_bsu' => '',
    'org_out_bsu' => '',
    'contact_person' => '',
    'contact_relation' => '',
    'contact_number' => '',
    'contact_address' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);

     // Retrieve and process emp_condition as an array
     if (!empty($data['other_net'])) {
        $data['wifi_type'] = explode(", ", $data['other_net']);
    } else {
        $data['wifi_type'] = []; // Set to an empty array if no conditions
    }

    if (!empty($data['gadget_device'])) {
        $data['gadget_type'] = explode(", ", $data['gadget_device']);
    } else {
        $data['gadget_type'] = []; // Set to an empty array if no conditions
    }

    if (!empty($data['how_access_net'])) {
        $data['net_access'] = explode(", ", $data['how_access_net']);
    } else {
        $data['net_access'] = []; // Set to an empty array if no conditions
    }


    
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_organization = "
    SELECT tsio.inside_org_list, tsio.inside_org_name
    FROM tb_stud_accessibility tsa
    JOIN tb_stud_internal_org tsio ON tsa.access_id = tsio.access_id
    WHERE tsa.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";
$result_organization = mysqli_query($conn, $sql_organization);

// Initialize an array to hold college data
$organization = [];

// If query returns results, populate the organization array
if (mysqli_num_rows($result_organization) > 0) {
    while ($row = mysqli_fetch_assoc($result_organization)) {
        $organization[] = $row;
    }
}

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_out_org = "
    SELECT tseo.out_org_list, tseo.out_org_name, tseo.out_org_year
    FROM tb_stud_accessibility tsa
    JOIN tb_stud_external_org tseo ON tsa.access_id = tseo.access_id
    WHERE tsa.stud_ID IN (
        SELECT ts.stud_ID
        FROM tb_student ts
        WHERE ts.sr_code = '$user_id'
    )
";

$result_out_org = mysqli_query($conn, $sql_out_org);

// Initialize an array to hold college data
$out_org = [];

// If query returns results, populate the out_org array
if (mysqli_num_rows($result_out_org) > 0) {
    while ($row = mysqli_fetch_assoc($result_out_org)) {
        $out_org[] = $row;
    }
}

