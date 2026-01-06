document.getElementById("sortOffices").addEventListener("change", function () {
  const sortOrder = this.value;
  const container = document.getElementById("officesContainer");
  const cards = Array.from(container.getElementsByClassName("office-card"));

  if (sortOrder) {
    // Hide all cards
    cards.forEach((card) => (card.style.display = "none"));
    // Show only cards that match the selected office
    cards.forEach((card) => {
      if (card.getAttribute("data-office-id") === sortOrder) {
        card.style.display = "block";
      }
    });
  } else {
    // Show all cards if no sort order is selected
    cards.forEach((card) => (card.style.display = "block"));
  }
});
