<?php
// Get total count of all first year students
$total_first_year_query = "SELECT COUNT(*) as total
                          FROM tb_stud_personal
                          WHERE year = 'First Year'";
                          
// Get count of low income first year students
$low_income_query = "SELECT COUNT(*) as total
                    FROM tb_stud_personal p
                    JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
                    WHERE p.year = 'First Year'
                    AND f.monthly_income = 'Less than Php 10,957'";
                    
$total_result = $conn->query($total_first_year_query);
$low_income_result = $conn->query($low_income_query);

$total_students =  $total_result->fetch_assoc()['total'];
$low_income_students = $low_income_result->fetch_assoc()['total'];

// Calculate percentage
if ($total_students > 0) {
    $percentage = $low_income_students / $total_students * 100;;
} else {
    $percentage = 0; // or handle it as needed
}

$programs_query = "SELECT DISTINCT program 
                  FROM tb_stud_personal 
                  WHERE year = 'First Year'
                  ORDER BY program";
                
// Function to get count by program and gender
function getAdmittedCount($conn, $program, $gender) {
    $query = "SELECT COUNT(*) 
              FROM tb_stud_personal 
              WHERE sex = ? 
              AND year = 'First Year'
              AND program = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $gender, $program);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_row();
    return $row[0];
}

// Get all programs
$programs_result = $conn->query($programs_query);
$admission_data = [];

// Collect data for each program
while ($program_row = $programs_result->fetch_assoc()) {
    $program = $program_row['program'];
    $male_count = getAdmittedCount($conn, $program, 'Male');
    $female_count = getAdmittedCount($conn, $program, 'Female');
    $total = $male_count + $female_count;
    
    $admission_data[] = [
        'program' => $program,
        'male' => $male_count,
        'female' => $female_count,
        'total' => $total
    ];
}

// Calculate totals
$total_male = array_sum(array_column($admission_data, 'male'));
$total_female = array_sum(array_column($admission_data, 'female'));
$grand_total = $total_male + $total_female;

// Convert to JSON for JavaScript use
$admission_data_json = json_encode($admission_data);