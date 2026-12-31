(function () {
  function onReady(fn) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", fn);
    } else {
      fn();
    }
  }

  onReady(function () {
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

    const pdfModal = document.getElementById("pdf-client-modal");
    if (pdfModal) {
      const pdfBase = pdfModal.getAttribute("data-pdf-base") || "";
      let lastTrigger = null;
      let surveyId = "";

      function closePdfModal() {
        pdfModal.classList.remove("is-open");
        pdfModal.hidden = true;
        document.body.classList.remove("has-modal");
        if (lastTrigger) lastTrigger.focus();
      }

      function openPdfModal(trigger) {
        lastTrigger = trigger;
        surveyId = trigger.getAttribute("data-id") || "";
        pdfModal.hidden = false;
        pdfModal.classList.add("is-open");
        document.body.classList.add("has-modal");
        const noBtn = pdfModal.querySelector('[data-pdf-client="0"]');
        if (noBtn) noBtn.focus();
      }

      function downloadPdf(includeClient) {
        if (!surveyId || !pdfBase) return;
        const join = pdfBase.indexOf("?") >= 0 ? "&" : "?";
        window.location.href = pdfBase + join + "id=" + encodeURIComponent(surveyId) + "&client=" + (includeClient ? "1" : "0");
        closePdfModal();
      }

      document.querySelectorAll("[data-pdf-export]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          openPdfModal(btn);
        });
      });

      pdfModal.querySelectorAll("[data-pdf-client]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          downloadPdf(btn.getAttribute("data-pdf-client") === "1");
        });
      });

      pdfModal.addEventListener("click", function (e) {
        if (e.target === pdfModal) closePdfModal();
      });

      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && pdfModal.classList.contains("is-open")) {
          closePdfModal();
        }
      });
    }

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
  });
})();
