document.getElementById("dual-citizen").addEventListener("change", handleDualCitizenship);
function handleDualCitizenship() {
    const dualCitizen = document.getElementById("dual-citizen").value;
    const countryOne = document.getElementById("country-one");
    const countryTwo = document.getElementById("country-two");

    if (dualCitizen === "No") {
        countryOne.value = "N/A";
        countryTwo.value = "N/A";
        countryOne.readOnly = true;
        countryTwo.readOnly = true;
    } else if (dualCitizen === "Yes") {
        countryOne.value = "";
        countryTwo.value = "";
        countryOne.readOnly = false;
        countryTwo.readOnly = false;
    }
}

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

document.getElementById("refugee").addEventListener("change", refugeeStudent);
function refugeeStudent() {
    const refStud = document.getElementById("refugee").value;
    const refType= document.getElementById("type-refugee");
    const refCount = document.getElementById("country-refugee");

    if (refStud === "No") {
        refType.value = "N/A";
        refCount.value = "N/A";
        refType.readOnly = true;
        refCount.readOnly = true;
    } else if (refStud === "Yes") {
        refType.value = "";
        refCount.value = "";
        refType.readOnly = false;
        refCount.readOnly = false;
    }
}

document.getElementById("foreign-student").addEventListener("change", foreignStudent);
function foreignStudent() {
    const foreignStud = document.getElementById("foreign-student").value;
    const foreignCount = document.getElementById("country-stud");

    if (foreignStud === "No") {
        foreignCount.value = "N/A";
        foreignCount.readOnly = true;

    } else if (foreignStud === "Yes") {
        foreignCount.value = "";
        foreignCount.readOnly = false;
    }
}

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