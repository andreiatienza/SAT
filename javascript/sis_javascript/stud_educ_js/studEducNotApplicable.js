document.getElementById('not-senior').addEventListener('change', function() {
    let isChecked = this.checked;
    
    // Get all spouse-related inputs
    let seniorFields = ['senior-school', 'senior-year-grad', 'senior-award'];
    
    seniorFields.forEach(function(field) {
        let inputElement = document.getElementById(field);
        if (isChecked) {
            inputElement.value = 'N/A';
            inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
        } else {
            inputElement.value = ''; // Reset the value if checkbox is unchecked
            inputElement.removeAttribute('disabled'); // Enable the field
        }
    });
});


document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('not-vocational').addEventListener('change', function() {
        let isChecked = this.checked;
        
        // Get all spouse-related inputs
        let vocationalFields = ['vocational-school', 'vocational-year-grad', 'vocational-award'];
        
        vocationalFields.forEach(function(field) {
            let inputElement = document.getElementById(field);
            if (isChecked) {
                inputElement.value = 'N/A';
                inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
            } else {
                inputElement.value = ''; // Reset the value if checkbox is unchecked
                inputElement.removeAttribute('disabled'); // Enable the field
            }
        });
    });
});


document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('not-college').addEventListener('change', function() {
        let isChecked = this.checked;

        // Get all college-related inputs
        let collegeFields = ['college-school', 'college-year-grad', 'college-award'];

        collegeFields.forEach(function(field) {
            let inputElement = document.getElementById(field);
            if (isChecked) {
                inputElement.value = 'N/A';
                inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
            } else {
                inputElement.value = ''; // Reset the value if checkbox is unchecked
                inputElement.removeAttribute('disabled'); // Enable the field
            }
        });
    });
});


document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('not-graduate').addEventListener('change', function() { // Fixed the ID here
        let isChecked = this.checked;
        
        // Get all graduate-related inputs
        let graduateFields = ['graduate-school', 'graduate-year-grad', 'graduate-award'];
        
        graduateFields.forEach(function(field) {
            let inputElement = document.getElementById(field);
            if (isChecked) {
                inputElement.value = 'N/A';
                inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
            } else {
                inputElement.value = ''; // Reset the value if checkbox is unchecked
                inputElement.removeAttribute('disabled'); // Enable the field
            }
        });
    });
});


document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('not-post-grad').addEventListener('change', function() {
        let isChecked = this.checked;
        
        // Get all post-graduate-related inputs
        let postGradFields = ['post-grad-school', 'post-year-grad', 'post-award'];
        
        postGradFields.forEach(function(field) {
            let inputElement = document.getElementById(field);
            if (isChecked) {
                inputElement.value = 'N/A';
                inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
            } else {
                inputElement.value = ''; // Reset the value if checkbox is unchecked
                inputElement.removeAttribute('disabled'); // Enable the field
            }
        });
    });
});
