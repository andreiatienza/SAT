<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg1_report_backend.php");

// Handle export requests
if (isset($_GET['export']) && isset($_GET['table'])) {
    $exportType = $_GET['export'];
    $tableId = $_GET['table'];
    $year = $_GET['year'] ?? date('Y');
    $campus = $_GET['campus'] ?? $_SESSION['campus'];
    
    // Get the table data based on table ID
    $tableData = getTableData($tableId, $year, $campus);
    
    if ($exportType === 'csv') {
        exportToCSV($tableData, $tableId, $year, $campus);
    } elseif ($exportType === 'excel') {
        exportToExcel($tableData, $tableId, $year, $campus);
    }
    exit;
}

// Function to get table data based on table ID
function getTableData($tableId, $year, $campus) {
    global $total_research_on_poverty, $total_research_coauthored_with_lmic, $indicatorPoints;
    global $overall_first_year, $overall_second_year, $overall_third_year, $overall_fourth_year, $overall_fifth_year;
    global $stud_received_tuition_ass, $stud_received_tuition_ass_male, $stud_received_tuition_ass_female;
    global $private_funded_scholarship, $government_funded_scholarship, $both_scholarships, $other_scholarships;
    global $tot_first_low_income_students, $first_low_income_students_male, $first_low_income_students_female;
    global $tot_second_low_income_students, $second_low_income_students_male, $second_low_income_students_female;
    global $tot_third_low_income_students, $third_low_income_students_male, $third_low_income_students_female;
    global $tot_fourth_low_income_students, $fourth_low_income_students_male, $fourth_low_income_students_female;
    global $tot_fifth_low_income_students, $fifth_low_income_students_male, $fifth_low_income_students_female;
    global $tot_first_mem_4ps_students, $first_mem_4ps_students_male, $first_mem_4ps_students_female;
    global $tot_second_mem_4ps_students, $second_mem_4ps_students_male, $second_mem_4ps_students_female;
    global $tot_third_mem_4ps_students, $third_mem_4ps_students_male, $third_mem_4ps_students_female;
    global $tot_fourth_mem_4ps_students, $fourth_mem_4ps_students_male, $fourth_mem_4ps_students_female;
    global $tot_fifth_mem_4ps_students, $fifth_mem_4ps_students_male, $fifth_mem_4ps_students_female;
    global $low_income_private_scholarship, $low_income_government_scholarship, $low_income_both_scholarships, $low_income_other_scholarships;
    global $total_book_voucher_students, $total_amount_voucher_students, $total_computer_voucher_students, $total_amount_voucher_computer;
    global $total_school_supply_voucher_students, $total_amount_voucher_school_supply, $total_recieved_voucher;
    global $total_sdg1_ppa1;
    global $campus_admission_low_income_studs, $total_bpa, $total_hrm, $total_mrm, $total_baop, $total_bsma, $total_bsp, $total_bac, $total_bsei;
    global $total_bit_et, $total_bit_est, $total_bit_ict, $total_bit_ct, $total_bscs, $total_bsit, $total_bsee, $total_bsem, $total_bses, $campus_percent_low;
    global $grad_low_stud, $total_addmiss_prog_bsa, $total_addmiss_prog_bsba_hrm, $total_addmiss_prog_bsba_mrm, $total_addmiss_prog_bsba_om;
    global $total_addmiss_prog_bsma, $total_addmiss_prog_bsp, $total_addmiss_prog_bac, $total_addmiss_prog_bsie, $total_addmiss_prog_bit_et;
    global $total_grad_bit_elec, $total_addmiss_prog_bit_ict, $total_grad_bit_comp, $total_grad_bs_cs, $total_grad_bs_it;
    global $total_grad_bsed_eng, $total_grad_bsed_math, $total_grad_bsed_sci, $total_low_income_stud;
    global $low_income_students_cut_meals, $low_income_students_cut_meals_male, $low_income_students_cut_meals_female;
    global $low_income_students_eat_less, $low_income_students_eat_less_male, $low_income_students_eat_less_female;
    global $low_income_students_boarding_house, $low_income_students_boarding_house_male, $low_income_students_boarding_house_female;
    global $low_income_students_commuting, $low_income_students_commuting_male, $low_income_students_commuting_female;
    global $low_income_students_legal_ass, $low_income_students_legal_male, $low_income_students_legal_female, $total_sdg1_ppa2;
    global $total_working_stud, $low_income_working, $percent_low_income_working, $total_stud_assist, $total_amount_stiped;
    global $low_stud_assist, $percent_low_stud_assist;
    global $total_foreign_stud, $foreign_male, $foreign_female, $total_foreign_stud_low, $total_foreign_low_male, $total_foreign_low_female;
    global $total_foreign_low_scholar, $total_foreign_finance_male, $total_foreign_finance_female, $percent_study, $percent_finance, $total_grants, $list_scholarship;
    global $total_sdg1_ppa3, $sdg1_ppa3_details, $total_sdg1_ppa4, $total_local_startup_assistance, $total_financial_assistance, $fund_source, $list_startups;
    global $total_participation, $level_participation;
    
    $data = [];
    
    switch ($tableId) {
        case '1.1.1':
            $data = [
                ['Content', 'Value'],
                ['Total number of published research on poverty', $total_research_on_poverty],
                ['Total number of published research co-authored with low or lower-middle income countries', $total_research_coauthored_with_lmic],
                ['TP (Total Points)', isset($indicatorPoints['10']) ? $indicatorPoints['10'] : 0]
            ];
            break;
        case '1.2.1_population':
            $data = [
                ['Content', 'Value'],
                ['First Year', $overall_first_year],
                ['Second Year', $overall_second_year],
                ['Third Year', $overall_third_year],
                ['Fourth Year', $overall_fourth_year],
                ['Fifth Year', $overall_fifth_year]
            ];
            break;
        case '1.2.1_tuition':
            $data = [
                ['Content', 'Value'],
                ['Total number of students who received tuition assistance (male/female)', $stud_received_tuition_ass . ' (' . $stud_received_tuition_ass_male . ' / ' . $stud_received_tuition_ass_female . ')'],
                ['Private-funded scholarship (%)', $private_funded_scholarship],
                ['Government-funded scholarship (%)', $government_funded_scholarship],
                ['Both private and government-funded scholarships (%)', $both_scholarships],
                ['Other available scholarship (%)', $other_scholarships]
            ];
            break;
        case '1.2.1_low_income':
            $data = [
                ['Content', 'Value'],
                ['First Year (male/female)', $tot_first_low_income_students . ' (' . $first_low_income_students_male . ' / ' . $first_low_income_students_female . ')'],
                ['Second Year (male/female)', $tot_second_low_income_students . ' (' . $second_low_income_students_male . ' / ' . $second_low_income_students_female . ')'],
                ['Third Year (male/female)', $tot_third_low_income_students . ' (' . $third_low_income_students_male . ' / ' . $third_low_income_students_female . ')'],
                ['Fourth Year (male/female)', $tot_fourth_low_income_students . ' (' . $fourth_low_income_students_male . ' / ' . $fourth_low_income_students_female . ')'],
                ['Fifth Year (male/female)', $tot_fifth_low_income_students . ' (' . $fifth_low_income_students_male . ' / ' . $fifth_low_income_students_female . ')']
            ];
            break;
        case '1.2.1_4ps':
            $data = [
                ['Content', 'Value'],
                ['First Year (male/female)', $tot_first_mem_4ps_students . ' (' . $first_mem_4ps_students_male . ' / ' . $first_mem_4ps_students_female . ')'],
                ['Second Year (male/female)', $tot_second_mem_4ps_students . ' (' . $second_mem_4ps_students_male . ' / ' . $second_mem_4ps_students_female . ')'],
                ['Third Year (male/female)', $tot_third_mem_4ps_students . ' (' . $third_mem_4ps_students_male . ' / ' . $third_mem_4ps_students_female . ')'],
                ['Fourth Year (male/female)', $tot_fourth_mem_4ps_students . ' (' . $fourth_mem_4ps_students_male . ' / ' . $fourth_mem_4ps_students_female . ')'],
                ['Fifth Year (male/female)', $tot_fifth_mem_4ps_students . ' (' . $fifth_mem_4ps_students_male . ' / ' . $fifth_mem_4ps_students_female . ')']
            ];
            break;
        case '1.2.1_proportion':
            $data = [
                ['Content', 'Value'],
                ['Private-funded scholarship (%)', $low_income_private_scholarship],
                ['Government-funded scholarship (%)', $low_income_government_scholarship],
                ['Both scholarships (%)', $low_income_both_scholarships],
                ['Other scholarships (%)', $low_income_other_scholarships]
            ];
            break;
        case '1.2.2':
            $data = [
                ['Content', 'Value'],
                ['Vouchers for Books: Total number of students who received vouchers for books', $total_book_voucher_students],
                ['Vouchers for Books: Total amount provided', $total_amount_voucher_students],
                ['Vouchers for Computers: Total number of students who received vouchers for computers', $total_computer_voucher_students],
                ['Vouchers for Computers: Total amount provided', $total_amount_voucher_computer],
                ['Vouchers for School supplies: Total number of students who received vouchers for school supplies', $total_school_supply_voucher_students],
                ['Vouchers for School supplies: Total amount provided', $total_amount_voucher_school_supply],
                ['% of the student population receives vouchers for study related expenses', $total_recieved_voucher]
            ];
            break;
        case '1.2.3':
            $data = [
                ['Content', 'Value'],
                ['Total number of other low income support for students', $total_sdg1_ppa1],
                ['TP (Total Points)', isset($indicatorPoints['11']) ? $indicatorPoints['11'] : 0]
            ];
            break;
        case '1.3.1':
            $data = [
                ['Content', 'Value'],
                ['Campus target for admission of low-income students', $campus_admission_low_income_studs . ' (%)'],
                ['Total number of admitted students in the Bachelor of Public Administration', $total_bpa],
                ['Total number of admitted students in the Bachelor of Science in Business Administration majoring in Human Resource Management', $total_hrm],
                ['Total number of admitted students in the Bachelor of Science Business Administration Major in Marketing Resource Management', $total_mrm],
                ['Total number of admitted students in the Bachelor of Science Business Administration Major in Operations Management', $total_baop],
                ['Total number of admitted students in the Bachelor of Science in Management Accounting', $total_bsma],
                ['Total number of admitted students in the Bachelor of Science in Psychology', $total_bsp],
                ['Total number of admitted students in the Bachelor of Arts in Communication', $total_bac],
                ['Total number of admitted students in the Bachelor of Science in Industrial Engineering', $total_bsei],
                ['Total number of admitted students in the Bachelor of Industrial Technology - Electrical Technology', $total_bit_et],
                ['Total number of admitted students in the Bachelor of Industrial Technology - Electronics Technology', $total_bit_est],
                ['Total number of admitted students in the Bachelor of Industrial Technology - Instrumental and Control Technology', $total_bit_ict],
                ['Total number of admitted students in the Bachelor of Industrial Technology - Computer Technology', $total_bit_ct],
                ['Total number of admitted students in the Bachelor of Science in Computer Science', $total_bscs],
                ['Total number of admitted students in the Bachelor of Science in Information Technology', $total_bsit],
                ['Total number of admitted students in the Bachelor of Secondary Education Major in English', $total_bsee],
                ['Total number of admitted students in the Bachelor of Secondary Education Major in Mathematics', $total_bsem],
                ['Total number of admitted students in the Bachelor of Secondary Education Major in Sciences', $total_bses],
                ['% of admitted students are from low-income families', $campus_percent_low . ' (%)']
            ];
            break;
        case '1.3.2':
            $data = [
                ['Content', 'Value'],
                ['Campus target for graduation of low-income students (%)', $grad_low_stud],
                ['Total number of graduates from Bachelor of Public Administration', $total_addmiss_prog_bsa],
                ['Total number of graduates from Bachelor of Science in Business Administration majoring in Human Resource Management', $total_addmiss_prog_bsba_hrm],
                ['Total number of graduates from Bachelor of Science Business Administration Major in Marketing Resource Management', $total_addmiss_prog_bsba_mrm],
                ['Total number of graduates from Bachelor of Science Business Administration Major in Operations Management', $total_addmiss_prog_bsba_om],
                ['Total number of graduates from Bachelor of Science in Management Accounting', $total_addmiss_prog_bsma],
                ['Total number of graduates from Bachelor of Science in Psychology', $total_addmiss_prog_bsp],
                ['Total number of graduates from Bachelor of Arts in Communication', $total_addmiss_prog_bac],
                ['Total number of graduates from Bachelor of Science in Industrial Engineering', $total_addmiss_prog_bsie],
                ['Total number of graduates from Bachelor of Industrial Technology - Electrical Technology', $total_addmiss_prog_bit_et],
                ['Total number of graduates from Bachelor of Industrial Technology - Electronics Technology', $total_grad_bit_elec],
                ['Total number of graduates from Bachelor of Industrial Technology - Instrumental and Control Technology', $total_addmiss_prog_bit_ict],
                ['Total number of graduates from Bachelor of Industrial Technology - Computer Technology', $total_grad_bit_comp],
                ['Total number of graduates from Bachelor of Science in Computer Science', $total_grad_bs_cs],
                ['Total number of graduates from Bachelor of Science in Information Technology', $total_grad_bs_it],
                ['Total number of graduates from Bachelor of Secondary Education Major in English', $total_grad_bsed_eng],
                ['Total number of graduates from Bachelor of Secondary Education Major in Mathematics', $total_grad_bsed_math],
                ['Total number of graduates from Bachelor of Secondary Education Major in Sciences', $total_grad_bsed_sci],
                ['Total number of low-income graduates', $total_low_income_stud],
                ['% of graduated students are from low-income families', $total_grad_bsed_sci . ' %']
            ];
            break;
        case '1.3.3':
            $data = [
                ['Content', 'Value'],
                ['Total number of low-income students that cut size of meals due to poverty (male/female)', $low_income_students_cut_meals . ' (male ' . $low_income_students_cut_meals_male . ' / female ' . $low_income_students_cut_meals_female . ')'],
                ['Total number of low-income students that eat less due to poverty (male/female)', $low_income_students_eat_less . ' (male ' . $low_income_students_eat_less_male . ' / female ' . $low_income_students_eat_less_female . ')'],
                ['Total number of low-income students that stays in boarding house/dormitory (male/female)', $low_income_students_boarding_house . ' (male ' . $low_income_students_boarding_house_male . ' / female ' . $low_income_students_boarding_house_female . ')'],
                ['Total number of low-income students who spends Php 101 and above in commuting (male/female)', $low_income_students_commuting . ' (male ' . $low_income_students_commuting_male . ' / female ' . $low_income_students_commuting_female . ')'],
                ['Total number of low-income students that are in need of legal assistance (male/female)', $low_income_students_legal_ass . ' (male ' . $low_income_students_legal_male . ' / female ' . $low_income_students_legal_female . ')'],
                ['Total number of PPAs that supports low-income students', $total_sdg1_ppa2]
            ];
            break;
        case '1.3.4':
            $data = [
                ['Content', 'Value'],
                ['Total number of working students (male/female)', $total_working_stud],
                ['Total number of working students from low-income families (m/f)', $low_income_working],
                ['% of working students are from low income families', $percent_low_income_working],
                ['Total number of student assistants in the campus (m/f)', $total_stud_assist],
                ['Total amount of student paid to SAs', $total_amount_stiped],
                ['Total number of student assistants from low-income families (m/f)', $low_stud_assist],
                ['% of student assistants are from low-income families', $percent_low_stud_assist]
            ];
            break;
        case '1.3.5':
            $data = [
                ['Content', 'Value'],
                ['Total number of foreign students (male/female)', $total_foreign_stud . ' (male ' . $foreign_male . ' / female ' . $foreign_female . ')'],
                ['Total number of foreign students from low-income countries (male/female)', $total_foreign_stud_low . ' (male ' . $total_foreign_low_male . ' / female ' . $total_foreign_low_female . ')'],
                ['Total number of foreign students from low-income countries that received financial support from the campus (male/female)', $total_foreign_low_scholar . ' (male ' . $total_foreign_finance_male . ' / female ' . $total_foreign_finance_female . ')'],
                ['% of foreign students studying at the campus are from low-income countries', $percent_study . ' %'],
                ['% of foreign students from low-income countries received financial support from the campus', $percent_finance . ' %'],
                ['Total amount of grants provided to foreign students from low-income countries', $total_grants],
                ['List of scholarships provided', $list_scholarship],
                ['TP (Total Points)', isset($indicatorPoints['12']) ? $indicatorPoints['12'] : 0]
            ];
            break;
        case '1.4.1':
            $data = [
                ['Content', 'Value'],
                ['Total number of assistance provided to local start-up', $total_sdg1_ppa3],
                ['Title of the PPA', isset($sdg1_ppa3_details[0]['title']) ? $sdg1_ppa3_details[0]['title'] : ''],
                ['Short Description of the PPA', isset($sdg1_ppa3_details[0]['description']) ? $sdg1_ppa3_details[0]['description'] : ''],
                ['Total Cost', isset($sdg1_ppa3_details[0]['cost']) ? $sdg1_ppa3_details[0]['cost'] : ''],
                ['Fund Source', isset($sdg1_ppa3_details[0]['fund']) ? $sdg1_ppa3_details[0]['fund'] : ''],
                ['Total number of PPAs implemented to improve community access to basic services', $total_sdg1_ppa4]
            ];
            break;
        case '1.4.2':
            $data = [
                ['Content', 'Value'],
                ['Total number of start-ups provided with financial assistance', $total_local_startup_assistance],
                ['Total amount provided', $total_financial_assistance],
                ['Fund source', $fund_source],
                ['List of start-up assisted financially', $list_startups],
                ['Total number of PPAs implemented to improve community access to basic services', $total_sdg1_ppa4]
            ];
            break;
        case '1.4.3':
            $data = [
                ['Content', 'Value'],
                ['Total number of PPAs implemented to improve community access to basic services', $total_sdg1_ppa4],
                ['TP (Total Points)', isset($indicatorPoints['13']) ? $indicatorPoints['13'] : 0]
            ];
            break;
        case '1.5.1':
            $data = [
                ['Content', 'Value'],
                ['Number of participation in policy making', $total_participation],
                ['Level of participation', $level_participation],
                ['TP (Total Points)', isset($indicatorPoints['14']) ? $indicatorPoints['14'] : 0]
            ];
            break;
    }
    
    return $data;
}

