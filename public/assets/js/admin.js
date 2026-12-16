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
