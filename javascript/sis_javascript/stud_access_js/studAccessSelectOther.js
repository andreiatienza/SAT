function toggleOtherInput() {
    const othersCheckbox = document.getElementById('gadget-others');
    const otherGadgetsInput = document.getElementById('other-gadgets');
    
    if (othersCheckbox.checked) {
        otherGadgetsInput.disabled = false;
        otherGadgetsInput.value = ''; // Clear input if checked
    } else {
        otherGadgetsInput.value = 'N/A'; // Set to N/A if unchecked
        otherGadgetsInput.disabled = true;
    }
}