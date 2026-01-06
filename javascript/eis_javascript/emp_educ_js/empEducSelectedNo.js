//no licensure exam
document.getElementById("emp-undergrad-license").addEventListener("change", handlelicense);

function handlelicense() {
    const civilService = document.getElementById("emp-undergrad-license").value;
    const lisence = document.getElementById("emp-acquired-license");
    const lisenceID = document.getElementById("emp-license-id");

    if (civilService === "No") {
        lisence.value = "No"
        lisence.disabled = true;
        lisenceID.value = "N/A";
        lisenceID.readOnly = true;

    } else if (civilService === "Yes") {
        lisence.value = ""
        lisence.disabled = false;
        lisenceID.value = "";
        lisenceID.readOnly = false;
    }
}


//no civil eligibility
document.getElementById("emp-civil-service").addEventListener("change", handlecivilservice);
function handlecivilservice() {
    const civilService = document.getElementById("emp-civil-service").value;
    const eligibility = document.getElementById("emp-level-eligibility");

    if (civilService === "No") {
        eligibility.value = "N/A";
        eligibility.readOnly = true;

    } else if (civilService === "Yes") {
        eligibility.value = "";
        eligibility.readOnly = false;
    }
}
