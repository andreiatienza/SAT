<?php
require_once('../../process/server/conn.php');

if (isset($_POST['sdg_id'])) {
    $sdg_id = $_POST['sdg_id'];
    $selected_indicator = isset($_POST['selected_indicator']) ? $_POST['selected_indicator'] : '';

    // Start the session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if campus is set in session
    if (!isset($_SESSION['campus'])) {
        echo "<option value=''>Error: Campus not set</option>";
        exit;
    }

    $campus = $_SESSION['campus'];

    try {
        // First, get all indicators for this SDG
        $query = "SELECT indicator_ID, indicator_name FROM tb_indicators WHERE sdg_ID = ? ORDER BY indicator_name";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }
        
        $stmt->bind_param("i", $sdg_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $indicators = [];
        while ($row = $result->fetch_assoc()) {
            $indicators[$row['indicator_ID']] = $row['indicator_name'];
        }
        $stmt->close();
        
        // If no indicators found, return early
        if (empty($indicators)) {
            echo "<option value=''>No indicators available</option>";
            return;
        }
        
        // Define tables based on SDG
        $tables = [];
        switch($sdg_id) {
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
                    "tb_gad_focal_evidence" => "evidence_file_path",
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
                    "tb_sustainable_evidence" => ["evidence_file_path", "evidence_ID"]
                ];
                break;
            case 3:
                $tables = [
                    "tb_smoke_vape_evidence" => "evidence_file_path"
                ];
                break;
            case 4:
                $tables = [
                    "tb_grads_evidence" => ["evidence_file_path", "id"],
                    "tb_lifelong_access_policy_evidence" => ["evidence_file_path", "id"]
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
            // ... Add all other SDG cases from get_indicators.php ...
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
                    "tb_discriminatory_evidence" => ["evidence_file_path", "discriminatory_evidence_id"],
                    "tb_anti_evidence" => ["evidence_file_path", "anti_evidence_id"],
                    "tb_facility_evidence" => ["evidence_file_path", "facility_evidence_id"],
                    "tb_disability_evidence" => ["evidence_file_path", "disability_evidence_id"]
                ];
                break;
            case 11:
                $tables = [
                    "tb_arts_heritage_con_evidence" => ["evidence_file_path", "id"],
                    "tb_donated_paint_sculp_evidence" => ["evidence_file_path", "id"]
                ];
                break;
            case 12:
                $tables = [
                    "tb_ethical_evidence" => ["evidence_file_path", "ethical_evidence_id"],
                    "tb_hazardous_policy_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_landfill_policy_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_min_plastics_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_min_disposables_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_service_policies_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_supplier_policies_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_sus_report_evidence" => ["evidence_file_path", "evidence_id"],
                    "tb_concessionaires_evidence" => ["evidence_file_path", "evidence_id"]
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
        }
        
        // Check each defined table for evidence
        $validIndicators = [];
        foreach ($tables as $table => $columns) {
            // Handle both old and new format of $columns
            if (is_array($columns)) {
                $fileColumn = $columns[0];
            } else {
                $fileColumn = $columns;
            }

            // Modified query to use indicator_ID instead of indicator_id and include campus filter
            $query = "SELECT DISTINCT i.indicator_ID, i.indicator_name 
                     FROM `$table` AS t 
                     INNER JOIN tb_indicators i ON t.indicator_ID = i.indicator_ID
                     WHERE t.sdg_ID = ? 
                     AND t.campus = ?
                     AND t.`$fileColumn` IS NOT NULL";

            $stmt = $conn->prepare($query);
            
            if ($stmt) {
                $stmt->bind_param("is", $sdg_id, $campus);
                
                try {
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($row = $result->fetch_assoc()) {
                        if (isset($indicators[$row['indicator_ID']])) {
                            $validIndicators[$row['indicator_ID']] = $indicators[$row['indicator_ID']];
                        }
                    }
                } catch (Exception $e) {
                    error_log("Error executing query for table $table: " . $e->getMessage());
                }
                
                $stmt->close();
            } else {
                error_log("Error preparing statement for table $table: " . $conn->error);
            }
        }
        
        // Output the valid indicators
        if (!empty($validIndicators)) {
            echo "<option value=''>Select an indicator</option>";
            foreach ($validIndicators as $id => $name) {
                $selected = ($selected_indicator == $id) ? 'selected' : '';
                echo "<option value='" . $id . "' " . $selected . ">" . htmlspecialchars($name) . "</option>";
            }
        } else {
            echo "<option value=''>No indicators with evidence</option>";
        }
        
    } catch (Exception $e) {
        echo "<option value=''>Error: " . htmlspecialchars($e->getMessage()) . "</option>";
    }
} else {
    echo "<option value=''>Select SDG first</option>";
}
$conn->close();