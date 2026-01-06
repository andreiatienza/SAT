const gsisCheckbox = document.getElementById('emp-gsis-na');
const gsisInput = document.getElementById('emp-gsis-id');

gsisCheckbox.addEventListener('change', function() {
    if (this.checked) {
        gsisInput.value = 'N/A';
        gsisInput.setAttribute('disabled', 'disabled');
    } else {
        gsisInput.value = '';
        gsisInput.removeAttribute('disabled');
    }
});

//Not applicable SSS
const sssCheckbox = document.getElementById('emp-sss-na');
const sssInput = document.getElementById('emp-sss-id');

sssCheckbox.addEventListener('change', function() {
    if (this.checked) {
        sssInput.value = 'N/A';
        sssInput.setAttribute('disabled', 'disabled');
    } else {
        sssInput.value = '';
        sssInput.removeAttribute('disabled');
    }
});

//Not Applicable Pagibig
const pagibigCheckbox = document.getElementById('emp-pagibig-na');
const pagibigInput = document.getElementById('emp-pagibig-id');

pagibigCheckbox.addEventListener('change', function() {
    if (this.checked) {
        pagibigInput.value = 'N/A';
        pagibigInput.setAttribute('disabled', 'disabled');
    } else {
        pagibigInput.value = '';
        pagibigInput.removeAttribute('disabled');
    }
});


const philhealthCheckbox = document.getElementById('emp-philhealth-na');
const philhealthInput = document.getElementById('emp-philhealth-id');

philhealthCheckbox.addEventListener('change', function() {
    if (this.checked) {
        philhealthInput.value = 'N/A';
        philhealthInput.setAttribute('disabled', 'disabled');
    } else {
        philhealthInput.value = '';
        philhealthInput.removeAttribute('disabled');
    }
});