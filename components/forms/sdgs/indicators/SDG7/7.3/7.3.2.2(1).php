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
    <title>SDG 7 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/g7.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
    
</head>

<body>

    <form id="vehicleFuelConsumptionForm" action="" method="POST">

        <div class="research-form">
            <h2>7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <br>

            <!-- Total number of campus-owned vehicles -->
            <div class="input-group">
                <label for="totalCampusVehicles">Total number of campus-owned vehicles:</label>
                <input type="number" id="totalCampusVehicles" name="total_campus_vehicles"
                    placeholder="Enter total number of vehicles" value="0" readonly>
            </div>

            <div class="approved-vehicle-container" id="approveVehicle">
                <h3>Approved Vehicle Request Details</h3>
                <div class="approved-entry">
                    <!-- Total number of approved vehicle requests per month -->
                    <h3>Total number of approved and served vehicle requests (per vehicle, per month)</h3>
                    <div class="input-group">
                        <label for="januaryRequests">January:</label>
                        <input type="number" id="januaryRequests" name="january_requests[]"
                            placeholder="Enter requests in January" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="februaryRequests">February:</label>
                        <input type="number" id="februaryRequests" name="february_requests[]"
                            placeholder="Enter requests in February" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="marchRequests">March:</label>
                        <input type="number" id="marchRequests" name="march_requests[]"
                            placeholder="Enter requests in March" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="aprilRequests">April:</label>
                        <input type="number" id="aprilRequests" name="april_requests[]"
                            placeholder="Enter requests in April" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="mayRequests">May:</label>
                        <input type="number" id="mayRequests" name="may_requests[]" placeholder="Enter requests in May"
                            min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="juneRequests">June:</label>
                        <input type="number" id="juneRequests" name="june_requests[]"
                            placeholder="Enter requests in June" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="julyRequests">July:</label>
                        <input type="number" id="julyRequests" name="july_requests[]"
                            placeholder="Enter requests in July" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="augustRequests">August:</label>
                        <input type="number" id="augustRequests" name="august_requests[]"
                            placeholder="Enter requests in August" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="septemberRequests">September:</label>
                        <input type="number" id="septemberRequests" name="september_requests[]"
                            placeholder="Enter requests in September" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="octoberRequests">October:</label>
                        <input type="number" id="octoberRequests" name="october_requests[]"
                            placeholder="Enter requests in October" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="novemberRequests">November:</label>
                        <input type="number" id="novemberRequests" name="november_requests[]"
                            placeholder="Enter requests in November" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="decemberRequests">December:</label>
                        <input type="number" id="decemberRequests" name="december_requests[]"
                            placeholder="Enter requests in December" min="0" required>
                    </div>

                    <button type="button" class="remove-btn" onclick="removeApprovedVehicle(this)"><i
                            class="fa-solid fa-trash-can"></i> Remove Approved Vehicle</button>
                </div>
            </div>
            
            <fieldset>
                <legend>Approved and Served Vehicle Request Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradTakeModal"><i
                        class="fas fa-plus"></i> Add Graduates
                    Details</button>

                <div class="modal fade" id="gradTakeModal" tabindex="-1" aria-labelledby="gradTakeModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="gradTakeModalLabel">Add Graduates
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleTaking" class="form-label">Male Graduates:</label>
                                    <input type="number" class="form-control" id="maleTaking"
                                        placeholder="Enter number of male graduates taking licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleTaking" class="form-label">Female Graduates:</label>
                                    <input type="number" id="femaleTaking" class="form-control" placeholder="Enter number of female graduates taking licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="takedPrograms" class="form-label">Program:</label>
                                    <select id="takedPrograms" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">Bachelor of Science Business Administration Major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">Bachelor of Science Business Administration Major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">Bachelor of Science Business Administration Major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">Bachelor of Science in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">Bachelor of Science in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">Bachelor of Arts in Communication</option>
                                            <option value="Bachelor of Science in Industrial Engineering">Bachelor of Science in Industrial Engineering</option>
                                            <option value="Bachelor of Science in Industrial Technology">Bachelor of Science in Industrial Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">Bachelor of Industrial Technology - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">Bachelor of Industrial Technology - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">Bachelor of Industrial Technology - Instrumental and Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">Bachelor of Secondary Education Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of Secondary Education Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of Secondary Education Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addTakingGrads">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

            <button type="button" class="add-btn" onclick="addApprovedVehicle()">
                <i class="fas fa-plus"></i> Add Another Approved Vehicle
            </button>
            <br>

            <div class="fuel-consumption-container" id="fuelConsumptionVehicle">
                <h3>Private Vehicles Entering the Campus</h3>
                <div class="fuel-consumption-entry">
                    <!-- Fuel consumption of campus-owned vehicles (per vehicle, per month) -->
                    <h3>Fuel consumption of campus-owned vehicles (per vehicle, per month)</h3>
                    <div class="input-group">
                        <label for="januaryFuel">January:</label>
                        <input type="number" id="januaryFuel" name="january_fuel[]"
                            placeholder="Enter fuel consumption in January" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="februaryFuel">February:</label>
                        <input type="number" id="februaryFuel" name="february_fuel[]"
                            placeholder="Enter fuel consumption in February" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="marchFuel">March:</label>
                        <input type="number" id="marchFuel" name="march_fuel[]"
                            placeholder="Enter fuel consumption in March" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="aprilFuel">April:</label>
                        <input type="number" id="aprilFuel" name="april_fuel[]"
                            placeholder="Enter fuel consumption in April" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="mayFuel">May:</label>
                        <input type="number" id="mayFuel" name="may_fuel[]" placeholder="Enter fuel consumption in May"
                            min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="juneFuel">June:</label>
                        <input type="number" id="juneFuel" name="june_fuel[]"
                            placeholder="Enter fuel consumption in June" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="julyFuel">July:</label>
                        <input type="number" id="julyFuel" name="july_fuel[]"
                            placeholder="Enter fuel consumption in July" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="augustFuel">August:</label>
                        <input type="number" id="augustFuel" name="august_fuel[]"
                            placeholder="Enter fuel consumption in August" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="septemberFuel">September:</label>
                        <input type="number" id="septemberFuel" name="september_fuel[]"
                            placeholder="Enter fuel consumption in September" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="octoberFuel">October:</label>
                        <input type="number" id="octoberFuel" name="october_fuel[]"
                            placeholder="Enter fuel consumption in October" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="novemberFuel">November:</label>
                        <input type="number" id="novemberFuel" name="november_fuel[]"
                            placeholder="Enter fuel consumption in November" min="0" required>
                    </div>
                    <div class="input-group">
                        <label for="decemberFuel">December:</label>
                        <input type="number" id="decemberFuel" name="december_fuel[]"
                            placeholder="Enter fuel consumption in December" min="0" required>
                    </div>

                    <button type="button" class="remove-btn" onclick="removeFuelConsumptionVehicle(this)"><i
                            class="fa-solid fa-trash-can"></i> Remove Fuel Consumption Vehicle</button>
                </div>
            </div>

            <button type="button" class="add-btn" onclick="addFuelConsumptionVehicle()">
                <i class="fas fa-plus"></i> Add Another Fuel Consumption Vehicle
            </button>
            <br>

            <div class="input-group">
                <label for="evidence-fuel">Evidence</label>
                <div class="file-input-container">
                    <input type="file" id="evidence-fuel" name="evidence_fuel" accept=".pdf, .xlsx, .xls" />
                    <span class="remove-icon" onclick="removeFile('evidence-fuel')">&times;</span> <!-- Remove icon -->
                </div>
            </div>
            <span><i>*File must be in format of pdf or excel (pdf, xls, xslx)</i></span>
            <br>
            <br>

            <div class="input-group">
                <label for="energy-consumption">Percentage of the campus total energy consumption was used as fuel for
                    campus-owned vehicles:</label>
                <input type="number" id="energyConsumption" name="energy_consumption" min="0" step="0.01"
                    placeholder="Enter percentage of energy consumption">
            </div>


            <h3>Total number of private vehicles entering the campus (per month)</h3>
            <div class="input-group">
                <label for="janPrivVehicles">January:</label>
                <input type="number" id="janPrivVehicles" name="january_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for January">
            </div>
            <div class="input-group">
                <label for="febPrivVehicles">February:</label>
                <input type="number" id="febPrivVehicles" name="february_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for February">
            </div>
            <div class="input-group">
                <label for="marPrivVehicles">March:</label>
                <input type="number" id="marPrivVehicles" name="march_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for March">
            </div>
            <div class="input-group">
                <label for="aprPrivVehicles">April:</label>
                <input type="number" id="aprPrivVehicles" name="april_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for April">
            </div>
            <div class="input-group">
                <label for="mayPrivVehicles">May:</label>
                <input type="number" id="mayPrivVehicles" name="may_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for May">
            </div>
            <div class="input-group">
                <label for="junPrivVehicles">June:</label>
                <input type="number" id="junPrivVehicles" name="june_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for June">
            </div>
            <div class="input-group">
                <label for="julPrivVehicles">July:</label>
                <input type="number" id="julPrivVehicles" name="july_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for July">
            </div>
            <div class="input-group">
                <label for="augPrivVehicles">August:</label>
                <input type="number" id="augPrivVehicles" name="august_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for August">
            </div>
            <div class="input-group">
                <label for="sepPrivVehicles">September:</label>
                <input type="number" id="sepPrivVehicles" name="september_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for September">
            </div>
            <div class="input-group">
                <label for="octPrivVehicles">October:</label>
                <input type="number" id="octPrivVehicles" name="october_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for October">
            </div>
            <div class="input-group">
                <label for="novPrivVehicles">November:</label>
                <input type="number" id="novPrivVehicles" name="november_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for November">
            </div>
            <div class="input-group">
                <label for="decPrivateVehicles">December:</label>
                <input type="number" id="decPrivateVehicles" name="december_private_vehicles[]" min="0"
                    placeholder="Enter private vehicles for December">
            </div>


            <h3>Categories:</h3>
            <div class="input-group">
                <label for="vehicle-category">Select Category:</label>
                <select id="vehicleCategory" name="vehicle_category">
                    <option value="car">Car</option>
                    <option value="truck">Truck</option>
                    <option value="bus">Bus</option>
                    <option value="motorcycle">Motorcycle</option>
                    <option value="tricycle">Tricycle</option>
                </select>
            </div>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence</label>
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