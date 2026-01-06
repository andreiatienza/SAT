<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'emp_conn.php';

$user_id = $_SESSION['emp_card']; // Get the user ID from session

// SQL query to fetch data from tb_emp_education
$sql = "
    SELECT tea.*
    FROM tb_emp_accessibility tea
    JOIN tb_faculty tf ON tea.faculty_ID = tf.faculty_ID
    WHERE tf.emp_card = '$user_id'
";

$result = mysqli_query($conn, $sql);

// Initialize an array with default empty values
$data = ['emp_access_net' => '',
    'emp_other_net' => '',
    'emp_gadget_device' => '',
    'emp_other_gadgets' => '',
    'emp_how_access_net' => '',
    'emp_other_access_net' => '',
    'emp_access_electricity' => '',
    'emp_land_for_gardening' => '',
    'emp_land_square_meters' => '',
    'emp_space_vertical_gardenig' => '',
    'emp_need_legal_assist' => '',
    'emp_type_legal_assist' => '',
    'emp_org_in_bsu' => '',
    'emp_org_out_bsu' => ''
];

// If query returns results, update the data array with fetched values
if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_other_net'])) {
        $data['emp_wifi_type'] = explode(", ", $data['emp_other_net']);
    } else {
        $data['emp_wifi_type'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_gadget_device'])) {
        $data['emp_gadget_type'] = explode(", ", $data['emp_gadget_device']);
    } else {
        $data['emp_gadget_type'] = []; // Set to an empty array if no conditions
    }

    // Retrieve and process emp_condition as an array
    if (!empty($data['emp_how_access_net'])) {
        $data['emp_net_access'] = explode(", ", $data['emp_how_access_net']);
    } else {
        $data['emp_net_access'] = []; // Set to an empty array if no conditions
    }
}

// Assign variables using the array
extract($data);

// SQL query to fetch college data
// SQL query to fetch college data without joining on faculty_ID
$sql_organization = "
    SELECT teio.emp_inside_org_list, teio.emp_inside_org_name
    FROM tb_emp_accessibility tea
    JOIN tb_emp_inside_org teio ON tea.emp_access_id = teio.emp_access_id
    WHERE tea.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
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
    SELECT teoo.emp_outside_org_list, teoo.emp_outside_org_name, teoo.emp_outside_org_year
    FROM tb_emp_accessibility tea
    JOIN tb_emp_outside_org teoo ON tea.emp_access_id = teoo.emp_access_id
    WHERE tea.faculty_ID IN (
        SELECT tf.faculty_ID
        FROM tb_faculty tf
        WHERE tf.emp_card = '$user_id'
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


