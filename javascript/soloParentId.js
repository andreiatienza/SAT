document.getElementById("solo-parent-id").addEventListener("change", parentId);

function parentId() {
    const idParent = document.getElementById("solo-parent-id").value;
    const idNo = document.getElementById("id-no");

    if (idParent === "no") {
        idNo.value = "N/A";
        idNo.readOnly = true;

    } else if (foreignStud === "yes") {
        idNo.value = "";
        idNo.readOnly = false;
    }
}