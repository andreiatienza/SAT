document.addEventListener("DOMContentLoaded", function() {
    // Dual Citizenship
    document.getElementById("dual-citizen").addEventListener("change", handleDualCitizenship);
    function handleDualCitizenship() {
        const dualCitizen = document.getElementById("dual-citizen").value;
        const countryOne = document.getElementById("country-one");
        const countryTwo = document.getElementById("country-two");

        if (dualCitizen === "No") {
            countryOne.value = "Country selection not required";
            countryTwo.value = "Country selection not required";
            countryOne.disabled = true;
            countryTwo.disabled = true;
        } else if (dualCitizen === "Yes") {
            countryOne.value = "";
            countryTwo.value = "";
            countryOne.disabled = false;
            countryTwo.disabled = false;
        }
    }

    // Indigenous Group
    document.getElementById("indigenous-group").addEventListener("change", handleindigenous);
    function handleindigenous() {
        const indigenousGroup = document.getElementById("indigenous-group").value;
        const indigenous = document.getElementById("indigenous");

        if (indigenousGroup === "No") {
            indigenous.value = "N/A";
            indigenous.readOnly = true;

        } else if (indigenousGroup === "Yes") {
            indigenous.value = "";
            indigenous.readOnly = false;
        }
    }

    // Displaced Person
    document.getElementById("displaced-person").addEventListener("change", displacedPerson);
    function displacedPerson() {
        const displacedPerson = document.getElementById("displaced-person").value;
        const displaced = document.getElementById("displaced");

        if (displacedPerson === "No") {
            displaced.value = "N/A";
            displaced.readOnly = true;

        } else if (displacedPerson === "Yes") {
            displaced.value = "";
            displaced.readOnly = false;
        }
    }

    // Refugee Student
    document.getElementById("refugee").addEventListener("change", refugeeStudent);
    function refugeeStudent() {
        const refStud = document.getElementById("refugee").value;
        const refType = document.getElementById("type-refugee");
        const refCount = document.getElementById("country-refugee");

        if (refStud === "No") {
            refType.value = "N/A";
            refCount.value = "Country selection not required";
            refType.readOnly = true;
            refCount.disabled = true;
        } else if (refStud === "Yes") {
            refType.value = "";
            refCount.value = "";
            refType.readOnly = false;
            refCount.disabled = false;
        }
    }

    // Foreign Student
    document.getElementById("foreign-student").addEventListener("change", foreignStudent);
    function foreignStudent() {
        const foreignStud = document.getElementById("foreign-student").value;
        const foreignCount = document.getElementById("country-stud");

        if (foreignStud === "No") {
            foreignCount.value = "Country selection not required";
            foreignCount.disabled = true;
        } else if (foreignStud === "Yes") {
            foreignCount.value = "";
            foreignCount.disabled = false;
        }
    }

    // Solo Parent
    document.getElementById('solo-parent').addEventListener('change', notSingleParent);
    function notSingleParent() {
        const soloParentValue = document.getElementById("solo-parent").value;
        const soloParentID = document.getElementById('solo-parent-id');
        const idNo = document.getElementById('id-no');

        if (soloParentValue === 'No') {
            idNo.value = 'N/A';
            idNo.disabled = true;
            soloParentID.value = 'N/A';
            soloParentID.disabled = true;

        } else {
            idNo.value = '';
            idNo.disabled = false;
            soloParentID.value = '';
            soloParentID.disabled = false;
        }
    }
    
    // Initialize dropdowns based on current values
    initializeDropdowns();
    
    function initializeDropdowns() {
        // Check dual citizenship
        const dualCitizen = document.getElementById("dual-citizen");
        if (dualCitizen && dualCitizen.value === "No") {
            const countryOne = document.getElementById("country-one");
            const countryTwo = document.getElementById("country-two");
            if (countryOne) {
                countryOne.disabled = true;
                countryOne.value = "Country selection not required";
            }
            if (countryTwo) {
                countryTwo.disabled = true;
                countryTwo.value = "Country selection not required";
            }
        }
        
        // Check refugee status
        const refugee = document.getElementById("refugee");
        if (refugee && refugee.value === "No") {
            const refType = document.getElementById("type-refugee");
            const refCount = document.getElementById("country-refugee");
            if (refType) {
                refType.readOnly = true;
                refType.value = "N/A";
            }
            if (refCount) {
                refCount.disabled = true;
                refCount.value = "Country selection not required";
            }
        }
        
        // Check foreign student
        const foreignStud = document.getElementById("foreign-student");
        if (foreignStud && foreignStud.value === "No") {
            const foreignCount = document.getElementById("country-stud");
            if (foreignCount) {
                foreignCount.disabled = true;
                foreignCount.value = "Country selection not required";
            }
        }
    }
});