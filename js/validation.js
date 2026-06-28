
/* Shared validation helpers */
(() => {
  "use strict";
  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".needs-validation").forEach(form => {
      form.addEventListener("submit", event => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
          const first = form.querySelector(":invalid");
          first?.focus();
        }
        form.classList.add("was-validated");
      }, false);
    });
    document.querySelectorAll("[data-phone]").forEach(input => {
      input.addEventListener("input", () => input.value = input.value.replace(/[^\d+\s-]/g,"").slice(0,16));
    });
  });
})();
