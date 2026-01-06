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
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted8.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    
</head>

<body>
    <style>
        :root {
    --sdg8-color: #a21942;
    --sdg8-light: #f2e5ea;
    --accent-color: #ffc800;
}

        
        body {
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
            padding-bottom: 2rem;
        }
        
        .research-form {
            max-width: 1200px;
            margin: 2rem auto;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .research-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 8px;
            background: var(--sdg8-color);
        }
        
        h2 {
            color: var(--sdg8-color);
            border-bottom: 2px solid var(--sdg8-light);
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        .header::before {
            content: '';
            display: inline-block;
            width: 30px;
            height: 30px;
            background-image: url('../../../../../../assets/images/sdg-icons/inverted8.png');
            background-size: contain;
            background-repeat: no-repeat;
            margin-right: 12px;
        }
        
        .input-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        select, input[type="number"], input[type="text"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        select, input[type="file"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .file-input-container {
            position: relative;
            margin-top: 0.5rem;
        }
        
        .file-input-container input[type="file"] {
            width: 100%;
            padding: 1rem;
            border: 2px dashed var(--sdg8-color);
            border-radius: 8px;
            background-color: var(--sdg8-light);
            cursor: pointer;
        }
        
        #fileList1 {
            list-style: none;
            padding: 0;
            margin-top: 1rem;
        }
        
        #fileList1 li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background-color: var(--sdg8-light);
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }
        
        select:focus, input:focus {
            border-color: var(--sdg8-color);
            box-shadow: 0 0 0 3px rgba(25, 72, 106, 0.2);
            outline: none;
        }
        
        select {
            background-color: white;
            cursor: pointer;
        }
        
        fieldset {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            position: relative;
        }
        
        legend {
            font-weight: 600;
            color: var(--sdg8-color);
            padding: 0 0.5rem;
            width: auto;
            float: none;
        }
        
        .btn-primary {
            background-color: var(--sdg8-color);
            border-color: var(--sdg8-color);
            border-radius: 6px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-primary:hover, .btn-primary:focus {
            background-color: #133654;
            border-color: #133654;
            box-shadow: 0 0 0 3px rgba(25, 72, 106, 0.3);
        }
        
        .submit-btn-container {
            text-align: center;
            margin-top: 2rem;
        }
        
        .submit-btn {
            background-color: var(--sdg8-color);
            color: white;
            border: none;
            border-radius: 30px;
            padding: 0.75rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .submit-btn:hover {
            background-color: #133654;
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            margin-top: 1rem;
        }
        
        .table thead {
            background-color: var(--sdg8-light);
        }
        
        .table th {
            color: var(--sdg8-color);
            font-weight: 600;
            padding: 1rem;
            border: none;
        }
        
        .table td {
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: rgba(25, 72, 106, 0.05);
        }
        
        .modal-content {
            border-radius: 12px;
            overflow: hidden;
        }
        
        .modal-header {
            background-color: var(--sdg8-color);
            color: white;
            border-bottom: none;
            padding: 1.5rem;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .form-label {
            font-weight: 500;
        }
        
        
        .year-selector {
            padding: 1.5rem;
            background-color: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        /* Animation classes */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        .slide-in {
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
    </style>

    <form id="employeeOrganizationsForm" method="POST">

        <div class="research-form">
            <h2 class="header">8.2.3 Employment practice union</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <br>

            <!-- Total Number of Existing Employee Organizations -->
            <div class="input-group">
                <label for="totalOrganizations">Total number of existing employee organizations:</label>
                <input type="number" id="totalOrganizations" name="total_organizations"
                    placeholder="Enter total number of organizations" min="0" required>
            </div>
            <br>
            
            <div class="input-group">
                <label for="internalMale">Male:</label>
                <input type="number" id="internalMale" name="internal_male"
                    placeholder="Enter number of male internal members" min="0" required>
            </div>
            <div class="input-group">
                <label for="internalFemale">Female:</label>
                <input type="number" id="internalFemale" name="internal_female"
                    placeholder="Enter number of female internal members" min="0" required>
            </div>
            <br>

            <div class="input-group">
                <label for="externalMale">Male:</label>
                <input type="number" id="externalMale" name="external_male"
                    placeholder="Enter number of male external members" min="0" required>
            </div>
            <div class="input-group">
                <label for="externalFemale">Female:</label>
                <input type="number" id="externalFemale" name="external_female"
                    placeholder="Enter number of female external members" min="0" required>
            </div>
            <div class="input-group"></div>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
            </div>
            <span><i>*File must be in format of pdf or excel (pdf, xls, xlsx)</i></span>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>
    </form>
    
    

    
    
</body>

</html>