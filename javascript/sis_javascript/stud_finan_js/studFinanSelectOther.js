// Add event listener to the travel dropdown
document.getElementById("living").addEventListener("change", toggleOtherInput);

// Function to toggle the transport input
function toggleOtherInput() {
    const livingValue = document.getElementById("living").value; // Get the selected value of the dropdown
    const otherinput = document.getElementById("other"); // Get the transport input field

    if (livingValue === "Others") {
        otherinput.disabled = false; // Enable input field
        otherinput.value = ""; // Allow user input
    } else {
        otherinput.disabled = true; // Disable input field
        otherinput.value = "N/A"; // Set value to "N/A"
    }
}


// Add event listener to the travel dropdown
document.getElementById("travel").addEventListener("change", toggleTransportInput);

// Function to toggle the transport input
function toggleTransportInput() {
    const travelValue = document.getElementById("travel").value; // Get the selected value of the dropdown
    const transportInput = document.getElementById("transport"); // Get the transport input field

    if (travelValue === "Others") {
        transportInput.disabled = false; // Enable input field
        transportInput.value = ""; // Allow user input
    } else {
        transportInput.disabled = true; // Disable input field
        transportInput.value = "N/A"; // Set value to "N/A"
    }
}
