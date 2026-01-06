<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

require_once('../../process/server/conn.php');

if (isset($_GET['id'])) {
    $fileID = intval($_GET['id']);
    $sdgID = isset($_GET['sdg']) ? intval($_GET['sdg']) : null;
    
    // Initialize variables
    $filePath = null;
    $fileName = null;
    
    // Get the file path based on SDG ID
    if ($sdgID) {
        switch ($sdgID) {
            case 1:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_evidence_admission_studs_', evidences_ID) as unique_id FROM tb_evidence_admission_studs WHERE evidences_ID = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_admit_studs_evidence_', evidences_ID) as unique_id FROM tb_admit_studs_evidence WHERE evidences_ID = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            case 2:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_sustainable_evidence_', evidence_ID) as unique_id FROM tb_sustainable_evidence WHERE evidence_ID = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $fileID);
                break;
            case 3:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_smoke_vape_evidence_', evidences_ID) as unique_id FROM tb_smoke_vape_evidence WHERE evidences_ID = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $fileID);
                break;
            case 4:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_grads_evidence_', id) as unique_id FROM tb_grads_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_lifelong_access_policy_evidence_', id) as unique_id FROM tb_lifelong_access_policy_evidence WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            case 5:
                $sql = "SELECT memo_file_path AS evidence_file_path, memo_file_name, CONCAT('tb_vawc_desk_officer_memo_', id) as unique_id FROM tb_vawc_desk_officer_memo WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_tracking_measures_evidence_', id) as unique_id FROM tb_tracking_measures_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_tracking_measures_emp_evidence_', id) as unique_id FROM tb_tracking_measures_emp_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_evidence_policy_women_', evidence_id) as unique_id FROM tb_evidence_policy_women WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_women_app_under_subject_evidence_', id) as unique_id FROM tb_women_app_under_subject_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_senior_female_evidence_', sen_acad_evidence_id) as unique_id FROM tb_senior_female_evidence WHERE sen_acad_evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_proportion_female_grads_evidence_', id) as unique_id FROM tb_proportion_female_grads_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_proportion_applicants_grads_evidence_', id) as unique_id FROM tb_proportion_applicants_grads_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_female_grad_evidence_', evidence_id) as unique_id FROM tb_female_grad_evidence WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_policy_non_dis_women_evidence_', evidence_id) as unique_id FROM tb_policy_non_dis_women_evidence WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_non_discrimation_trans_evidence_', evidence_id) as unique_id FROM tb_non_discrimation_trans_evidence WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_maternity_paternity_evidence_', id) as unique_id FROM tb_maternity_paternity_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_leave_statistics_evidence_', id) as unique_id FROM tb_leave_statistics_evidence WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_policies_report_discrimination_evidence_', evidence_id) as unique_id FROM tb_policies_report_discrimination_evidence WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_gad_focal_evidence_', id) as unique_id FROM tb_gad_focal_evidence WHERE id = ?
                       UNION ALL
                       SELECT memo_file_path AS evidence_file_path, memo_file_name AS evidence_file_name, CONCAT('tb_gad_fps_memo_', fps_memo_id) as unique_id FROM tb_gad_fps_memo WHERE fps_memo_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_gad_plan_evidence_', evidence_id) as unique_id FROM tb_gad_plan_evidence WHERE evidence_id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_gad_accomplishment_report_', id) as unique_id FROM tb_gad_accomplishment_report WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_libray_resources_evidence_', id) as unique_id FROM tb_libray_resources_evidence WHERE id = ? 
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_evidence_courses_gender_perspective_', id) as unique_id FROM tb_evidence_courses_gender_perspective WHERE id = ?
                       UNION ALL
                       SELECT evidence_file_path, evidence_file_name, CONCAT('tb_ppa_extension_evidence_', extension_id) as unique_id FROM tb_ppa_extension_evidence WHERE extension_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiiiiiiiiiiiiiiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, 
                $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 6:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_water_conscious_planting_evidence_', water_conscious_evi_id) as unique_id FROM tb_water_conscious_planting_evidence WHERE water_conscious_evi_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_plants_campus_evidence_', id) as unique_id FROM tb_plants_campus_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_irrigation_campus_evidence_', irrigation_campus_evi_id) as unique_id FROM tb_irrigation_campus_evidence WHERE irrigation_campus_evi_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iii", $fileID, $fileID, $fileID);
                break;
            case 7:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_emp_renovation_evidence_', evidence_id) as unique_id FROM tb_emp_renovation_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_efficiency_upgrade_evidence_', evidence_id) as unique_id FROM tb_efficiency_upgrade_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_divestment_evidence_', evidence_id) as unique_id FROM tb_divestment_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_vehicle_evidence_', evidence_id) as unique_id FROM tb_vehicle_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_security_report_evidence_', evidence_id) as unique_id FROM tb_security_report_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_renewable_pledge_evidence_', evidence_id) as unique_id FROM tb_renewable_pledge_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 8:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_emp_discrimination_evidence_', evidence_id) as unique_id FROM tb_emp_discrimination_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_emp_slavery_evidence_', evidence_id) as unique_id FROM tb_emp_slavery_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_emp_rights_evidence_', evidence_id) as unique_id FROM tb_emp_rights_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_emp_policy_evidence_', evidence_id) as unique_id FROM tb_emp_policy_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_appeal_evedence_', evidence_id) as unique_id FROM tb_appeal_evedence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_portion_emp_secure_contracts_evidence_', evidence_id) as unique_id FROM tb_portion_emp_secure_contracts_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_extension_ppa_evidence_', evidence_id) as unique_id FROM tb_extension_ppa_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_employment_union_evidence_', id) as unique_id FROM tb_employment_union_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_track_pay_gender_evidence_', id) as unique_id FROM tb_track_pay_gender_evidence WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 9:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_number_campus_spinoff_evidence_', id) as unique_id FROM tb_number_campus_spinoff_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_research_industry_commerce_evidence_', id) as unique_id FROM tb_research_industry_commerce_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_community_evidence_', com_evidence_id) as unique_id FROM tb_community_evidence WHERE com_evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iii", $fileID, $fileID, $fileID);
                break;
            case 10:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_discriminatory_evidence_', evidence_id) as unique_id FROM tb_discriminatory_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_anti_evidence_', evidence_id) as unique_id FROM tb_anti_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_facility_evidence_', evidence_id) as unique_id FROM tb_facility_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_disability_evidence_', evidence_id) as unique_id FROM tb_disability_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_student_applicant_evidence_', id) as unique_id FROM tb_student_applicant_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_job_applicant_evidence_', id) as unique_id FROM tb_job_applicant_evidence WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 11:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_arts_heritage_con_evidence_', id) as unique_id FROM tb_arts_heritage_con_evidence WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_donated_paint_sculp_evidence_', id) as unique_id FROM tb_donated_paint_sculp_evidence WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            case 12:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_ethical_evidence_', ethical_evidence_id) as unique_id FROM tb_ethical_evidence WHERE ethical_evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_hazardous_policy_evidence_', evidence_id) as unique_id FROM tb_hazardous_policy_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_landfill_policy_evidence_', evidence_id) as unique_id FROM tb_landfill_policy_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_min_plastics_evidence_', evidence_id) as unique_id FROM tb_min_plastics_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_min_disposables_evidence_', evidence_id) as unique_id FROM tb_min_disposables_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_service_policies_evidence_', evidence_id) as unique_id FROM tb_service_policies_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_supplier_policies_evidence_', evidence_id) as unique_id FROM tb_supplier_policies_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_sus_report_evidence_', evidence_id) as unique_id FROM tb_sus_report_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_concessionaires_evidence_', evidence_id) as unique_id FROM tb_concessionaires_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 13:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_climate_edu_evidence_', evidence_id) as unique_id FROM tb_climate_edu_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_carbon_neutral_evidence_', evidence_id) as unique_id FROM tb_carbon_neutral_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            case 14:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_aquafood_policy_evidence_', evidence_id) as unique_id FROM tb_aquafood_policy_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_water_discharge_evidence_', evidence_id) as unique_id FROM tb_water_discharge_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_plastic_waste_evidence_', evidence_id) as unique_id FROM tb_plastic_waste_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_marine_pollution_evidence_', evidence_id) as unique_id FROM tb_marine_pollution_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_aquatic_prog_evidence_', evidence_id) as unique_id FROM tb_aquatic_prog_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiii", $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 15:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_flora_fauna_evidence_', evidence_id) as unique_id FROM tb_flora_fauna_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_sustainable_food_evidence_', evidence_id) as unique_id FROM tb_sustainable_food_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            case 16:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_representation_evidence_', evidence_id) as unique_id FROM tb_representation_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_stud_orgs_', id) as unique_id FROM tb_stud_orgs WHERE id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_stakeholders_evidence_', evidence_id) as unique_id FROM tb_stakeholders_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_corruption_evidence_', evidence_id) as unique_id FROM tb_corruption_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_academic_policy_evidence_', evidence_id) as unique_id FROM tb_academic_policy_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_financial_data_evidence_', evidence_id) as unique_id FROM tb_financial_data_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_expert_advice_evidence_', evidence_id) as unique_id FROM tb_expert_advice_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiiiiii", $fileID, $fileID, $fileID, $fileID, $fileID, $fileID, $fileID);
                break;
            case 17:
                $sql = "SELECT evidence_file_path, evidence_file_name, CONCAT('tb_sdg_reports_evidence_', evidence_id) as unique_id FROM tb_sdg_reports_evidence WHERE evidence_id = ?
                        UNION ALL
                        SELECT evidence_file_path, evidence_file_name, CONCAT('tb_education_pledges_evidence_', evidence_id) as unique_id FROM tb_education_pledges_evidence WHERE evidence_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $fileID, $fileID);
                break;
            default:
                $sql = "SELECT memo_file_path, memo_file_name, CONCAT('tb_vawc_desk_officer_memo_', id) as unique_id FROM tb_vawc_desk_officer_memo WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $fileID);
                break;
        }
        
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                // Get the file path and name from the database
                $dbPath = $row[array_keys($row)[0]]; // Get the file path from database
                $fileName = $row[array_keys($row)[1]]; // Get the file name
                
                // Construct the path relative to the current script location
                $filePath = dirname(dirname(__DIR__)) . '/process/' . $dbPath;
                
                // Normalize the path (remove any duplicate slashes, resolve .. etc)
                $filePath = realpath($filePath);
            }
        }
    }
    
    if ($filePath && file_exists($filePath)) {
        $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        // Define content types
        $contentTypes = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        // Set content type
        $contentType = isset($contentTypes[$fileExtension]) 
            ? $contentTypes[$fileExtension] 
            : 'application/octet-stream';
        
        // Clear any output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Set headers
        header('Content-Type: ' . $contentType);
        
        // Determine if file should be viewed inline or downloaded
        $viewableExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        if (in_array($fileExtension, $viewableExtensions)) {
            header('Content-Disposition: inline; filename="' . basename($fileName) . '"');
        } else {
            header('Content-Disposition: attachment; filename="' . basename($fileName) . '"');
        }
        
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: public, must-revalidate, max-age=0');
        header('Pragma: public');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        
        readfile($filePath);
        exit;
    } else {
        // Add debugging information
        echo "File not found. Details:<br>";
        echo "Attempted path: " . htmlspecialchars($filePath) . "<br>";
        echo "Database path: " . htmlspecialchars($dbPath ?? 'not set') . "<br>";
        echo "Current directory: " . htmlspecialchars(getcwd()) . "<br>";
        echo "Script directory: " . htmlspecialchars(dirname(__FILE__)) . "<br>";
        
        // Check if the process directory exists
        $processDir = dirname(dirname(__DIR__)) . '/process';
        echo "Process directory exists: " . (is_dir($processDir) ? 'Yes' : 'No') . "<br>";
        echo "Process directory path: " . htmlspecialchars($processDir) . "<br>";
        
        // If directory exists, check if it's readable
        if (is_dir($processDir)) {
            echo "Process directory is readable: " . (is_readable($processDir) ? 'Yes' : 'No') . "<br>";
        }
    }
} else {
    http_response_code(400);
    echo "Invalid request";
}