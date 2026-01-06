<!-- Office Selection Modal -->
<div class="modal fade" id="sdg<?php echo $sdg_id; ?>" aria-hidden="true" data-bs-backdrop="static" aria-labelledby="sdg<?php echo $sdg_id; ?>Label" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="sdg<?php echo $sdg_id; ?>Label">Select an Office:</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="info">
                    <p><strong>Note:</strong> Please select an office first, then choose the relevant indicators.</p>
                </div>
                <h5>Office of the Chancellor</h5>
                <div class="option">
                    <input type="checkbox" id="internal-audit" name="selected_office[]" class="checkbox" value="Internal Audit">
                    <label for="internal-audit">Internal Audit</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="quality-assurance" class="checkbox" name="selected_office[]" value="Quality Assurance Management">
                    <label for="quality-assurance">Quality Assurance Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="sustainable-development" class="checkbox" name="selected_office[]" value="Sustainable Development">
                    <label for="sustainable-development">Sustainable Development</label>
                </div>
                <h5>Vice Chancellor for Development and External Affairs</h5>
                <div class="option">
                    <input type="checkbox" id="external-affairs" class="checkbox" name="selected_office[]" value="External Affairs">
                    <label for="external-affairs">External Affairs</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="ict-services" class="checkbox" name="selected_office[]" value="ICT Services">
                    <label for="ict-services">ICT Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="planning-development" class="checkbox" name="selected_office[]" value="Planning and Development">
                    <label for="planning-development">Planning and Development</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="resource-generation" class="checkbox" name="selected_office[]" value="Resource Generation">
                    <label for="resource-generation">Resource Generation</label>
                </div>
                <h5>Vice Chancellor for Academic Affairs</h5>
                <div class="option">
                    <input type="checkbox" id="college-accountancy" class="checkbox" name="selected_office[]" value="College of Accountancy, Business and Economics">
                    <label for="college-accountancy">College of Accountancy, Business and Economics</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-arts" class="checkbox" name="selected_office[]" value="College of Arts and Sciences">
                    <label for="college-arts">College of Arts and Sciences</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-engineering" class="checkbox" name="selected_office[]" value="College of Engineering">
                    <label for="college-engineering">College of Engineering</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-engineering-tech" class="checkbox" name="selected_office[]" value="College of Engineering Technology">
                    <label for="college-engineering-tech">College of Engineering Technology</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-informatics" class="checkbox" name="selected_office[]" value="College of Informatics and Computing Sciences">
                    <label for="college-informatics">College of Informatics and Computing Sciences</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="college-teacher-education" class="checkbox" name="selected_office[]" value="College of Teacher Education">
                    <label for="college-teacher-education">College of Teacher Education</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="culture-arts" class="checkbox" name="selected_office[]" value="Culture and Arts">
                    <label for="culture-arts">Culture and Arts</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="guidance-counseling" class="checkbox" name="selected_office[]" value="Guidance and Counseling">
                    <label for="guidance-counseling">Guidance and Counseling</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="library-services" class="checkbox" name="selected_office[]" value="Library Services">
                    <label for="library-services">Library Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="nstp" class="checkbox" name="selected_office[]" value="National Service Training Program">
                    <label for="nstp">National Service Training Program</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="ojt" class="checkbox" name="selected_office[]" value="OJT">
                    <label for="ojt">OJT</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="registration-services" class="checkbox" name="selected_office[]" value="Registration Services">
                    <label for="registration-services">Registration Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="scholarship-finance" class="checkbox" name="selected_office[]" value="Scholarship and Financial Assistance">
                    <label for="scholarship-finance">Scholarship and Financial Assistance</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="sports-dev" class="checkbox" name="selected_office[]" value="Sports and Development">
                    <label for="sports-dev">Sports and Development</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="student-discipline" class="checkbox" name="selected_office[]" value="Student Discipline">
                    <label for="student-discipline">Student Discipline</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="student-org" class="checkbox" name="selected_office[]" value="Student Organization and Activities">
                    <label for="student-org">Student Organization and Activities</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="testing-admission" class="checkbox" name="selected_office[]" value="Testing and Admission">
                    <label for="testing-admission">Testing and Admission</label>
                </div>
                <h5>Vice Chancellor for Administration and Finance</h5>
                <div class="option">
                    <input type="checkbox" id="accounting" class="checkbox" name="selected_office[]" value="Accounting">
                    <label for="accounting">Accounting</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="budget" class="checkbox" name="selected_office[]" value="Budget">
                    <label for="budget">Budget</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="cashiering-disbursing" class="checkbox" name="selected_office[]" value="Cashiering/Disbursing">
                    <label for="cashiering-disbursing">Cashiering/Disbursing</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="environment-management" class="checkbox" name="selected_office[]" value="Environment Management Unit">
                    <label for="environment-management">Environment Management Unit</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="gen-serv" class="checkbox" name="selected_office[]" value="General Services">
                    <label for="gen-serv">General Services</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="human-rsrce" class="checkbox" name="selected_office[]" value="Human Resource Management">
                    <label for="human-rsrce">Human Resource Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="procurement" class="checkbox" name="selected_office[]" value="Procurement">
                    <label for="procurement">Procurement</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="project-facilities" class="checkbox" name="selected_office[]" value="Project Facilities and Management">
                    <label for="project-facilities">Project Facilities and Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="property-supply" class="checkbox" name="selected_office[]" value="Property and Supply Management">
                    <label for="property-supply">Property and Supply Management</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="records-mngt" class="checkbox" name="selected_office[]" value="Records Management">
                    <label for="records-mngt">Records Management</label>
                </div>
                <h5>Vice Chancellor for Research, Development and Extension Services</h5>
                <div class="option">
                    <input type="checkbox" id="extsion" class="checkbox" name="selected_office[]" value="Extension">
                    <label for="extsion">Extension</label>
                </div>
                <div class="option">
                    <input type="checkbox" id="rsch" class="checkbox" name="selected_office[]" value="Research">
                    <label for="rsch">Research</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-target="#sdgModal<?php echo $sdg_id; ?>" data-bs-toggle="modal" data-bs-dismiss="modal">Back to Indicators</button>
                <button type="submit" id="saveChangesBtn<?php echo $sdg_id; ?>" class="btn btn-primary">
                    <span id="saveBtnText<?php echo $sdg_id; ?>">Save changes</span>
                    <span id="saveBtnLoader<?php echo $sdg_id; ?>" style="display: none;">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="margin-right: 5px;"></span>
                        Saving...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div> 