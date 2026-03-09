/* ========================================================
   Blood Donation Tracker – Main JavaScript
   ======================================================== */

document.addEventListener("DOMContentLoaded", () => {
  /* ---- Mobile nav toggle ---- */
  const toggle = document.querySelector(".nav-toggle");
  const navLinks = document.querySelector(".nav-links");
  if (toggle && navLinks) {
    toggle.addEventListener("click", () => navLinks.classList.toggle("open"));
  }

  /* ---- Auto-dismiss alerts after 5 s ---- */
  document.querySelectorAll(".alert").forEach((el) => {
    setTimeout(() => {
      el.style.opacity = "0";
      setTimeout(() => el.remove(), 400);
    }, 5000);
  });

  /* ---- Client-side form validation ---- */
  const forms = document.querySelectorAll("form[data-validate]");
  forms.forEach((form) => {
    form.addEventListener("submit", (e) => {
      let valid = true;
      // clear previous errors
      form.querySelectorAll(".form-error").forEach((el) => el.remove());
      form
        .querySelectorAll(".form-control")
        .forEach((el) => (el.style.borderColor = ""));

      // required
      form.querySelectorAll("[required]").forEach((input) => {
        if (!input.value.trim()) {
          valid = false;
          showError(input, "This field is required.");
        }
      });

      // email
      form.querySelectorAll('input[type="email"]').forEach((input) => {
        if (input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
          valid = false;
          showError(input, "Enter a valid email address.");
        }
      });

      // phone
      form.querySelectorAll('input[name="phone"]').forEach((input) => {
        if (input.value && !/^[\d\s\-+()]{7,20}$/.test(input.value)) {
          valid = false;
          showError(input, "Enter a valid phone number.");
        }
      });

      // age
      form.querySelectorAll('input[name="age"]').forEach((input) => {
        const age = parseInt(input.value, 10);
        if (input.value && (isNaN(age) || age < 18 || age > 65)) {
          valid = false;
          showError(input, "Age must be between 18 and 65.");
        }
      });

      // password match
      const pw = form.querySelector('input[name="password"]');
      const cpw = form.querySelector('input[name="confirm_password"]');
      if (pw && cpw && pw.value !== cpw.value) {
        valid = false;
        showError(cpw, "Passwords do not match.");
      }

      if (!valid) e.preventDefault();
    });
  });

  function showError(input, msg) {
    input.style.borderColor = "#e74c3c";
    const err = document.createElement("div");
    err.className = "form-error";
    err.textContent = msg;
    input.parentElement.appendChild(err);
  }

  /* ---- Confirm dangerous actions ---- */
  document.querySelectorAll("[data-confirm]").forEach((el) => {
    el.addEventListener("click", (e) => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  /* ---- Date picker min date (today) ---- */
  document
    .querySelectorAll('input[type="date"].future-only')
    .forEach((input) => {
      input.min = new Date().toISOString().split("T")[0];
    });
});
