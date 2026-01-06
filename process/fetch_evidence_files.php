<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

function getEvidenceTables() {
    return [
        'tb_vawc_desk_officer_memo',
        'tb_evidence_admission_studs',
        'tb_admit_studs_evidence',
        'tb_admission_target_stud',
        'tb_sustainable_evidence',
        'tb_smoke_vape_evidence',
        'tb_lifelong_access_policy_evidence',
        'tb_tracking_measures_evidence',
        'tb_tracking_measures_emp_evidence',
        'tb_evidence_policy_women',
        'tb_women_app_under_subject_evidence',
        'tb_senior_female_evidence',
        'tb_proportion_female_grads_evidence',
        'tb_proportion_applicants_grads_evidence',
        'tb_female_grad_evidence',
        'tb_policy_non_dis_women_evidence',
        'tb_non_discrimation_trans_evidence',
        'tb_maternity_paternity_policies',
        'tb_leave_statistics_evidence',
        'tb_policies_report_discrimination_evidence',
        'tb_gad_plan_evidence',
        'tb_gad_accomplishment_report',
        'tb_libray_resources_evidence',
        'tb_evidence_courses_gender_perspective',
        'tb_ppa_extension_evidence',
        'tb_water_conscious_planting_evidence',
        'tb_plants_campus_evidence',
        'tb_irrigation_campus_evidence',
        'tb_emp_renovation_evidence',
        'tb_efficiency_upgrade_evidence',
        'tb_divestment_evidence',
        'tb_renewable_pledge_evidence',
        'tb_emp_discrimination_evidence',
        'tb_emp_slavery_evidence',
        'tb_emp_rights_evidence',
        'tb_emp_policy_evidence',
        'tb_appeal_evedence',
        'tb_portion_emp_secure_contracts_evidence',
        'tb_extension_ppa_evidence',
        'tb_number_campus_spinoff_evidence',
        'tb_research_industry_commerce_evidence',
        'tb_community_evidence',
        'tb_anti_evidence',
        'tb_facility_evidence',
        'tb_disability_evidence',
        'tb_arts_heritage_con_evidence',
        'tb_donated_paint_sculp_evidence',
        'tb_ethical_evidence',
        'tb_hazardous_policy_evidence',
        'tb_landfill_policy_evidence',
        'tb_min_plastics_evidence',
        'tb_min_disposables_evidence',
        'tb_service_policies_evidence',
        'tb_supplier_policies_evidence',
        'tb_sus_report_evidence',
        'tb_concessionaires_evidence',
        'tb_climate_edu_evidence',
        'tb_carbon_neutral_evidence',
        'tb_aquafood_policy_evidence',
        'tb_water_discharge_evidence',
        'tb_plastic_waste_evidence',
        'tb_marine_pollution_evidence',
        'tb_aquatic_prog_evidence',
        'tb_flora_fauna_evidence',
        'tb_sustainable_food_evidence',
        'tb_stud_orgs',
        'tb_stakeholders_evidence',
        'tb_corruption_evidence',
        'tb_academic_policy_evidence',
        'tb_financial_data_evidence',
        'tb_sdg_reports_evidence',
        'tb_education_pledges_evidence',
        'tb_maternity_paternity_evidence',
        'tb_gad_fps_memo',
        'tb_grads_evidence',
        'tb_vehicle_evidence',
        'tb_security_report_evidence',
        'tb_discriminatory_evidence',
        'tb_representation_evidence',
        'tb_expert_advice_evidence',
        'tb_employment_union_evidence',
        'tb_track_pay_gender_evidence'
    ];
}

// Validate and sanitize inputs
$sdg = isset($_POST['sdg']) ? (int)$_POST['sdg'] : null;
$indicator = isset($_POST['indicator']) ? (int)$_POST['indicator'] : null;
$year = isset($_POST['year']) ? (int)$_POST['year'] : null;

if (!$sdg) {
    echo "<div class='col-12'><div class='alert alert-warning'>Please select an SDG.</div></div>";
    return;
}

try {
    $evidenceTables = getEvidenceTables();
    $queries = [];
    $params = [];
    $types = '';

    // Build query for each evidence table
    foreach ($evidenceTables as $table) {
        $query = "SELECT 
                    id, 
                    COALESCE(memo_file_name, evidence_file_name) as file_name,
                    COALESCE(memo_file_path, evidence_file_path) as file_path,
                    created_year,
                    indicator_ID
                 FROM $table 
                 WHERE sdg_ID = ?";
        
        $tableParams = [$sdg];
        $tableTypes = 'i';

        if ($indicator) {
            $query .= " AND indicator_ID = ?";
            $tableParams[] = $indicator;
            $tableTypes .= 'i';
        }

        if ($year) {
            $query .= " AND created_year = ?";
            $tableParams[] = $year;
            $tableTypes .= 'i';
        }

        $queries[] = $query;
        $params = array_merge($params, $tableParams);
        $types .= $tableTypes;
    }

    // Combine all queries
    $finalQuery = '(' . implode(') UNION ALL (', $queries) . ') ORDER BY created_year DESC';
    
    $stmt = $conn->prepare($finalQuery);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($file = $result->fetch_assoc()) {
                // Display file card
                ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title text-truncate"><?php echo htmlspecialchars($file['file_name']); ?></h5>
                            <p class="card-text">Year: <?php echo htmlspecialchars($file['created_year']); ?></p>
                            <div class="btn-group">
                                <a href="/view-file/<?php echo $file['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="/download-file/<?php echo $file['id']; ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                                <button class="btn btn-sm btn-danger delete-file" data-id="<?php echo $file['id']; ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo "<div class='col-12'><div class='alert alert-info'>No files found matching the selected criteria.</div></div>";
        }
        $stmt->close();
    }

} catch (Exception $e) {
    error_log("Error in fetch_evidence_files.php: " . $e->getMessage());
    echo "<div class='col-12'><div class='alert alert-danger'>An error occurred while fetching the files.</div></div>";
}
?> 