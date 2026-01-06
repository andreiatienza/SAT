<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
require_once 'server/conn.php';

// This script returns options for a select dropdown, not JSON
header('Content-Type: text/html');

// Handle both GET and POST requests
$sdg_ID = null;
if (isset($_GET['sdg_ID'])) {
    $sdg_ID = mysqli_real_escape_string($conn, $_GET['sdg_ID']);
} elseif (isset($_POST['sdg_id'])) {
    $sdg_ID = mysqli_real_escape_string($conn, $_POST['sdg_id']);
}

$year = null;
if (isset($_POST['year']) && !empty($_POST['year'])) {
    $year = mysqli_real_escape_string($conn, $_POST['year']);
}

if ($sdg_ID) {
    // Build a dynamic query based on the selected SDG
    $query = "";
    
    // Get the base query for indicators that have files
    switch($sdg_ID) {
        case 5:
            $tables = [
                "tb_vawc_desk_officer_memo" => "memo_file_path",
                "tb_tracking_measures_evidence" => "evidence_file_path",
                "tb_tracking_measures_emp_evidence" => "evidence_file_path",
                "tb_evidence_policy_women" => "evidence_file_path",
                "tb_women_app_under_subject_evidence" => "evidence_file_path",
                "tb_senior_female_evidence" => "evidence_file_path",
                "tb_proportion_female_grads_evidence" => "evidence_file_path",
                "tb_proportion_applicants_grads_evidence" => "evidence_file_path",
                "tb_female_grad_evidence" => "evidence_file_path",
                "tb_policy_non_dis_women_evidence" => "evidence_file_path",
                "tb_non_discrimation_trans_evidence" => "evidence_file_path",
                "tb_maternity_paternity_evidence" => "evidence_file_path",
                "tb_leave_statistics_evidence" => "evidence_file_path",
                "tb_policies_report_discrimination_evidence" => "evidence_file_path",
                "tb_gad_fps_memo" => "memo_file_path",
                "tb_gad_plan_evidence" => "evidence_file_path",
                "tb_gad_accomplishment_report" => "evidence_file_path",
                "tb_libray_resources_evidence" => "evidence_file_path",
                "tb_evidence_courses_gender_perspective" => "evidence_file_path",
                "tb_ppa_extension_evidence" => "evidence_file_path"
            ];
            break;
            
        case 1:
            $tables = [
                "tb_evidence_admission_studs" => "evidence_file_path",
                "tb_admit_studs_evidence" => "evidence_file_path"
            ];
            break;
            
        case 2:
            $tables = [
                "tb_sustainable_evidence" => "evidence_file_path"
            ];
            break;
            
        case 3:
            $tables = [
                "tb_smoke_vape_evidence" => "evidence_file_path"
            ];
            break;
            
        case 4:
            $tables = [
                "tb_grads_evidence" => "evidence_file_path",
                "tb_lifelong_access_policy_evidence" => "evidence_file_path"
            ];
            break;
            
        case 6:
            $tables = [
                "tb_water_conscious_planting_evidence" => "evidence_file_path",
                "tb_plants_campus_evidence" => "evidence_file_path",
                "tb_irrigation_campus_evidence" => "evidence_file_path"
            ];
            break;

        case 7:
            $tables = [
                "tb_emp_renovation_evidence" => "evidence_file_path",
                "tb_efficiency_upgrade_evidence" => "evidence_file_path",
                "tb_divestment_evidence" => "evidence_file_path",
                "tb_vehicle_evidence" => "evidence_file_path",
                "tb_security_report_evidence" => "evidence_file_path",
                "tb_renewable_pledge_evidence" => "evidence_file_path"
            ];
            break;

        case 8:
            $tables = [
                "tb_emp_discrimination_evidence" => "evidence_file_path",
                "tb_emp_slavery_evidence" => "evidence_file_path",
                "tb_emp_rights_evidence" => "evidence_file_path",
                "tb_emp_policy_evidence" => "evidence_file_path",
                "tb_appeal_evedence" => "evidence_file_path",
                "tb_portion_emp_secure_contracts_evidence" => "evidence_file_path",
                "tb_extension_ppa_evidence" => "evidence_file_path",
                "tb_employment_union_evidence" => "evidence_file_path",
                "tb_track_pay_gender_evidence" => "evidence_file_path"
            ];
            break;

        case 9:
            $tables = [
                "tb_number_campus_spinoff_evidence" => "evidence_file_path",
                "tb_research_industry_commerce_evidence" => "evidence_file_path",
                "tb_community_evidence" => "evidence_file_path"
            ];
            break;
            
        case 10:
            $tables = [
                "tb_discriminatory_evidence" => "evidence_file_path",
                "tb_anti_evidence" => "evidence_file_path",
                "tb_facility_evidence" => "evidence_file_path",
                "tb_disability_evidence" => "evidence_file_path"
            ];
            break;

        case 11:
            $tables = [
                "tb_arts_heritage_con_evidence" => "evidence_file_path",
                "tb_donated_paint_sculp_evidence" => "evidence_file_path"
            ];
            break;

        case 12:
            $tables = [
                "tb_ethical_evidence" => "evidence_file_path",
                "tb_hazardous_policy_evidence" => "evidence_file_path",
                "tb_landfill_policy_evidence" => "evidence_file_path",
                "tb_min_plastics_evidence" => "evidence_file_path",
                "tb_min_disposables_evidence" => "evidence_file_path",
                "tb_service_policies_evidence" => "evidence_file_path",
                "tb_supplier_policies_evidence" => "evidence_file_path",
                "tb_sus_report_evidence" => "evidence_file_path",
                "tb_concessionaires_evidence" => "evidence_file_path"
            ];
            break;

        case 13:
            $tables = [
                "tb_climate_edu_evidence" => "evidence_file_path",
                "tb_carbon_neutral_evidence" => "evidence_file_path"
            ];
            break;
            
        case 14:
            $tables = [
                "tb_aquafood_policy_evidence" => "evidence_file_path",
                "tb_water_discharge_evidence" => "evidence_file_path",
                "tb_plastic_waste_evidence" => "evidence_file_path",
                "tb_marine_pollution_evidence" => "evidence_file_path",
                "tb_aquatic_prog_evidence" => "evidence_file_path"
            ];
            break;
            
        case 15:
            $tables = [
                "tb_flora_fauna_evidence" => "evidence_file_path",
                "tb_sustainable_food_evidence" => "evidence_file_path"
            ];
            break;

        case 16:
            $tables = [
                "tb_representation_evidence" => "evidence_file_path",
                "tb_stud_orgs" => "evidence_file_path",
                "tb_stakeholders_evidence" => "evidence_file_path",
                "tb_corruption_evidence" => "evidence_file_path",
                "tb_academic_policy_evidence" => "evidence_file_path",
                "tb_financial_data_evidence" => "evidence_file_path",
                "tb_expert_advice_evidence" => "evidence_file_path"
            ];
            break;

        case 17:
            $tables = [
                "tb_sdg_reports_evidence" => "evidence_file_path",
                "tb_education_pledges_evidence" => "evidence_file_path"
            ];
            break;
            
        default:
            // Default case - no specific handling for this SDG
            $tables = [];
            break;
    }
    
    // Build the UNION query from the tables
    $unionParts = [];
    foreach ($tables as $tableName => $fileColumn) {
        $subquery = "SELECT DISTINCT t.indicator_ID, i.indicator_desc 
                    FROM $tableName t
                    JOIN tb_indicators i ON t.indicator_ID = i.indicator_ID 
                    WHERE t.sdg_ID = '$sdg_ID'";
        
        // Check if the file column exists and is not null
        $subquery .= " AND $fileColumn IS NOT NULL";
        
        // Add year filter if specified
        if ($year) {
            $subquery .= " AND t.created_year = '$year'";
        }
        
        $unionParts[] = $subquery;
    }
    
    // If we have tables to query
    if (!empty($unionParts)) {
        $query = implode(" UNION ", $unionParts);
    } else {
        // Fallback query if no specific tables defined or no tables have data
        $query = "SELECT indicator_ID, indicator_desc FROM tb_indicators WHERE sdg_ID = '$sdg_ID'";
    }
    
    // Execute the query
    $result = mysqli_query($conn, $query);

    if (!$result) {
        // Sanitize error message to prevent HTML injection in select options
        $error = htmlspecialchars(mysqli_error($conn), ENT_QUOTES);
        echo '<option value="">Error: ' . $error . '</option>';
        error_log("Query error in get_indicators.php: " . mysqli_error($conn) . " - Query: " . $query);
        exit;
    }

    // Get selected indicator if provided
    $selected = isset($_POST['selected_indicator']) ? mysqli_real_escape_string($conn, $_POST['selected_indicator']) : '';
    
    // Add default option
    $options = '<option value="">Select Indicator</option>';
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Sanitize output to prevent HTML in option text
            $indicatorId = htmlspecialchars($row['indicator_ID'], ENT_QUOTES);
            $indicatorDesc = htmlspecialchars($row['indicator_desc'], ENT_QUOTES);
            
            $selectedAttr = ($selected == $row['indicator_ID']) ? 'selected' : '';
            $options .= "<option value='{$indicatorId}' {$selectedAttr}>{$indicatorDesc}</option>";
        }
        echo $options;
    } else {
        // If no results, query the base indicators table as a fallback
        $fallbackQuery = "SELECT indicator_ID, indicator_desc FROM tb_indicators WHERE sdg_ID = '$sdg_ID'";
        $fallbackResult = mysqli_query($conn, $fallbackQuery);
        
        if ($fallbackResult && mysqli_num_rows($fallbackResult) > 0) {
            while ($row = mysqli_fetch_assoc($fallbackResult)) {
                // Sanitize output to prevent HTML in option text
                $indicatorId = htmlspecialchars($row['indicator_ID'], ENT_QUOTES);
                $indicatorDesc = htmlspecialchars($row['indicator_desc'], ENT_QUOTES);
                
                $selectedAttr = ($selected == $row['indicator_ID']) ? 'selected' : '';
                $options .= "<option value='{$indicatorId}' {$selectedAttr}>{$indicatorDesc}</option>";
            }
            echo $options;
        } else {
            echo '<option value="">No indicators available for this SDG</option>';
        }
    }

} else {
    echo '<option value="">No SDG ID provided</option>';
}

$conn->close();