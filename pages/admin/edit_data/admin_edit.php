<?php
ob_start(); // Start output buffering to prevent headers already sent error

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: ../../../not_authorized.php');
    exit();
}

require_once '../../../process/server/conn.php';
require_once '../../../process/function/sdg_filter.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Edit Student and Employee Data</title>
    <link rel="shortcut icon" href="../../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="../../../styles/office-dashboard.css">
    <style>
        /* Filter styles */
        .filter-container {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .filter-container:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            font-weight: 500;
            margin-bottom: 5px;
            color: #495057;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .filter-btn {
            padding: 8px 15px;
            border-radius: 5px;
        }
        
        .filter-btn-search {
            background-color: #28a745;
            color: white;
            border: none;
        }
        
        .filter-btn-reset {
            background-color: #6c757d;
            color: white;
            border: none;
        }
        
        .filter-btn:hover {
            opacity: 0.9;
        }
        
        /* Results count */
        .results-count {
            margin-bottom: 15px;
            font-weight: 500;
            color: #495057;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .filter-group {
                min-width: 100%;
            }
            
            .filter-actions {
                width: 100%;
                margin-top: 10px;
            }
            
            .filter-btn {
                flex: 1;
            }
        }
        
        /* Select and input styling */
        select, input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            width: 100%;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        
        select:focus, input[type="text"]:focus {
            border-color: #80bdff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        /* Add SDG colors to select dropdown */
        /*select option[value="1"] { background-color: #e5243b; color: white; }*/
        /*select option[value="2"] { background-color: #DDA63A; color: white; }*/
        /*select option[value="3"] { background-color: #4C9F38; color: white; }*/
        /*select option[value="4"] { background-color: #C5192D; color: white; }*/
        /* Add more SDG colors as needed */
        
        /* No results message */
        .no-results {
            text-align: center;
            padding: 50px 30px;
            color: #6c757d;
            font-style: italic;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 300px;
            background-color: #f8f9fa;
            border-radius: 8px;
            margin: 20px auto;
            width: 100%;
            grid-column: 1 / -1;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .no-results i {
            color: #adb5bd;
            margin-bottom: 15px;
        }
        
        .no-results h4 {
            margin-bottom: 15px;
            font-weight: 500;
        }
        
        .no-results p {
            margin-bottom: 20px;
        }
        .admin-title {
            color: #800000;
            font-family: 'Poppins', Arial, sans-serif;
            font-weight: 700;
            font-size: 2.5rem;
            margin: 1.2rem 0 0.5rem 2rem;
            text-align: left;
            letter-spacing: 1px;
            position: relative;
            display: inline-block;
        }
        .admin-underline {
            width: 60px;
            height: 6px;
            background: #ffd600;
            border-radius: 3px;
            position: absolute;
            left: 0;
            bottom: -10px;
        }
        .navbar, .navbar-light, header.navbar {
            background: #fff !important;
            background-color: #fff !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php include '../../../components/sidebar/sidebar.php'; ?>
            <div class="col py-3">
                <div class="admin-title">
                    Edit Student and Employee Information
                    <div class="admin-underline"></div>
                </div>
                
                <!-- Main Content -->
                <main class="container my-4">
                    <!-- Filter Section -->
                    <div class="filter-container">
                        <h5 class="mb-3"><i class="fas fa-filter"></i> Filter Indicators</h5>
                        <form method="GET" action="" id="filterForm">
                            <div class="filter-row">
                                <div class="filter-group">
                                    <label for="sdg_filter">SDG Category:</label>
                                    <select id="sdg_filter" name="sdg_filter" class="form-select">
                                        <option value="">All SDGs</option>
                                        <?php foreach ($sdgs as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= $sdg_filter == $key ? 'selected' : '' ?>>
                                                <?= $key ?>. <?= $value ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="search_term">Search:</label>
                                    <input type="text" id="search_term" name="search_term" class="form-control" 
                                           placeholder="Search by indicator code or text..." 
                                           value="<?= htmlspecialchars($search_term) ?>">
                                </div>
                                
                                <div class="filter-actions">
                                    <button type="submit" class="filter-btn filter-btn-search">
                                        <i class="fas fa-search"></i> Apply Filter
                                    </button>
                                    <button type="button" class="filter-btn filter-btn-reset" onclick="resetFilters()">
                                        <i class="fas fa-undo"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Results count -->
                    <div class="results-count">
                        <i class="fas fa-list"></i> Showing <?= count($filtered_cards) ?> indicator<?= count($filtered_cards) != 1 ? 's' : '' ?>
                        <?php if (!empty($sdg_filter) || !empty($search_term)): ?>
                            (filtered)
                        <?php endif; ?>
                    </div>
                    
                    <!-- Cards Display -->
                    <div class="card-container">
                        <?php if (empty($filtered_cards)): ?>
                            <div class="no-results">
                                <i class="fas fa-search fa-3x mb-3"></i>
                                <h4>No indicators found</h4>
                                <p>Try adjusting your filters or search criteria</p>
                                <button class="btn btn-outline-primary" onclick="resetFilters()">
                                    <i class="fas fa-undo"></i> Reset Filters
                                </button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($filtered_cards as $index => $card): ?>
                                <div class="card" style="animation-order: <?= $index ?>">
                                    <div class="card-img-link">
                                        <img src="<?= $card['image'] ?>" alt="SDG <?= $card['sdg_id'] ?>" 
                                            class="card-img-top disabled-img" loading="lazy">
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title sdg-title" data-sdg-id="<?= $card['sdg_id'] ?>"><?= $card['sdg_title'] ?></h5>
                                        <p class="card-text"><?= $card['indicator_code'] ?> <?= $card['indicator_text'] ?></p>
                                    </div>
                                    <div class="card-footer">
                                        <a href="<?= $card['link'] ?>" class="btn btn-primary btn-block">
                                            <i class="fas fa-pen"></i> Respond
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </main>
            </div> <!-- end col -->
        </div> <!-- end row -->
    </div> <!-- end container-fluid -->
    
    <!-- Bootstrap JS and Dependencies -->
    
    
    
</body>
</html>

<?php ob_end_flush(); // End output buffering ?>