<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

// Initialize student religion-related variables with default values
$total_stud_religion = $total_male_aglipayan_students = $total_female_aglipayan_students = 0;
$total_male_born_again_students = $total_female_born_again_students = 0;
$total_male_buddhism_students = $total_female_buddhism_students = 0;
$total_male_hinduism_students = $total_female_hinduism_students = 0;
$total_male_iglesia_students = $total_female_iglesia_students = 0;
$total_male_islam_students = $total_female_islam_students = 0;
$total_male_jehovah_students = $total_female_jehovah_students = 0;
$total_male_lds_students = $total_female_lds_students = 0;
$total_male_protestant_students = $total_female_protestant_students = 0;
$total_male_catholic_students = $total_female_catholic_students = 0;
$total_male_adventist_students = $total_female_adventist_students = 0;
$total_male_others_students = $total_female_others_students = 0;
$majority_religion = $second_religion = $third_religion = '';
$majority_percentage = $second_percentage = $third_percentage = 0;
$no_religion_count = $no_religion_percentage = 0;


// Query the tb_student_religions table to get the manually entered/updated data
$sql_student_religions = "SELECT * FROM tb_student_religions WHERE created_year = ? AND campus = ?";
$stmt_student_religions = $conn->prepare($sql_student_religions);
$stmt_student_religions->bind_param("is", $selectedYear, $campus);
$stmt_student_religions->execute();
$result_student_religions = $stmt_student_religions->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_student_religions && $result_student_religions->num_rows > 0) {
    $student_religions_data = $result_student_religions->fetch_assoc();
    
    // Override the values with those from the tb_student_religions table
    $total_stud_religion = $student_religions_data['total_students'];
    $total_male_aglipayan_students = $student_religions_data['aglipayan_male'];
    $total_female_aglipayan_students = $student_religions_data['aglipayan_female'];
    $total_male_born_again_students = $student_religions_data['born_again_male'];
    $total_female_born_again_students = $student_religions_data['born_again_female'];
    $total_male_buddhism_students = $student_religions_data['buddhism_male'];
    $total_female_buddhism_students = $student_religions_data['buddhism_female'];
    $total_male_hinduism_students = $student_religions_data['hinduism_male'];
    $total_female_hinduism_students = $student_religions_data['hinduism_female'];
    $total_male_iglesia_students = $student_religions_data['iglesia_ni_cristo_male'];
    $total_female_iglesia_students = $student_religions_data['iglesia_ni_cristo_female'];
    $total_male_islam_students = $student_religions_data['islam_male'];
    $total_female_islam_students = $student_religions_data['islam_female'];
    $total_male_jehovah_students = $student_religions_data['jehovahs_witnesses_male'];
    $total_female_jehovah_students = $student_religions_data['jehovahs_witnesses_female'];
    $total_male_lds_students = $student_religions_data['latter_day_saints_male'];
    $total_female_lds_students = $student_religions_data['latter_day_saints_female'];
    $total_male_protestant_students = $student_religions_data['protestant_male'];
    $total_female_protestant_students = $student_religions_data['protestant_female'];
    $total_male_catholic_students = $student_religions_data['roman_catholic_male'];
    $total_female_catholic_students = $student_religions_data['roman_catholic_female'];
    $total_male_adventist_students = $student_religions_data['seventh_day_adventists_male'];
    $total_female_adventist_students = $student_religions_data['seventh_day_adventists_female'];
    $total_male_others_students = $student_religions_data['others_male'];
    $total_female_others_students = $student_religions_data['others_female'];
    $majority_religion = $student_religions_data['first_religion'];
    $majority_percentage = $student_religions_data['percent_first'];
    $second_religion = $student_religions_data['second_religion'];
    $second_percentage = $student_religions_data['percent_second'];
    $third_religion = $student_religions_data['third_religion'];
    $third_percentage = $student_religions_data['percent_third'];
    $no_religion_count = $student_religions_data['total_no_religion'];
    $no_religion_percentage = $student_religions_data['percent_no_religion'];
}

// Close the statement
if (isset($stmt_student_religions)) {
    $stmt_student_religions->close();
}


?>