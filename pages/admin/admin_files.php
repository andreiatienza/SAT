<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
require_once('../../process/helpers/csrf_helper.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../not_authorized.php');
	exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <title>File Management - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="../../styles/files.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php include '../../components/sidebar/sidebar.php'; ?>

            <main class="main-content col">
                <h1 class="page-title">File Management</h1>

                <div class="filter-section">
                    <form method="post" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="sd" class="form-label">SDG Filter</label>
                                <div class="select-wrapper">
                                    <select name="sdgs" id="sd" class="form-select">
                                        <option value="" selected>Select SDG</option>
                                        <?php
                                        require_once('../../process/server/conn.php');
                                        $sdgs = "SELECT sdg_ID, sdg_name FROM tb_sdgs";
                                        $res = $conn->query($sdgs);
                                        if ($res && $res->num_rows > 0) {
                                            while ($row = $res->fetch_assoc()) {
                                                $selected = isset($_POST["sdgs"]) && $_POST["sdgs"] == $row["sdg_ID"] ? "selected" : "";
                                                echo "<option value='" . $row["sdg_ID"] . "' " . $selected . ">" . $row["sdg_name"] . "</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="indicator" class="form-label">Indicator</label>
                                <div class="select-wrapper">
                                    <select name="indicator_id" id="indicator" class="form-select">
                                        <option value="">Select Indicator</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="year" class="form-label">Year</label>
                                <div class="select-wrapper">
                                    <select name="year" id="year" class="form-select">
                                        <option value="" selected hidden disabled>Select Year</option>
                                        <?php
                                        $currentYear = date('Y');
                                        $startYear = 2022;
                                        
                                        for ($year = $currentYear; $year >= $startYear; $year--) {
                                            $selected = isset($_POST["year"]) && $_POST["year"] == $year ? "selected" : "";
                                            echo "<option value='" . $year . "' " . $selected . ">" . $year . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" name="sub" class="btn btn-filter w-100">
                                    <i class="fas fa-filter"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="row g-4" id="file-container">
                    <?php
                    $result = null;

                    if (isset($_POST["sub"])) {
                        $indicator = isset($_POST['indicator_id']) ? $_POST['indicator_id'] : "";
                        $year = isset($_POST["year"]) ? $_POST["year"] : "";
                        
                        if (isset($_POST["sdgs"]) && !empty($_POST["sdgs"])) {
                            $sdg_id = $_POST["sdgs"];
                            
                            // Function to apply filters to a query part
                            function applyFilters($baseQuery, $sdg_id, $year, $indicator) {
                                $query = $baseQuery . " WHERE tv.sdg_ID = ? AND tv.campus = ?";
                                $params = [$sdg_id, $_SESSION['campus']];
                                $types = "is";
                                
                                // Only add year condition if a year is selected
                                if (!empty($year)) {
                                    $query .= " AND tv.created_year = ?"; // Use created_year instead of YEAR(created_at)
                                    $params[] = $year;
                                    $types .= "i"; // Change to integer type since created_year is stored as integer
                                }
                                
                                if (!empty($indicator)) {
                                    $query .= " AND indicator_ID = ?";
                                    $params[] = $indicator;
                                    $types .= "s";
                                }
                                
                                return ['query' => $query, 'params' => $params, 'types' => $types];
                            }
                            
                            $allParams = [];
                            $allTypes = "";
                            $queryParts = [];
                            
                            // SDG 1
                            if ($sdg_id == 1) {
                                $tables = [
                                    ['tb_evidence_admission_studs', 'evidences_ID', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_admit_studs_evidence', 'evidences_ID', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 2
                            else if ($sdg_id == 2) {
                                $baseQuery = "SELECT evidence_ID AS id, evidence_file_path AS memo_file_name, 
                                            evidence_file_path, created_year 
                                            FROM tb_sustainable_evidence tv 
                                            LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                $queryParts[] = $result['query'];
                                $allParams = array_merge($allParams, $result['params']);
                                $allTypes .= $result['types'];
                            }
                            
                            // SDG 3
                            else if ($sdg_id == 3) {
                                $baseQuery = "SELECT evidences_ID AS id, evidence_file_path AS memo_file_name, 
                                            evidence_file_path, created_year 
                                            FROM tb_smoke_vape_evidence tv 
                                            LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                $queryParts[] = $result['query'];
                                $allParams = array_merge($allParams, $result['params']);
                                $allTypes .= $result['types'];
                            }
                            
                            // SDG 4
                            else if ($sdg_id == 4) {
                                $tables = [
                                    ['tb_grads_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_lifelong_access_policy_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 5
                            else if ($sdg_id == 5) {
                                $tables = [
                                    ['tb_vawc_desk_officer_memo', 'id', 'memo_file_name', 'memo_file_path AS evidence_file_path'],
                                    ['tb_tracking_measures_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_tracking_measures_emp_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_evidence_policy_women', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_women_app_under_subject_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_senior_female_evidence', 'sen_acad_evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_proportion_female_grads_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_proportion_applicants_grads_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_female_grad_evidence', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_policy_non_dis_women_evidence', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_non_discrimation_trans_evidence', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_maternity_paternity_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_leave_statistics_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_policies_report_discrimination_evidence', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_gad_focal_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_gad_fps_memo', 'fps_memo_id', 'memo_file_name', 'memo_file_path AS evidence_file_path'],
                                    ['tb_gad_plan_evidence', 'evidence_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_gad_accomplishment_report', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_libray_resources_evidence', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_evidence_courses_gender_perspective', 'id', 'evidence_file_name AS memo_file_name', 'evidence_file_path'],
                                    ['tb_ppa_extension_evidence', 'ppa_id', 'evidence_file_name AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 6
                            else if ($sdg_id == 6) {
                                $tables = [
                                    ['tb_water_conscious_planting_evidence', 'water_conscious_evi_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_plants_campus_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_irrigation_campus_evidence', 'irrigation_campus_evi_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 7
                            else if ($sdg_id == 7) {
                                $tables = [
                                    ['tb_emp_renovation_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_efficiency_upgrade_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_divestment_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_vehicle_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_security_report_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_renewable_pledge_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 8
                            else if ($sdg_id == 8) {
                                $tables = [
                                    ['tb_emp_discrimination_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_emp_slavery_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_emp_rights_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_emp_policy_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_appeal_evedence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_portion_emp_secure_contracts_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_extension_ppa_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_employment_union_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 9
                            else if ($sdg_id == 9) {
                                $tables = [
                                    ['tb_number_campus_spinoff_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_research_industry_commerce_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_community_evidence', 'com_evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 10
                            else if ($sdg_id == 10) {
                                $tables = [
                                    ['tb_discriminatory_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_anti_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_facility_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_disability_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 11
                            else if ($sdg_id == 11) {
                                $tables = [
                                    ['tb_arts_heritage_con_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_donated_paint_sculp_evidence', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 12
                            else if ($sdg_id == 12) {
                                $tables = [
                                    ['tb_ethical_evidence', 'ethical_evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_hazardous_policy_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_landfill_policy_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_min_plastics_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_min_disposables_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_service_policies_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_supplier_policies_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_sus_report_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_concessionaires_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 13
                            else if ($sdg_id == 13) {
                                $tables = [
                                    ['tb_climate_edu_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_carbon_neutral_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 14
                            else if ($sdg_id == 14) {
                                $tables = [
                                    ['tb_aquafood_policy_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_water_discharge_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_plastic_waste_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_marine_pollution_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_aquatic_prog_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 15
                            else if ($sdg_id == 15) {
                                $tables = [
                                    ['tb_flora_fauna_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_sustainable_food_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 16
                            else if ($sdg_id == 16) {
                                $tables = [
                                    ['tb_representation_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_stud_orgs', 'id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_stakeholders_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_corruption_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_academic_policy_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_financial_data_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_expert_advice_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // SDG 17
                            else if ($sdg_id == 17) {
                                $tables = [
                                    ['tb_sdg_reports_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path'],
                                    ['tb_education_pledges_evidence', 'evidence_id', 'evidence_file_path AS memo_file_name', 'evidence_file_path']
                                ];
                                
                                foreach ($tables as $table) {
                                    $baseQuery = "SELECT {$table[1]} AS id, {$table[2]}, {$table[3]}, created_year 
                                                FROM {$table[0]} tv 
                                                LEFT JOIN tb_sdgs ts ON tv.sdg_ID = ts.sdg_ID";
                                    $result = applyFilters($baseQuery, $sdg_id, $year, $indicator);
                                    $queryParts[] = $result['query'];
                                    $allParams = array_merge($allParams, $result['params']);
                                    $allTypes .= $result['types'];
                                }
                            }
                            
                            // Check if we have any query parts before proceeding
                            if (!empty($queryParts)) {
                                // Combine all query parts with UNION ALL
                                $sql = implode(" UNION ALL ", $queryParts);
                                
                                // Prepare and execute the statement
                                $stmt = $conn->prepare($sql);
                                
                                if ($stmt) {
                                    // Dynamically bind parameters
                                    if (!empty($allParams)) {
                                        $stmt->bind_param($allTypes, ...$allParams);
                                    }
                                    
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                } else {
                                    echo "<div class='alert alert-danger'>Error preparing statement: " . $conn->error . "</div>";
                                }
                            } else {
                                echo "<div class='col-12'><div class='alert alert-info'>No matching tables found for the selected SDG.</div></div>";
                            }
                        } else {
                            // No SDG selected
                            echo "<div class='col-12'><div class='alert alert-warning'>Please select an SDG to filter files.</div></div>";
                        }
                    } else {
                        // Default query when no filters are applied
                        // We'll just show a message instead of loading all files
                        echo "<div class='col-12'><div class='alert alert-info'>Please use the filters above to view files.</div></div>";
                    }

                    if (isset($result) && $result && $result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $fileID = $row['id'];
                            $fileName = htmlspecialchars(basename($row['memo_file_name'])); // Use basename to get only the file name
                            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                            // Clean up the filename for display
                            // First remove the table name prefix pattern (tb_something_)
                            $displayName = preg_replace('/^tb_[a-z_]+_/', '', $fileName);
                            // Also try to remove any remaining table-like prefixes
                            $displayName = preg_replace('/^[a-z_]+_/', '', $displayName);
                            // Remove number prefix (e.g., "18_", "38_")
                            $displayName = preg_replace('/^\d+_/', '', $displayName);
                            // Remove any trailing numbers in parentheses
                            $displayName = preg_replace('/\s*\(\d+\)/', '', $displayName);
                            
                            // If filename became empty after cleanup, use original filename
                            if (empty(trim($displayName))) {
                                $displayName = $fileName;
                            }

                            // Determine file icon
                            if ($fileExtension == 'pdf') {
                                $fileIcon = '<i class="fas fa-file-pdf fa-3x text-danger"></i>';
                            } elseif (in_array($fileExtension, ['xlsx', 'xls'])) {
                                $fileIcon = '<i class="fas fa-file-excel fa-3x text-success"></i>';
                            } else {
                                $fileIcon = '<i class="fas fa-file fa-3x text-primary"></i>';
                            }
                            ?>
                            <!-- Complete file card example -->
                            <div class="col-md-6 col-lg-4">
                                <div class="file-card">
                                    <div class="file-info text-center">
                                        <?php echo $fileIcon; ?>
                                        <h5 class="file-title"><?php echo $displayName; ?></h5>
                                        <div class="file-meta">
                                            <span><i class="far fa-calendar-alt me-1"></i> Year:
                                                <?php echo $row['created_year']; ?></span>
                                            <br>
                                            <span><i class="fas fa-university me-1"></i> Campus:
                                                <?php echo $_SESSION['campus']; ?></span>
                                        </div>
                                    </div>
                                    <div class="file-actions d-flex gap-2 justify-content-center">
                                        <?php if (!in_array($fileExtension, ['xlsx', 'xls'])): ?>
                                        <a href="../../process/<?php echo $row['evidence_file_path']; ?>"
                                            target="_blank" class="btn btn-action btn-view">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <?php endif; ?>
                                        <a href="../../process/<?php echo $row['evidence_file_path']; ?>"
                                            download class="btn btn-action btn-download">
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                        <button class="btn btn-action btn-delete"
                                            onclick="deleteFile(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-trash-alt me-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                    } else if (isset($_POST["sub"])) {
                        // Only show this if a filter was applied but no results were found
                        ?>
                        <div class="col-12">
                            <div class="no-files-message">
                                <i class="fas fa-folder-open fa-3x mb-3" style="color: var(--primary-color);"></i>
                                <h4>No Files Found</h4>
                                <p class="text-muted">Try adjusting your filters</p>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!--<button type="button" onclick="location.href='admin-dashboard.php'" class="back-btn"><i class="fas fa-arrow-left"></i></button>-->

    <script>
        $(document).ready(function () {
            // Form validation
            const filterForm = document.querySelector('form.needs-validation');
            
            filterForm.addEventListener('submit', function(event) {
                const sdgSelect = document.getElementById('sd');
                
                if (sdgSelect.value === '') {
                    event.preventDefault();
                    Swal.fire({
                        title: 'Filter Required',
                        text: 'Please select at least an SDG filter before submitting',
                        icon: 'warning',
                        confirmButtonColor: '#3085d6'
                    });
                }
            });

            function updateIndicators(sdgId, selectedIndicator = '') {
                if (!sdgId) {
                    $('#indicator').html('<option value="">Select SDG first</option>');
                    return;
                }

                $.ajax({
                    url: 'get_indicators.php',
                    type: 'POST',
                    data: {
                        sdg_id: sdgId,
                        selected_indicator: selectedIndicator
                    },
                    success: function (response) {
                        $('#indicator').html(response);
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX Error: ", status, error);
                        $('#indicator').html('<option value="">Error loading indicators</option>');
                    }
                });
            }

            // Initialize indicators on page load
            var initialSdg = $('#sd').val();
            var initialIndicator = "<?php echo isset($_POST['indicator_id']) ? $_POST['indicator_id'] : ''; ?>";
            if (initialSdg) {
                updateIndicators(initialSdg, initialIndicator);
            }

            // Update indicators when SDG selection changes
            $('#sd').change(function () {
                updateIndicators($(this).val());
            });
        });

        // File viewing function
        function viewFile(filePath) {
            // Create a temporary link and click it
            const link = document.createElement('a');
            link.href = '../../' + filePath;
            link.target = '_blank';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // File download function
        function downloadFile(filePath, fileName) {
            // Create a temporary link with download attribute
            const link = document.createElement('a');
            link.href = '../../' + filePath;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        document.addEventListener('DOMContentLoaded', function () {
            window.deleteFile = function (fileId) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading state
                        Swal.fire({
                            title: 'Deleting...',
                            html: 'Please wait...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading()
                            }
                        });

                        $.ajax({
                            url: '../../process/delete/delete_file.php',
                            type: 'POST',
                            data: {
                                file_id: fileId,
                                csrf_token: '<?php echo generate_csrf_token(); ?>',
                                dry_run: 0  // Set to 1 for a dry run
                            },
                            dataType: 'json',
                            success: function (response) {
                                if (response.status === 'success') {
                                    Swal.fire(
                                        'Deleted!',
                                        'File has been deleted.',
                                        'success'
                                    ).then(() => {
                                        // Refresh the page or update the UI
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        response.message,
                                        'error'
                                    );
                                }
                            },
                            error: function (xhr, status, error) {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while deleting the file: ' + error,
                                    'error'
                                );
                            }
                        });
                    }
                });
            };

            // If you're using class-based click handlers (optional)
            $('.delete-file').click(function () {
                var fileId = $(this).data('id');
                deleteFile(fileId);
            });
        });
    </script>

</body>

</html>