// Function to display the file names and add remove buttons
function displayFileNames(inputId, listId) {
  const fileInput = document.getElementById(inputId);
  const fileList = document.getElementById(listId);
  fileList.innerHTML = ""; // Clear the list each time a new set of files is selected

  // Hide the list and remove margin if no files are selected
  if (fileInput.files.length === 0) {
    fileList.style.display = 'none';
    fileList.style.marginTop = '0';
    return;
  }

  // Show the list and add margin if files are selected
  fileList.style.display = 'block';
  fileList.style.marginTop = '10px';

  Array.from(fileInput.files).forEach((file, index) => {
    const listItem = document.createElement("li");
    listItem.textContent = file.name;
    listItem.style.listStyleType = "none"; // Remove default list styling
    listItem.style.marginBottom = "5px"; // Add some space between items

    // Create a remove button for each file
    const removeButton = document.createElement("span");
    removeButton.innerHTML = '<i class="fas fa-trash-alt"></i> Remove'; // Use Font Awesome icon
    removeButton.style.color = "red";
    removeButton.style.cursor = "pointer";
    removeButton.style.marginLeft = "10px"; // Add space between file name and button
    removeButton.onclick = function () {
      removeFile(inputId, index, listId); // Pass listId to the remove function
    };

    listItem.appendChild(removeButton);
    fileList.appendChild(listItem);
  });
}

// Function to remove a file from the input
function removeFile(inputId, index, listId) {
  const fileInput = document.getElementById(inputId);
  const dataTransfer = new DataTransfer();

  Array.from(fileInput.files).forEach((file, i) => {
    if (i !== index) {
      dataTransfer.items.add(file); // Keep all files except the one being removed
    }
  });

  fileInput.files = dataTransfer.files; // Update the input with the remaining files
  displayFileNames(inputId, listId); // Re-render the file list with the correct ID
}
