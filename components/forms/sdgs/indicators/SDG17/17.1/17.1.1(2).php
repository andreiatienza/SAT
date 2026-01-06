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
    <title>SDG 17 Indicator - Partnership for the Goals</title>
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
            background-image: url('../../../../../assets/images/sdg-icons/g17.png');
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
        
        select:focus, input:focus {
            border-color: var(--sdg17-color);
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
            color: var(--sdg17-color);
            padding: 0 0.5rem;
            width: auto;
            float: none;
        }
        
        .btn-primary {
            background-color: var(--sdg17-color);
            border-color: var(--sdg17-color);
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
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            margin-top: 1rem;
        }
        
        .table thead {
            background-color: var(--sdg17-light);
        }
        
        .table th {
            color: var(--sdg17-color);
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
            background-color: var(--sdg17-color);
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
        
        .badge-counter {
            position: absolute;
            top: -10px;
            right: -10px;
            background-color: var(--accent-color);
            color: var(--sdg17-color);
            font-weight: bold;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            font-size: 0.9rem;
        }
        
        .total-research-container {
            background-color: var(--sdg17-light);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .total-research-container label {
            margin-bottom: 0;
            flex: 1;
        }
        
        .total-research-container input {
            width: 100px;
            text-align: center;
            background-color: white;
            font-weight: 600;
            color: var(--sdg17-color);
            border: 2px solid var(--sdg17-color);
        }
        
        .btn-action {
            padding: 0.4rem 0.7rem;
            border-radius: 4px;
            margin-right: 0.5rem;
            font-size: 0.85rem;
        }
        
        .btn-action.edit {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #212529;
        }
        
        .btn-action.delete {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        
        .empty-table-msg {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
            font-style: italic;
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
        
        /* Progress indicator */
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
    </style>
</head>

<body>
    <form id="researchForm" action="../../../../../../process/save/sdgs/save_research_one.php" method="POST"
        autocomplete="off">

        <div class="research-form fade-in">
            <h2>17.1.1 Research into Partnership for the Goals</h2>
            
            <div class="progress-indicator">
                <div class="progress-bar">
                    <div class="progress-fill" id="formProgress"></div>
                </div>
                <div class="progress-status">
                    <span>Select Year</span>
                    <span>Add Research</span>
                    <span>Submit</span>
                </div>
            </div>

            <div class="year-selector slide-in">
                <div class="input-group">
                    <label for="year">
                        <i class="fas fa-calendar-alt"></i> Select Year:
                    </label>
                    <select name="year" id="yearSelect" class="form-select">
                        <option value="" selected disabled hidden>Select Year</option>
                        <?php generateYearDropdown(); ?>
                    </select>
                </div>
            </div>

            <div class="total-research-container">
                <label for="totalResearchPartner">
                    <i class="fas fa-chart-bar"></i> Total number of published research on partnership for the goals
                </label>
                <input type="number" name="total_research_partner" id="totalResearchPartner" value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> Research Details</legend>
                <div class="position-relative">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#researchModal">
                        <i class="fas fa-plus"></i> Add Research Details
                    </button>
                    <span class="badge-counter" id="researchCounter">0</span>
                </div>
                
                <div class="modal fade" id="researchModal" tabindex="-1" aria-labelledby="researchModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="researchModalLabel">
                                    <i class="fas fa-plus"></i> Add Research Details
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div id="modalAlert" class="alert alert-warning d-none">
                                    Please fill in all required fields.
                                </div>
                                <div class="mb-3">
                                    <label for="researchTitle" class="form-label">
                                        <i class="fas fa-heading"></i> Title of Research *
                                    </label>
                                    <input type="text" class="form-control" id="researchTitle"
                                        name="research_title[]" placeholder="Enter title of research">
                                </div>
                                <div class="mb-3">
                                    <label for="author" class="form-label">
                                        <i class="fas fa-user-edit"></i> Author *
                                    </label>
                                    <input type="text" id="author" class="form-control" name="author[]"
                                        placeholder="Enter author's name">
                                </div>
                                <div class="mb-3">
                                    <label for="yearPublication" class="form-label">
                                        <i class="fas fa-calendar"></i> Year of Publication *
                                    </label>
                                    <input type="number" id="yearPublication" name="year_publication[]"
                                        class="form-control" placeholder="Enter year of publication"
                                        oninput="limitInput(this)" min="1900" max="2023">
                                </div>
                                <div class="mb-3">
                                    <label for="TotalCitations" class="form-label">
                                        <i class="fas fa-quote-right"></i> Total number of citations *
                                    </label>
                                    <input type="number" id="TotalCitations" name="total_citations[]"
                                        class="form-control" min="0" placeholder="Enter total citations">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" id="addResearchButton">
                                    <i class="fas fa-plus"></i> Add Research
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive mt-4">
                    <table class="table" id="researchTable">
                        <thead>
                            <tr>
                                <th scope="col">Title of research</th>
                                <th scope="col">Author</th>
                                <th scope="col">Year of Publication</th>
                                <th scope="col">Total citations</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr id="emptyMessage">
                                <td colspan="5" class="empty-table-msg">No research entries added yet. Click "Add Research Details" to get started.</td>
                            </tr>
                            <!-- Dynamic rows will be added here -->
                        </tbody>
                    </table>
                </div>
            </fieldset>

            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()">
                    <i class="fa-regular fa-paper-plane"></i> Submit Data
                </button>
            </div>
        </div>
    </form>

    
    
</body>

</html>