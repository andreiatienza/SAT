<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../../process/server/conn.php');

if (isset($_GET['id'])) {
    $fileID = intval($_GET['id']);
    $sdgID = isset($_GET['sdg']) ? intval($_GET['sdg']) : 0;
    
    // Function to get file info based on SDG ID and file ID
    function getFileInfo($conn, $sdgID, $fileID) {
        // SDG 1
        if ($sdgID == 1) {
            $tables = [
                ['tb_evidence_admission_studs', 'evidences_ID', 'evidence_file_path', 'evidence_file_path'],
                ['tb_admit_studs_evidence', 'evidences_ID', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 2
        else if ($sdgID == 2) {
            $tables = [
                ['tb_sustainable_evidence', 'evidence_ID', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 3
        else if ($sdgID == 3) {
            $tables = [
                ['tb_smoke_vape_evidence', 'evidences_ID', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 4
        else if ($sdgID == 4) {
            $tables = [
                ['tb_grads_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_lifelong_access_policy_evidence', 'id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 5
        else if ($sdgID == 5) {
            $tables = [
                ['tb_vawc_desk_officer_memo', 'id', 'memo_file_path', 'memo_file_name'],
                ['tb_tracking_measures_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_tracking_measures_emp_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_evidence_policy_women', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_women_app_under_subject_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_senior_female_evidence', 'sen_acad_evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_proportion_female_grads_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_proportion_applicants_grads_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_female_grad_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_policy_non_dis_women_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_non_discrimation_trans_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_maternity_paternity_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_leave_statistics_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_policies_report_discrimination_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_gad_focal_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_gad_fps_memo', 'fps_memo_id', 'memo_file_path', 'memo_file_name'],
                ['tb_gad_plan_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_gad_accomplishment_report', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_libray_resources_evidence', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_evidence_courses_gender_perspective', 'id', 'evidence_file_path', 'evidence_file_name'],
                ['tb_ppa_extension_evidence', 'ppa_id', 'evidence_file_path', 'evidence_file_name']
            ];
        }
        // SDG 6
        else if ($sdgID == 6) {
            $tables = [
                ['tb_water_conscious_planting_evidence', 'water_conscious_evi_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_plants_campus_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_irrigation_campus_evidence', 'irrigation_campus_evi_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 7
        else if ($sdgID == 7) {
            $tables = [
                ['tb_emp_renovation_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_efficiency_upgrade_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_divestment_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_vehicle_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_security_report_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_renewable_pledge_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 8
        else if ($sdgID == 8) {
            $tables = [
                ['tb_emp_discrimination_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_emp_slavery_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_emp_rights_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_emp_policy_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_appeal_evedence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_portion_emp_secure_contracts_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_extension_ppa_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_employment_union_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_track_pay_gender_evidence', 'id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 9
        else if ($sdgID == 9) {
            $tables = [
                ['tb_number_campus_spinoff_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_research_industry_commerce_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_community_evidence', 'com_evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 10
        else if ($sdgID == 10) {
            $tables = [
                ['tb_discriminatory_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_anti_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_facility_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_disability_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 11
        else if ($sdgID == 11) {
            $tables = [
                ['tb_arts_heritage_con_evidence', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_donated_paint_sculp_evidence', 'id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 12
        else if ($sdgID == 12) {
            $tables = [
                ['tb_ethical_evidence', 'ethical_evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_hazardous_policy_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_landfill_policy_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_min_plastics_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_min_disposables_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_service_policies_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_supplier_policies_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_sus_report_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_concessionaires_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 13
        else if ($sdgID == 13) {
            $tables = [
                ['tb_climate_edu_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_carbon_neutral_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 14
        else if ($sdgID == 14) {
            $tables = [
                ['tb_aquafood_policy_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_water_discharge_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_plastic_waste_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_marine_pollution_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_aquatic_prog_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 15
        else if ($sdgID == 15) {
            $tables = [
                ['tb_flora_fauna_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_sustainable_food_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 16
        else if ($sdgID == 16) {
            $tables = [
                ['tb_representation_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_stud_orgs', 'id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_stakeholders_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_corruption_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_academic_policy_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_financial_data_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_expert_advice_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // SDG 17
        else if ($sdgID == 17) {
            $tables = [
                ['tb_sdg_reports_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path'],
                ['tb_education_pledges_evidence', 'evidence_id', 'evidence_file_path', 'evidence_file_path']
            ];
        }
        // Default case - fallback to vawc_desk_officer_memo
        else {
            $tables = [
                ['tb_vawc_desk_officer_memo', 'id', 'memo_file_path', 'memo_file_name']
            ];
        }
        
        // Try each table until we find the file
        foreach ($tables as $table) {
            $sql = "SELECT {$table[2]} AS file_path, {$table[3]} AS file_name FROM {$table[0]} WHERE {$table[1]} = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $fileID);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                return $result->fetch_assoc();
            }
        }
        
        return null;
    }
    
    // Get file info
    $fileInfo = getFileInfo($conn, $sdgID, $fileID);
    
    if ($fileInfo) {
        $filePath = dirname(dirname(__DIR__)) . '/process/' . $fileInfo['file_path'];
        
        // For SDGs where file_path and file_name are the same column (like SDG 1),
        // we need to extract the filename from the path
        if ($fileInfo['file_path'] === $fileInfo['file_name']) {
            $fileName = basename($fileInfo['file_path']);
        } else {
            $fileName = isset($fileInfo['file_name']) ? $fileInfo['file_name'] : basename($fileInfo['file_path']);
        }
        
        // Clean up the filename for download - same logic as in the display page
        // First remove the table name prefix pattern (tb_something_)
        $cleanFileName = preg_replace('/^tb_[a-z_]+_/', '', $fileName);
        // Also try to remove any remaining table-like prefixes
        $cleanFileName = preg_replace('/^[a-z_]+_/', '', $cleanFileName);
        // Remove number prefix (e.g., "18_", "38_")
        $cleanFileName = preg_replace('/^\d+_/', '', $cleanFileName);
        // Remove any trailing numbers in parentheses
        $cleanFileName = preg_replace('/\s*$$\d+$$/', '', $cleanFileName);
        
        // If filename became empty after cleanup, use original filename
        if (empty(trim($cleanFileName))) {
            $cleanFileName = $fileName;
        }
        
        // Normalize the path
        $filePath = realpath($filePath);
        
        if ($filePath && file_exists($filePath)) {
            // Get the file extension from the actual file, not from the database
            $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            // Clear any previous output that might have been sent
            if (ob_get_level()) ob_end_clean();
            
            // Set the correct content type based on file extension
            switch ($fileExtension) {
                case 'pdf':
                    header('Content-Type: application/pdf');
                    break;
                case 'xlsx':
                    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                    break;
                case 'xls':
                    header('Content-Type: application/vnd.ms-excel');
                    break;
                case 'csv':
                    header('Content-Type: text/csv');
                    break;
                case 'doc':
                    header('Content-Type: application/msword');
                    break;
                case 'docx':
                    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                    break;
                case 'ppt':
                    header('Content-Type: application/vnd.ms-powerpoint');
                    break;
                case 'pptx':
                    header('Content-Type: application/vnd.openxmlformats-officedocument.presentationml.presentation');
                    break;
                case 'jpg':
                case 'jpeg':
                    header('Content-Type: image/jpeg');
                    break;
                case 'png':
                    header('Content-Type: image/png');
                    break;
                case 'gif':
                    header('Content-Type: image/gif');
                    break;
                case 'zip':
                    header('Content-Type: application/zip');
                    break;
                case 'rar':
                    header('Content-Type: application/x-rar-compressed');
                    break;
                default:
                    header('Content-Type: application/octet-stream');
            }
            
            // Force download with the cleaned filename
            header('Content-Disposition: attachment; filename="' . basename($cleanFileName) . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: public');
            header('Expires: 0');
            
            // Output the file content
            readfile($filePath);
            exit;
        } else {
            // Debug information
            echo "File not found. Details:<br>";
            echo "Attempted path: " . htmlspecialchars($filePath) . "<br>";
            echo "Database path: " . htmlspecialchars($fileInfo['file_path']) . "<br>";
            echo "File name: " . htmlspecialchars($fileName) . "<br>";
            echo "Current directory: " . htmlspecialchars(getcwd()) . "<br>";
            
            // Check file permissions if file exists
            if (file_exists($filePath)) {
                echo "File exists but might not be readable<br>";
                echo "File permissions: " . substr(sprintf('%o', fileperms($filePath)), -4) . "<br>";
                echo "File size: " . filesize($filePath) . " bytes<br>";
            }
        }
    } else {
        echo "No file information found in database for ID: $fileID and SDG: $sdgID";
    }
} else {
    echo "Invalid request - no ID provided.";
}