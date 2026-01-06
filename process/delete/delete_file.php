<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
// Define the logs directory and error log file
$logsDir = __DIR__ . "/../logs"; // Adjust the path as needed
$errorLogFile = $logsDir . "/error_log.txt";

// Check if the logs directory exists, if not, create it
if (!file_exists($logsDir)) {
    if (!mkdir($logsDir, 0755, true)) {
        die("Failed to create logs directory: $logsDir");
    }
}

// Enable error logging
ini_set("log_errors", true);
ini_set("error_log", $errorLogFile); // Set the error log file path

require_once('../../process/server/conn.php');
require_once('../../process/helpers/csrf_helper.php');

// Check CSRF token
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token']);
    exit;
}

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Unknown error occurred'];
$debug = [];

if (isset($_POST['file_id'])) {
    $fileId = $_POST['file_id'];
    $dryRun = isset($_POST['dry_run']) && $_POST['dry_run'] == '1';

    try {
        $conn->begin_transaction();

        // Get file information - include all tables from all SDGs
        $fileQuery = "
            SELECT file_path, sdg_ID 
            FROM (
                -- SDG 1
                SELECT evidences_ID AS id, evidence_file_path AS file_path, sdg_ID FROM tb_evidence_admission_studs
                UNION ALL
                SELECT evidences_ID AS id, evidence_file_path AS file_path, sdg_ID FROM tb_admit_studs_evidence
                
                -- SDG 2
                UNION ALL
                SELECT evidence_ID AS id, evidence_file_path AS file_path, sdg_ID FROM tb_sustainable_evidence
                
                -- SDG 3
                UNION ALL
                SELECT evidences_ID AS id, evidence_file_path AS file_path, sdg_ID FROM tb_smoke_vape_evidence
                
                -- SDG 4
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_grads_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_lifelong_access_policy_evidence
                
                -- SDG 5
                UNION ALL
                SELECT id, memo_file_path AS file_path, sdg_ID FROM tb_vawc_desk_officer_memo
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_tracking_measures_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_tracking_measures_emp_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_evidence_policy_women
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_women_app_under_subject_evidence
                UNION ALL
                SELECT sen_acad_evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_senior_female_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_proportion_female_grads_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_proportion_applicants_grads_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_female_grad_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_policy_non_dis_women_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_non_discrimation_trans_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_maternity_paternity_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_leave_statistics_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_policies_report_discrimination_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_gad_focal_evidence
                UNION ALL
                SELECT fps_memo_id AS id, memo_file_path AS file_path, sdg_ID FROM tb_gad_fps_memo
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_gad_plan_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_gad_accomplishment_report
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_libray_resources_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_evidence_courses_gender_perspective
                UNION ALL
                SELECT extension_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_ppa_extension_evidence
                
                -- SDG 6
                UNION ALL
                SELECT water_conscious_evi_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_water_conscious_planting_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_plants_campus_evidence
                UNION ALL
                SELECT irrigation_campus_evi_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_irrigation_campus_evidence
                
                -- SDG 7
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_emp_renovation_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_efficiency_upgrade_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_divestment_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_vehicle_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_security_report_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_renewable_pledge_evidence
                
                -- SDG 8
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_emp_discrimination_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_emp_slavery_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_emp_rights_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_emp_policy_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_appeal_evedence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_portion_emp_secure_contracts_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_extension_ppa_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_employment_union_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_track_pay_gender_evidence
                
                -- SDG 9
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_number_campus_spinoff_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_research_industry_commerce_evidence
                UNION ALL
                SELECT com_evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_community_evidence
                
                -- SDG 10
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_discriminatory_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_anti_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_facility_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_disability_evidence
                
                -- SDG 11
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_arts_heritage_con_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_donated_paint_sculp_evidence
                
                -- SDG 12
                UNION ALL
                SELECT ethical_evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_ethical_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_hazardous_policy_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_landfill_policy_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_min_plastics_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_min_disposables_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_service_policies_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_supplier_policies_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_sus_report_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_concessionaires_evidence
                
                -- SDG 13
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_climate_edu_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_carbon_neutral_evidence
                
                -- SDG 14
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_aquafood_policy_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_water_discharge_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_plastic_waste_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_marine_pollution_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_aquatic_prog_evidence
                
                -- SDG 15
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_flora_fauna_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_sustainable_food_evidence
                
                -- SDG 16
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_representation_evidence
                UNION ALL
                SELECT id, evidence_file_path AS file_path, sdg_ID FROM tb_stud_orgs
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_stakeholders_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_corruption_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_academic_policy_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_financial_data_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_expert_advice_evidence
                
                -- SDG 17
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_sdg_reports_evidence
                UNION ALL
                SELECT evidence_id AS id, evidence_file_path AS file_path, sdg_ID FROM tb_education_pledges_evidence
            ) AS combined_files 
            WHERE id = ?";

        $stmt = $conn->prepare($fileQuery);
        $stmt->bind_param("i", $fileId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $filePath = $row['file_path'];
            $sdgId = $row['sdg_ID'];

            // Store original database path for debugging
            $debug['original_db_path'] = $row['file_path'];

            // Ensure the file path is correct - point to the Sustainability-Assessment-Tool-main directory
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/Sustainability-Assessment-Tool-main/process';

            // Use the file path directly as it's already in the correct format
            $relativePath = $filePath;

            // Construct the full path from document root
            $fullPath = $uploadDir . '/' . $relativePath;

            // Normalize the path to remove any double slashes
            $fullPath = str_replace('//', '/', $fullPath);

            // Add detailed debugging information
            $debug['filename'] = $relativePath;
            $debug['file_id'] = $fileId;
            $debug['full_path'] = $fullPath;
            $debug['upload_dir'] = $uploadDir;
            $debug['sdg_id'] = $sdgId;
            $debug['relative_path'] = '/Sustainability-Assessment-Tool-main/process/' . $relativePath;

            if (file_exists($fullPath)) {
                $debug['file_exists'] = 'Yes';
                $debug['is_writable'] = is_writable($fullPath) ? 'Yes' : 'No';
                $debug['file_permissions'] = substr(sprintf('%o', fileperms($fullPath)), -4);
                $debug['file_size'] = filesize($fullPath);
                
                // Add owner information if available
                if (function_exists('fileowner')) {
                    $debug['file_owner'] = fileowner($fullPath);
                }
                if (function_exists('posix_getuid')) {
                    $debug['php_user_id'] = posix_getuid();
                }

                if (!$dryRun) {
                    if (is_writable($fullPath)) {
                        $deleteResult = unlink($fullPath);
                        $debug['unlink_result'] = $deleteResult ? 'Success' : 'Failed';
                        
                        if ($deleteResult) {
                            $debug['file_deleted'] = 'Yes';
                        } else {
                            $debug['file_deleted'] = 'No';
                            $debug['delete_error'] = error_get_last();
                            throw new Exception("Failed to delete file from folder.");
                        }
                    } else {
                        throw new Exception("File is not writable.");
                    }

                    // Delete database records based on SDG ID
                    $deleteQueries = [];
                    
                    // SDG 1
                    if ($sdgId == 1) {
                        $deleteQueries = [
                            "DELETE FROM tb_evidence_admission_studs WHERE evidences_ID = ?",
                            "DELETE FROM tb_admit_studs_evidence WHERE evidences_ID = ?"
                        ];
                    }
                    // SDG 2
                    else if ($sdgId == 2) {
                        $deleteQueries = [
                            "DELETE FROM tb_sustainable_evidence WHERE evidence_ID = ?"
                        ];
                    }
                    // SDG 3
                    else if ($sdgId == 3) {
                        $deleteQueries = [
                            "DELETE FROM tb_smoke_vape_evidence WHERE evidences_ID = ?"
                        ];
                    }
                    // SDG 4
                    else if ($sdgId == 4) {
                        $deleteQueries = [
                            "DELETE FROM tb_grads_evidence WHERE id = ?",
                            "DELETE FROM tb_lifelong_access_policy_evidence WHERE id = ?"
                        ];
                    }
                    // SDG 5
                    else if ($sdgId == 5) {
                        $deleteQueries = [
                            "DELETE FROM tb_vawc_desk_officer_memo WHERE id = ?",
                            "DELETE FROM tb_tracking_measures_evidence WHERE id = ?",
                            "DELETE FROM tb_tracking_measures_emp_evidence WHERE id = ?",
                            "DELETE FROM tb_evidence_policy_women WHERE evidence_id = ?",
                            "DELETE FROM tb_women_app_under_subject_evidence WHERE id = ?",
                            "DELETE FROM tb_senior_female_evidence WHERE sen_acad_evidence_id = ?",
                            "DELETE FROM tb_proportion_female_grads_evidence WHERE id = ?",
                            "DELETE FROM tb_proportion_applicants_grads_evidence WHERE id = ?",
                            "DELETE FROM tb_female_grad_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_policy_non_dis_women_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_non_discrimation_trans_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_maternity_paternity_evidence WHERE id = ?",
                            "DELETE FROM tb_leave_statistics_evidence WHERE id = ?",
                            "DELETE FROM tb_policies_report_discrimination_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_gad_focal_evidence WHERE id = ?",
                            "DELETE FROM tb_gad_fps_memo WHERE fps_memo_id = ?",
                            "DELETE FROM tb_gad_plan_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_gad_accomplishment_report WHERE id = ?",
                            "DELETE FROM tb_libray_resources_evidence WHERE id = ?",
                            "DELETE FROM tb_evidence_courses_gender_perspective WHERE id = ?",
                            "DELETE FROM tb_ppa_extension_evidence WHERE extension_id = ?"
                        ];
                    }
                    // SDG 6
                    else if ($sdgId == 6) {
                        $deleteQueries = [
                            "DELETE FROM tb_water_conscious_planting_evidence WHERE water_conscious_evi_id = ?",
                            "DELETE FROM tb_plants_campus_evidence WHERE id = ?",
                            "DELETE FROM tb_irrigation_campus_evidence WHERE irrigation_campus_evi_id = ?"
                        ];
                    }
                    // SDG 7
                    else if ($sdgId == 7) {
                        $deleteQueries = [
                            "DELETE FROM tb_emp_renovation_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_efficiency_upgrade_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_divestment_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_vehicle_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_security_report_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_renewable_pledge_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 8
                    else if ($sdgId == 8) {
                        $deleteQueries = [
                            "DELETE FROM tb_emp_discrimination_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_emp_slavery_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_emp_rights_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_emp_policy_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_appeal_evedence WHERE evidence_id = ?",
                            "DELETE FROM tb_portion_emp_secure_contracts_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_extension_ppa_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_employment_union_evidence WHERE id = ?",
                            "DELETE FROM tb_track_pay_gender_evidence WHERE id = ?"
                        ];
                    }
                    // SDG 9
                    else if ($sdgId == 9) {
                        $deleteQueries = [
                            "DELETE FROM tb_number_campus_spinoff_evidence WHERE id = ?",
                            "DELETE FROM tb_research_industry_commerce_evidence WHERE id = ?",
                            "DELETE FROM tb_community_evidence WHERE com_evidence_id = ?"
                        ];
                    }
                    // SDG 10
                    else if ($sdgId == 10) {
                        $deleteQueries = [
                            "DELETE FROM tb_discriminatory_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_anti_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_facility_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_disability_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 11
                    else if ($sdgId == 11) {
                        $deleteQueries = [
                            "DELETE FROM tb_arts_heritage_con_evidence WHERE id = ?",
                            "DELETE FROM tb_donated_paint_sculp_evidence WHERE id = ?"
                        ];
                    }
                    // SDG 12
                    else if ($sdgId == 12) {
                        $deleteQueries = [
                            "DELETE FROM tb_ethical_evidence WHERE ethical_evidence_id = ?",
                            "DELETE FROM tb_hazardous_policy_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_landfill_policy_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_min_plastics_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_min_disposables_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_service_policies_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_supplier_policies_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_sus_report_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_concessionaires_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 13
                    else if ($sdgId == 13) {
                        $deleteQueries = [
                            "DELETE FROM tb_climate_edu_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_carbon_neutral_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 14
                    else if ($sdgId == 14) {
                        $deleteQueries = [
                            "DELETE FROM tb_aquafood_policy_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_water_discharge_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_plastic_waste_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_marine_pollution_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_aquatic_prog_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 15
                    else if ($sdgId == 15) {
                        $deleteQueries = [
                            "DELETE FROM tb_flora_fauna_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_sustainable_food_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 16
                    else if ($sdgId == 16) {
                        $deleteQueries = [
                            "DELETE FROM tb_representation_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_stud_orgs WHERE id = ?",
                            "DELETE FROM tb_stakeholders_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_corruption_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_academic_policy_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_financial_data_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_expert_advice_evidence WHERE evidence_id = ?"
                        ];
                    }
                    // SDG 17
                    else if ($sdgId == 17) {
                        $deleteQueries = [
                            "DELETE FROM tb_sdg_reports_evidence WHERE evidence_id = ?",
                            "DELETE FROM tb_education_pledges_evidence WHERE evidence_id = ?"
                        ];
                    }
                    else {
                        throw new Exception("Unsupported SDG ID: " . $sdgId);
                    }

                    $debug['queries_executed'] = [];
                    foreach ($deleteQueries as $query) {
                        $deleteStmt = $conn->prepare($query);
                        $deleteStmt->bind_param("i", $fileId);
                        if ($deleteStmt->execute()) {
                            $debug['queries_executed'][] = "Success: " . $query;
                        } else {
                            $debug['queries_executed'][] = "Failed: " . $query . " - " . $deleteStmt->error;
                            throw new Exception("Failed to delete record from database.");
                        }
                        $deleteStmt->close();
                    }

                    // Only commit if file was actually deleted
                    if (isset($debug['file_deleted']) && $debug['file_deleted'] === 'Yes') {
                        $conn->commit();
                        $response['status'] = 'success';
                        $response['message'] = 'File and record deleted successfully';
                    } else {
                        throw new Exception("Database transaction successful but file deletion failed");
                    }
                } else {
                    $response['status'] = 'success';
                    $response['message'] = 'Dry run completed successfully';
                }
            } else {
                $debug['file_exists'] = 'No';
                
                // Try alternative paths for debugging
                $alternativePaths = [
                    $uploadDir . '/' . $relativePath,
                    $uploadDir . '/' . $filePath,
                    $_SERVER['DOCUMENT_ROOT'] . '/' . $filePath
                ];
                
                $debug['alternative_paths_checked'] = [];
                foreach ($alternativePaths as $index => $path) {
                    $debug['alternative_paths_checked'][$index] = [
                        'path' => $path,
                        'exists' => file_exists($path) ? 'Yes' : 'No'
                    ];
                }
                
                throw new Exception("File not found: " . $fullPath);
            }
        } else {
            throw new Exception("File record not found in the database.");
        }

    } catch (Exception $e) {
        $conn->rollback();
        $response['status'] = 'error';
        $response['message'] = 'Error: ' . $e->getMessage();
    }

    // Additional debug information
    $debug['php_version'] = phpversion();
    $debug['current_dir'] = getcwd();
    $debug['document_root'] = $_SERVER['DOCUMENT_ROOT'];
    
    if (function_exists('get_current_user')) {
        $debug['script_owner'] = get_current_user();
    }
    
    $debug['script_permissions'] = substr(sprintf('%o', fileperms(__FILE__)), -4);
    
    $response['debug'] = $debug;
} else {
    $response['message'] = 'No file ID provided';
}

echo json_encode($response);
exit;