// Function to export to CSV
function exportToCSV($data, $tableId, $year, $campus) {
    $filename = "SDG1_{$tableId}_{$year}_{$campus}.csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add header information
    fputcsv($output, ['SDG 1 No Poverty - ' . $tableId]);
    fputcsv($output, ['Year: ' . $year]);
    fputcsv($output, ['Campus: ' . $campus]);
    fputcsv($output, []); // Empty row
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
}

// Function to export to Excel (using HTML table format)
function exportToExcel($data, $tableId, $year, $campus) {
    $filename = "SDG1_{$tableId}_{$year}_{$campus}.xls";
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<table border="1">';
    echo '<tr><td colspan="2"><strong>SDG 1 No Poverty - ' . $tableId . '</strong></td></tr>';
    echo '<tr><td colspan="2">Year: ' . $year . '</td></tr>';
    echo '<tr><td colspan="2">Campus: ' . $campus . '</td></tr>';
    echo '<tr><td></td><td></td></tr>'; // Empty row
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
}

// Fetch points per indicator and total points for SDG 1
function get_sdg1_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 1
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 1
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 1
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 1
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $year, $campus);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $pt = $row['points'] ? floatval($row['points']) : 0;
        if ($sessionCampus === 'CSD' && $campus === 'CSD') {
            $pt = round($pt / $campusCount, 2);
        } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
            $pt = round($pt / 4, 2); // Divide by 4 campuses
        } elseif ($campus === 'ALANGILAN_CAMPUSES') {
            $pt = round($pt / 4, 2); // Divide by 4 campuses
        }
        $points[$row['indicator_ID']] = $pt;
        $totalPoints += $pt;
    }
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $totalPoints = round($totalPoints, 2);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES' || $campus === 'ALANGILAN_CAMPUSES') {
        $totalPoints = round($totalPoints, 2);
    }
    $stmt->close();
    $conn->close();
    return [$points, $totalPoints];
}

$selectedYear = isset($_GET['year']) ? $_GET['year'] : date('Y');
$sessionCampus = $_SESSION['campus'] ?? null;

