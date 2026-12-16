(function () {
  const dataEl = document.getElementById("branches-data");
  const box = document.getElementById("branch-choices");
  const hint = document.getElementById("branch-hint");
  const form = document.getElementById("survey-form");
  if (!dataEl || !box || !form) return;

  let branches = [];
  try {
    branches = JSON.parse(dataEl.textContent || "[]");
  } catch (e) {
    branches = [];
  }

  const selected = box.getAttribute("data-selected") || "";
  const waitMsg = hint ? hint.textContent : "";
  const emptyMsg = hint ? hint.getAttribute("data-empty") || waitMsg : "";
  const search = document.getElementById("branch-search");
  const pager = document.getElementById("branch-pager");
  const pageSize = Number(box.getAttribute("data-page-size") || 10);
  let page = 1;
  let pinSelected = true;

  function selectedValue(name) {
    const el = form.querySelector('[name="' + name + '"]:checked');
    return el ? String(el.value) : "";
  }

  function render(resetPage) {
    const brandId = selectedValue("brand_id");
    const regionId = selectedValue("region_id");
    box.innerHTML = "";
    if (pager) {
      pager.innerHTML = "";
      pager.hidden = true;
    }
    if (search) search.hidden = true;
    if (!brandId || !regionId) {
      if (hint) {
        hint.hidden = false;
        hint.textContent = waitMsg;
      }
      return;
    }
    const q = search ? String(search.value || "").trim() : "";
    let matches = branches.filter(function (b) {
      return String(b.brand_id) === brandId && String(b.region_id) === regionId;
    });
    if (q) {
      matches = matches.filter(function (b) {
        return String(b.name).indexOf(q) !== -1;
      });
    }
    if (!matches.length) {
      if (hint) {
        hint.hidden = false;
        hint.textContent = emptyMsg;
      }
      return;
    }
    if (hint) hint.hidden = true;
    if (search) search.hidden = false;

    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
    if (resetPage) page = 1;
    if (pinSelected && selected) {
      const idx = matches.findIndex(function (b) {
        return String(b.id) === selected;
      });
      if (idx >= 0) page = Math.floor(idx / pageSize) + 1;
      pinSelected = false;
    }
    page = Math.min(Math.max(1, page), pages);
    const slice = matches.slice((page - 1) * pageSize, page * pageSize);
    slice.forEach(function (b) {
      const label = document.createElement("label");
      label.className = "choice";
      const input = document.createElement("input");
      input.type = "radio";
      input.name = "branch_id";
      input.value = String(b.id);
      if (String(b.id) === selected) input.checked = true;
      const span = document.createElement("span");
      span.textContent = b.name;
      label.appendChild(input);
      label.appendChild(span);
      box.appendChild(label);
    });

    if (pager && pages > 1) {
      pager.hidden = false;
      for (let p = 1; p <= pages; p++) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn" + (p === page ? " is-active" : "");
        btn.textContent = String(p);
        btn.addEventListener("click", function () {
          page = p;
          pinSelected = false;
          render(false);
        });
        pager.appendChild(btn);
      }
    }
  }

  form.addEventListener("change", function (e) {
    const t = e.target;
    if (t && (t.name === "brand_id" || t.name === "region_id")) {
      pinSelected = false;
      render(true);
    }
  });
  if (search) {
    search.addEventListener("input", function () {
      pinSelected = false;
      render(true);
    });
  }
  render(false);
})();

