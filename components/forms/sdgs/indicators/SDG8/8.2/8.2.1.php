<?php
session_start();

if (!isset($_SESSION['office_role'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
</head>

<body>

    <form id="livingWageForm" action="" method="POST">

        <div class="research-form">
            <h2>8.2.1 Employment practice living wage</h2>

            <!-- Living Wage Definition -->
            <div class="input-group">
                <label for="livingWageDefinition">Definition of Living Wage:</label>
                <textarea id="livingWageDefinition" name="living_wage_definition" rows="4"
                    placeholder="Enter definition of living wage" required></textarea>
            </div>

            <!-- Policy Objective -->
            <div class="input-group">
                <label for="policyObjective">Policy Objective:</label>
                <textarea id="policyObjective" name="policy_objective" rows="4" placeholder="Enter policy objective"
                    required></textarea>
            </div>

            <!-- Assessment Method -->
            <div class="input-group">
                <label for="assessmentMethod">Assessment Method:</label>
                <textarea id="assessmentMethod" name="assessment_method" rows="4"
                    placeholder="Describe assessment method" required></textarea>
            </div>

            <!-- Salary Adjustment Process -->
            <div class="input-group">
                <label for="salaryAdjustment">Salary Adjustment Process:</label>
                <textarea id="salaryAdjustment" name="salary_adjustment" rows="4"
                    placeholder="Describe salary adjustment process" required></textarea>
            </div>

            <!-- Monitoring and Reporting -->
            <div class="input-group">
                <label for="monitoringReporting">Monitoring and Reporting:</label>
                <textarea id="monitoringReporting" name="monitoring_reporting" rows="4"
                    placeholder="Describe monitoring and reporting process" required></textarea>
            </div>

            <!-- Training and Awareness -->
            <div class="input-group">
                <label for="trainingAwareness">Training and Awareness:</label>
                <textarea id="trainingAwareness" name="training_awareness" rows="4"
                    placeholder="Describe training and awareness initiatives" required></textarea>
            </div>

            <!-- Reference -->
            <div class="input-group">
                <label for="reference">Example Reference (e.g., OUP Memo/Salary Adjustment):</label>
                <input type="text" id="reference" name="reference" placeholder="Enter reference" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>
    </form>

</body>

</html>