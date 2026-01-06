<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) || !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $year = $_POST['year'] ?? "";
    
    $apr_serve_count = $_POST['apr_serve_count'] ?? 0;
    $vehicle_description = $_POST['vehicle_description'] ?? [];
    $vehicle_category = $_POST['vehicle_category'] ?? [];
    $january = $_POST['january'] ?? 0;
    $february = $_POST['february'] ?? 0;
    $march = $_POST['march'] ?? 0;
    $april = $_POST['april'] ?? 0;
    $may = $_POST['may'] ?? 0;
    $june = $_POST['june'] ?? 0;
    $july = $_POST['july'] ?? 0;
    $august = $_POST['august'] ?? 0;
    $september = $_POST['september'] ?? 0;
    $october = $_POST['october'] ?? 0;
    $november = $_POST['november'] ?? 0;
    $december = $_POST['december'] ?? 0;

    $fuel_vehicle_description = $_POST['fuel_vehicle_description'] ?? [];
    $fuel_vehicle_category = $_POST['fuel_vehicle_category'] ?? [];
    $fuel_january = $_POST['fuel_january'] ?? 0;
    $fuel_february = $_POST['fuel_february'] ?? 0;
    $fuel_march = $_POST['fuel_march'] ?? 0;
    $fuel_april = $_POST['fuel_april'] ?? 0;
    $fuel_may = $_POST['fuel_may'] ?? 0;
    $fuel_june = $_POST['fuel_june'] ?? 0;
    $fuel_july = $_POST['fuel_july'] ?? 0;
    $fuel_august = $_POST['fuel_august'] ?? 0;
    $fuel_september = $_POST['fuel_september'] ?? 0;
    $fuel_october = $_POST['fuel_october'] ?? 0;
    $fuel_november = $_POST['fuel_november'] ?? 0;
    $fuel_december = $_POST['fuel_december'] ?? 0;

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    $uploadedFiles1 = isset($_FILES['evidence1']) ? $_FILES['evidence1'] : null;

    $percent_fuel_consumption = 0;
    
    // Calculate total fuel consumption using array_sum
    $fuel_months = [
        $fuel_january, $fuel_february, $fuel_march, $fuel_april,
        $fuel_may, $fuel_june, $fuel_july, $fuel_august,
        $fuel_september, $fuel_october, $fuel_november, $fuel_december
    ];
    $total_fuel = array_sum($fuel_months);
    
    // Calculate total energy consumption using array_sum
    $energy_months = [
        $january, $february, $march, $april,
        $may, $june, $july, $august,
        $september, $october, $november, $december
    ];
    $total_energy = array_sum($energy_months);
    
    // Calculate percentage if total energy is not zero
    if ($total_energy > 0) {
        $percent_fuel_consumption = ($total_fuel / $total_energy) * 100;
    }

    $private_january = $_POST['private_january'] ?? 0;
    $private_february = $_POST['private_february'] ?? 0;
    $private_march = $_POST['private_march'] ?? 0;
    $private_april = $_POST['private_april'] ?? 0;
    $private_may = $_POST['private_may'] ?? 0;
    $private_june = $_POST['private_june'] ?? 0;
    $private_july = $_POST['private_july'] ?? 0;
    $private_august = $_POST['private_august'] ?? 0;
    $private_september = $_POST['private_september'] ?? 0;
    $private_october = $_POST['private_october'] ?? 0;
    $private_november = $_POST['private_november'] ?? 0;
    $private_december = $_POST['private_december'] ?? 0;
    
    $office_role = $_SESSION['office_role'];
    
    $sdg_id = 7;
    $indicator_id = 46;
    
    $campus = $_SESSION['campus'];
    $office_role = $_SESSION['office_role'];
    $year = $_POST['year'] ?? "";
    
    if (empty($year)) { throw new Exception('Year is required'); }
    
    $apr_serve_count = $_POST['apr_serve_count'] ?? 0;
    $vehicle_description = $_POST['vehicle_description'] ?? [];
    $vehicle_category = $_POST['vehicle_category'] ?? [];
    $january = $_POST['january'] ?? 0;
    $february = $_POST['february'] ?? 0;
    $march = $_POST['march'] ?? 0;
    $april = $_POST['april'] ?? 0;
    $may = $_POST['may'] ?? 0;
    $june = $_POST['june'] ?? 0;
    $july = $_POST['july'] ?? 0;
    $august = $_POST['august'] ?? 0;
    $september = $_POST['september'] ?? 0;
    $october = $_POST['october'] ?? 0;
    $november = $_POST['november'] ?? 0;
    $december = $_POST['december'] ?? 0;

    $fuel_vehicle_description = $_POST['fuel_vehicle_description'] ?? [];
    $fuel_vehicle_category = $_POST['fuel_vehicle_category'] ?? [];
    $fuel_january = $_POST['fuel_january'] ?? 0;
    $fuel_february = $_POST['fuel_february'] ?? 0;
    $fuel_march = $_POST['fuel_march'] ?? 0;
    $fuel_april = $_POST['fuel_april'] ?? 0;
    $fuel_may = $_POST['fuel_may'] ?? 0;
    $fuel_june = $_POST['fuel_june'] ?? 0;
    $fuel_july = $_POST['fuel_july'] ?? 0;
    $fuel_august = $_POST['fuel_august'] ?? 0;
    $fuel_september = $_POST['fuel_september'] ?? 0;
    $fuel_october = $_POST['fuel_october'] ?? 0;
    $fuel_november = $_POST['fuel_november'] ?? 0;
    $fuel_december = $_POST['fuel_december'] ?? 0;

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    $uploadedFiles1 = isset($_FILES['evidence1']) ? $_FILES['evidence1'] : null;

    $percent_fuel_consumption = 0;
    
    // Calculate total fuel consumption using array_sum
    $fuel_months = [
        $fuel_january, $fuel_february, $fuel_march, $fuel_april,
        $fuel_may, $fuel_june, $fuel_july, $fuel_august,
        $fuel_september, $fuel_october, $fuel_november, $fuel_december
    ];
    $total_fuel = array_sum($fuel_months);
    
    // Calculate total energy consumption using array_sum
    $energy_months = [
        $january, $february, $march, $april,
        $may, $june, $july, $august,
        $september, $october, $november, $december
    ];
    $total_energy = array_sum($energy_months);
    
    // Calculate percentage if total energy is not zero
    if ($total_energy > 0) {
        $percent_fuel_consumption = ($total_fuel / $total_energy) * 100;
    }

    $private_january = $_POST['private_january'] ?? 0;
    $private_february = $_POST['private_february'] ?? 0;
    $private_march = $_POST['private_march'] ?? 0;
    $private_april = $_POST['private_april'] ?? 0;
    $private_may = $_POST['private_may'] ?? 0;
    $private_june = $_POST['private_june'] ?? 0;
    $private_july = $_POST['private_july'] ?? 0;
    $private_august = $_POST['private_august'] ?? 0;
    $private_september = $_POST['private_september'] ?? 0;
    $private_october = $_POST['private_october'] ?? 0;
    $private_november = $_POST['private_november'] ?? 0;
    $private_december = $_POST['private_december'] ?? 0;
    
    $sdg_id = 7;
    $indicator_id = 46;
    
        $conn->begin_transaction();
    
    try {
        $sqlCount = "INSERT INTO tb_campus_owned_vehicle_count (total_vehicles, created_year, campus) VALUES (?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Failed to prepare count statement: " . $conn->error);
        }
        $stmtCount->bind_param("iss", $apr_serve_count, $year, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_campus_owned_vehicle_count: " . $stmtCount->error);
        }
        $owned_vehicle_id = $conn->insert_id;
        
        $sqlOwnedVehicle = "INSERT INTO tb_campus_owned_vehicle (owned_vehicle_id, january, february, march, april, may, june, july, august, 
        september, october, november, december, vehicle_desc, vehicle_category, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtOwnedVehicle = $conn->prepare($sqlOwnedVehicle);
        if (!$stmtOwnedVehicle) {
            throw new Exception("Failed to prepare owned vehicle statement: " . $conn->error);
        }
        
        foreach ($vehicle_description as $index => $vehicleDesc) {
            $vehicleCategory = $vehicle_category[$index];
            $janOwned = isset($january[$index]) ? $january[$index] : 0;
            $febOwned = isset($february[$index]) ? $february[$index] : 0;
            $marOwned = isset($march[$index]) ? $march[$index] : 0;
            $aprOwned = isset($april[$index]) ? $april[$index] : 0;
            $mayOwned = isset($may[$index]) ? $may[$index] : 0;
            $junOwned = isset($june[$index]) ? $june[$index] : 0;
            $julOwned = isset($july[$index]) ? $july[$index] : 0;
            $augOwned = isset($august[$index]) ? $august[$index] : 0;
            $sepOwned = isset($september[$index]) ? $september[$index] : 0;
            $octOwned = isset($october[$index]) ? $october[$index] : 0;
            $novOwned = isset($november[$index]) ? $november[$index] : 0;
            $decOwned = isset($december[$index]) ? $december[$index] : 0;
            $stmtOwnedVehicle->bind_param("iiiiiiiiiiiiissss", $owned_vehicle_id, $janOwned, $febOwned, $marOwned, $aprOwned, $mayOwned, $junOwned, $julOwned, 
            $augOwned, $sepOwned, $octOwned, $novOwned, $decOwned, $vehicleDesc, $vehicleCategory, $year, $campus);
            if (!$stmtOwnedVehicle->execute()) {
                throw new Exception("Error inserting into tb_campus_owned_vehicle: " . $stmtOwnedVehicle->error);
            }
        }
        $stmtOwnedVehicle->close();

        $sqlFuelCount = "INSERT INTO tb_fuel_consumption (january, february, march, april, may, june, july, august, september, october, november, december, 
        vehicle_desc, vehicle_category, percentage, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtFuelCount = $conn->prepare($sqlFuelCount);
        if (!$stmtFuelCount) {
            throw new Exception("Failed to prepare fuel count statement: " . $conn->error);
        }

        foreach ($fuel_vehicle_description as $index => $fuelVehicleDesc) {
            $fuelVehicleCategory = $fuel_vehicle_category[$index];
            $fuelJan = isset($fuel_january[$index]) ? $fuel_january[$index] : 0;
            $fuelFeb = isset($fuel_february[$index]) ? $fuel_february[$index] : 0;
            $fuelMar = isset($fuel_march[$index]) ? $fuel_march[$index] : 0;
            $fuelApr = isset($fuel_april[$index]) ? $fuel_april[$index] : 0;
            $fuelMay = isset($fuel_may[$index]) ? $fuel_may[$index] : 0;
            $fuelJun = isset($fuel_june[$index]) ? $fuel_june[$index] : 0;
            $fuelJul = isset($fuel_july[$index]) ? $fuel_july[$index] : 0;
            $fuelAug = isset($fuel_august[$index]) ? $fuel_august[$index] : 0;
            $fuelSep = isset($fuel_september[$index]) ? $fuel_september[$index] : 0;
            $fuelOct = isset($fuel_october[$index]) ? $fuel_october[$index] : 0;
            $fuelNov = isset($fuel_november[$index]) ? $fuel_november[$index] : 0;
            $fuelDec = isset($fuel_december[$index]) ? $fuel_december[$index] : 0;
            $fuelPercent = isset($percent_fuel_consumption[$index]) ? $percent_fuel_consumption[$index] : 0;
            $stmtFuelCount->bind_param("iiiiiiiiiiiissdss", $fuelJan, $fuelFeb, $fuelMar, $fuelApr, $fuelMay, $fuelJun, $fuelJul, $fuelAug, $fuelSep, $fuelOct, 
            $fuelNov, $fuelDec, $fuelVehicleDesc, $fuelVehicleCategory, $fuelPercent, $year, $campus);
            if (!$stmtFuelCount->execute()) {
                throw new Exception("Error inserting into tb_fuel_consumption: " . $stmtFuelCount->error);
            }
        }
        $stmtFuelCount->close();
        
        // Handle file uploads if they exist
        if (!empty($_FILES['evidence']['name'][0])) {
            $uploadDir = 'upload/sdg7_upload/';
            $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
            
            foreach ($_FILES['evidence']['name'] as $key => $filename) {
                if ($_FILES['evidence']['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_vehicle_evidence_{$owned_vehicle_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_vehicle_evidence_{$owned_vehicle_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($_FILES['evidence']['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_vehicle_evidence (owned_vehicle_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                    }
                    $stmtEvidence->bind_param("issss", $owned_vehicle_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                    }
                    $stmtEvidence->close();
                } else {
                    throw new Exception("Error uploading file {$filename}: " . $_FILES['evidence']['error'][$key]);
                }
            }
        }

        $sqlPrivate = "INSERT INTO tb_private_vehicles (january, february, march, april, may, june, july, august, september, october, november, december, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtPrivate = $conn->prepare($sqlPrivate);
        if (!$stmtPrivate) {
            throw new Exception("Failed to prepare private vehicles statement: " . $conn->error);
        }
        $stmtPrivate->bind_param("iiiiiiiiiiiiss", $private_january, $private_february, $private_march, $private_april, $private_may, $private_june, $private_july, $private_august, $private_september, $private_october, $private_november, $private_december, $year, $campus);
        if (!$stmtPrivate->execute()) {
            throw new Exception("Error inserting into tb_private_vehicles: " . $stmtPrivate->error);
        }
        $stmtPrivate->close();

        // Handle second set of file uploads if they exist
        if (!empty($_FILES['evidence1']['name'][0])) {
            $uploadDir = 'upload/sdg7_upload/';
            $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
            
            foreach ($_FILES['evidence1']['name'] as $key => $filename) {
                if ($_FILES['evidence1']['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with timestamp
                    $uniqueFilename = "tb_security_report_evidence_" . time() . "_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_security_report_evidence_" . time() . "_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($_FILES['evidence1']['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $sqlEvidence1 = "INSERT INTO tb_security_report_evidence (evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?)";  
                    $stmtEvidence1 = $conn->prepare($sqlEvidence1);
                    if (!$stmtEvidence1) {
                        throw new Exception("Failed to prepare evidence1 statement: " . $conn->error);
                    }
                    $stmtEvidence1->bind_param("ssss", $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence1->execute()) {
                        throw new Exception("Error inserting evidence1 file: " . $stmtEvidence1->error);
                    }
                    $stmtEvidence1->close();
                } else {
                    throw new Exception("Error uploading file {$filename}: " . $_FILES['evidence1']['error'][$key]);
                }
            }
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
                         LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                         SET ts.isSubmitted = 1
                         WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Failed to prepare update office statement: " . $conn->error);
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
            $desc = "Submitted data for SDG 7.3.2.2 - Energy from fossil fuel (Vehicle fuel consumption) for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.3.2.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
    } catch (Exception $e) {
        if (isset($conn) && $conn->connect_errno === 0) { $conn->rollback(); }
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
    } finally {
        if (isset($conn)) { $conn->close(); }
    }
}