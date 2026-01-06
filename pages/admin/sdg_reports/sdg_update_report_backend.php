<?php
session_start();
require_once '../../../process/server/conn.php';

if (!isset($_SESSION['sr_code'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}


$campus = $_POST['campus'] ?? ($_SESSION['campus'] ?? null);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_field') {
    // Sanitize inputs
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['table']);
    $otherTable = isset($_POST['otherTable']) ? trim($_POST['otherTable']) : '';
    $field = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['field']);
    $otherValue = isset($_POST['otherValue']) ? trim($_POST['otherValue']) : '';
    $value = isset($_POST['value']) ? trim($_POST['value']) : '';
    $year = $_POST['year'];
    $sdg_id = $_POST['sdg_id'];
    $row_id = isset($_POST['row_id']) ? trim($_POST['row_id']) : '';

    // Require a specific campus (no campus groups allowed)
    $invalidGroupCampuses = ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'];
    if (empty($campus) || in_array($campus, $invalidGroupCampuses, true)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Select a specific campus to save changes.']);
        exit();
    }
    

    // Function to execute SQL updates
  function executeUpdate($conn, $table, $field, $otherTable, $otherValue, $value, $sdg_id, $year, $campus) {
    $singleRowTables = [
        'tb_vouchers_study_expenses',
        'tb_local_startup_financial',
        'tb_admission_target_stud',
        'tb_participation_policy',
        // SDG12 totals tables (single row per sdg/year/campus)
        'tb_ethical_source',
        'tb_hazardous_policy',
        'tb_landfill_policy',
        'tb_min_plastics',
        'tb_min_disposables',
        'tb_service_policies',
        'tb_supplier_policies',
        'tb_campus_waste_management',
        // SDG11 tables (single row per sdg/year/campus)
        'tb_pub_access_building',
        'tb_public_lib',
        'tb_access_museum',
        'tb_museum_data',
        'tb_arts_heritage_con',
        // SDG9 tables (single row per sdg/year/campus)
        'tb_number_campus_spinoff',
        'tb_research_industry_commerce',
        'tb_num_acad_staff',
        // SDG3 tables (single row per sdg/year/campus)
        'tb_list_collabs_health',
        'tb_shared_sport_facility',
        // SDG8 employment summary tables (single row per sdg/year/campus)
        'tb_emp_discrimination',
        'tb_emp_slavery',
        'tb_emp_rights',
        'tb_emp_policy',
        'tb_appeal',
        'tb_employment_union',
        'tb_track_pay_gender',
        // SDG7 tables (single row per sdg/year/campus)
        'tb_emp_renovation',
        'tb_efficiency_upgrade',
        'tb_plan_reduce_energy',
        'tb_divestment',
        'tb_energy_used',
        // SDG6 tables (single row per sdg/year/campus)
        'tb_water_consumption_tracking',
        'tb_water_policy',
        'tb_water_quality',
        'tb_wastewater',
        // SDG4 tables (single row per sdg/year/campus)
        'tb_grad_pts',
        'tb_proportion_graduates_primary',
        // SDG5 tables (single row per sdg/year/campus)
        'tb_proportion_first_gen_female_studs',
        'tb_tracking_measures',
        'tb_tracking_measures_emp',
        'tb_womens_access_schemes',
        'tb_women_access_scheme',
        'tb_dominant_cources',
        'tb_proportion_senior_academics',
        'tb_proportion_female_grads',
        'tb_proportion_applicants_grads'
    ];
    $rowIdTables = [
        'tb_researches' => 'research_id',
        'tb_ppa_details' => 'ppa_details_ID',
        'tb_ppa_details_stud_support' => 'ppa_ID',
        'tb_aquafood_policy_content' => 'content_id',
        // SDG12 content tables
        'tb_ethical_src_content' => 'ethical_content_id',
        'tb_hazardous_policy_content' => 'content_id',
        'tb_landfill_policy_content' => 'content_id',
        'tb_min_plastics_content' => 'content_id',
        'tb_min_disposables_content' => 'content_id',
        'tb_service_policies_content' => 'content_id',
        'tb_supplier_policies_content' => 'content_id',
        // SDG11 content tables
        'tb_cultural_heri_content' => 'culture_content_id',
        // SDG10 content tables
        'tb_non_discriminatory_content' => 'content_id',
        'tb_anti_content' => 'content_id',
        'tb_support_services_dets' => 'support_dets_id',
        'tb_disabilit_access_shcemes' => 'id',
        'tb_disability_content' => 'disability_content_id',
        'tb_rec_group_program' => 'rec_program_id',
        // SDG15 content tables
        'tb_sustainable_food_content' => 'content_id',
        // SDG14 content tables
        'tb_mini_damage_content' => 'dmg_content_id',
        'tb_water_discharge_content' => 'content_id',
        'tb_plastic_waste_content' => 'content_id',
        'tb_marine_pollution_content' => 'content_id',
        'tb_aquatic_prog_content' => 'content_id',
        'tb_aquatic_eco_content' => 'aquatic_content_id',
        'tb_avail_techno_content' => 'techno_content_id',
        'tb_carbon_neutral_content' => 'content_id',
        // SDG9 content tables
        'tb_community_content' => 'com_content_id',
        // SDG11 content tables
        'tb_housing_content' => 'house_content_id',
        'tb_stud_house_content' => 'house_content_id',
        'tb_ppa_pedestrian_priority' => 'id',
        // SDG16 content tables
        'tb_stakeholders_content' => 'stk_content_id',
        'tb_academic_policy_content' => 'content_id',
        'tb_participation_content' => 'participation_content_id',
        // SDG17 content tables
        'tb_involvement_content' => 'involve_content_id',
        'tb_collaboration_content' => 'collab_content_id',
        'tb_ppa_wider_community_contents' => 'ppa_id',
        'tb_local_partner_content' => 'local_id',
        'tb_inter_partner_content' => 'inter_id',
        // SDG8 employment content tables
        'tb_emp_discrimination_content' => 'content_id',
        'tb_emp_slavery_content' => 'content_id',
        'tb_emp_rights_content' => 'content_id',
        'tb_emp_policy_content' => 'content_id',
        'tb_appeal_content' => 'content_id',
        // SDG7 content tables
        'tb_emp_renovation_content' => 'content_id',
        'tb_efficiency_upgrade_content' => 'content_id',
        'tb_divestment_content' => 'content_id',
        'tb_renewable_pledge_content' => 'content_id',
        'tb_clean_tech_details' => 'cln_tech_id',
        'tb_lowcarb_inno_details' => 'lowcarb_inno_idets_id',
        // SDG6 content tables
        'tb_prevent_water_pollution_process' => 'prevent_water_pollution_process_id',
        'tb_ppas_campus_soil_conservation' => 'ppa_soil_conver_id',
        'tb_water_content' => 'content_id',
        // SDG4 content tables
        'tb_eligible_grads_programs' => 'eligible_grads_id',
        'tb_take_grads_programs' => 'take_grads_id',
        'tb_acquire_grads_programs' => 'acquire_grads_id',
        'tb_failed_grads_programs' => 'failed_grads_id',
        // SDG5 content tables
        'tb_accordance_ppas' => 'id',
        'tb_accordance_policy_women_entry' => 'id',
        'tb_women_access_scheme_ppa' => 'id',
        'tb_women_app_under_subject_ppa' => 'id',
        'tb_women_app_under_subject_pts' => 'id',
        'tb_grad_subj_area' => 'grad_subj_id',
        'tb_female_grad' => 'fem_grad_id',
        'tb_policy_non_dis_women_ppa' => 'content_id',
        'tb_transgender_ppas' => 'trans_ppa_id',
        'tb_maternity_paternity_ppas' => 'id',
        'tb_women_mentor_schemes_ppa' => 'women_ppa_id',
        'tb_women_mentor_schemes_emp_ppa' => 'women_ppa_id',
        'tb_ppas_policies_report_discrimination' => 'content_id',
        'tb_ppa_details' => 'ppa_details_ID',
        'tb_ppa_capacity_dev_session' => 'capacity_dev_id'
    ];
    $rowIdColumn = isset($rowIdTables[$table]) ? $rowIdTables[$table] : '';
    $isSingleRow = in_array($table, $singleRowTables, true);
    $affected = 0;

    try {
        // Prefer row-id targeted update when available
        if (!empty($rowIdColumn) && !empty($_POST['row_id'])) {
            $sql = "UPDATE $table SET $field = ? WHERE $rowIdColumn = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $value, $_POST['row_id']);
            $stmt->execute();
            $affected += $stmt->affected_rows;
            // If we updated by id, avoid running any broader updates
            return $affected > 0;
        }

        // 1) Match by sdg_ID + created_year + campus + old value
        $sql = "UPDATE $table SET $field = ? WHERE sdg_ID = ? AND created_year = ? AND $field = ? AND campus = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $value, $sdg_id, $year, $otherValue, $campus);
        $stmt->execute();
        $affected += $stmt->affected_rows;
    } catch (Exception $e) {
        error_log("First update attempt failed: " . $e->getMessage());
    }

    if ($affected === 0 && $isSingleRow) {
        try {
            // 2) Match by sdg_ID + created_year + campus (no old value)
            $sql = "UPDATE $table SET $field = ? WHERE sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $value, $sdg_id, $year, $campus);
            $stmt->execute();
            $affected += $stmt->affected_rows;
        } catch (Exception $e) {
            error_log("Second update attempt failed: " . $e->getMessage());
        }
    }

    if ($affected === 0) {
        try {
            // 3) Match by subindicator_no + created_year + campus + old value
            $sql = "UPDATE $table SET $field = ? WHERE subindicator_no = ? AND created_year = ? AND $field = ? AND campus = ?";
        $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $value, $sdg_id, $year, $otherValue, $campus);
            $stmt->execute();
            $affected += $stmt->affected_rows;
    } catch (Exception $e) {
        error_log("Third update attempt failed: " . $e->getMessage());
        }
    }

    if ($affected === 0 && $isSingleRow) {
        try {
            // 4) Match by subindicator_no + created_year + campus (no old value)
            $sql = "UPDATE $table SET $field = ? WHERE subindicator_no = ? AND created_year = ? AND campus = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $value, $sdg_id, $year, $campus);
            $stmt->execute();
            $affected += $stmt->affected_rows;
        } catch (Exception $e) {
            error_log("Fourth update attempt failed: " . $e->getMessage());
        }
    }

    if ($affected === 0 && $isSingleRow) {
        try {
            // 5) Insert-if-missing minimal row
            $insertSql = "INSERT INTO $table (sdg_ID, created_year, campus, $field) VALUES (?, ?, ?, ?)";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("ssss", $sdg_id, $year, $campus, $value);
            $insertStmt->execute();
            $affected += $insertStmt->affected_rows;
        } catch (Exception $e) {
            error_log("Insert attempt failed: " . $e->getMessage());
        }
    }

    return $affected > 0;
}