(function () {
  const form = document.getElementById("survey-form");
  if (!form) return;

  function syncExtras() {
    form.querySelectorAll(".question-extra").forEach(function (wrap) {
      const name = wrap.getAttribute("data-extra-for");
      if (!name) return;
      const selected = form.querySelector('[name="' + name + '"]:checked');
      const show = !!(selected && selected.getAttribute("data-extra-trigger") === "1");
      wrap.hidden = !show;
      const followExtra = wrap.querySelector(".question-follow-extra");
      const followName = wrap.getAttribute("data-follow-name");
      if (followExtra) {
        const followSel = followName ? form.querySelector('[name="' + followName + '"]:checked') : null;
        followExtra.hidden = !(show && followSel && followSel.getAttribute("data-extra-trigger") === "1");
        wrap.querySelectorAll("textarea").forEach(function (ta) {
          ta.required = false;
        });
        return;
      }
      const ta = wrap.querySelector("textarea");
      if (ta) ta.required = show;
    });
  }

  form.addEventListener("change", function (e) {
    const t = e.target;
    if (!t || !t.name) return;
    const n = String(t.name);
    if (n.indexOf("answers[") === 0 || n.indexOf("answers_follow[") === 0) {
      syncExtras();
    }
  });
  syncExtras();
})();

(function () {
  const form = document.getElementById("survey-form");
  if (!form) return;
  const allowed = ["image/jpeg", "image/png", "image/webp", "image/heic", "image/heif"];
  const allowedExt = /\.(jpe?g|png|webp|heic|heif)$/i;

  function truncateName(name) {
    if (name.length <= 22) return name;
    return "…" + name.slice(-18);
  }

  function bindPhotoField(input) {
    const grid = document.getElementById(input.dataset.grid || "");
    const addBtn = document.getElementById(input.dataset.add || "");
    const err = document.getElementById(input.dataset.error || "");
    if (!grid || !addBtn) return;

    const maxFiles = Number(input.dataset.maxFiles || 12);
    const maxBytes = Number(input.dataset.maxBytes || 5 * 1024 * 1024);
    const messages = {
      large: input.dataset.msgLarge || "",
      type: input.dataset.msgType || "",
      many: input.dataset.msgMany || "",
      remove: input.dataset.msgRemove || "×",
    };

    /** @type {File[]} */
    let files = [];
    /** @type {string[]} */
    let previewUrls = [];

    addBtn.addEventListener("click", function () {
      input.click();
    });

    input.addEventListener("change", function () {
      const incoming = Array.from(input.files || []);
      incoming.forEach(addFile);
      syncInput();
      input.value = "";
    });

    function addFile(file) {
      if (err) err.textContent = "";
      if (files.length >= maxFiles) {
        if (err) err.textContent = messages.many;
        return;
      }
      const typeOk = allowed.includes(file.type) || allowedExt.test(file.name);
      if (!typeOk) {
        if (err) err.textContent = messages.type;
        return;
      }
      if (file.size > maxBytes) {
        if (err) err.textContent = messages.large;
        return;
      }
      files.push(file);
      render();
    }

    function render() {
      previewUrls.forEach(function (url) {
        URL.revokeObjectURL(url);
      });
      previewUrls = [];
      grid.innerHTML = "";
      grid.classList.toggle("is-empty", files.length === 0);

      files.forEach(function (file, index) {
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const card = document.createElement("figure");
        card.className = "photo-card";
        const img = document.createElement("img");
        img.src = url;
        img.alt = file.name;
        img.addEventListener("error", function () {
          card.classList.add("no-preview");
        });
        const frame = document.createElement("div");
        frame.className = "photo-frame";
        frame.appendChild(img);
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "remove";
        btn.dataset.i = String(index);
        btn.setAttribute("aria-label", messages.remove);
        btn.textContent = "×";
        frame.appendChild(btn);
        const cap = document.createElement("figcaption");
        cap.title = file.name;
        cap.textContent = truncateName(file.name);
        card.appendChild(frame);
        card.appendChild(cap);
        grid.appendChild(card);
      });
    }

    grid.addEventListener("click", function (e) {
      const btn = e.target.closest(".remove");
      if (!btn) return;
      files.splice(Number(btn.dataset.i), 1);
      if (err) err.textContent = "";
      render();
      syncInput();
    });

    form.addEventListener("submit", function () {
      syncInput();
    });

    function syncInput() {
      const dt = new DataTransfer();
      files.forEach(function (f) {
        dt.items.add(f);
      });
      input.files = dt.files;
    }
  }

  form.querySelectorAll("input.js-photos").forEach(bindPhotoField);
})();

