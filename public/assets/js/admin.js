(function () {
  const modal = document.getElementById("delete-response-modal");
  if (modal) {
    const nameEl = modal.querySelector("[data-delete-name]");
    const phoneEl = modal.querySelector("[data-delete-phone]");
    const idEl = modal.querySelector("[data-delete-id]");
    const idInput = modal.querySelector("[data-delete-id-input]");
    const cancelBtn = modal.querySelector("[data-delete-cancel]");
    let lastTrigger = null;

    function closeModal() {
      modal.classList.remove("is-open");
      modal.hidden = true;
      document.body.classList.remove("has-modal");
      if (lastTrigger) lastTrigger.focus();
    }

    function openModal(trigger) {
      lastTrigger = trigger;
      const id = trigger.getAttribute("data-id") || "";
      if (nameEl) nameEl.textContent = trigger.getAttribute("data-name") || "—";
      if (phoneEl) phoneEl.textContent = trigger.getAttribute("data-phone") || "—";
      if (idEl) idEl.textContent = id || "—";
      if (idInput) idInput.value = id;
      modal.hidden = false;
      modal.classList.add("is-open");
      document.body.classList.add("has-modal");
      if (cancelBtn) cancelBtn.focus();
    }

    document.querySelectorAll("[data-delete-response]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        openModal(btn);
      });
    });

    if (cancelBtn) {
      cancelBtn.addEventListener("click", closeModal);
    }

    modal.addEventListener("click", function (e) {
      if (e.target === modal) closeModal();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && modal.classList.contains("is-open")) {
        closeModal();
      }
    });
  }
})();

(function () {
  const box = document.getElementById("lightbox");
  const img = document.getElementById("lightbox-img");
  if (!box || !img) return;

  document.querySelectorAll("[data-full]").forEach(function (el) {
    el.addEventListener("click", function (e) {
      e.preventDefault();
      img.src = el.getAttribute("data-full");
      box.classList.add("is-open");
    });
  });

  box.addEventListener("click", function (e) {
    if (e.target === img) return;
    box.classList.remove("is-open");
    img.src = "";
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      box.classList.remove("is-open");
      img.src = "";
    }
  });
})();
