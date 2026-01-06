<?php
session_start();
include '../server/conn.php';

// Assume you have a way to identify the logged-in user, e.g., their email stored in the session
$loggedInUsersrcode = $_SESSION['sr_code'];

// Step 1: Fetch the stud_ID from tb_student table
$sql_fetch_id = "SELECT stud_ID FROM tb_student WHERE sr_code = ?";
$stmt = $conn->prepare($sql_fetch_id);
$stmt->bind_param("s", $loggedInUsersrcode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
	$row = $result->fetch_assoc();
	$stud_ID = $row['stud_ID'];

	$height = $_POST['height'];
	$weight = $_POST['weight'];
	$bloodtype = $_POST['blood'];
	$disable = $_POST['disability'];
	$disable = $_POST['disability'] ?? "No";
	$proofdisable = ($disable === "No") ? "N/A" : ($_POST['med_cert'] ?? "N/A");

	$disability = $_POST['condition'] ?? []; // Get selected condition array
	$disability_list = implode(", ", $disability);

	$pwdId = ($disable === "No") ? "No" : ($_POST['pwd_id'] ?? "N0");
	$idnum = ($disable === "No") ? "N/A" : ($_POST['pwd_id_no'] ?? "N/A");
	$medtreat = $_POST['medical_treatment'];
	$currmedcon = $_POST['current_medical_condition'];

	$prob_condition = $_POST['problem'] ?? []; // Get selected condition array
	$prob_condition_list = implode(", ", $prob_condition); // Convert the array into a comma-separated string
	
	$currmedcon = $_POST['current_medical_condition'] ?? "No";
	$medspec = ($currmedcon === "No") ? "N/A" : ($_POST['med_condition_details'] ?? "N/A");
	$fammedhist = $_POST['family_medical_history'];
	$fammedhist = $_POST['family_medical_history'] ?? "No";
	$famhistspec = ($fammedhist === "No") ? "N/A" : ($_POST['family_history_details'] ?? "N/A");
	$currmedtake = $_POST['current_medications'];
	$famabuse = isset($_POST['fam_abuse']) ? $_POST['fam_abuse'] : 'N/A';
	$fam_abuse = $_POST['fam_abuse_type'] ?? []; // Get selected condition array
	$fam_abuse_list = implode(", ", $fam_abuse); // Convert the array into a comma-separated string
	$famother = isset($_POST['fam_other']) ? $_POST['fam_other'] : 'N/A';
	$famreport = isset($_POST['fam_report']) ? $_POST['fam_report'] : 'No';
	$partnerabuse = isset($_POST['partner_abuse']) ? $_POST['partner_abuse'] : 'N/A';
	$partner_abuse = $_POST['partner_abuse_type'] ?? []; // Get selected condition array
	$partner_abuse_list = implode(", ", $partner_abuse);
	$partnerother = isset($_POST['partner_other']) ? $_POST['partner_other'] : 'N/A';
	$partnerreport = isset($_POST['partner_report']) ? $_POST['partner_report'] : 'No';
	$peopleabuse = isset($_POST['people_abuse']) ? $_POST['people_abuse'] : 'N/A';
	$people_abuse = $_POST['people_abuse_type'] ?? [];
	$people_abuse_list = implode(", ", $people_abuse);
	$peopleother = isset($_POST['people_other']) ? $_POST['people_other'] : 'N/A';
	$peoplereport = isset($_POST['people_report']) ? $_POST['people_report'] : 'No';
	$peopleconfide = isset($_POST['trusted_person']) ? $_POST['trusted_person'] : 'No';
	$sexactive = $_POST['sex_active'];
	$hivStatus = isset($_POST['HIV_AIDS']) ? $_POST['HIV_AIDS'] : 'N/A';
	$hivTest = isset($_POST['HIV_test']) ? $_POST['HIV_test'] : 'N/A';
	$hivResult = isset($_POST['result']) ? $_POST['result'] : 'No';
	$testLoc = isset($_POST['test_loc']) ? $_POST['test_loc'] : 'N/A';
	$otherLoc = isset($_POST['other_loc']) ? $_POST['other_loc'] : 'N/A';
	$pregnant = $_POST['pregnant'];
	$preg_months = isset($_POST['preg_month']) ? $_POST['preg_month'] : 'N/A';
	$givebirth = $_POST['given_birth'];
	$birthtimes = isset($_POST['birth_times']) ? $_POST['birth_times'] : 'N/A';
	$pregloss = $_POST['preg_loss'];
	$impregnated = $_POST['impregnated'];
	$cutmeals = $_POST['food_security'];
	$eatless = $_POST['eating_less'];
	$hungry = $_POST['hunger'];
	$weightloss = $_POST['weight_loss'];

	// Step 2: Check if a record already exists in tb_stud_medical for this stud_ID
	$sql_check = "SELECT med_id FROM tb_stud_medical WHERE stud_ID = ?";
	$stmt = $conn->prepare($sql_check);
	$stmt->bind_param("i", $stud_ID);
	$stmt->execute();
	$result = $stmt->get_result();

	if ($result->num_rows > 0) {
		// If record exists, update it
		$sql_update = "UPDATE tb_stud_medical SET
					height = ?, weight = ?, blood_type = ?, person_with_disability = ?, disability = ?, all_disability = ?, pwd_id = ?, pwd_id_no = ?, past_med_treatment = ?,
    			    curr_med_condition = ?, condition_spec = ?, med_history = ?, history_spec = ?, curr_take_med = ?, child_adole = ?, fam_abuse = ?, type_fam = ?, fam_others = ?, fam_report = ?, partner_abuse = ?, type_partner = ?,
					partner_other = ?, partner_report = ?, people_abuse = ?, type_people = ?, people_other = ?, people_report = ?, confide = ?, sexually_active = ?, tested_hiv_aids = ?, month_tested_hiv = ?, get_hiv_result = ?,
					where_hiv_test = ?, hiv_others_specify = ?, pregnant = ?, preg_months = ?, given_birth = ?, time_given_birth = ?, pregnancy_loss = ?, impregnated = ?, cut_skip = ?, eat_less = ?, did_not_eat = ?, lose_weight = ?
				WHERE stud_ID = ?";
		$stmt = $conn->prepare($sql_update);
		$stmt->bind_param(
			"ddssssssssssssssssssssssssssssssssssssssssssi",
			$height,
			$weight,
			$bloodtype,
			$disable,
			$proofdisable,
			$disability_list,
			$pwdId,
			$idnum,
			$medtreat,
			$currmedcon,
			$medspec,
			$fammedhist,
			$famhistspec,
			$currmedtake,
			$prob_condition_list,
			$famabuse,
			$fam_abuse_list,
			$famother,
			$famreport,
			$partnerabuse,
			$partner_abuse_list,
			$partnerother,
			$partnerreport,
			$peopleabuse,
			$people_abuse_list,
			$peopleother,
			$peoplereport,
			$peopleconfide,
			$sexactive,
			$hivStatus,
			$hivTest,
			$hivResult,
			$testLoc,
			$otherLoc,
			$pregnant,
			$preg_months,
			$givebirth,
			$birthtimes,
			$pregloss,
			$impregnated,
			$cutmeals,
			$eatless,
			$hungry,
			$weightloss,
			$stud_ID
		);
		$stmt->execute();

		// Retrieve the financial record ID for use with tb_stud_worklist entries
		$medic_id = $result->fetch_assoc()['med_id'];
		echo "Data updated successfully!";
	} else {
		// If no record exists, insert a new one
		$sql_insert = "INSERT INTO tb_stud_medical (stud_ID, height, weight, blood_type, person_with_disability, disability, all_disability, pwd_id, pwd_id_no, past_med_treatment,
    	curr_med_condition, condition_spec, med_history, history_spec, curr_take_med, child_adole, fam_abuse, type_fam, fam_others, fam_report, partner_abuse, type_partner,
    	partner_other, partner_report, people_abuse, type_people, people_other, people_report, confide, sexually_active, tested_hiv_aids, month_tested_hiv, get_hiv_result,
    	where_hiv_test, hiv_others_specify, pregnant, preg_months, given_birth, time_given_birth, pregnancy_loss, impregnated, cut_skip, eat_less, did_not_eat, lose_weight)
				  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmt = $conn->prepare($sql_insert);
		$stmt->bind_param(
			"iddssssssssssssssssssssssssssssssssssssssssss",
			$stud_ID,
			$height,
			$weight,
			$bloodtype,
			$disable,
			$proofdisable,
			$disability_list,
			$pwdId,
			$idnum,
			$medtreat,
			$currmedcon,
			$medspec,
			$fammedhist,
			$famhistspec,
			$currmedtake,
			$prob_condition_list,
			$famabuse,
			$fam_abuse_list,
			$famother,
			$famreport,
			$partnerabuse,
			$partner_abuse_list,
			$partnerother,
			$partnerreport,
			$peopleabuse,
			$people_abuse_list,
			$peopleother,
			$peoplereport,
			$peopleconfide,
			$sexactive,
			$hivStatus,
			$hivTest,
			$hivResult,
			$testLoc,
			$otherLoc,
			$pregnant,
			$preg_months,
			$givebirth,
			$birthtimes,
			$pregloss,
			$impregnated,
			$cutmeals,
			$eatless,
			$hungry,
			$weightloss
		);
		$stmt->execute();

		// Get the last inserted ID
		$medic_id = $conn->insert_id;
		echo "Data inserted successfully!";
	}

	// Insert/update tb_stud_medcondition entries
	if (isset($_POST['condition_num'])) {
		$condition_num = $_POST['condition_num'];
		$condition_names = $_POST['condition_name'];
		$age = $_POST['age'];
		$year = $_POST['year'];
		$hospital_clinic = $_POST['hospital_clinic'];
		$status = $_POST['status'];

		// Fetch existing records for this med_id
		$existing_records = [];
		$sql_select = "SELECT condition_num FROM tb_stud_medcondition WHERE med_id = ?";
		$stmt_select = $conn->prepare($sql_select);
		$stmt_select->bind_param("i", $medic_id);
		$stmt_select->execute();
		$result = $stmt_select->get_result();

		while ($row = $result->fetch_assoc()) {
			$existing_records[] = $row['condition_num'];
		}

		$sql_update_medcondition = "UPDATE tb_stud_medcondition
                                SET condition_name = ?, age = ?, year = ?, hospital_clinic = ?, status = ?
                                WHERE med_id = ? AND condition_num = ?";
		$stmt_update = $conn->prepare($sql_update_medcondition);

		$sql_insert_medcondition = "INSERT INTO tb_stud_medcondition (med_id, condition_num, condition_name, age, year, hospital_clinic, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmt_insert = $conn->prepare($sql_insert_medcondition);

		for ($i = 0; $i < count($condition_num); $i++) {
			if (in_array($condition_num[$i], $existing_records)) {
				// Update existing record
				$stmt_update->bind_param("siissii", $condition_names[$i], $age[$i], $year[$i], $hospital_clinic[$i], $status[$i], $medic_id, $condition_num[$i]);
				$stmt_update->execute();

				// Remove the updated record from the existing records list
				$existing_records = array_diff($existing_records, [$condition_num[$i]]);
			} else {
				// Insert new record
				$stmt_insert->bind_param("iisiiss", $medic_id, $condition_num[$i], $condition_names[$i], $age[$i], $year[$i], $hospital_clinic[$i], $status[$i]);
				$stmt_insert->execute();
			}
		}

		// Delete any remaining records in the existing records list
		if (count($existing_records) > 0) {
			$sql_delete_medcondition = "DELETE FROM tb_stud_medcondition WHERE med_id = ? AND condition_num = ?";
			$stmt_delete = $conn->prepare($sql_delete_medcondition);

			foreach ($existing_records as $condition_num_to_delete) {
				$stmt_delete->bind_param("ii", $medic_id, $condition_num_to_delete);
				$stmt_delete->execute();
			}
		}

		echo "Medical condition data updated successfully!";
	} else {
		// If no medical condition data is provided, delete all existing records
		$sql_select = "SELECT condition_num FROM tb_stud_medcondition WHERE med_id = ?";
		$stmt_select = $conn->prepare($sql_select);
		$stmt_select->bind_param("i", $medic_id);
		$stmt_select->execute();
		$result = $stmt_select->get_result();

		$existing_records = [];
		while ($row = $result->fetch_assoc()) {
			$existing_records[] = $row['condition_num'];
		}

		if (count($existing_records) > 0) {
			$sql_delete_medcondition = "DELETE FROM tb_stud_medcondition WHERE med_id = ? AND condition_num = ?";
			$stmt_delete = $conn->prepare($sql_delete_medcondition);

			foreach ($existing_records as $condition_num_to_delete) {
				$stmt_delete->bind_param("ii", $medic_id, $condition_num_to_delete);
				$stmt_delete->execute();
			}
		}
	}


	// Insert/update tb_stud_medlist entries
	if (isset($_POST['med_num'])) {
		$medical_num = $_POST['med_num'];
		$medication = $_POST['medication'];
		$dosage = $_POST['dosage'];
		$frequency = $_POST['frequency'];

		// Fetch existing records for this med_id
		$existing_records = [];
		$sql_select = "SELECT medical_num FROM tb_stud_medlist WHERE med_id = ?";
		$stmt_select = $conn->prepare($sql_select);
		$stmt_select->bind_param("i", $medic_id);
		$stmt_select->execute();
		$result = $stmt_select->get_result();

		while ($row = $result->fetch_assoc()) {
			$existing_records[] = $row['medical_num'];
		}

		$sql_update_medlist = "UPDATE tb_stud_medlist
                           SET medication_name = ?, dosage = ?, frequency = ?
                           WHERE med_id = ? AND medical_num = ?";
		$stmt_update = $conn->prepare($sql_update_medlist);

		$sql_insert_medlist = "INSERT INTO tb_stud_medlist (med_id, medical_num, medication_name, dosage, frequency)
                           VALUES (?, ?, ?, ?, ?)";
		$stmt_insert = $conn->prepare($sql_insert_medlist);

		for ($i = 0; $i < count($medical_num); $i++) {
			if (in_array($medical_num[$i], $existing_records)) {
				// Update existing record
				$stmt_update->bind_param("ssssi", $medication[$i], $dosage[$i], $frequency[$i], $medic_id, $medical_num[$i]);
				$stmt_update->execute();

				// Remove the updated record from the existing records list
				$existing_records = array_diff($existing_records, [$medical_num[$i]]);
			} else {
				// Insert new record
				$stmt_insert->bind_param("issss", $medic_id, $medical_num[$i], $medication[$i], $dosage[$i], $frequency[$i]);
				$stmt_insert->execute();
			}
		}

		// Delete any remaining records in the existing records list
		if (count($existing_records) > 0) {
			$sql_delete_medlist = "DELETE FROM tb_stud_medlist WHERE med_id = ? AND medical_num = ?";
			$stmt_delete = $conn->prepare($sql_delete_medlist);

			foreach ($existing_records as $medical_num_to_delete) {
				$stmt_delete->bind_param("ii", $medic_id, $medical_num_to_delete);
				$stmt_delete->execute();
			}
		}

		echo "Medication data updated successfully!";
	} else {
		// If no medication data is provided, delete all existing records
		$sql_select = "SELECT medical_num FROM tb_stud_medlist WHERE med_id = ?";
		$stmt_select = $conn->prepare($sql_select);
		$stmt_select->bind_param("i", $medic_id);
		$stmt_select->execute();
		$result = $stmt_select->get_result();

		$existing_records = [];
		while ($row = $result->fetch_assoc()) {
			$existing_records[] = $row['medical_num'];
		}

		if (count($existing_records) > 0) {
			$sql_delete_medlist = "DELETE FROM tb_stud_medlist WHERE med_id = ? AND medical_num = ?";
			$stmt_delete = $conn->prepare($sql_delete_medlist);

			foreach ($existing_records as $medical_num_to_delete) {
				$stmt_delete->bind_param("ii", $medic_id, $medical_num_to_delete);
				$stmt_delete->execute();
			}
		}
	}


} else {
	echo "No student found with the specified email.";
}

// Close connection
$conn->close();