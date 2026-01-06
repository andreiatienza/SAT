<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//========================= new query ======================

    $sql_admit_low_studs = "
    SELECT campus_admission_low_income_studs, total_bpa, total_hrm,
    total_mrm, total_baop, total_bsma,
    total_bsp, total_bac, total_bsei, total_bit_et,
    total_bit_est, total_bit_ict, total_bit_ct,
    total_bscs, total_bsit, total_bsee,
    total_bsem, total_bses, campus_percent_low
    FROM tb_admit_low_studs WHERE campus = '$campus'
    ";
    
        if (! empty($selectedYear)) {
            $sql_admit_low_studs .= " AND created_year = ?";
        }
    
        $stmt_admit_low_studs = $conn->prepare($sql_admit_low_studs);
        if (! empty($selectedYear)) {
            $stmt_admit_low_studs->bind_param("i", $selectedYear);
        }
        $stmt_admit_low_studs->execute();
        $result_admit_low_studs = $stmt_admit_low_studs->get_result();
    
        $total_low_income_admitted = $total_bpa =  $total_admitted_bsba_hrm = $total_admitted_bsba_mrm =
        $total_admitted_bsba_om = $total_admitted_bsma = $total_admitted_bsp = $total_admitted_bac = 
        $total_admitted_bsie = $total_admitted_bitet = $total_admitted_bitet_elec = $total_admitted_bitet_ict =  $total_admitted_bitet_comp_tech = 
        $total_admitted_bscs = $total_admitted_bsit = $total_admitted_bsed_eng = $total_admitted_bsed_math = $total_admitted_bsed_scie = 
        $percentage_admitted_low = 0;
    
        if ($result_admit_low_studs && $result_admit_low_studs->num_rows > 0) {
            $countRow = $result_admit_low_studs->fetch_assoc();
            $total_low_income_admitted = $countRow['campus_admission_low_income_studs'] ?? 0;
            $total_bpa = $countRow['total_bpa'] ?? 0;
            $total_admitted_bsba_hrm = $countRow['total_hrm'] ?? 0;
            $total_admitted_bsba_mrm = $countRow['total_mrm'] ?? 0;
            $total_admitted_bsba_om = $countRow['total_baop'] ?? 0;
            $total_admitted_bsma = $countRow['total_bsma'] ?? 0;
            $total_admitted_bsp = $countRow['total_bsp'] ?? 0;
            $total_admitted_bac = $countRow['total_bac'] ?? 0;
            $total_admitted_bsie = $countRow['total_bsei'] ?? 0;
            $total_admitted_bitet = $countRow['total_bit_et'] ?? 0;
            $total_admitted_bitet_elec = $countRow['total_bit_est'] ?? 0;
            $total_admitted_bitet_ict = $countRow['total_bit_ict'] ?? 0;
            $total_admitted_bitet_comp_tech = $countRow['total_bit_ct'] ?? 0;
            $total_admitted_bscs = $countRow['total_bscs'] ?? 0;
            $total_admitted_bsit = $countRow['total_bsit'] ?? 0;
            $total_admitted_bsed_eng = $countRow['total_bsee'] ?? 0;
            $total_admitted_bsed_math = $countRow['total_bsem'] ?? 0;
            $total_admitted_bsed_scie = $countRow['total_bses'] ?? 0;
            $percentage_admitted_low = $countRow['campus_percent_low'] ?? 0;
    
        }
        $stmt_admit_low_studs->close();

    
    

?>