// Usage
$success = executeUpdate($conn, $table, $field,  $otherTable, $otherValue, $value, $sdg_id, $year, $campus); 


if (!$success) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Update failed']);
    exit();
}


  function executeUpdatePoints($conn, $table, $field, $otherTable, $otherValue, $value,$indicatorID, $sdg_id, $year, $campus) {
      
       try {
        // Update total points by sdg/year/campus
         $sql = "UPDATE $table SET $field = ?  WHERE sdg_ID = ? AND created_year = ? AND campus = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dsss",$value, $sdg_id, $year, $campus);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Second update attempt failed: " . $e->getMessage());
         return false;

    }
    
    try {
      
        // 3. Update with the difference
    $updateSql = "UPDATE `tb_indicator_points` SET `points` = ? WHERE `indicator_id` = `21` AND `sdg_ID` = ? AND `created_year` = ? AND `campus` = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("dsss", $value, $sdg_id, $year, $campus);
    return $updateStmt->execute();
    } catch (Exception $e) {
        error_log("Third update attempt failed: " . $e->getMessage());
        return false;
    }
  }

$points = 0;

    // 2. Conditionally update calculated fields in other tables
    $additionalUpdates = [];
    switch ($sdg_id) {
      case '2':
            if ($table === 'tb_sustainable_food' && $field === 'number_local_producers') {
                $calculation = $value / 10;
                $points = (bccomp($calculation, 10) >= 0) ? 5 : $calculation;
                $additionalUpdates[] = [
                    'table' => $table,
                    'field' => 'total_points',
                    'value' => $points,
                    'indicator' => 21
                ];
            }
            break;
        case '9':
            if ($table === 'tb_research_industry_commerce' && $field === 'total_research_income') {
                $points = (bccomp($value, 1) >= 0) ? 25.00 : 0.00;
                $additionalUpdates[] = [
                    'table' => $table,
                    'field' => 'total_points',
                    'value' => $points
                ];
            }
            break;
        case '10':
            if ($table === 'tb_research_industry_commerce') {
                $points = ($value >= 1) ? 90 : 0;
                $additionalUpdates[] = [
                    'table' => $table,
                    'field' => 'total_points2',
                    'value' => $points
                ];
            }
            break;
        case '11':
            if ($table === 'tb_research_industry_commerce') {
                $points = 
                $additionalUpdates[] = [
                    'table' => $table,
                    'field' => 'total_points3',
                    'value' => $points
                ];
            }
            break;
    }

    // Execute additional updates
    foreach ($additionalUpdates as $update) {
        $success = executeUpdatePoints(
            $conn, 
            $update['table'], 
            $update['field'], 
            $otherTable,
            $otherValue,
            $update['value'], 
            $indicatorID['indicator'],
            $sdg_id, 
            $year,
            $campus
        );
        if (!$success) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Secondary update failed']);
header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Success response
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit();
}