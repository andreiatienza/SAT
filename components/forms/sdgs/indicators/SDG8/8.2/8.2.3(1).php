<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/g8.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
    
</head>

<body>

    <form id="employeeOrganizationsForm" action="" method="POST">

        <div class="research-form">
            <h2>8.2.3 Employment practice union</h2>

            <!-- Total Number of Existing Employee Organizations -->
            <div class="input-group">
                <label for="totalOrganizations">Total number of existing employee organizations:</label>
                <input type="number" id="totalOrganizations" name="total_organizations"
                    placeholder="Enter total number of organizations" min="0" required>
            </div>
            <br>

            <!-- Internal Recognized Organizations Membership -->
            <div class="input-group">
                <label for="internalMembers">Total number of faculty/employees who are members of internal recognized
                    organizations:</label>
                <input type="number" id="internalMembers" name="internal_members"
                    placeholder="Enter total members of internal organizations" min="0" required>
            </div>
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

            <!-- External Organizations Membership -->
            <div class="input-group">
                <label for="externalMembers">Total number of faculty/employees who are members of external
                    organizations:</label>
                <input type="number" id="externalMembers" name="external_members"
                    placeholder="Enter total members of external organizations" min="0" required>
            </div>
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

            <!-- Percentage of Employee Population -->
            <div class="input-group">
                <label for="internalPercentage">Percentage of employee population who are members of internal recognized
                    organizations:</label>
                <input type="number" id="internalPercentage" name="internal_percentage"
                    placeholder="Enter percentage of internal members" min="0" max="100" required>
            </div>
            <div class="input-group">
                <label for="externalPercentage">Percentage of employee population who have membership in external
                    organizations:</label>
                <input type="number" id="externalPercentage" name="external_percentage"
                    placeholder="Enter percentage of external members" min="0" max="100" required>
            </div>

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
                <button type="submit" class="submit-btn">Submit</button>
            </div>
        </div>
    </form>
    
    

    
</body>

</html>