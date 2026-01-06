document.getElementById("emp-dual-citizen").addEventListener("change", handleDualCitizenship);

function handleDualCitizenship() {
    const dualCitizen = document.getElementById("emp-dual-citizen").value;
    const countryOne = document.getElementById("emp-country-one");
    const countryTwo = document.getElementById("emp-country-two");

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

document.getElementById("emp-indigenous-group").addEventListener("change", handleindigenous);

function handleindigenous() {
    const indigenousGroup = document.getElementById("emp-indigenous-group").value;
    const indigenous = document.getElementById("emp-indigenous");

    if (indigenousGroup === "No") {
        indigenous.value = "N/A";
        indigenous.readOnly = true;

    } else if (indigenousGroup === "Yes") {
        indigenous.value = "";
        indigenous.readOnly = false;
    }
}

document.getElementById("emp-displaced-person").addEventListener("change", handleDisplaced);

function handleDisplaced() {
    const internallyDisplaced = document.getElementById("emp-displaced-person").value;
    const displace = document.getElementById("emp-displaced");

    if (internallyDisplaced === "No") {
        displace.value = "N/A";
        displace.readOnly = true;

    } else if (internallyDisplaced === "Yes") {
        displace.value = "";
        displace.readOnly = false;
    }
}

document.getElementById("emp-refugee").addEventListener("change", refugeeStudent);

function refugeeStudent() {
    const refStud = document.getElementById("emp-refugee").value;
    const refType= document.getElementById("emp-type-refugee");
    const refCount = document.getElementById("emp-country-refugee");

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

document.getElementById("emp-foreign-student").addEventListener("change", foreignStudent);

function foreignStudent() {
    const foreignStud = document.getElementById("emp-foreign-student").value;
    const foreignCount = document.getElementById("emp-country-stud");

    if (foreignStud === "No") {
        foreignCount.value = "N/A";
        foreignCount.readOnly = true;

    } else if (foreignStud === "Yes") {
        foreignCount.value = "";
        foreignCount.readOnly = false;
    }
}

document.getElementById('emp-solo-parent').addEventListener('change', notSingleParent); 

    function notSingleParent() {
    const soloParentValue = document.getElementById("emp-solo-parent").value;
    const soloParentID = document.getElementById('emp-solo-parent-id');
    const idNo = document.getElementById('emp-id-no');

    if (soloParentValue === 'No') {
        idNo.value = 'N/A';
        idNo.disabled = true;
        soloParentID.value = 'No';
        soloParentID.disabled = true;

    } else {
        idNo.value = '';
        idNo.disabled = false;
        soloParentID.value = '';
        soloParentID.disabled = false;

    }
}