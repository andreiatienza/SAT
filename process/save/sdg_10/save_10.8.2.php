<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: /unauthorized');
    exit();
}

$office_role = $_SESSION['office_role'];
$campus = $_SESSION['campus'];

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $year = $_POST['year'] ?? "";

    // Student applicants tracking
    $lowIncomeMaleStudentApplicants = (int) ($_POST['male_low_income_student_applicants'] ?? 0);
    $lowIncomeFemaleStudentApplicants = (int) ($_POST['female_low_income_student_applicants'] ?? 0);
    $totalLowIncomeStudentApplicants = $lowIncomeMaleStudentApplicants + $lowIncomeFemaleStudentApplicants;

    $lgbtqiaMaleStudentApplicants = (int) ($_POST['male_lgbtqia_income_student_applicants'] ?? 0);
    $lgbtqiaFemaleStudentApplicants = (int) ($_POST['female_lgbtqia_income_student_applicants'] ?? 0);
    $totalLgbtqiaStudentApplicants = $lgbtqiaMaleStudentApplicants + $lgbtqiaFemaleStudentApplicants;

    $refugeeMaleStudentApplicants = (int) ($_POST['male_refugee'] ?? 0);
    $refugeeFemaleStudentApplicants = (int) ($_POST['female_refugee'] ?? 0);
    $totalRefugeeStudentApplicants = $refugeeMaleStudentApplicants + $refugeeFemaleStudentApplicants;

    $disabledMaleStudentApplicants = (int) ($_POST['male_disabled'] ?? 0);
    $disabledFemaleStudentApplicants = (int) ($_POST['female_disabled'] ?? 0);
    $totalDisabledStudentApplicants = $disabledMaleStudentApplicants + $disabledFemaleStudentApplicants;

    $soloParentMaleStudentApplicants = (int) ($_POST['male_solo_parent'] ?? 0);
    $soloParentFemaleStudentApplicants = (int) ($_POST['female_solo_parent'] ?? 0);
    $totalSoloParentStudentApplicants = $soloParentMaleStudentApplicants + $soloParentFemaleStudentApplicants;

    $indigenousMaleStudentApplicants = (int) ($_POST['male_indigenous'] ?? 0);
    $indigenousFemaleStudentApplicants = (int) ($_POST['female_indigenous'] ?? 0);
    $totalIndigenousStudentApplicants = $indigenousMaleStudentApplicants + $indigenousFemaleStudentApplicants;

    $totalStudentApplicants = $totalLowIncomeStudentApplicants + $totalLgbtqiaStudentApplicants + 
    $totalRefugeeStudentApplicants + $totalDisabledStudentApplicants + $totalSoloParentStudentApplicants + 
    $totalIndigenousStudentApplicants;

    $percentLowIncomeStudentApplicants = $totalStudentApplicants > 0 ? ($totalLowIncomeStudentApplicants / $totalStudentApplicants) * 100 : 0;
    $percentLgbtqiaStudentApplicants = $totalStudentApplicants > 0 ? ($totalLgbtqiaStudentApplicants / $totalStudentApplicants) * 100 : 0;
    $percentRefugeeStudentApplicants = $totalStudentApplicants > 0 ? ($totalRefugeeStudentApplicants / $totalStudentApplicants) * 100 : 0;
    $percentDisabledStudentApplicants = $totalStudentApplicants > 0 ? ($totalDisabledStudentApplicants / $totalStudentApplicants) * 100 : 0;
    $percentSoloParentStudentApplicants = $totalStudentApplicants > 0 ? ($totalSoloParentStudentApplicants / $totalStudentApplicants) * 100 : 0;
    $percentIndigenousStudentApplicants = $totalStudentApplicants > 0 ? ($totalIndigenousStudentApplicants / $totalStudentApplicants) * 100 : 0;

    // Job applicants tracking
    $lowIncomeMaleJobApplicants = (int) ($_POST['low_income_male_job_applicants'] ?? 0);
    $lowIncomeFemaleJobApplicants = (int) ($_POST['low_income_female_job_applicants'] ?? 0);
    $totalLowIncomeJobApplicants = $lowIncomeMaleJobApplicants + $lowIncomeFemaleJobApplicants;

    $lgbtqiaMaleJobApplicants = (int) ($_POST['lgbtqia_male_job_applicants'] ?? 0);
    $lgbtqiaFemaleJobApplicants = (int) ($_POST['lgbtqia_female_job_applicants'] ?? 0);
    $totalLgbtqiaJobApplicants = $lgbtqiaMaleJobApplicants + $lgbtqiaFemaleJobApplicants;   

    $refugeeMaleJobApplicants = (int) ($_POST['refugee_male_job_applicants'] ?? 0);
    $refugeeFemaleJobApplicants = (int) ($_POST['refugee_female_job_applicants'] ?? 0);
    $totalRefugeeJobApplicants = $refugeeMaleJobApplicants + $refugeeFemaleJobApplicants;

    $disabledMaleJobApplicants = (int) ($_POST['disabled_male_job_applicants'] ?? 0);
    $disabledFemaleJobApplicants = (int) ($_POST['disabled_female_job_applicants'] ?? 0);
    $totalDisabledJobApplicants = $disabledMaleJobApplicants + $disabledFemaleJobApplicants;

    $soloParentMaleJobApplicants = (int) ($_POST['solo_parent_male_job_applicants'] ?? 0);
    $soloParentFemaleJobApplicants = (int) ($_POST['solo_parent_female_job_applicants'] ?? 0);
    $totalSoloParentJobApplicants = $soloParentMaleJobApplicants + $soloParentFemaleJobApplicants;

    $indigenousMaleJobApplicants = (int) ($_POST['indigenous_male_job_applicants'] ?? 0);
    $indigenousFemaleJobApplicants = (int) ($_POST['indigenous_female_job_applicants'] ?? 0);
    $totalIndigenousJobApplicants = $indigenousMaleJobApplicants + $indigenousFemaleJobApplicants;

    $totalJobApplicants = $totalLowIncomeJobApplicants + $totalLgbtqiaJobApplicants + $totalRefugeeJobApplicants + 
    $totalDisabledJobApplicants + $totalSoloParentJobApplicants + $totalIndigenousJobApplicants;

    $percentLowIncomeJobApplicants = $totalJobApplicants > 0 ? ($totalLowIncomeJobApplicants / $totalJobApplicants) * 100 : 0;
    $percentLgbtqiaJobApplicants = $totalJobApplicants > 0 ? ($totalLgbtqiaJobApplicants / $totalJobApplicants) * 100 : 0;
    $percentRefugeeJobApplicants = $totalJobApplicants > 0 ? ($totalRefugeeJobApplicants / $totalJobApplicants) * 100 : 0;
    $percentDisabledJobApplicants = $totalJobApplicants > 0 ? ($totalDisabledJobApplicants / $totalJobApplicants) * 100 : 0;
    $percentSoloParentJobApplicants = $totalJobApplicants > 0 ? ($totalSoloParentJobApplicants / $totalJobApplicants) * 100 : 0;
    $percentIndigenousJobApplicants = $totalJobApplicants > 0 ? ($totalIndigenousJobApplicants / $totalJobApplicants) * 100 : 0;

    $evidence1 = isset($_FILES['evidence1']) ? $_FILES['evidence1'] : null;
    $evidence2 = isset($_FILES['evidence2']) ? $_FILES['evidence2'] : null;

    $uploadDir = 'upload/sdg10_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

    $conn->begin_transaction();

    try {
        // Insert student applicants data
        $sqlStudentApplicants = "INSERT INTO tb_student_applicant (low_income_male, low_income_female, total_low_income, 
        lgbtqia_male, lgbtqia_female, total_lgbtqia, male_refugee, female_refugee, total_refugee, male_disability, 
        female_disability, total_disability, male_solo_parent, female_solo_parent, total_solo_parent, male_indigenous, 
        female_indigenous, total_indigenous, percent_low_income, percent_lgbtqia, percent_refugee, percent_disabled, percent_child_solo_parent, 
        percent_ips, created_year, campus) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtStudentApplicants = $conn->prepare($sqlStudentApplicants);
        if (!$stmtStudentApplicants) {
            throw new Exception("Error preparing student applicants statement: " . $conn->error);
        }
        $stmtStudentApplicants->bind_param('iiiiiiiiiiiiiiiiiiddddddss', $lowIncomeMaleStudentApplicants, $lowIncomeFemaleStudentApplicants, $totalLowIncomeStudentApplicants, 
        $lgbtqiaMaleStudentApplicants, $lgbtqiaFemaleStudentApplicants, $totalLgbtqiaStudentApplicants, $refugeeMaleStudentApplicants, $refugeeFemaleStudentApplicants, 
        $totalRefugeeStudentApplicants, $disabledMaleStudentApplicants, $disabledFemaleStudentApplicants, $totalDisabledStudentApplicants, $soloParentMaleStudentApplicants, 
        $soloParentFemaleStudentApplicants, $totalSoloParentStudentApplicants, $indigenousMaleStudentApplicants, $indigenousFemaleStudentApplicants, $totalIndigenousStudentApplicants, 
        $percentLowIncomeStudentApplicants, $percentLgbtqiaStudentApplicants, $percentRefugeeStudentApplicants, $percentDisabledStudentApplicants, 
        $percentSoloParentStudentApplicants, $percentIndigenousStudentApplicants, $year, $campus);
        
        if (!$stmtStudentApplicants->execute()) {
            throw new Exception("Error inserting student applicants data: " . $stmtStudentApplicants->error);
        }
        $studentApplicantId = $conn->insert_id;

        // Handle student applicant evidence files if they exist
        if ($evidence1 && !empty($evidence1['name'][0])) {
            // Create directory if it doesn't exist
            if (!file_exists($absoluteUploadDir)) {
                mkdir($absoluteUploadDir, 0777, true);
            }

            foreach ($evidence1['name'] as $key => $filename) {
                if ($evidence1['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_student_applicant_evidence_{$studentApplicantId}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_student_applicant_evidence_{$studentApplicantId}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($evidence1['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload student applicant evidence file: $filename");
                    }

                    $sqlStudentApplicantEvidence = "INSERT INTO tb_student_applicant_evidence 
                                                  (student_app_id, evidence_file_name, evidence_file_path, created_year, campus) 
                                                  VALUES (?, ?, ?, ?, ?)";
                    $stmtStudentApplicantEvidence = $conn->prepare($sqlStudentApplicantEvidence);
                    if (!$stmtStudentApplicantEvidence) {
                        throw new Exception("Error preparing student applicant evidence statement: " . $conn->error);
                    }
                    $stmtStudentApplicantEvidence->bind_param("issss", $studentApplicantId, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtStudentApplicantEvidence->execute()) {
                        throw new Exception("Error inserting student applicant evidence data: " . $stmtStudentApplicantEvidence->error);
                    }
                } else if ($evidence1['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading student applicant evidence file {$filename}: " . $evidence1['error'][$key]);
                }
            }
        }

        // Insert job applicants data
        $sqlJobApplicants = "INSERT INTO tb_job_applicant (low_income_male, low_income_female, total_low_income, 
        lgbtqia_male, lgbtqia_female, total_lgbtqia, male_refugee, female_refugee, total_refugee, male_disability, 
        female_disability, total_disability, male_solo_parent, female_solo_parent, total_solo_parent, male_indigenous, 
        female_indigenous, total_indigenous, percent_low_income, percent_lgbtqia, percent_refugee, percent_disabled, percent_child_solo_parent, 
        percent_ips, created_year, campus) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtJobApplicants = $conn->prepare($sqlJobApplicants);
        if (!$stmtJobApplicants) {
            throw new Exception("Error preparing job applicants statement: " . $conn->error);
        }
        $stmtJobApplicants->bind_param('iiiiiiiiiiiiiiiiiiddddddss', $lowIncomeMaleJobApplicants, $lowIncomeFemaleJobApplicants, $totalLowIncomeJobApplicants, 
        $lgbtqiaMaleJobApplicants, $lgbtqiaFemaleJobApplicants, $totalLgbtqiaJobApplicants, $refugeeMaleJobApplicants, $refugeeFemaleJobApplicants, 
        $totalRefugeeJobApplicants, $disabledMaleJobApplicants, $disabledFemaleJobApplicants, $totalDisabledJobApplicants, $soloParentMaleJobApplicants, 
        $soloParentFemaleJobApplicants, $totalSoloParentJobApplicants, $indigenousMaleJobApplicants, $indigenousFemaleJobApplicants, $totalIndigenousJobApplicants, 
        $percentLowIncomeJobApplicants, $percentLgbtqiaJobApplicants, $percentRefugeeJobApplicants, $percentDisabledJobApplicants, 
        $percentSoloParentJobApplicants, $percentIndigenousJobApplicants, $year, $campus);
        
        if (!$stmtJobApplicants->execute()) {
            throw new Exception("Error inserting job applicants data: " . $stmtJobApplicants->error);
        }
        $jobApplicantId = $conn->insert_id;

        // Handle job applicant evidence files if they exist
        if ($evidence2 && !empty($evidence2['name'][0])) {
            // Create directory if it doesn't exist
            if (!file_exists($absoluteUploadDir)) {
                mkdir($absoluteUploadDir, 0777, true);
            }

            foreach ($evidence2['name'] as $key => $filename) {
                if ($evidence2['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_job_applicant_evidence_{$jobApplicantId}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_job_applicant_evidence_{$jobApplicantId}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($evidence2['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload job applicant evidence file: $filename");
                    }

                    $sqlJobApplicantEvidence = "INSERT INTO tb_job_applicant_evidence 
                                              (job_app_id, evidence_file_name, evidence_file_path, created_year, campus) 
                                              VALUES (?, ?, ?, ?, ?)";
                    $stmtJobApplicantEvidence = $conn->prepare($sqlJobApplicantEvidence);
                    if (!$stmtJobApplicantEvidence) {
                        throw new Exception("Error preparing job applicant evidence statement: " . $conn->error);
                    }
                    $stmtJobApplicantEvidence->bind_param("issss", $jobApplicantId, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtJobApplicantEvidence->execute()) {
                        throw new Exception("Error inserting job applicant evidence data: " . $stmtJobApplicantEvidence->error);
                    }
                } else if ($evidence2['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading job applicant evidence file {$filename}: " . $evidence2['error'][$key]);
                }
            }
        }

        // Update office indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                        SET ts.isSubmitted = 1
                        WHERE tso.saved_offices = ? AND tso.campus = ? 
                        AND ts.saved_indicators = '10.8.2 Access to university track underrepresented groups applications'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Error preparing update office statement: " . $conn->error);
        }
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        $conn->commit();

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 10.8.2 - Access to university track underrepresented groups applications for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '10', '10.8.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
        
        // Close statements
        if (isset($stmtStudentApplicants)) $stmtStudentApplicants->close();
        if (isset($stmtJobApplicants)) $stmtJobApplicants->close();
        if (isset($stmtStudentApplicantEvidence)) $stmtStudentApplicantEvidence->close();
        if (isset($stmtJobApplicantEvidence)) $stmtJobApplicantEvidence->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        
        // Close statements in case of error
        if (isset($stmtStudentApplicants)) $stmtStudentApplicants->close();
        if (isset($stmtJobApplicants)) $stmtJobApplicants->close();
        if (isset($stmtStudentApplicantEvidence)) $stmtStudentApplicantEvidence->close();
        if (isset($stmtJobApplicantEvidence)) $stmtJobApplicantEvidence->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}