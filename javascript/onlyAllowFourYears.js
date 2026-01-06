function limitInput(element) {
  if (element.value.length > 4) {
    element.value = element.value.slice(0, 4); // Keep only the first 4 characters
  }
}
