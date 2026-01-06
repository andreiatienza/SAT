<?php

$studCutMeal = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'";

$studCutMealMale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'
                AND p.sex = 'Male'";

$studCutMealFemale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'
                AND p.sex = 'Female'";

$studEatLess = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'";

$studEatLessMale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'
                AND p.sex = 'Male'";

$studEatLessFemale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND m.cut_skip = 'Yes'
                AND p.sex = 'Female'";

$studAddress = "SELECT COUNT(*)
                FROM tb_stud_financial
                WHERE monthly_income = 'Less than Php 10,957'
                AND living_arrangement = 'Dormitory'";

$studAddressMale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND f.living_arrangement = 'Dormitory'
                AND p.sex = 'Male'";

$studAddressFemale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                AND f.living_arrangement = 'Dormitory'
                AND p.sex = 'Female'";

$studCommFare = "SELECT COUNT(*)
                FROM tb_stud_financial f
                WHERE monthly_income = 'Less than Php 10,957'
                and commute_fare = 'Php 50 - Php 100'";

$studCommFareMale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                and f.commute_fare = 'Php 50 - Php 100'
                AND p.sex = 'Male'";

$studCommFareFemale = "SELECT COUNT(*)
                FROM tb_stud_financial f
                JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID 
                WHERE f.monthly_income = 'Less than Php 10,957'
                and f.commute_fare = 'Php 50 - Php 100'
                AND p.sex = 'Female'";

// Function to execute a query and return the count
function getCount($conn, $query)
{
    $result = $conn->query($query);
    if ($result) {
        $row = $result->fetch_row();
        return $row[0]; // Return the count
    }
    return 0; // Return 0 if query fails
}

// Execute your queries
$cutMealCount = getCount($conn, $studCutMeal);
$cutMealMaleCount = getCount($conn, $studCutMealMale);
$cutMealFemaleCount = getCount($conn, $studCutMealFemale);
$studEatLessCount = getCount($conn, $studEatLess);
$studEatLessMaleCount = getCount($conn, $studEatLessMale);
$studEatLessFemaleCount = getCount($conn, $studEatLessFemale);
$studAddressCount = getCount($conn, $studAddress);
$studAddressMaleCount = getCount($conn, $studAddressMale);
$studAddressFemaleCount = getCount($conn, $studAddressFemale);
$studCommFareCount = getCount($conn, $studCommFare);
$studCommFareMaleCount = getCount($conn, $studCommFareMale);
$studCommFareFemaleCount = getCount($conn, $studCommFareFemale);