// Global variables
        let researchCounter = 0;
        let editIndex = -1;
        let isEditing = false;
        
        // DOM elements
        const researchTable = document.getElementById('researchTable');
        const totalResearchPartner = document.getElementById('totalResearchPartner');
        const researchCounterBadge = document.getElementById('researchCounter');
        const yearSelect = document.getElementById('yearSelect');
        const formProgress = document.getElementById('formProgress');
        const modalAlert = document.getElementById('modalAlert');
        const emptyMessage = document.getElementById('emptyMessage');
        
        // Form fields
        const researchTitleInput = document.getElementById('researchTitle');
        const authorInput = document.getElementById('author');
        const yearPublicationInput = document.getElementById('yearPublication');
        const totalCitationsInput = document.getElementById('TotalCitations');
        
        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            updateProgressBar();
            
            // Year selection change
            yearSelect.addEventListener('change', function() {
                updateProgressBar();
            });
        });
        
        // Add research button click handler
        document.getElementById('addResearchButton').addEventListener('click', function() {
            // Validate form fields
            if (!validateResearchForm()) {
                modalAlert.classList.remove('d-none');
                return;
            }
            
            modalAlert.classList.add('d-none');
            
            const researchTitle = researchTitleInput.value;
            const author = authorInput.value;
            const yearPublication = yearPublicationInput.value;
            const totalCitations = totalCitationsInput.value;
            
            if (isEditing) {
                // Update existing row
                updateResearchRow(editIndex, researchTitle, author, yearPublication, totalCitations);
                isEditing = false;
                editIndex = -1;
            } else {
                // Add new row
                addResearchRow(researchTitle, author, yearPublication, totalCitations);
                researchCounter++;
            }
            
            // Update counter displays
            totalResearchPartner.value = researchCounter;
            researchCounterBadge.textContent = researchCounter;
            
            // Clear form fields
            clearResearchForm();
            
            // Hide modal
            const researchModal = bootstrap.Modal.getInstance(document.getElementById('researchModal'));
            researchModal.hide();
            
            // Update progress
            updateProgressBar();
            
            // Handle empty message
            toggleEmptyMessage();
        });
        
        // Function to validate the research form
        function validateResearchForm() {
            if (!researchTitleInput.value || !authorInput.value || 
                !yearPublicationInput.value || !totalCitationsInput.value) {
                return false;
            }
            return true;
        }
        
        // Function to add a new research row
        function addResearchRow(title, author, year, citations) {
            // Hide empty message if visible
            toggleEmptyMessage();
            
            const tbody = researchTable.querySelector('tbody');
            const newRow = document.createElement('tr');
            newRow.className = 'slide-in';
            newRow.innerHTML = `
                <td>${title}</td>
                <td>${author}</td>
                <td>${year}</td>
                <td>${citations}</td>
                <td>
                    <button type="button" class="btn btn-action edit" onclick="editResearch(${researchCounter})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-action delete" onclick="deleteResearch(${researchCounter})">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                    
                    <input type="hidden" name="research_title[]" value="${title}">
                    <input type="hidden" name="author[]" value="${author}">
                    <input type="hidden" name="year_publication[]" value="${year}">
                    <input type="hidden" name="total_citations[]" value="${citations}">
                </td>
            `;
            newRow.dataset.index = researchCounter;
            tbody.appendChild(newRow);
        }
        
        // Function to update existing research row
        function updateResearchRow(index, title, author, year, citations) {
            const row = document.querySelector(`tr[data-index="${index}"]`);
            if (row) {
                row.cells[0].textContent = title;
                row.cells[1].textContent = author;
                row.cells[2].textContent = year;
                row.cells[3].textContent = citations;
                
                // Update hidden inputs
                const hiddenInputs = row.querySelectorAll('input[type="hidden"]');
                hiddenInputs[0].value = title;
                hiddenInputs[1].value = author;
                hiddenInputs[2].value = year;
                hiddenInputs[3].value = citations;
            }
        }
        
        // Function to edit a research entry
        function editResearch(index) {
            const row = document.querySelector(`tr[data-index="${index}"]`);
            if (row) {
                isEditing = true;
                editIndex = index;
                
                // Populate form fields with row data
                researchTitleInput.value = row.cells[0].textContent;
                authorInput.value = row.cells[1].textContent;
                yearPublicationInput.value = row.cells[2].textContent;
                totalCitationsInput.value = row.cells[3].textContent;
                
                // Show modal
                const researchModal = new bootstrap.Modal(document.getElementById('researchModal'));
                researchModal.show();
                
                // Change modal title
                document.getElementById('researchModalLabel').innerHTML = '<i class="fas fa-edit"></i> Edit Research Details';
                document.getElementById('addResearchButton').innerHTML = '<i class="fas fa-save"></i> Save Changes';
            }
        }
        
        // Function to delete a research entry
        function deleteResearch(index) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This research entry will be removed",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#19486a',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const row = document.querySelector(`tr[data-index="${index}"]`);
                    if (row) {
                        row.classList.add('fade-out');
                        setTimeout(() => {
                            row.remove();
                            researchCounter--;
                            totalResearchPartner.value = researchCounter;
                            researchCounterBadge.textContent = researchCounter;
                            updateProgressBar();
                            toggleEmptyMessage();
                        }, 300);
                    }
                    
                    Swal.fire(
                        'Deleted!',
                        'The research entry has been removed.',
                        'success'
                    );
                }
            });
        }
        
        // Function to clear the research form
        function clearResearchForm() {
            researchTitleInput.value = '';
            authorInput.value = '';
            yearPublicationInput.value = '';
            totalCitationsInput.value = '';
            
            // Reset modal title
            document.getElementById('researchModalLabel').innerHTML = '<i class="fas fa-plus"></i> Add Research Details';
            document.getElementById('addResearchButton').innerHTML = '<i class="fas fa-plus"></i> Add Research';
        }
        
        // Function to limit input values
        function limitInput(input) {
            const currentYear = new Date().getFullYear();
            if (parseInt(input.value) > currentYear) {
                input.value = currentYear;
            }
            if (parseInt(input.value) < 1900) {
                input.value = 1900;
            }
        }
        
        // Function to confirm submission
        function confirmSubmission() {
            // Check if year is selected
            if (!yearSelect.value) {
                Swal.fire({
                    icon: 'error',
                    title: 'Year not selected',
                    text: 'Please select a year before submitting',
                    confirmButtonColor: '#19486a'
                });
                return;
            }
            
            // Check if any research entries have been added
            if (researchCounter === 0) {
                Swal.fire({
                    icon: 'error',
                    title: 'No research entries',
                    text: 'Please add at least one research entry before submitting',
                    confirmButtonColor: '#19486a'
                });
                return;
            }
            
            Swal.fire({
                title: 'Submit research data?',
                text: "Are you sure you want to submit this data?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#19486a',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, submit it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading indicator
                    Swal.fire({
                        title: 'Submitting...',
                        html: 'Please wait while we process your submission',
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            // Submit the form
                            document.getElementById('researchForm').submit();
                        }
                    });
                }
            });
        }
        
        // Function to update progress bar
        function updateProgressBar() {
            let progress = 0;
            
            // Year selection: 33%
            if (yearSelect.value) {
                progress += 33;
            }
            
            // Research entries: up to 33%
            if (researchCounter > 0) {
                progress += 33;
            }
            
            // Ready to submit: 34%
            if (yearSelect.value && researchCounter > 0) {
                progress += 34;
            }
            
            formProgress.style.width = `${progress}%`;
        }
        
        // Toggle empty message
        function toggleEmptyMessage() {
            if (researchCounter === 0) {
                emptyMessage.classList.remove('d-none');
            } else {
                emptyMessage.classList.add('d-none');
            }
        }