(function () {
  const form = document.getElementById("survey-form");
  if (!form) return;
  const requiredMsg = form.getAttribute("data-required-msg") || "";
  const phoneMsg = form.getAttribute("data-phone-msg") || "";
  const submittingMsg = form.getAttribute("data-submitting") || "";
  const btn = form.querySelector('button[type="submit"]');

  function clearClientErrors() {
    form.querySelectorAll(".js-client-error").forEach(function (el) {
      el.remove();
    });
  }

  function mark(el, msg) {
    if (!el) return null;
    const p = document.createElement("p");
    p.className = "field-error js-client-error";
    p.textContent = msg;
    const field = el.closest(".field") || el.closest(".question-block");
    if (field) {
      field.appendChild(p);
      return field;
    }
    const row = el.closest(".choice-row");
    if (row && row.parentNode) {
      row.parentNode.insertBefore(p, row.nextSibling);
      return row;
    }
    if (el.parentNode) {
      el.parentNode.insertBefore(p, el.nextSibling);
      return el;
    }
    return el;
  }

  function radioChecked(name) {
    return !!form.querySelector('[name="' + name + '"]:checked');
  }

  function validate() {
    clearClientErrors();
    const invalid = [];
    function needRadio(name) {
      if (!radioChecked(name)) {
        invalid.push(mark(form.querySelector('[name="' + name + '"]'), requiredMsg));
      }
    }
    needRadio("brand_id");
    needRadio("region_id");
    needRadio("branch_id");
    ["name", "visit_date", "visit_time"].forEach(function (name) {
      const el = form.querySelector('[name="' + name + '"]');
      if (el && !String(el.value || "").trim()) {
        invalid.push(mark(el, requiredMsg));
      }
    });
    const phone = form.querySelector('[name="phone"]');
    if (phone) {
      const v = String(phone.value || "").replace(/\s+/g, "");
      if (!/^05\d{8}$/.test(v)) {
        invalid.push(mark(phone, phoneMsg));
      }
    }
    form.querySelectorAll(".question-block[data-required='1']").forEach(function (block) {
      const topRadios = Array.from(block.querySelectorAll('.question-choices input[type="radio"]')).filter(function (r) {
        return !r.closest(".question-extra");
      });
      if (topRadios.length) {
        if (!form.querySelector('[name="' + topRadios[0].name + '"]:checked')) {
          invalid.push(mark(block, requiredMsg));
        }
      } else {
        const ta = block.querySelector('textarea[name^="answers["]');
        if (ta && !String(ta.value || "").trim()) {
          invalid.push(mark(block, requiredMsg));
        }
      }
      const extra = block.querySelector(".question-extra");
      if (extra && !extra.hidden) {
        extra.querySelectorAll("textarea[required]").forEach(function (ta) {
          if (!String(ta.value || "").trim()) {
            invalid.push(mark(block, requiredMsg));
          }
        });
      }
    });
    return invalid.filter(Boolean);
  }

  function scrollToEl(el) {
    if (!el || typeof el.scrollIntoView !== "function") return;
    el.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  const serverErr = document.querySelector(".field-error, .flash-error");
  if (serverErr) {
    scrollToEl(serverErr.closest(".field") || serverErr.closest(".question-block") || serverErr);
  }

  form.addEventListener("submit", function (e) {
    if (form.dataset.loading === "1") {
      e.preventDefault();
      return;
    }
    const invalid = validate();
    if (invalid.length) {
      e.preventDefault();
      scrollToEl(invalid[0]);
      return;
    }
    form.dataset.loading = "1";
    if (btn) {
      btn.classList.add("is-loading");
      if (submittingMsg) btn.textContent = submittingMsg;
    }
  });
})();
