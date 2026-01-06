<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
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
    <link rel="stylesheet" href="../../../../../../styles/sdg7.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted7.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="vehicleFuelConsumptionForm" method="POST" enctype="multipart/form-data">

        <div class="research-form fade-in">
            <h2 class="header">7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of campus-owned vehicles -->
            <div class="input-group">
                <label for="totalCampusVehicles">Total number of campus-owned vehicles:</label>
                <input type="number" id="totalCampusVehicles" name="total_campus_vehicles"
                    placeholder="Enter total number of vehicles" value="0" readonly>
            </div>

            <fieldset>
                <legend>Approved and Served Vehicle Request Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#apprServeModal"><i
                        class="fas fa-plus"></i> Add Vehicle
                    Details</button>

                <div class="modal fade" id="apprServeModal" tabindex="-1" aria-labelledby="apprServeModalLabel">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="apprServeModalLabel">Add Vehicles</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="vehicleDescription" class="form-label">Vehicle Description:</label>
                                    <input type="text" class="form-control" id="vehicleDescription"
                                        placeholder="Enter the type or model of the vehicle">
                                </div>

                                <div class="mb-3">
                                    <label for="vehicleCategory" class="form-label">Vehicle Category:</label>
                                    <select id="vehicleCategory" class="form-control" required>
                                        <option selected hidden value="">Select a category</option>
                                        <option value="car">Car</option>
                                        <option value="truck">Truck</option>
                                        <option value="bus">Bus</option>
                                        <option value="motorcycle">Motorcycle</option>
                                        <option value="tricycle">Tricycle</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="januaryRequests" class="form-label">January</label>
                                    <input type="number" class="form-control" id="januaryRequests"
                                        placeholder="Enter the number of approved and served vehicles for January">
                                </div>
                                <div class="mb-3">
                                    <label for="februaryRequests" class="form-label">February</label>
                                    <input type="number" class="form-control" id="februaryRequests"
                                        placeholder="Enter the number of approved and served vehicles for February">
                                </div>
                                <div class="mb-3">
                                    <label for="marchRequests" class="form-label">March</label>
                                    <input type="number" class="form-control" id="marchRequests"
                                        placeholder="Enter the number of approved and served vehicles for March">
                                </div>
                                <div class="mb-3">
                                    <label for="aprilRequests" class="form-label">April</label>
                                    <input type="number" class="form-control" id="aprilRequests"
                                        placeholder="Enter the number of approved and served vehicles for April">
                                </div>
                                <div class="mb-3">
                                    <label for="mayRequests" class="form-label">May</label>
                                    <input type="number" class="form-control" id="mayRequests"
                                        placeholder="Enter the number of approved and served vehicles for May">
                                </div>
                                <div class="mb-3">
                                    <label for="juneRequests" class="form-label">June</label>
                                    <input type="number" class="form-control" id="juneRequests"
                                        placeholder="Enter the number of approved and served vehicles for June">
                                </div>
                                <div class="mb-3">
                                    <label for="julyRequests" class="form-label">July</label>
                                    <input type="number" class="form-control" id="julyRequests"
                                        placeholder="Enter the number of approved and served vehicles for July">
                                </div>
                                <div class="mb-3">
                                    <label for="augustRequests" class="form-label">August</label>
                                    <input type="number" class="form-control" id="augustRequests" octoberRequests
                                        placeholder="Enter the number of approved and served vehicles for August">
                                </div>
                                <div class="mb-3">
                                    <label for="septemberRequests" class="form-label">September</label>
                                    <input type="number" class="form-control" id="septemberRequests"
                                        placeholder="Enter the number of approved and served vehicles for January">
                                </div>
                                <div class="mb-3">
                                    <label for="octoberRequests" class="form-label">October</label>
                                    <input type="number" class="form-control" id="octoberRequests"
                                        placeholder="Enter the number of approved and served vehicles for October">
                                </div>
                                <div class="mb-3">
                                    <label for="novemberRequests" class="form-label">November</label>
                                    <input type="number" class="form-control" id="novemberRequests"
                                        placeholder="Enter the number of approved and served vehicles for November">
                                </div>
                                <div class="mb-3">
                                    <label for="decemberRequests" class="form-label">December</label>
                                    <input type="number" class="form-control" id="decemberRequests"
                                        placeholder="Enter the number of approved and served vehicles for December">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addAprServeVehicle">Add
                                    Vehicle</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

                <div class="table-responsive">
                    <table class="table table-striped" id="elidgeTable">
                        <thead>
                            <tr>
                                <th scope="col">Vehicle</th>
                                <th scope="col">Vehicle Category</th>
                                <th scope="col">January</th>
                                <th scope="col">February</th>
                                <th scope="col">March</th>
                                <th scope="col">April</th>
                                <th scope="col">May</th>
                                <th scope="col">June</th>
                                <th scope="col">July</th>
                                <th scope="col">August</th>
                                <th scope="col">September</th>
                                <th scope="col">October</th>
                                <th scope="col">November</th>
                                <th scope="col">December</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </fieldset>

            <fieldset>
                <legend>Fuel Consumption of Campus-Owned Vehicle Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                    data-bs-target="#fuelConsuptionModal"><i class="fas fa-plus"></i> Add Vehicle
                    Details</button>

                <div class="modal fade" id="fuelConsuptionModal" tabindex="-1"
                    aria-labelledby="fuelConsuptionModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="fuelConsuptionModalLabel">Add Vehicles</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="fuelVehicleDescription" class="form-label">Vehicle Description:</label>
                                    <input type="text" class="form-control" id="fuelVehicleDescription"
                                        placeholder="Enter the type or model of the vehicle">
                                </div>

                                <div class="mb-3">
                                    <label for="fuelVehicleCategory" class="form-label">Vehicle Category:</label>
                                    <select id="fuelVehicleCategory" class="form-control" required>
                                        <option selected hidden value="">Select a category</option>
                                        <option value="car">Car</option>
                                        <option value="truck">Truck</option>
                                        <option value="bus">Bus</option>
                                        <option value="motorcycle">Motorcycle</option>
                                        <option value="tricycle">Tricycle</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="januaryFuel" class="form-label">January</label>
                                    <input type="number" class="form-control" id="januaryFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for January">
                                </div>
                                <div class="mb-3">
                                    <label for="februaryFuel" class="form-label">February</label>
                                    <input type="number" class="form-control" id="februaryFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for February">
                                </div>
                                <div class="mb-3">
                                    <label for="marchFuel" class="form-label">March</label>
                                    <input type="number" class="form-control" id="marchFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for March">
                                </div>
                                <div class="mb-3">
                                    <label for="aprilFuel" class="form-label">April</label>
                                    <input type="number" class="form-control" id="aprilFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for April">
                                </div>
                                <div class="mb-3">
                                    <label for="mayFuel" class="form-label">May</label>
                                    <input type="number" class="form-control" id="mayFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for May">
                                </div>
                                <div class="mb-3">
                                    <label for="juneFuel" class="form-label">June</label>
                                    <input type="number" class="form-control" id="juneFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for June">
                                </div>
                                <div class="mb-3">
                                    <label for="julyFuel" class="form-label">July</label>
                                    <input type="number" class="form-control" id="julyFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for July">
                                </div>
                                <div class="mb-3">
                                    <label for="augustFuel" class="form-label">August</label>
                                    <input type="number" class="form-control" id="augustFuel" octoberRequests
                                        placeholder="Enter fuel consumption of campus-owned vehicle for August">
                                </div>
                                <div class="mb-3">
                                    <label for="septemberFuel" class="form-label">September</label>
                                    <input type="number" class="form-control" id="septemberFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for January">
                                </div>
                                <div class="mb-3">
                                    <label for="octoberFuel" class="form-label">October</label>
                                    <input type="number" class="form-control" id="octoberFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for October">
                                </div>
                                <div class="mb-3">
                                    <label for="novemberFuel" class="form-label">November</label>
                                    <input type="number" class="form-control" id="novemberFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for November">
                                </div>
                                <div class="mb-3">
                                    <label for="decemberFuel" class="form-label">December</label>
                                    <input type="number" class="form-control" id="decemberFuel"
                                        placeholder="Enter fuel consumption of campus-owned vehicle for December">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addFuelConsumption">Add
                                    Vehicle</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

                <div class="table-responsive">
                    <table class="table table-striped" id="fuelTable">
                        <thead>
                            <tr>
                                <th scope="col">Vehicle</th>
                                <th scope="col">Vehicle Category</th>
                                <th scope="col">January</th>
                                <th scope="col">February</th>
                                <th scope="col">March</th>
                                <th scope="col">April</th>
                                <th scope="col">May</th>
                                <th scope="col">June</th>
                                <th scope="col">July</th>
                                <th scope="col">August</th>
                                <th scope="col">September</th>
                                <th scope="col">October</th>
                                <th scope="col">November</th>
                                <th scope="col">December</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </fieldset>
            <br>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Campus vehicle usage and fuel consumption monthly report
                    Plate Number/Vehicle Type/Brand/Fuel consumption/Current
                    Mileage/No. of requests served</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            <br>

            <fieldset>
                <legend>Private Vehicle Entering Campus Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                    data-bs-target="#privateVehicleModal"><i class="fas fa-plus"></i> Add Vehicle
                    Details</button>

                <div class="modal fade" id="privateVehicleModal" tabindex="-1"
                    aria-labelledby="privateVehicleModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="privateVehicleModalLabel">Add Vehicles</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="januaryPrivate" class="form-label">January</label>
                                    <input type="number" class="form-control" id="januaryPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in January">
                                </div>
                                <div class="mb-3">
                                    <label for="februaryPrivate" class="form-label">February</label>
                                    <input type="number" class="form-control" id="februaryPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in February">
                                </div>
                                <div class="mb-3">
                                    <label for="marchPrivate" class="form-label">March</label>
                                    <input type="number" class="form-control" id="marchPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in March">
                                </div>
                                <div class="mb-3">
                                    <label for="aprilPrivate" class="form-label">April</label>
                                    <input type="number" class="form-control" id="aprilPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in April">
                                </div>
                                <div class="mb-3">
                                    <label for="mayPrivate" class="form-label">May</label>
                                    <input type="number" class="form-control" id="mayPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in May">
                                </div>
                                <div class="mb-3">
                                    <label for="junePrivate" class="form-label">June</label>
                                    <input type="number" class="form-control" id="junePrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in June">
                                </div>
                                <div class="mb-3">
                                    <label for="julyPrivate" class="form-label">July</label>
                                    <input type="number" class="form-control" id="julyPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in July">
                                </div>
                                <div class="mb-3">
                                    <label for="augustPrivate" class="form-label">August</label>
                                    <input type="number" class="form-control" id="augustPrivate" octoberRequests
                                        placeholder="Enter the number of private vehicles that entered campus in August">
                                </div>
                                <div class="mb-3">
                                    <label for="septemberPrivate" class="form-label">September</label>
                                    <input type="number" class="form-control" id="septemberPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in September">
                                </div>
                                <div class="mb-3">
                                    <label for="octoberPrivate" class="form-label">October</label>
                                    <input type="number" class="form-control" id="octoberPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in October">
                                </div>
                                <div class="mb-3">
                                    <label for="novemberPrivate" class="form-label">November</label>
                                    <input type="number" class="form-control" id="novemberPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in November">
                                </div>
                                <div class="mb-3">
                                    <label for="decemberPrivate" class="form-label">December</label>
                                    <input type="number" class="form-control" id="decemberPrivate"
                                        placeholder="Enter the number of private vehicles that entered campus in December">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPrivateCampus">Add
                                    Vehicle</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

                <div class="table-responsive">
                    <table class="table table-striped" id="privateVehicleTable">
                        <thead>
                            <tr>
                                <th scope="col">January</th>
                                <th scope="col">February</th>
                                <th scope="col">March</th>
                                <th scope="col">April</th>
                                <th scope="col">May</th>
                                <th scope="col">June</th>
                                <th scope="col">July</th>
                                <th scope="col">August</th>
                                <th scope="col">September</th>
                                <th scope="col">October</th>
                                <th scope="col">November</th>
                                <th scope="col">December</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </fieldset>
            <br>
            
            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Security report</span>
                <div class="file-input-container">
                    <input type="file" id="evidence2" name="evidence1[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence2', 'fileList2')" />
                </div>
                <ul id="fileList2"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            <br>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
    <script src="../../../../../../javascript/sdg7_js/7.3.2.2.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>