<!-- Reusable Modal for Office Selection -->
<div class="modal fade" id="officeModal" aria-hidden="true" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="modalTitle">Select an Office:</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="info">
                    <p><strong>Note:</strong> Please select an office first, then choose the relevant indicators.
                    </p>
                </div>
                <!-- Office Checkboxes -->
                <h5>Office of the Chancellor</h5>
                <div class="option">
                    <input type="checkbox" id="internal-audit" name="selected_office[]" value="Internal Audit"
                        class="checkbox">
                    <label for="internal-audit">Internal Audit</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="quality-assurance" name="selected_office[]" class="checkbox"
                        value="Quality Assurance Management" onchange="updateSelectedOffice()">
                    <label for="quality-assurance">Quality Assurance Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="sustainable-development" name="selected_office[]" class="checkbox"
                        value="Sustainable Development" onchange="updateSelectedOffice()">
                    <label for="sustainable-development">Sustainable Development</label>
                </div>
                <h5>Vice Chancellor for Development and External Affairs</h5>
                <div class="option">
                    <input type="checkbox" id="planning-development" name="selected_office[]" class="checkbox"
                        value="Planning and Development">
                    <label for="planning-development">Planning and Development</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="external-affairs" name="selected_office[]" class="checkbox"
                        value="External Affairs">
                    <label for="external-affairs">External Affairs</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="resource-generation" name="selected_office[]" class="checkbox"
                        value="Resource Generation">
                    <label for="resource-generation">Resource Generation</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="ict-services" name="selected_office[]" class="checkbox"
                        value="ICT Services">
                    <label for="ict-services">ICT Services</label>
                </div>
                <h5>Vice Chancellor for Academic Affairs</h5>
                <div class="option">
                    <input type="checkbox" id="college-arts" name="selected_office[]" class="checkbox"
                        value="College of Arts and Sciences">
                    <label for="college-arts">College of Arts and Sciences</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-accountancy" name="selected_office[]" class="checkbox"
                        value="College of Accountancy, Business and Economics">
                    <label for="college-accountancy">College of Accountancy, Business and Economics</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-informatics" name="selected_office[]" class="checkbox"
                        value="College of Informatics and Computing Sciences">
                    <label for="college-informatics">College of Informatics and Computing Sciences</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-engineering-tech" name="selected_office[]" class="checkbox"
                        value="College of Engineering Technology">
                    <label for="college-engineering-tech">College of Engineering Technology</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-teacher-education" name="selected_office[]" class="checkbox"
                        value="College of Teacher Education">
                    <label for="college-teacher-education">College of Teacher Education</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-engineering" name="selected_office[]" class="checkbox"
                        value="College of Engineering">
                    <label for="college-engineering">College of Engineering</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="culture-arts" name="selected_office[]" class="checkbox"
                        value="Culture and Arts">
                    <label for="culture-arts">Culture and Arts</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="testing-admission" name="selected_office[]" class="checkbox"
                        value="Testing and Admission">
                    <label for="testing-admission">Testing and Admission</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="registration-services" name="selected_office[]" class="checkbox"
                        value="Registration Services">
                    <label for="registration-services">Registration Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="scholarship-finance" name="selected_office[]" class="checkbox"
                        value="Scholarship and Financial Assistance">
                    <label for="scholarship-finance">Scholarship and Financial Assistance</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="guidance-counseling" name="selected_office[]" class="checkbox"
                        value="Guidance and Counseling">
                    <label for="guidance-counseling">Guidance and Counseling</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="library-services" name="selected_office[]" class="checkbox"
                        value="Library Services">
                    <label for="library-services">Library Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="student-org" name="selected_office[]" class="checkbox"
                        value="Student Organization and Activities">
                    <label for="student-org">Student Organization and Activities</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="student-discipline" name="selected_office[]" class="checkbox"
                        value="Student Discipline">
                    <label for="student-discipline">Student Discipline</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="sports-dev" name="selected_office[]" class="checkbox"
                        value="Sports and Development">
                    <label for="sports-dev">Sports and Development</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="ojt" name="selected_office[]" class="checkbox" value="OJT">
                    <label for="ojt">OJT</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="nstp" name="selected_office[]" class="checkbox"
                        value="National Service Training Program">
                    <label for="nstp">National Service Training Program</label>
                </div>
                <h5>Vice Chancellor for Administration and Finance</h5>
                <div class="option">
                    <input type="checkbox" id="human-rsrce" name="selected_office[]" class="checkbox"
                        value="Human Resource Management">
                    <label for="human-rsrce">Human Resource Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="records-mngt" name="selected_office[]" class="checkbox"
                        value="Records Management">
                    <label for="records-mngt">Records Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="procurement" name="selected_office[]" class="checkbox"
                        value="Procurement">
                    <label for="procurement">Procurement</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="finance" name="selected_office[]" class="checkbox" value="Finance">
                    <label for="finance">Finance</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="property" name="selected_office[]" class="checkbox"
                        value="Property Management">
                    <label for="property">Property Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="gen-serv" name="selected_office[]" class="checkbox"
                        value="General Services">
                    <label for="gen-serv">General Services</label>
                </div>
                <h5>Vice Chancellor for Research, Development and Extension Services</h5>
                <div class="option">
                    <input type="checkbox" id="extsion" name="selected_office[]" class="checkbox" value="Extension">
                    <label for="extsion">Extension</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="rsch" name="selected_office[]" class="checkbox" value="Research">
                    <label for="rsch">Research</label>
                </div>
            </div>
            <div class="modal-footer">
                <input type="hidden" name="selected_office" id="selected_office">
                <button class="btn btn-primary" id="chooseIndicatorsBtn">Choose Indicators</button>
            </div>
        </div>
    </div>
</div>

<script>
    function updateSelectedOffice() {
        var selectedOffices = [];
        $('input[name="selected_office[]"]:checked').each(function () {
            selectedOffices.push($(this).val());
        });
        $('#selected_office').val(selectedOffices.join(',')); // Update the hidden input
    }

    // Store the selected offices in sessionStorage and trigger the SDG modal
    document.getElementById('chooseIndicatorsBtn').addEventListener('click', function () {
        var selectedOffices = $('#selected_office').val();
        sessionStorage.setItem('selectedOffices', selectedOffices); // Store in sessionStorage
        $('#officeModal').modal('hide'); // Hide the office modal
        $('#sdgModal1').modal('show'); // Show the SDG modal
    });
</script>