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
    <title>SDG 17 Indicator - Publication Reports</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/g17.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    
    <style>
        :root {
            --sdg17-color: #19486a;
            --sdg17-light: #e5edf3;
            --accent-color: #ffc800;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            background: var(--sdg17-color);
        }
        
        h2 {
            color: var(--sdg17-color);
            border-bottom: 2px solid var(--sdg17-light);
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        h2::before {
            content: '';
            display: inline-block;
            width: 30px;
            height: 30px;
            background-image: url('../../../../../../assets/images/sdg-icons/svgviewer-png-output 10.png');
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
        
        select, input[type="file"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        select:focus {
            border-color: var(--sdg17-color);
            box-shadow: 0 0 0 3px rgba(25, 72, 106, 0.2);
            outline: none;
        }
        
        .radio-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }
        
        .radio-group input[type="radio"] {
            display: none;
        }
        
        .radio-group .radio-label {
            padding: 0.5rem 1.5rem;
            border: 2px solid var(--sdg17-color);
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .radio-group input[type="radio"]:checked + .radio-label {
            background-color: var(--sdg17-color);
            color: white;
        }
        
        #sdgChecklist {
            background-color: var(--sdg17-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1.5rem;
            transition: opacity 0.3s ease;
        }
        
        #sdgChecklist h3 {
            color: var(--sdg17-color);
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        .checkbox-label:hover {
            background-color: rgba(25, 72, 106, 0.1);
        }
        
        .file-input-container {
            position: relative;
            margin-top: 0.5rem;
        }
        
        .file-input-container input[type="file"] {
            width: 100%;
            padding: 1rem;
            border: 2px dashed var(--sdg17-color);
            border-radius: 8px;
            background-color: var(--sdg17-light);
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
            background-color: var(--sdg17-light);
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }
        
        .submit-btn-container {
            text-align: center;
            margin-top: 2rem;
        }
        
        .submit-btn {
            background-color: var(--sdg17-color);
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
        
        .progress-indicator {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .progress-bar {
            height: 8px;
            background-color: var(--sdg17-light);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background-color: var(--sdg17-color);
            width: 0%;
            transition: width 0.5s ease;
        }
        
        .progress-status {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #6c757d;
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
</head>

<body>
    <form id="sdgPublicationsForm" action="../../../../../../process/save/sdg_17/save_17.3.1.php" method="POST" enctype="multipart/form-data">
        <div class="research-form fade-in">
            <h2>17.3.1 Publication of SDG reports - per SDG</h2>
            
            <div class="progress-indicator">
                <div class="progress-bar">
                    <div class="progress-fill" id="formProgress"></div>
                </div>
                <div class="progress-status">
                    <span>Select Year</span>
                    <span>Choose Publications</span>
                    <span>Upload Evidence</span>
                </div>
            </div>

            <div class="input-group slide-in">
                <label for="year">
                    <i class="fas fa-calendar-alt"></i> Select Year:
                </label>
                <select name="year" id="yearSelect" required>
                    <option value="" selected disabled hidden>Select Year</option>
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group slide-in">
                <label>Does your campus have separate publications per SDGs?</label>
                <div class="radio-group">
                    <input type="radio" id="yes" name="separate_publications" value="yes" required>
                    <label for="yes" class="radio-label">Yes</label>
                    <input type="radio" id="no" name="separate_publications" value="no" required>
                    <label for="no" class="radio-label">No</label>
                </div>
            </div>

            <div id="sdgChecklist" class="slide-in">
                <h3><i class="fas fa-list-check"></i> If yes, kindly check all the SDGs with separate publications:</h3>
                <div class="checkbox-group">
                    <?php
                    for ($i = 1; $i <= 17; $i++) {
                        echo "<div class='checkbox-wrapper'>";
                        echo "<input type='checkbox' id='sdg$i' name='sdgs[]' value='SDG $i'>";
                        echo "<label for='sdg$i' class='checkbox-label'>SDG $i</label>";
                        echo "</div>";
                    }
                    ?>
                </div>
            </div>

            <div class="input-group slide-in">
                <label for="evidence1">
                    <i class="fas fa-file-upload"></i> Evidence
                </label>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul>
                <span class="text-muted"><i class="fas fa-info-circle"></i> File must be in format of pdf or excel (pdf, xls, xlsx)</span>
            </div>

            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()">
                    <i class="fa-regular fa-paper-plane"></i> Submit Data
                </button>
            </div>
        </div>
    </form>

    

    
</body>
</html> 