// Set default campus selection based on user's campus
if (isset($_GET['campus'])) {
    $selectedCampus = $_GET['campus'];
} else {
    // Default to campus group for Alangilan and Pablo Borbon users
    if ($sessionCampus === 'ALANGILAN') {
        $selectedCampus = 'ALANGILAN_CAMPUSES';
    } elseif ($sessionCampus === 'PABLO BORBON') {
        $selectedCampus = 'PABLO_BORBON_CAMPUSES';
    } else {
        $selectedCampus = $sessionCampus;
    }
}
list($indicatorPoints, $totalPoints) = get_sdg1_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'SAN JUAN', 'ROSARIO', 'LEMERY'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];
$current_main = $_SESSION['campus'];
if ($current_main === 'CSD') {
    $all_campuses = [];
    foreach ($main_campuses as $group) {
        $all_campuses = array_merge($all_campuses, $group);
    }
    $sub_campuses = array_unique($all_campuses);
    sort($sub_campuses);
} else {
    $sub_campuses = $main_campuses[$current_main] ?? [$current_main];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 1 Tabulation</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }
        .sdg-header {
            background: #E5233D;
            color: #fff;
            font-weight: bold;
            font-size: 2em;
            padding: 10px 20px;
            display: inline-block;
        }
        .filter-container {
            margin-bottom: 0;
            margin-left: auto;
        }
        .filter-container form {
            display: flex;
            gap: 20px;
            align-items: center;
            background: #fff;
            border-radius: 12px;
            padding: 10px 20px;
        }
        .filter-container label {
            font-weight: 700;
            color: #222;
        }
        .filter-container select {
            border: 2px solid #E5233D;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #b30000;
        }
        
        /* Enhanced filter container effects to match sdg17_report.php */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        .filter-container:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        

        
        /* Loading state effects for dropdowns */
        .loading {
            opacity: 0.7;
            cursor: wait;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #E5233D;
        }
        
        .filter-container select:focus {
            border-color: #E5233D;
            box-shadow: 0 0 0 2px rgba(229, 35, 61, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(229, 35, 61, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #E5233D;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #E5233D;
            box-shadow: 0 0 0 2px rgba(229, 35, 61, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(229, 35, 61, 0.2);
        }
        
        /* Loading animation for the entire page */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .filter-container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        #indicatorFilterBtn {
            position: relative;
            cursor: pointer;
        }
        
        #indicatorFilterBtn::after {
            content: '';
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid #E5233D;
        }
        .indicator-table { margin-bottom: 20px; width: 100%; border-collapse: collapse; }
        .indicator-table th, .indicator-table td { border: 1px solid #ddd; padding: 8px; }
        .indicator-table th { background: #f8f9fa; color: #333; }
        .indicator-title {
            background: #E5233D;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(229, 35, 61, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg1-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #E5233D;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            z-index: 1000;
            transition: background 0.2s;
            text-decoration: none;
        }
        .sdg1-back-btn:hover {
            background: #b30000;
            color: #fff;
            text-decoration: none;
        }
        .sdg1-back-btn i {
            font-size: 1.2rem;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #E5233D;
            color: white;
            padding: 15px 20px;
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .sub-indicator-container {
            margin: 0 0 20px 0;
            padding: 15px;
            border: 1px solid #aaa;
            border-radius: 4px;
            background-color: #fff;
        }
        
        /* Nested sub-indicator containers (inside main sub-indicators) should remain invisible and have no margin */
        .sub-indicator-container .sub-indicator-container {
            border: 1px solid transparent;
            margin: 0;
        }
        
        .sub-indicator-title {
            color: #E5233D;
            font-size: 1.1em;
            font-weight: 600;
            margin: 0;
            padding-bottom: 8px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .view-toggle-icons {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .view-toggle-icon {
            width: 32px;
            height: 32px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fff;
        }
        
        .view-toggle-icon.active {
            background: #f5f5f5;
            border-color: #E5233D;
        }
        
        .view-toggle-icon:hover {
            border-color: #E5233D;
            background: #f9f9f9;
        }
        
        .chart-icon {
            width: 20px;
            height: 20px;
            position: relative;
        }
        
        .chart-icon::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 2px;
            width: 4px;
            height: 8px;
            background: #E5233D;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #E5233D;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #E5233D;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #E5233D;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #E5233D;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #E5233D;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #E5233D;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #E5233D;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #E5233D;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #E5233D;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(229, 35, 61, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #E5233D;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #E5233D;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #E5233D;
        }
        
        .dropdown-item label {
            margin-bottom: 0;
            cursor: pointer;
            font-weight: 500;
        }
        
        .dropdown-divider {
            border-color: #e0e0e0;
            margin: 5px 0;
        }
        
        #indicatorFilterBtn {
            min-width: 200px;
            text-align: left;
            position: relative;
        }
        
        #indicatorFilterBtn::after {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        .export-buttons {
            display: flex;
            gap: 6px;
            align-items: center;
            margin-left: 10px;
        }
        .export-btn {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            background: #fff;
            padding: 4px 8px;
            font-size: 0.95em;
            color: #E5233D;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #E5233D;
            background: #f8f9fa;
            color: #E5233D;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        .table-export-btn.csv:hover {
            background: #1e7e34;
        }
        .table-export-btn.excel {
            background: #17a2b8;
        }
        .table-export-btn.excel:hover {
            background: #117a8b;
        }
        .toggle-btn-group {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
            align-items: center;
        }
        .toggle-btn {
            background: none;
            border: none;
            outline: none;
            cursor: pointer;
            padding: 4px 8px;
            font-size: 1.6em;
            color: #888;
            border-radius: 6px;
            transition: color 0.2s, box-shadow 0.2s;
        }
        .toggle-btn.active {
            color: #007bff;
            box-shadow: 0 0 0 2px #007bff33;
            background: #f5faff;
        }
        .toggle-btn:focus {
            outline: none;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 1 No Poverty</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            // Define campus groups
            $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #E5233D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach ($pablo_borbon_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach ($alangilan_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Other Campuses">
                            <option value="ABOITIZ-LIMA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ABOITIZ-LIMA') echo 'selected'; ?>>ABOITIZ-LIMA</option>
                            <option value="LIPA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'LIPA') echo 'selected'; ?>>LIPA</option>
                            <option value="JPLPC-MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'JPLPC-MALVAR') echo 'selected'; ?>>JPLPC-MALVAR</option>
                            <option value="ARASOF-NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ARASOF-NASUGBU') echo 'selected'; ?>>ARASOF-NASUGBU</option>
                        </optgroup>
                    <?php elseif ($current_main === 'PABLO BORBON'): ?>
                        <option value="PABLO_BORBON_CAMPUSES" <?php if($selectedCampus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if($selectedCampus == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="year-filter">
                <label for="yearFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Year:</label>
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #E5233D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php
                    $currentYear = date("Y");
                    for ($y = $currentYear; $y >= 2022; $y--) {
                        $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                        echo "<option value=\"$y\" $selected>$y</option>";
                    } ?>
                </select>
            </div>
            <div class="indicator-filter">
                <label for="indicatorFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Indicator:</label>
                <div class="custom-select" style="position: relative; display: inline-block; width: 150px;">
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #E5233D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #E5233D; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(229, 35, 61, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.1" style="margin-right: 8px;">
                            <label for="indicator-1.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.1.1" style="margin-right: 8px;">
                            <label for="indicator-1.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.2" style="margin-right: 8px;">
                            <label for="indicator-1.2" style="margin: 0; cursor: pointer; font-weight: 500;">1.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.2.1" style="margin-right: 8px;">
                            <label for="indicator-1.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.2.2" style="margin-right: 8px;">
                            <label for="indicator-1.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">1.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.2.3" style="margin-right: 8px;">
                            <label for="indicator-1.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">1.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3" style="margin-right: 8px;">
                            <label for="indicator-1.3" style="margin: 0; cursor: pointer; font-weight: 500;">1.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3.1" style="margin-right: 8px;">
                            <label for="indicator-1.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3.2" style="margin-right: 8px;">
                            <label for="indicator-1.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">1.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3.3" style="margin-right: 8px;">
                            <label for="indicator-1.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">1.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3.4" style="margin-right: 8px;">
                            <label for="indicator-1.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">1.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.3.5" style="margin-right: 8px;">
                            <label for="indicator-1.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">1.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.4" style="margin-right: 8px;">
                            <label for="indicator-1.4" style="margin: 0; cursor: pointer; font-weight: 500;">1.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.4.1" style="margin-right: 8px;">
                            <label for="indicator-1.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.4.2" style="margin-right: 8px;">
                            <label for="indicator-1.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">1.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.4.3" style="margin-right: 8px;">
                            <label for="indicator-1.4.3" style="margin: 0; cursor: pointer; font-weight: 500;">1.4.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-1.5" style="margin-right: 8px;">
                            <label for="indicator-1.5" style="margin: 0; cursor: pointer; font-weight: 500;">1.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-1.5.1" style="margin-right: 8px;">
                            <label for="indicator-1.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">1.5.1</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div>
        <h2>Total SDG 1 Points: <span style="color:#E5233D;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- 1.1 Research on poverty -->
        <div class="main-indicator-container" data-indicator="1.1">
            <div class="main-indicator-title">1.1 Research on poverty</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.1.1 Research on Poverty
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Poverty</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of published research on poverty</td>
                        <td><?php echo (int)$total_research_on_poverty; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of published research co-authored with low or lower-middle income countries</td>
                        <td><?php echo (int)$total_research_coauthored_with_lmic; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Research Details</td>
                    </tr>
                    <tr>
                        <th>Title of Research</th>
                        <th>Author</th>
                        <th>Year of Publication</th>
                        <th>Total Number of Citations</th>
                    </tr>
                    <?php if (!empty($sdg1_research)): ?>
                        <?php foreach ($sdg1_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo number_format((float)$research['citations'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No research data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 1.2 Financial aid to low-income students -->
        <div class="main-indicator-container" data-indicator="1.2">
            <div class="main-indicator-title">1.2 Financial aid to low-income students</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.2.1 Tuition Assistance
                </div>
                
                <!-- 1.2.1.1 Student Overall Population -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Student Overall Population
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Student overall population (male/female):</td>
                    </tr>
                    <tr>
                        <th>Year Level</th>
                        <th>Total Students</th>
                    </tr>
                    <tr>
                        <td>First Year</td>
                        <td><?php echo (int)$overall_first_year; ?></td>
                    </tr>
                    <tr>
                        <td>Second Year</td>
                        <td><?php echo (int)$overall_second_year; ?></td>
                    </tr>
                    <tr>
                        <td>Third Year</td>
                        <td><?php echo (int)$overall_third_year; ?></td>
                    </tr>
                    <tr>
                        <td>Fourth Year</td>
                        <td><?php echo (int)$overall_fourth_year; ?></td>
                    </tr>
                    <tr>
                        <td>Fifth Year</td>
                        <td><?php echo (int)$overall_fifth_year; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong>
                            <?php
                                echo (int)($overall_first_year + $overall_second_year + $overall_third_year + $overall_fourth_year + $overall_fifth_year);
                            ?></strong>
                        </td>
                    </tr>
                </table>
                </div>

                <!-- 1.2.1.2 Tuition Assistance Distribution -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Tuition Assistance Distribution
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table" data-table-type="proportion-general">
                    <tr class="highlight-row">
                        <td colspan="2">Proportion of students who received tuition assistance</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>Campus students' population received private-funded scholarship</td>
                        <td><?php echo number_format((float)$private_funded_scholarship, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Campus students' population received government-funded scholarship</td>
                        <td><?php echo number_format((float)$government_funded_scholarship, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Campus students' population received both private and government-funded scholarships</td>
                        <td><?php echo number_format((float)$both_scholarships, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Campus students' population received other available scholarships</td>
                        <td><?php echo number_format((float)$other_scholarships, 2); ?>%</td>
                    </tr>
                </table>
                </div>

                <!-- 1.2.1.3 Students from Low-Income Families -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Students from Low-Income Families
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Students from Low-Income Families</td>
            </tr>
            <tr>
                <th>Year Level</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <?php
                $low_income_data = [
                    ['First Year', $first_low_income_students_male, $first_low_income_students_female],
                    ['Second Year', $second_low_income_students_male, $second_low_income_students_female],
                    ['Third Year', $third_low_income_students_male, $third_low_income_students_female],
                    ['Fourth Year', $fourth_low_income_students_male, $fourth_low_income_students_female],
                    ['Fifth Year', $fifth_low_income_students_male, $fifth_low_income_students_female],
                ];
                $total_male = 0;
                $total_female = 0;
                foreach ($low_income_data as [$year, $male, $female]) {
                    $total_male += $male;
                    $total_female += $female;
                    echo "<tr>
                            <td>$year</td>
                            <td>" . (int)$male . "</td>
                            <td>" . (int)$female . "</td>
                            <td>" . ($male + $female) . "</td>
                        </tr>";
                }
                echo "<tr>
                        <td><strong>Total</strong></td>
                        <td><strong>" . (int)$total_male . "</strong></td>
                        <td><strong>" . (int)$total_female . "</strong></td>
                        <td><strong>" . (int)($total_male + $total_female) . "</strong></td>
                    </tr>";
            ?>
        </table>
                </div>

                <!-- 1.2.1.4 4Ps Beneficiaries -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        4Ps Beneficiaries (Pantawid Pamilyang Pilipino Program)
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">4Ps Beneficiaries (Pantawid Pamilyang Pilipino Program)</td>
            </tr>
            <tr>
                <th>Year Level</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <?php
                $beneficiaries_data = [
                    ['First Year', $tot_first_mem_4ps_students, $first_mem_4ps_students_male, $first_mem_4ps_students_female],
                    ['Second Year', $tot_second_mem_4ps_students, $second_mem_4ps_students_male, $second_mem_4ps_students_female],
                    ['Third Year', $tot_third_mem_4ps_students, $third_mem_4ps_students_male, $third_mem_4ps_students_female],
                    ['Fourth Year', $tot_fourth_mem_4ps_students, $fourth_mem_4ps_students_male, $fourth_mem_4ps_students_female],
                    ['Fifth Year', $tot_fifth_mem_4ps_students, $fifth_mem_4ps_students_male, $fifth_mem_4ps_students_female],
                ];
                $total_male_4ps = 0;
                $total_female_4ps = 0;
                $total_4ps = 0;
                foreach ($beneficiaries_data as [$year, $total, $male, $female]) {
                    $total_male_4ps += $male;
                    $total_female_4ps += $female;
                    $total_4ps += $total;
                    echo "<tr>
                            <td>$year</td>
                            <td>" . (int)$male . "</td>
                            <td>" . (int)$female . "</td>
                            <td>" . (int)$total . "</td>
                        </tr>";
                }
                echo "<tr>
                        <td><strong>Total</strong></td>
                        <td><strong>" . (int)$total_male_4ps . "</strong></td>
                        <td><strong>" . (int)$total_female_4ps . "</strong></td>
                        <td><strong>" . (int)$total_4ps . "</strong></td>
                    </tr>";
            ?>
        </table>
                </div>

                <!-- 1.2.1.x Tuition Assistance Proportions and Scholarship Percentages -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Tuition Assistance Proportions (Low-Income) and Scholarship Percentages
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <?php
                        // Compute proportions for low-income tuition assistance (male/female/overall)
                        $total_low_income_male_sum = (int)$first_low_income_students_male + (int)$second_low_income_students_male + (int)$third_low_income_students_male + (int)$fourth_low_income_students_male + (int)$fifth_low_income_students_male;
                        $total_low_income_female_sum = (int)$first_low_income_students_female + (int)$second_low_income_students_female + (int)$third_low_income_students_female + (int)$fourth_low_income_students_female + (int)$fifth_low_income_students_female;
                        $overall_low_income_sum = $total_low_income_male_sum + $total_low_income_female_sum;

                        $prop_male = $total_low_income_male_sum > 0 ? ($stud_received_tuition_ass_male / $total_low_income_male_sum) * 100 : 0;
                        $prop_female = $total_low_income_female_sum > 0 ? ($stud_received_tuition_ass_female / $total_low_income_female_sum) * 100 : 0;
                        $prop_overall = $overall_low_income_sum > 0 ? ($stud_received_tuition_ass / $overall_low_income_sum) * 100 : 0;
                    ?>
                    <table class="indicator-table" data-table-type="proportion-low-income">
                        <tr class="highlight-row">
                            <td colspan="2">Proportion of students from low-income families that received tuition assistance (male/female)</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Campus low income students' population received private-funded scholarship</td>
                            <td><?php echo number_format((float)$low_income_private_scholarship, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Campus low income students' population received government-funded scholarship</td>
                            <td><?php echo number_format((float)$low_income_government_scholarship, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Campus low income students' population received both private and government-funded scholarships</td>
                            <td><?php echo number_format((float)$low_income_both_scholarships, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Campus low income students' population received other available scholarship</td>
                            <td><?php echo number_format((float)$low_income_other_scholarships, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.2.2 Vouchers for Study Related Expenses
                </div>
                
                <!-- 1.2.2.1 Voucher Types -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Voucher Types
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="3">Voucher Types</td>
                        </tr>
                        <tr>
                            <th>Type of Voucher</th>
                            <th>No. of Recipients</th>
                            <th>Total Amount Provided</th>
                        </tr>
                        <tr>
                            <td>Vouchers for Books</td>
                            <td><?php echo (int)$total_book_voucher_students; ?></td>
                            <td><?php echo number_format((float)$total_amount_voucher_students, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Vouchers for Computers</td>
                            <td><?php echo (int)$total_computer_voucher_students; ?></td>
                            <td><?php echo number_format((float)$total_amount_voucher_computer, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Vouchers for School Supplies</td>
                            <td><?php echo (int)$total_school_supply_voucher_students; ?></td>
                            <td><?php echo number_format((float)$total_amount_voucher_school_supply, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 1.2.2.2 Percentage of Student Population Who Received Any Voucher -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Percentage of Student Population Who Received Any Voucher
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Percentage of Student Population Who Received Any Voucher</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Percentage of student population who received any voucher</td>
                            <td><?php echo number_format((float)$total_recieved_voucher, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.2.3 Other Low-Income Support for Students
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Other Low-Income Support for Students</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of other low-income support programs</td>
                        <td><?php echo (int)$total_sdg1_ppa1; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Support Program Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg1_ppa1_details)): ?>
                        <?php foreach ($sdg1_ppa1_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No support program data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 1.3 University anti-poverty programmes -->
        <div class="main-indicator-container" data-indicator="1.3">
            <div class="main-indicator-title">1.3 University anti-poverty programmes</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.3.1 Admission Target of Low-Income Students
                </div>
                
                <!-- 1.3.1.1 Breakdown of Total Admitted Students per Program -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Breakdown of Total Admitted Students per Program
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Breakdown of Total Admitted Students per Program</td>
            </tr>
            <tr>
                <th>Program</th>
                <th>Total Admitted Students</th>
            </tr>
            <tr><td>Bachelor of Public Administration</td><td><?php echo (int)$total_bpa; ?></td></tr>
            <tr><td>Bachelor of Science in Business Administration – Human Resource Management</td><td><?php echo (int)$total_hrm; ?></td></tr>
            <tr><td>Bachelor of Science in Business Administration – Marketing Resource Management</td><td><?php echo (int)$total_mrm; ?></td></tr>
            <tr><td>Bachelor of Science in Business Administration – Operations Management</td><td><?php echo (int)$total_baop; ?></td></tr>
            <tr><td>Bachelor of Science in Management Accounting</td><td><?php echo (int)$total_bsma; ?></td></tr>
            <tr><td>Bachelor of Science in Psychology</td><td><?php echo (int)$total_bsp; ?></td></tr>
            <tr><td>Bachelor of Arts in Communication</td><td><?php echo (int)$total_bac; ?></td></tr>
            <tr><td>Bachelor of Science in Industrial Engineering</td><td><?php echo (int)$total_bsei; ?></td></tr>
            <tr><td>Bachelor of Industrial Technology – Electrical Technology</td><td><?php echo (int)$total_bit_et; ?></td></tr>
            <tr><td>Bachelor of Industrial Technology – Electronics Technology</td><td><?php echo (int)$total_bit_est; ?></td></tr>
            <tr><td>Bachelor of Industrial Technology – Instrumental and Control Technology</td><td><?php echo (int)$total_bit_ict; ?></td></tr>
            <tr><td>Bachelor of Industrial Technology – Computer Technology</td><td><?php echo (int)$total_bit_ct; ?></td></tr>
            <tr><td>Bachelor of Science in Computer Science</td><td><?php echo (int)$total_bscs; ?></td></tr>
            <tr><td>Bachelor of Science in Information Technology</td><td><?php echo (int)$total_bsit; ?></td></tr>
            <tr><td>Bachelor of Secondary Education – Major in English</td><td><?php echo (int)$total_bsee; ?></td></tr>
            <tr><td>Bachelor of Secondary Education – Major in Mathematics</td><td><?php echo (int)$total_bsem; ?></td></tr>
            <tr><td>Bachelor of Secondary Education – Major in Sciences</td><td><?php echo (int)$total_bses; ?></td></tr>
            <tr>
                <td><strong>Total Admitted Students (All Programs)</strong></td>
                <td><strong>
                    <?php
                        $total_admitted = $total_bpa + $total_hrm + $total_mrm + $total_baop + $total_bsma + $total_bsp +
                                        $total_bac + $total_bsei + $total_bit_et + $total_bit_est + $total_bit_ict +
                                        $total_bit_ct + $total_bscs + $total_bsit + $total_bsee + $total_bsem + $total_bses;
                        echo number_format((int)$total_admitted);
                    ?></strong>
                </td>
            </tr>
        </table>
                </div>

                <!-- 1.3.1.2 Admission Targets -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Admission Targets of Low-Income Students
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="2">Admission Targets</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>Percentage of Campus target for admission of low-income students</td>
                        <td><?php echo number_format((float)$campus_admission_low_income_studs, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Percentage of admitted students from low-income families</td>
                        <td><?php echo number_format((float)$campus_percent_low, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.3.2 Graduation/completion targets of low-income students
                </div>
                
                <!-- 1.3.2.1 Graduates by Program -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Graduates by Program
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Graduates by Program</td></tr>
                        <tr><th>Content</th><th>Value</th></tr>
                        <tr><td>Total number of graduates from Bachelor of Public Administration</td><td><?php echo $total_addmiss_prog_bsa; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Business Administration Major in Human Resource Management</td><td><?php echo $total_addmiss_prog_bsba_hrm; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science Business Administration Major in Marketing Resource Management</td><td><?php echo $total_addmiss_prog_bsba_mrm; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Business Administration Major in Operations Management</td><td><?php echo $total_addmiss_prog_bsba_om; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Management Accounting</td><td><?php echo $total_addmiss_prog_bsma; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Psychology</td><td><?php echo $total_addmiss_prog_bsp; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Arts in Communication</td><td><?php echo $total_addmiss_prog_bac; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Industrial Engineering</td><td><?php echo $total_addmiss_prog_bsie; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Industrial Technology - Electrical Technology</td><td><?php echo $total_addmiss_prog_bit_et; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Industrial Technology - Electronics Technology</td><td><?php echo $total_grad_bit_elec; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Industrial Technology - Instrumental and Control Technology</td><td><?php echo $total_addmiss_prog_bit_ict; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Industrial Technology - Computer Technology</td><td><?php echo $total_grad_bit_comp; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Computer Science</td><td><?php echo $total_grad_bs_cs; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Science in Information Technology</td><td><?php echo $total_grad_bs_it; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Secondary Education Major in English</td><td><?php echo $total_grad_bsed_eng; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Secondary Education Major in Mathematics</td><td><?php echo $total_grad_bsed_math; ?></td></tr>
                        <tr><td>Total number of graduates from Bachelor of Secondary Education Major in Sciences</td><td><?php echo $total_grad_bsed_sci; ?></td></tr>
                    <?php
                    $total_graduates = $total_addmiss_prog_bsa + $total_addmiss_prog_bsba_hrm + $total_addmiss_prog_bsba_mrm + 
                                     $total_addmiss_prog_bsba_om + $total_addmiss_prog_bsma + $total_addmiss_prog_bsp + 
                                     $total_addmiss_prog_bac + $total_addmiss_prog_bsie + $total_addmiss_prog_bit_et + 
                                     $total_grad_bit_elec + $total_addmiss_prog_bit_ict + $total_grad_bit_comp + 
                                     $total_grad_bs_cs + $total_grad_bs_it + $total_grad_bsed_eng + 
                                     $total_grad_bsed_math + $total_grad_bsed_sci;
                    ?>
                    <tr>
                        <td><strong>Total Graduates</strong></td>
                        <td><strong><?php echo (int)$total_graduates; ?></strong></td>
                    </tr>
                </table>
                </div>

                <!-- 1.3.2.2 Graduation Percentages -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Graduation Percentages
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="2">Graduation Percentages</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>Campus target for graduation of low-income students (%)</td>
                        <td><?php echo $grad_low_stud; ?> %</td>
                    </tr>
                    <tr>
                        <td>% of graduated students are from low-income families</td>
                        <td><?php echo number_format((float)$percent_low_income_graduates, 2); ?> %</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.3.3 Low-income student support
                </div>
                
                <!-- 1.3.3.1 Low-Income Student Support Categories -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Low-Income Student Support Categories
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="4">Low-Income Student Support Categories</td>
            </tr>
            <tr>
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Low-income students that cut size of meals due to poverty</td>
                <td><?php echo (int)$low_income_students_cut_meals_male; ?></td>
                <td><?php echo (int)$low_income_students_cut_meals_female; ?></td>
                <td><?php echo (int)$low_income_students_cut_meals; ?></td>
            </tr>
            <tr>
                <td>Low-income students that eat less due to poverty</td>
                <td><?php echo (int)$low_income_students_eat_less_male; ?></td>
                <td><?php echo (int)$low_income_students_eat_less_female; ?></td>
                <td><?php echo (int)$low_income_students_eat_less; ?></td>
            </tr>
            <tr>
                <td>Low-income students that stay in boarding house/dormitory</td>
                <td><?php echo (int)$low_income_students_boarding_house_male; ?></td>
                <td><?php echo (int)$low_income_students_boarding_house_female; ?></td>
                <td><?php echo (int)$low_income_students_boarding_house; ?></td>
            </tr>
            <tr>
                <td>Low-income students who spend Php 101 and above in commuting</td>
                <td><?php echo (int)$low_income_students_commuting_male; ?></td>
                <td><?php echo (int)$low_income_students_commuting_female; ?></td>
                <td><?php echo (int)$low_income_students_commuting; ?></td>
            </tr>
            <tr>
                <td>Low-income students in need of legal assistance</td>
                <td><?php echo (int)$low_income_students_legal_male; ?></td>
                <td><?php echo (int)$low_income_students_legal_female; ?></td>
                <td><?php echo (int)$low_income_students_legal_ass; ?></td>
            </tr>
            <?php
            $total_support_male = $low_income_students_cut_meals_male + $low_income_students_eat_less_male + 
                                 $low_income_students_boarding_house_male + $low_income_students_commuting_male + 
                                 $low_income_students_legal_male;
            $total_support_female = $low_income_students_cut_meals_female + $low_income_students_eat_less_female + 
                                   $low_income_students_boarding_house_female + $low_income_students_commuting_female + 
                                   $low_income_students_legal_female;
            $total_support = $low_income_students_cut_meals + $low_income_students_eat_less + 
                            $low_income_students_boarding_house + $low_income_students_commuting + 
                            $low_income_students_legal_ass;
            ?>
            <tr>
                <td><strong>Total</strong></td>
                <td><strong><?php echo (int)$total_support_male; ?></strong></td>
                <td><strong><?php echo (int)$total_support_female; ?></strong></td>
                <td><strong><?php echo (int)$total_support; ?></strong></td>
            </tr>
        </table>
                </div>

                <!-- 1.3.3.2 PPA Summary and Support Program Details -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        PPA Summary and Support Program Details
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>

        <!-- Table: Summary of PPAs Supporting Low-Income Students -->
        <table class="indicator-table">
            <tr class="highlight-row">
                            <td colspan="2">PPA Summary</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of other low-income support programs</td>
                <td><?php echo (int)$total_sdg1_ppa2; ?></td>
            </tr>
        </table>

        <!-- Table: Details of Each Support Program -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Support Program Details</td>
            </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
                                <?php if (!empty($sdg1_ppa2_details)): ?>
                        <?php foreach ($sdg1_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No support program data available.</td>
                </tr>
            <?php endif; ?>
        </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.3.4 Student Employment
                </div>
                
                <!-- 1.3.4.1 Student Employment Statistics -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Student Employment Statistics
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="2">Student Employment Statistics</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Total (Male/Female)</th>
                    </tr>
                    <tr>
                        <td>Total number of working students</td>
                        <td><?php echo (int)$total_working_stud; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of working students from low-income families</td>
                        <td><?php echo (int)$low_income_working; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of student assistants (SAs)</td>
                        <td><?php echo (int)$total_stud_assist; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of SAs from low-income families</td>
                        <td><?php echo (int)$low_stud_assist; ?></td>
                    </tr>
                </table>
                </div>

                <!-- 1.3.4.2 Percentage of Low-Income Students -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Percentage of Low-Income Students
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Percentage of Low-Income Students</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>Percentage of working students from low-income families</td>
                        <td><?php echo number_format((float)$percent_low_income_working, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Percentage of SAs from low-income families</td>
                        <td><?php echo number_format((float)$percent_low_stud_assist, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.3.5 Student Support from Low-Income Countries
                </div>
                
                <!-- 1.3.5.1 Foreign Student Statistics -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Foreign Student Statistics
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="4">Foreign Student Statistics</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Total number of foreign students</td>
                            <td><?php echo (int)$foreign_male; ?></td>
                            <td><?php echo (int)$foreign_female; ?></td>
                            <td><?php echo (int)$total_foreign_stud; ?></td>
                        </tr>
                        <tr>
                            <td>Total number of foreign students from low-income countries</td>
                            <td><?php echo (int)$total_foreign_low_male; ?></td>
                            <td><?php echo (int)$total_foreign_low_female; ?></td>
                            <td><?php echo (int)$total_foreign_stud_low; ?></td>
                        </tr>
                        <tr>
                            <td>Foreign students from low-income countries who received financial support</td>
                            <td><?php echo (int)$total_foreign_finance_male; ?></td>
                            <td><?php echo (int)$total_foreign_finance_female; ?></td>
                            <td><?php echo (int)$total_foreign_low_scholar; ?></td>
                        </tr>
                        <?php
                        $total_foreign_male = $foreign_male + $total_foreign_low_male + $total_foreign_finance_male;
                        $total_foreign_female = $foreign_female + $total_foreign_low_female + $total_foreign_finance_female;
                        $total_foreign_all = $total_foreign_stud + $total_foreign_stud_low + $total_foreign_low_scholar;
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo (int)$total_foreign_male; ?></strong></td>
                            <td><strong><?php echo (int)$total_foreign_female; ?></strong></td>
                            <td><strong><?php echo (int)$total_foreign_all; ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 1.3.5.2 Percentage Breakdown -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Percentage Breakdown</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>% of foreign students from low-income countries</td>
                            <td><?php echo number_format((float)$percent_study, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>% of foreign low-income students who received financial support</td>
                            <td><?php echo number_format((float)$percent_finance, 2); ?>%</td>
                        </tr>
                    </table>
                </div>

                <!-- 1.3.5.3 Total Grants Provided -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Total Grants Provided to Foreign Students from Low-Income Countries
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Total Grants Provided</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total amount of grants provided to foreign students from low-income countries</td>
                            <td><?php echo (int)$total_grants; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 1.3.5.4 List of Scholarships Provided -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        List of Scholarships Provided to Foreign Students from Low-Income Countries
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">List of Scholarships Provided</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>List</th>
                        </tr>
                        <tr>
                            <td>List of scholarships provided</td>
                            <td><?php echo htmlspecialchars($list_scholarship ?: '—'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>

        <!-- 1.4 Community anti-poverty programmes (Extension Activities) -->
        <div class="main-indicator-container" data-indicator="1.4">
            <div class="main-indicator-title">1.4 Community anti-poverty programmes (Extension Activities)</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.4.1 Local Start-Up Assistance
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Local Start-Up Assistance</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of assistance provided</td>
                        <td><?php echo (int)$total_sdg1_ppa3; ?></td>
                    </tr>
                </table>

                <!-- Table: Assistance Details -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Assistance Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg1_ppa3_details)): ?>
                        <?php foreach ($sdg1_ppa3_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No assistance details available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.4.2 Local Start-Up Financial Assistance
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Local Start-Up Financial Assistance</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of start-ups assisted financially</td>
                        <td><?php echo (int)$total_local_startup_assistance; ?></td>
                    </tr>
                    <tr>
                        <td>Total amount provided</td>
                        <td><?php echo (int)$total_financial_assistance; ?></td>
                    </tr>
                    <tr>
                        <td>Fund source</td>
                        <td><?php echo htmlspecialchars($fund_source); ?></td>
                    </tr>
                    <tr>
                        <td>List of start-up assisted financially</td>
                        <td><?php echo htmlspecialchars($list_startups); ?></td>
                    </tr>
                </table>

            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.4.3 Programmes for Services Access (Extension Services)
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Programmes for Services Access (Extension Services)</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented to improve community access</td>
                        <td><?php echo (int)$total_sdg1_ppa4; ?></td>
                    </tr>
                </table>

                <!-- Table: PPA Details -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg1_ppa4_details)): ?>
                        <?php foreach ($sdg1_ppa4_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 1.5 Policy addressing poverty -->
        <div class="main-indicator-container" data-indicator="1.5">
            <div class="main-indicator-title">1.5 Policy addressing poverty</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    1.5.1 Participation in Policy Addressing Poverty
                </div>

                <!-- 1.5.1.1 Participation in Policy Addressing Poverty -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Participation in Policy Addressing Poverty
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Participation in Policy Addressing Poverty</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Response</th>
                        </tr>
                        <tr>
                            <td>Total number of participations in policy addressing poverty</td>
                            <td><?php echo (int)$total_participation; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 1.5.1.2 Level of Participation -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Level of Participation
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-section="level_of_participation" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-section="level_of_participation" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Level of Participation</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Level</th>
                        </tr>
                        <tr>
                            <td>Level of participation</td>
                            <td><?php echo htmlspecialchars($level_participation ?: '—'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

    </div>
    <!-- Back Button -->
    <a href="../tabulation.php" class="sdg1-back-btn" title="Back">
        <i class="bi bi-arrow-left"></i>
    </a>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var campusFilter = document.getElementById('campusFilter');
        var yearFilter = document.getElementById('yearFilter');
        if (campusFilter) {
            campusFilter.addEventListener('change', function() {
                // Add loading state
                this.classList.add('loading');
                const url = new URL(window.location.href);
                url.searchParams.set('campus', this.value);
                window.location.href = url.toString();
            });
        }
        if (yearFilter) {
            yearFilter.addEventListener('change', function() {
                // Add loading state
                this.classList.add('loading');
                const url = new URL(window.location.href);
                url.searchParams.set('year', this.value);
                window.location.href = url.toString();
            });
        }

        // Handle view toggle icons (chart/table)
        document.addEventListener('click', function(e) {
            if (e.target.closest('.view-toggle-icon')) {
                const toggleIcon = e.target.closest('.view-toggle-icon');
                const subIndicatorContainer = toggleIcon.closest('.sub-indicator-container');
                const viewType = toggleIcon.dataset.view;
                
                // Remove active class from all icons in this sub-indicator
                subIndicatorContainer.querySelectorAll('.view-toggle-icon').forEach(icon => {
                    icon.classList.remove('active');
                });
                
                // Add active class to clicked icon
                toggleIcon.classList.add('active');
                
                // Handle view switching
                if (viewType === 'chart') {
                    showChartView(subIndicatorContainer);
                } else if (viewType === 'grid') {
                    showTableView(subIndicatorContainer);
                }
            }
        });
        
        function showChartView(container) {
            // Hide all tables in this container
            container.querySelectorAll('.indicator-table').forEach(table => {
                table.style.display = 'none';
            });
            
            // Show chart container
            let chartContainer = container.querySelector('.chart-container');
            if (!chartContainer) {
                chartContainer = document.createElement('div');
                chartContainer.className = 'chart-container';
                chartContainer.style.cssText = `
                    padding: 20px;
                    background: #fff;
                    border: 1px solid #e0e0e0;
                    border-radius: 8px;
                    margin: 10px 0;
                    text-align: center;
                    color: #E5233D;
                    height: 200px;
                    min-height: 300px;
                `;
                container.appendChild(chartContainer);
            }
            chartContainer.style.display = 'block';
            
            // Create chart based on the sub-indicator data
            createChartForSubIndicator(container, chartContainer);
        }
        
        function showTableView(container) {
            // Hide chart container if it exists
            const chartContainer = container.querySelector('.chart-container');
            if (chartContainer) {
                chartContainer.style.display = 'none';
            }
            
            // Show all tables in this container
            container.querySelectorAll('.indicator-table').forEach(table => {
                table.style.display = 'table';
            });
        }
        
        function createChartForSubIndicator(container, chartContainer) {
            // Get sub-indicator title - exclude export buttons
            const titleElement = container.querySelector('.sub-indicator-title');
            const title = titleElement.textContent.replace(/CSV|Excel/g, '').trim();
            
            // Extract data from only the first table (main indicator data)
            const tables = container.querySelectorAll('.indicator-table');
            const chartData = [];
            
            // Only process the first table (main indicator data)
            if (tables.length > 0) {
                const mainTable = tables[0];
                const rows = mainTable.querySelectorAll('tr');
                rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    if (cells.length >= 2) {
                        const label = cells[0].textContent.trim();
                        const value = cells[1].textContent.trim();
                        
                        // Skip the "Total" row for Student Overall Population
                        if (title.includes('Student Overall Population') && (label.toLowerCase().includes('total') || label.includes('Total'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for Breakdown of Total Admitted Students per Program
                        if (title.includes('Breakdown of Total Admitted Students per Program') && (label.toLowerCase().includes('total') || label.includes('Total'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for Students from Low-Income Families
                        if (title.includes('Students from Low-Income Families') && (label.toLowerCase().includes('total') || label.includes('Total'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for 4Ps Beneficiaries
                        if (title.includes('4Ps Beneficiaries') && (label.toLowerCase().includes('total') || label.includes('Total'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for Graduates by Program
                        if (title.includes('Graduates by Program') && (label.toLowerCase().includes('total graduates') || label.includes('Total Graduates'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for Low-Income Student Support Categories
                        if (title.includes('Low-Income Student Support Categories') && (label.toLowerCase().includes('total') || label.includes('Total'))) {
                            return;
                        }
                        
                        // Skip the "Total" row for Foreign Student Statistics (only the actual total row, not descriptive rows)
                        if (title.includes('Foreign Student Statistics') && label.trim() === 'Total') {
                            return;
                        }
                        
                        // Try to parse numeric values
                        let numericValue;
                        
                        // Special handling for Tuition Assistance Distribution
                        if (title.includes('Tuition Assistance Distribution') && label.includes('Students who received tuition assistance')) {
                            // Extract the first number before the parentheses
                            const match = value.match(/^(\d+)/);
                            if (match) {
                                numericValue = parseFloat(match[1]);
                            }
                        } else if (title.includes('Students from Low-Income Families')) {
                            // For Low-Income Families chart, only use the Total column (4th column)
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 4) {
                                const totalValue = cells[3].textContent.trim(); // 4th column (index 3)
                                numericValue = parseFloat(totalValue.replace(/[^\d.-]/g, ''));
                            }
                        } else if (title.includes('4Ps Beneficiaries')) {
                            // For 4Ps Beneficiaries chart, only use the Total column (4th column)
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 4) {
                                const totalValue = cells[3].textContent.trim(); // 4th column (index 3)
                                numericValue = parseFloat(totalValue.replace(/[^\d.-]/g, ''));
                            }
                        } else if (title.includes('Foreign Student Statistics')) {
                            // For Foreign Student Statistics chart, only use the Total column (4th column)
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 4) {
                                const totalValue = cells[3].textContent.trim(); // 4th column (index 3)
                                numericValue = parseFloat(totalValue.replace(/[^\d.-]/g, ''));
                            }
                        } else if (title.includes('Graduates by Program')) {
                            // For Graduates by Program chart, use the Value column (2nd column)
                            numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                        } else {
                            // Regular parsing for other values
                            numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                        }

                        // For Local Start-Up Financial Assistance: chart only for two rows
                        if (title.includes('Local Start-Up Financial Assistance')) {
                            const allowed = ['Total number of start-ups assisted financially', 'Total amount provided'];
                            if (!allowed.includes(label)) {
                                return;
                            }
                        }
                        
                        if (!isNaN(numericValue)) {
                            // Clean up labels for charts
                            let cleanLabel = label;
                            if (title.includes('Graduates by Program')) {
                                cleanLabel = label.replace(/^Total number of graduates from /, '');
                            } else if (title.includes('Foreign Student Statistics')) {
                                // Clean up labels for Foreign Student Statistics chart
                                if (label.includes('Total number of foreign students')) {
                                    cleanLabel = 'All Foreign Students';
                                } else if (label.includes('Total number of foreign students from low-income countries')) {
                                    cleanLabel = 'From Low-Income Countries';
                                } else if (label.includes('Foreign students from low-income countries who received financial support')) {
                                    cleanLabel = 'Received Financial Support';
                                }
                            }
                            
                            chartData.push({
                                label: cleanLabel,
                                value: numericValue
                            });
                        }
                    }
                });
            }
            
            // Clear previous chart
            chartContainer.innerHTML = '';
            
            // Debug: Log the chart data
            console.log('Chart data for', title, ':', chartData);
            
            // Determine if this sub-indicator should use a stacked chart (Male/Female)
            const isStackedChart = (
                title.includes('Students from Low-Income Families') ||
                title.includes('4Ps Beneficiaries') ||
                title.includes('Low-Income Student Support Categories') ||
                title.includes('Foreign Student Statistics')
            );
            
            // Build stacked data (Male/Female) from the first table when applicable
            let stackedLabels = [];
            let stackedMale = [];
            let stackedFemale = [];
            if (isStackedChart) {
                const firstTable = container.querySelector('.indicator-table');
                if (firstTable) {
                    const rows = firstTable.querySelectorAll('tr');
                    rows.forEach((row) => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const rawLabel = cells[0].textContent.trim();
                            // Skip the explicit summary row named exactly "Total"
                            if (rawLabel === 'Total') return;
                            const maleStr = cells[1].textContent.trim();
                            const femaleStr = cells[2].textContent.trim();
                            const maleVal = parseFloat(maleStr.replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(femaleStr.replace(/[^\d.-]/g, ''));
                            if (!isNaN(maleVal) && !isNaN(femaleVal)) {
                                let clean = rawLabel;
                                if (title.includes('Foreign Student Statistics')) {
                                    if (rawLabel.includes('Total number of foreign students')) {
                                        clean = 'All Foreign Students';
                                    } else if (rawLabel.includes('Total number of foreign students from low-income countries')) {
                                        clean = 'From Low-Income Countries';
                                    } else if (rawLabel.includes('Foreign students from low-income countries who received financial support')) {
                                        clean = 'Received Financial Support';
                                    }
                                }
                                stackedLabels.push(clean);
                                stackedMale.push(maleVal);
                                stackedFemale.push(femaleVal);
                            }
                        }
                    });
                }
            }
             
            if (chartData.length > 0) {
                // Create chart canvas
                const canvas = document.createElement('canvas');
                canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                canvas.style.maxHeight = '500px';
                chartContainer.appendChild(canvas);
                
                // Create chart
                const ctx = canvas.getContext('2d');
                if (isStackedChart && stackedLabels.length > 0) {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: stackedLabels,
                            datasets: [
                                {
                                    label: 'Male',
                                    data: stackedMale,
                                    backgroundColor: 'rgba(229, 35, 61, 0.8)',
                                    borderColor: 'rgba(229, 35, 61, 1)',
                                    borderWidth: 1
                                },
                                {
                                    label: 'Female',
                                    data: stackedFemale,
                                    backgroundColor: 'rgba(255, 193, 7, 0.8)',
                                    borderColor: 'rgba(255, 193, 7, 1)',
                                    borderWidth: 1
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                title: {
                                    display: true,
                                    text: title,
                                    font: { size: 16, weight: 'bold' },
                                    color: '#E5233D'
                                },
                                legend: { display: true, position: 'top' }
                            },
                            scales: {
                                x: { stacked: true, beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.1)' }, ticks: { color: '#E5233D' } },
                                y: { stacked: true, grid: { color: 'rgba(0, 0, 0, 0.1)' }, ticks: { color: '#E5233D' } }
                            }
                        }
                    });
                } else {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartData.map(item => item.label),
                            datasets: [{
                                label: title,
                                data: chartData.map(item => item.value),
                                backgroundColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(229, 35, 61, 0.8)',   // SDG 1 Red
                                        'rgba(255, 193, 7, 0.8)',   // Yellow
                                        'rgba(40, 167, 69, 0.8)',   // Green
                                        'rgba(23, 162, 184, 0.8)',  // Cyan
                                        'rgba(102, 16, 242, 0.8)',  // Purple
                                        'rgba(255, 69, 0, 0.8)',    // Orange
                                        'rgba(220, 53, 69, 0.8)',   // Red
                                        'rgba(108, 117, 125, 0.8)', // Gray
                                        'rgba(40, 167, 69, 0.8)',   // Green
                                        'rgba(255, 193, 7, 0.8)'    // Yellow
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(229, 35, 61, 1)',     // SDG 1 Red
                                        'rgba(255, 193, 7, 1)',     // Yellow
                                        'rgba(40, 167, 69, 1)',     // Green
                                        'rgba(23, 162, 184, 1)',    // Cyan
                                        'rgba(102, 16, 242, 1)',    // Purple
                                        'rgba(255, 69, 0, 1)',      // Orange
                                        'rgba(220, 53, 69, 1)',     // Red
                                        'rgba(108, 117, 125, 1)',   // Gray
                                        'rgba(40, 167, 69, 1)',     // Green
                                        'rgba(255, 193, 7, 1)'      // Yellow
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y', // This makes the bars horizontal
                            plugins: {
                                title: {
                                    display: true,
                                    text: title,
                                    font: {
                                        size: 16,
                                        weight: 'bold'
                                    },
                                    color: '#E5233D'
                                },
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#E5233D'
                                    }
                                },
                                y: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#E5233D'
                                    }
                                }
                            }
                        }
                    });
                }
            } else {
                // Show message if no data available
                chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No data available for chart</div>';
            }
        }

        // Handle export button clicks
        document.addEventListener('click', function(e) {
            if (e.target.closest('.export-btn')) {
                const exportBtn = e.target.closest('.export-btn');
                const subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                const subIndicatorTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                
                // Extract sub-indicator number (e.g., "1.1.1" from "1.1.1 Research on Poverty")
                let subIndicatorMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                let subIndicator;
                
                // If no sub-indicator number found in current title, look for parent container
                if (!subIndicatorMatch) {
                    const parentContainer = subIndicatorContainer.parentElement.closest('.sub-indicator-container');
                    if (parentContainer) {
                        const parentTitle = parentContainer.querySelector('.sub-indicator-title').textContent.trim();
                        subIndicatorMatch = parentTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                    }
                }
                
                if (!subIndicatorMatch) {
                    alert('Could not identify sub-indicator');
                    return;
                }
                
                subIndicator = subIndicatorMatch[1];
                const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                
                // Get current year and campus from the page
                const yearFilter = document.getElementById('yearFilter');
                const campusFilter = document.getElementById('campusFilter');
                const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                
                // Determine section for sub-indicators with multiple sections
                let section = '';
                if (subIndicator === '1.2.1') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Student Overall Population')) {
                        section = 'student_population';
                    } else if (containerTitle.includes('Tuition Assistance Distribution')) {
                        // Check if this is the "Proportion of students who received tuition assistance" table
                        // Look for the table with data-table-type="proportion-general"
                        const proportionTable = subIndicatorContainer.querySelector('table[data-table-type="proportion-general"]');
                        if (proportionTable) {
                            section = 'tuition_assistance_proportions_general';
                        } else {
                            section = 'tuition_assistance';
                        }
                    } else if (containerTitle.includes('Tuition Assistance Proportions') || containerTitle.includes('Scholarship Percentages') || containerTitle.includes('Proportion of students from low-income families that received tuition assistance')) {
                        // Check if this is the low-income proportions table
                        const lowIncomeTable = subIndicatorContainer.querySelector('table[data-table-type="proportion-low-income"]');
                        if (lowIncomeTable) {
                            section = 'tuition_assistance_proportions';
                        } else {
                            // Fallback to tuition_assistance_proportions for other tables in this container
                            section = 'tuition_assistance_proportions';
                        }
                    } else if (containerTitle.includes('Students from Low-Income Families')) {
                        section = 'low_income_families';
                    } else if (containerTitle.includes('4Ps Beneficiaries')) {
                        section = '4ps_beneficiaries';
                    }
                } else if (subIndicator === '1.2.2') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Voucher Types')) {
                        section = 'voucher_types';
                    } else if (containerTitle.includes('Percentage of Student Population Who Received Any Voucher')) {
                        section = 'percentage_vouchers';
                    }
                } else if (subIndicator === '1.3.1') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Admission Targets of Low-Income Students')) {
                        section = 'admission_targets';
                    } else if (containerTitle.includes('Breakdown of Total Admitted Students per Program')) {
                        section = 'program_breakdown';
                    }
                } else if (subIndicator === '1.3.2') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Graduates by Program')) {
                        section = 'graduates_by_program';
                    } else if (containerTitle.includes('Graduation Percentages')) {
                        section = 'graduation_targets';
                    } else if (containerTitle.includes('Low-Income Student Support Categories')) {
                        section = 'support_categories';
                    } else if (containerTitle.includes('PPA Summary and Support Program Details')) {
                        section = 'ppa_details';
                    }
                } else if (subIndicator === '1.3.3') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Low-Income Student Support Categories')) {
                        section = 'support_categories';
                    } else if (containerTitle.includes('PPA Summary and Support Program Details')) {
                        section = 'ppa_details';
                    }
                } else if (subIndicator === '1.3.4') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Student Employment Statistics')) {
                        section = 'student_employment';
                    } else if (containerTitle.includes('Percentage of Low-Income Students')) {
                        section = 'percentage_low_income';
                    }
                } else if (subIndicator === '1.3.5') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Foreign Student Statistics')) {
                        section = 'foreign_student_statistics';
                    } else if (containerTitle.includes('Percentage Breakdown')) {
                        section = 'percentage_breakdown';
                    } else if (containerTitle.includes('Total Grants Provided')) {
                        section = 'grants';
                    } else if (containerTitle.includes('List of Scholarships Provided')) {
                        section = 'scholarships';
                    }
                } else if (subIndicator === '1.4.1') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Local Start-Up Assistance')) {
                        section = 'local_startup_assistance';
                    } else if (containerTitle.includes('Assistance Details')) {
                        section = 'assistance_details';
                    }
                } else if (subIndicator === '1.4.2') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Local Start-Up Financial Assistance')) {
                        section = 'local_startup_financial_assistance';
                    } else if (containerTitle.includes('Assistance Details')) {
                        section = 'assistance_details';
                    }
                } else if (subIndicator === '1.4.3') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Programmes for Services Access')) {
                        section = 'extension_services';
                    } else if (containerTitle.includes('PPA Details')) {
                        section = 'ppa_details';
                    }
                } else if (subIndicator === '1.5.1') {
                    const containerTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    if (containerTitle.includes('Level of Participation')) {
                        section = 'level_of_participation';
                    } else if (containerTitle.includes('Participation in Policy Addressing Poverty')) {
                        section = 'policy_addressing_poverty';
                    }
                    // Override if a nested level_of_participation export button was clicked
                    const explicitSection = e.target.closest('.export-btn')?.dataset.section;
                    if (explicitSection) {
                        section = explicitSection;
                    }
                }
                
                // Create export URL
                let exportUrl = `../sdg_export/sdg1export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                if (section) {
                    exportUrl += `&section=${section}`;
                }
                
                // Trigger download
                window.open(exportUrl, '_blank');
            }
        });
        
        // Handle indicator filter dropdown
        const indicatorFilterBtn = document.getElementById('indicatorFilterBtn');
        const indicatorFilterDropdown = document.getElementById('indicatorFilterDropdown');
        
        if (indicatorFilterBtn && indicatorFilterDropdown) {
            // Set "All" checkbox as checked by default on page load
            const allCheckbox = document.getElementById('all-indicators');
            if (allCheckbox) {
                allCheckbox.checked = true;
            }
            
            // Set initial state of "All" checkbox
            updateAllCheckboxState();
            
            // Toggle dropdown on button click
            indicatorFilterBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const isVisible = indicatorFilterDropdown.style.display === 'block';
                indicatorFilterDropdown.style.display = isVisible ? 'none' : 'block';
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!indicatorFilterBtn.contains(e.target) && !indicatorFilterDropdown.contains(e.target)) {
                    indicatorFilterDropdown.style.display = 'none';
                }
            });
            
            // Prevent dropdown from closing when clicking inside
            indicatorFilterDropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });
            
            // Handle checkbox changes
            indicatorFilterDropdown.addEventListener('change', function(e) {
                if (e.target.type === 'checkbox') {
                    handleCheckboxChange(e.target);
                }
            });
            
            // Add specific click handler for "All" checkbox to ensure it's clickable
            const allCheckboxElement = document.getElementById('all-indicators');
            if (allCheckboxElement) {
                allCheckboxElement.addEventListener('click', function(e) {
                    // Prevent the event from being blocked if the checkbox is disabled
                    if (this.disabled) {
                        e.preventDefault();
                        return;
                    }
                });
            }
            
            // Handle dropdown item clicks
            indicatorFilterDropdown.addEventListener('click', function(e) {
                if (e.target.tagName === 'LABEL') {
                    e.preventDefault();
                    const checkbox = e.target.previousElementSibling;
                    if (checkbox && checkbox.type === 'checkbox') {
                        checkbox.checked = !checkbox.checked;
                        handleCheckboxChange(checkbox);
                    }
                }
            });
        }
        
        function handleCheckboxChange(checkbox) {
            const value = checkbox.id.replace('indicator-', '');
            
            if (value === 'all') {
                // Handle "All" checkbox
                const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
                
                // If trying to uncheck "All" and no other checkboxes are selected, prevent it
                if (!checkbox.checked && checkedIndividualCheckboxes.length === 0) {
                    checkbox.checked = true;
                    return;
                }
                
                // If "All" checkbox is disabled, don't allow unchecking
                if (checkbox.disabled && !checkbox.checked) {
                    checkbox.checked = true;
                    return;
                }
                
                // When "All" is clicked, uncheck all individual checkboxes
                const individualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)');
                individualCheckboxes.forEach(cb => {
                    cb.checked = false;
                });
                // Keep "All" checkbox unchecked
                checkbox.checked = false;
            } else {
                // Handle individual indicator checkboxes
                // When any individual checkbox is clicked, uncheck the "All" checkbox
                const allCheckbox = document.getElementById('all-indicators');
                if (allCheckbox) {
                    allCheckbox.checked = false;
                }
                
                // Handle parent-child relationships
                if (value.includes('.')) {
                    // This is a sub-indicator (e.g., 1.1.1)
                    // Don't automatically check parent indicators - let users select only specific sub-indicators
                    // This allows showing only the selected sub-indicators
                } else {
                    // This is a main indicator (e.g., 1.1)
                    const subIndicatorCheckboxes = document.querySelectorAll(`#indicatorFilterDropdown input[type="checkbox"][id^="indicator-${value}."]`);
                    
                    // If main indicator is checked, check all its sub-indicators
                    // If main indicator is unchecked, uncheck all its sub-indicators
                    subIndicatorCheckboxes.forEach(subCheckbox => {
                        subCheckbox.checked = checkbox.checked;
                    });
                }
            }
            
            updateVisibleIndicators();
            updateButtonText();
            updateAllCheckboxState();
        }
        
        function updateAllCheckboxState() {
            const allCheckbox = document.getElementById('all-indicators');
            const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
            
            if (allCheckbox) {
                if (checkedIndividualCheckboxes.length === 0) {
                    // If no individual checkboxes are checked, make "All" checkbox checked and uncheckable
                    allCheckbox.checked = true;
                    allCheckbox.disabled = true;
                    allCheckbox.style.opacity = '0.6';
                } else {
                    // If any individual checkboxes are checked, make "All" checkbox checkable and unchecked
                    allCheckbox.checked = false;
                    allCheckbox.disabled = false;
                    allCheckbox.style.opacity = '1';
                }
            }
        }
        
        function updateVisibleIndicators() {
            const checkedCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:checked');
            const allCheckbox = document.getElementById('all-indicators');
            
            // If no checkboxes are checked, default to showing all indicators
            if (checkedCheckboxes.length === 0) {
                document.querySelectorAll('.main-indicator-container').forEach(container => {
                    container.style.display = 'block';
                });
                document.querySelectorAll('.sub-indicator-container').forEach(container => {
                    container.style.display = 'block';
                });
                return;
            }
            
            if (allCheckbox && allCheckbox.checked) {
                // Show all indicators
                document.querySelectorAll('.main-indicator-container').forEach(container => {
                    container.style.display = 'block';
                });
                document.querySelectorAll('.sub-indicator-container').forEach(container => {
                    container.style.display = 'block';
                });
            } else {
                // Show only selected indicators and their sub-indicators
                const selectedValues = Array.from(checkedCheckboxes).map(cb => cb.id.replace('indicator-', ''));
                
                document.querySelectorAll('.main-indicator-container').forEach(container => {
                    const indicatorValue = container.dataset.indicator;
                    
                    // Check if this main indicator is selected or has any selected sub-indicators
                    const isMainSelected = selectedValues.includes(indicatorValue);
                    const hasSelectedSubIndicator = selectedValues.some(value => value.startsWith(indicatorValue + '.'));
                    
                    if (isMainSelected || hasSelectedSubIndicator) {
                        container.style.display = 'block';
                        
                        // Show/hide sub-indicators within this main indicator
                        container.querySelectorAll('.sub-indicator-container').forEach(subContainer => {
                            const subIndicatorTitle = subContainer.querySelector('.sub-indicator-title').textContent.trim();
                            
                            // Check if this is a nested sub-indicator (no number in title)
                            const hasNumberInTitle = /^\d+\.\d+(?:\.\d+)?/.test(subIndicatorTitle);
                            
                            if (hasNumberInTitle) {
                                // This is a main sub-indicator with number (e.g., "1.2.1 Tuition Assistance")
                                const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "1.2.1" from "1.2.1 Tuition Assistance"
                                
                                // Show sub-indicator only if:
                                // 1. The main indicator is selected (show all its sub-indicators)
                                // 2. This specific sub-indicator is selected (show only this one)
                                if (isMainSelected) {
                                    // If main indicator is selected, show all its sub-indicators
                                    subContainer.style.display = 'block';
                                } else if (selectedValues.includes(subIndicatorValue)) {
                                    // If only this specific sub-indicator is selected, show only this one
                                    subContainer.style.display = 'block';
                                } else {
                                    // Hide this sub-indicator
                                    subContainer.style.display = 'none';
                                }
                            } else {
                                // This is a nested sub-indicator without number (e.g., "Tuition Assistance Distribution")
                                // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                // Find the parent sub-indicator container
                                const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                if (parentSubContainer) {
                                    const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                    const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "1.2.1" from "1.2.1 Tuition Assistance"
                                    
                                    // Show nested sub-indicator if:
                                    // 1. The main indicator is selected (show all its sub-indicators)
                                    // 2. The parent sub-indicator is selected (show all its nested sub-indicators)
                                    if (isMainSelected || selectedValues.includes(parentSubIndicatorValue)) {
                                        subContainer.style.display = 'block';
                                    } else {
                                        subContainer.style.display = 'none';
                                    }
                                } else {
                                    // If no parent found, show if main indicator is selected
                                    subContainer.style.display = isMainSelected ? 'block' : 'none';
                                }
                            }
                        });
                    } else {
                        container.style.display = 'none';
                    }
                });
            }
        }
        
        function updateButtonText() {
            const checkedCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:checked');
            const allCheckbox = document.getElementById('all-indicators');
            const button = document.getElementById('indicatorFilterBtn');
            
            // If no checkboxes are checked, show "All"
            if (checkedCheckboxes.length === 0) {
                button.textContent = 'All';
            } else if (allCheckbox && allCheckbox.checked) {
                button.textContent = 'All';
            } else if (checkedCheckboxes.length === 1) {
                const label = checkedCheckboxes[0].nextElementSibling.textContent;
                button.textContent = label;
            } else {
                button.textContent = `${checkedCheckboxes.length} Selected`;
            }
        }
        
        // Add page load animation for filter container
        const filterContainer = document.querySelector('.filter-container');
        if (filterContainer) {
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        }
    });
    </script>
</body>
</html> 