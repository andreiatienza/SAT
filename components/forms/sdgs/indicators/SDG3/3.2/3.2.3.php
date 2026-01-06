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
    <title>SDG 3 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg3.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted3.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>

    <form id="sportsForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">3.2.3 Shared Sport Facilities</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group">
                <label for="shareFacilities">Does your campus share sports facilities with the
                    general public?</label>
                <select id="shareFacilities" name="share_facilities" >
                    <option value="" disabled selected hidden>Select an option</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                </select>
            </div>

            <div class="input-group">
                <label for="totalApprovedRequests">Total number of approved requests
                    from the community on the use of sport facilities (annual):</label>
                <input type="number" id="totalApprovedRequests" name="total_approved_requests" readonly value="0"
                    >
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> Facility Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sportsModal"><i
                        class="fas fa-plus"></i> Add Facility
                    Details</button>

                <div class="modal fade" id="sportsModal" tabindex="-1" aria-labelledby="sportsModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="sportsModalLabel">Add Sports Facility
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="facilityType" class="form-label"><i class="fa-solid fa-house"></i> Facility type:</label>
                                    <input type="text" class="form-control" id="facilityType"
                                        placeholder="Enter facility type (e.g., Gymnasium, outdoor field)" >
                                </div>
                                <div class="mb-3">
                                    <label for="communityLevel" class="form-label"><i class="fa-solid fa-people-arrows"></i> Level of Community:</label>
                                    <select id="communityLevel" class="form-control">
                                        <option value="" disabled selected>Select an option</option>
                                        <option value="Local">Local</option>
                                        <option value="Regional">Regional</option>
                                        <option value="National">National</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="eventTitle" class="form-label"><i class="fa-solid fa-heading"></i> Title/Type of Event:</label>
                                    <input type="text" class="form-control" id="eventTitle"
                                        placeholder="Enter title/type of event" >
                                </div>
                                <div class="mb-3">
                                    <label for="numberOfHours" class="form-label"><i class="fa-solid fa-hourglass-half"></i> No. of hours:</label>
                                    <input type="number" class="form-control" id="numberOfHours"
                                        placeholder="Enter number of hours" min="0" >
                                </div>
                                <div class="mb-3">
                                    <label for="isPaid" class="form-label"><i class="fa-solid fa-money-bill-1-wave"></i> Cost:</label>
                                    <select id="isPaid" class="form-control">
                                        <option value="" disabled selected>Select an option</option>
                                        <option value="Paid">Paid</option>
                                        <option value="Free">Free</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addSportsButton">Add Sports
                                    Facility</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

                <table class="table table-striped" id="sportsTable">
                    <thead>
                        <tr>
                            <th scope="col">Facility type</th>
                            <th scope="col">Community Level</th>
                            <th scope="col">Title/Type of Event</th>
                            <th scope="col">No. of hours</th>
                            <th scope="col">Paid?</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <div class="input-group">
                <label for="totalGuestMale">Total number of male guests benefited from free access</label>
                <input type="number" name="total_guest_male" id="totalGuestMale"
                    placeholder="Enter number of male guests benefited from free access" min="0" >
            </div>

            <div class="input-group">
                <label for="totalGuestFemale">Total number of female guests benefited from free access</label>
                <input type="number" name="total_guest_female" id="totalGuestFemale"
                    placeholder="Enter number of female guests benefited from free access" min="0" >
            </div>

            <div class="input-group">
                <label for="amountGenerated">Total amount generated from paid access to sport facilities</label>
                <input type="number" name="amount_generated" id="amountGenerated"
                    placeholder="Enter amount generated from paid access to sport facilities" min="0" >
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg3_js/3.2.3.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>