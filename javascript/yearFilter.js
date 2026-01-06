function filterYear(year) {
  if (year) {
    // Get current URL and update or add the year parameter
    let url = new URL(window.location.href);
    url.searchParams.set("year", year);

    // Add loading state to select
    const select = document.getElementById("year");
    select.style.opacity = "0.7";
    select.style.cursor = "wait";

    // Redirect with loading animation
    window.location.href = url.toString();
  }
}

// Optional: Add animation when the page loads
document.addEventListener("DOMContentLoaded", function () {
  const filterContainer = document.querySelector(".filter-container");
  filterContainer.style.opacity = "0";
  filterContainer.style.transform = "translateY(-10px)";

  setTimeout(() => {
    filterContainer.style.transition = "all 0.3s ease";
    filterContainer.style.opacity = "1";
    filterContainer.style.transform = "translateY(0)";
  }, 100);
});

function setCustomMessage(selectElement) {
    if (selectElement.value === "") {
        selectElement.setCustomValidity("Please choose a year from the list.");
    } else {
        selectElement.setCustomValidity("");
    }
}

function resetCustomMessage(selectElement) {
    selectElement.setCustomValidity("");
}