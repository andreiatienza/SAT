<?php
error_reporting(0);
ini_set('display_errors', 0);
session_start();
require '../../process/server/conn.php';

if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

$sdgColors = [
    1 => '#E5233D',  // No Poverty
    2 => '#e4b634',  // Zero Hunger
    3 => '#4b9e37',  // Good Health
    4 => '#c41b2d',  // Quality Education
    5 => '#e7412e',  // Gender Equality
    6 => '#2cbadf',  // Clean Water
    7 => '#fbc10d',  // Affordable Energy
    8 => '#a21a43',  // Decent Work
    9 => '#ec692f',  // Industry Innovation
    10 => '#dc1668', // Reduced Inequalities
    11 => '#f49c2c', // Sustainable Cities
    12 => '#c7982c', // Responsible Consumption
    13 => '#3e7e45', // Climate Action
    14 => '#1595d3', // Life Below Water
    15 => '#62b134', // Life on Land
    16 => '#00689d', // Peace and Justice
    17 => '#18486a'  // Partnerships
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Offices</title>
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --primary-bg: #f8f9fa;
            --card-bg: #ffffff;
            --text-primary: #333333;
            --text-secondary: #666666;
            --border-radius: 12px;
            --transition: all 0.3s ease;
            --card-height: 400px;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            --hover-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: Poppins, sans-serif;
            background-color: var(--primary-bg);
            color: var(--text-primary);
            line-height: 1.6;
        }

        .dashboard-container {
            padding: 2rem;
        }

        .dashboard-header {
            margin-bottom: 2rem;
        }

        .dashboard-title {
            font-size: 2rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .filter-section {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        #sortOffices {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 0.5rem;
            font-size: 0.95rem;
            width: auto;
            min-width: 200px;
        }

        #officesContainer {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            padding: 0.5rem;
        }

        .office-card {
            height: var(--card-height);
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .card {
            height: 100%;
            max-height: var(--card-height);
            display: flex;
            flex-direction: column;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            border: none;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .card-content {
            padding: 1.5rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            background: var(--card-bg);
            z-index: 2;
        }

        .indicators-container {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            flex-grow: 1;
            overflow-y: auto;
            padding-right: 0.5rem;
            margin-bottom: 1rem;
            max-height: calc(var(--card-height) - 130px);
        }

        /* Scrollbar Styling */
        .indicators-container::-webkit-scrollbar {
            width: 6px;
        }

        .indicators-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .indicators-container::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }

        .indicators-container::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Firefox Scrollbar */
        .indicators-container {
            scrollbar-width: thin;
            scrollbar-color: #888 #f1f1f1;
        }

        .badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.4;
            white-space: normal;
            text-align: left;
            word-wrap: break-word;
            max-width: 100%;
            border-radius: 20px;
            margin: 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .delete-indicator {
            background: none;
            border: none;
            color: #fff;
            /* Change to white for better contrast */
            cursor: pointer;
            position: absolute;
            right: 5px;
            top: 5px;
            font-size: 0.8rem;
            transition: color 0.2s;
        }

        .delete-indicator:hover {
            color: #ccc;
            /* Slightly lighter on hover */
        }

        .delete-all-indicators {
            width: 100%;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            margin-top: 5px;
            margin-bottom: 15px;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.2s;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .delete-all-indicators i {
            margin-right: 8px;
        }

        .delete-all-indicators:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        }

        .delete-all-indicators:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .indicator-check {
            margin-left: 0.5rem;
            font-weight: bold;
        }

        .no-indicators {
            color: var(--text-secondary);
            font-style: italic;
            margin: 0;
            text-align: center;
            padding: 1rem;
        }

        @media (max-width: 768px) {
            :root {
                --card-height: 350px;
            }

            .dashboard-container {
                padding: 1rem;
            }

            #officesContainer {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php include '../../components/sidebar/sidebar.php'; ?>

            <div class="col py-3">
                <div class="dashboard-container">
                    <div class="dashboard-header">
                        <h1 class="dashboard-title">Admin Assigned Offices</h1>
                        <div class="filter-section">
                            <select id="sortOffices" class="form-select">
                                <option value="">Sort by Office</option>
                                <?php
                                $sql = "SELECT office_ID, office_name FROM tb_offices";
                                $result = mysqli_query($conn, $sql);
                                if (mysqli_num_rows($result) > 0) {
                                    while ($office = mysqli_fetch_assoc($result)) {
                                        echo '<option value="' . $office['office_ID'] . '">' .
                                            htmlspecialchars($office['office_name']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                        <div id="officesContainer">
                        <?php
                        $sql = "SELECT so.subOffices_ID, so.subOffice_name, so.office_ID, o.office_name AS main_office_name 
                                FROM tb_suboffice so 
                                JOIN tb_offices o ON so.office_ID = o.office_ID";
                        $result = mysqli_query($conn, $sql);

                        if (mysqli_num_rows($result) > 0) {
                            while ($suboffice = mysqli_fetch_assoc($result)) {
                                $indicator_sql = "SELECT DISTINCT si.saved_indicators, s.sdg_name, s.sdg_ID, si.isSubmitted 
                                                    FROM tb_saved_indicators si 
                                                    JOIN tb_saved_office so ON si.saved_officeID = so.saved_officeID 
                                                    JOIN tb_sdgs s ON so.sdg_ID = s.sdg_ID 
                                                    WHERE so.saved_offices = '" . $suboffice['subOffice_name'] . "'
                                                    AND so.campus = '" . $_SESSION['campus'] . "'"; // Add campus filter
                                $indicator_result = mysqli_query($conn, $indicator_sql);

                                $indicators = [];
                                while ($indicator = mysqli_fetch_assoc($indicator_result)) {
                                    $indicators[] = [
                                        'saved_indicators' => $indicator['saved_indicators'],
                                        'sdg_name' => $indicator['sdg_name'],
                                        'sdg_color' => $sdgColors[$indicator['sdg_ID']],
                                        'isSubmitted' => $indicator['isSubmitted'],
                                    ];
                                }

                                echo '<div class="office-card" data-office-id="' . $suboffice['office_ID'] . '" data-name="' . htmlspecialchars($suboffice['subOffice_name']) . '">';
                                echo '  <div class="card">';
                                echo '    <div class="card-content">';
                                echo '      <h5 class="card-title">' . htmlspecialchars($suboffice['subOffice_name']) . '</h5>';
                                
                                echo '      <div class="indicators-container">';

                                if (count($indicators) > 0) {
                                    foreach ($indicators as $indicator) {
                                        $isSubmitted = isset($indicator['isSubmitted']) && $indicator['isSubmitted'] == '1' ? "&#10004;" : "";
                                        echo '<span class="badge" style="background-color: ' . $indicator['sdg_color'] . '">' . $indicator['saved_indicators'] . ' (' . $indicator['sdg_name'] . ') ' . $isSubmitted .
                                            '<button class="delete-indicator" data-indicator="' . htmlspecialchars($indicator['saved_indicators']) . '" data-office="' . htmlspecialchars($suboffice['subOffice_name']) . '"><i class="fas fa-trash-alt"></i></button></span>';
                                    }
                                } else {
                                    echo '<p class="no-indicators">No indicators assigned</p>';
                                }

                                echo '      </div>';
                                
                                // Add Delete All button here, after the indicators container
                                echo '<button class="delete-all-indicators" data-office="' . htmlspecialchars($suboffice['subOffice_name']) . '" ' . (count($indicators) === 0 ? 'disabled' : '') . '><i class="fas fa-trash-alt"></i> Delete All Indicators</button>';
                                
                                echo '    </div>';
                                echo '  </div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="col-12"><p class="no-indicators">No suboffices found.</p></div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.4.10/dist/sweetalert2.all.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Sort offices functionality
            document.getElementById('sortOffices').addEventListener('change', function () {
                const officeId = this.value;
                const container = document.getElementById('officesContainer');
                const cards = Array.from(container.getElementsByClassName('office-card'));

                cards.forEach(card => {
                    if (officeId === '' || card.dataset.officeId === officeId) {
                        card.style.display = 'block'; // Show matching cards
                    } else {
                        card.style.display = 'none'; // Hide non-matching cards
                    }
                });
            });

            // Delete individual indicator functionality
            const deleteButtons = document.querySelectorAll('.delete-indicator');

            // Function to check and update the state of the 'Delete All Indicators' button
            function updateDeleteAllButtonState(card) {
                const indicatorsContainer = card.querySelector('.indicators-container');
                const deleteAllButton = card.querySelector('.delete-all-indicators');
                if (indicatorsContainer.children.length === 0) {
                    deleteAllButton.disabled = true;
                }
            }

            deleteButtons.forEach(button => {
                button.addEventListener('click', async (e) => {
                    const indicatorName = e.target.closest('.delete-indicator').dataset.indicator;
                    const officeName = e.target.closest('.delete-indicator').dataset.office;
                    
                    // Debug logging
                    console.log('Deleting indicator:', indicatorName);
                    console.log('From office:', officeName);

                    try {
                        const result = await Swal.fire({
                            title: 'Delete Indicator?',
                            text: 'This action cannot be undone.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Yes, delete',
                            cancelButtonText: 'Cancel',
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            reverseButtons: true
                        });

                        if (result.isConfirmed) {
                            // Update the fetch URL to use the correct path
                            const response = await fetch('../../process/delete/delete_indicators.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ indicatorName, officeName })
                            });

                            const data = await response.json();

                            if (data.success) {
                                await Swal.fire({
                                    title: 'Deleted!',
                                    text: 'Indicator has been removed.',
                                    icon: 'success'
                                });

                                const badge = e.target.closest('.badge');
                                const card = badge.closest('.office-card');
                                badge.remove();

                                // Update the state of the 'Delete All Indicators' button
                                updateDeleteAllButtonState(card);
                            } else {
                                throw new Error(data.error || 'Failed to delete indicator');
                            }
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        await Swal.fire({
                            title: 'Error',
                            text: error.message,
                            icon: 'error'
                        });
                    }
                });
            });

            // Delete ALL indicators for an office
            const deleteAllButtons = document.querySelectorAll('.delete-all-indicators');

            deleteAllButtons.forEach(button => {
                button.addEventListener('click', async (e) => {
                    const officeName = e.target.closest('.delete-all-indicators').dataset.office;
                    const card = e.target.closest('.office-card');
                    const indicatorsContainer = card.querySelector('.indicators-container');

                    try {
                        const result = await Swal.fire({
                            title: 'Delete ALL Indicators?',
                            text: `This will remove all indicators assigned to ${officeName}. This action cannot be undone.`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Yes, delete all',
                            cancelButtonText: 'Cancel',
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            reverseButtons: true
                        });

                        if (result.isConfirmed) {
                            // Make the API call to delete all indicators for this office
                            const response = await fetch('../../process/delete/delete-all-indicators.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ officeName })
                            });

                            const data = await response.json();

                            if (data.success) {
                                await Swal.fire({
                                    title: 'Deleted!',
                                    text: 'All indicators have been removed from this office.',
                                    icon: 'success'
                                });

                                // Remove all indicators from the UI
                                while (indicatorsContainer.firstChild) {
                                    indicatorsContainer.removeChild(indicatorsContainer.firstChild);
                                }
                                
                                // Add the "No indicators assigned" message
                                const noIndicators = document.createElement('p');
                                noIndicators.className = 'no-indicators';
                                noIndicators.textContent = 'No indicators assigned';
                                indicatorsContainer.appendChild(noIndicators);
                                
                                // Disable the "Delete All" button
                                e.target.closest('.delete-all-indicators').disabled = true;
                            } else {
                                throw new Error(data.error || 'Failed to delete all indicators');
                            }
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        await Swal.fire({
                            title: 'Error',
                            text: error.message,
                            icon: 'error'
                        });
                    }
                });
            });
        });
    </script>
</body>

</html>