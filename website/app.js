// Two-state color-scheme toggle (system default vs. explicit opposite override)
(() => {
  const meta = document.querySelector('meta[name="color-scheme"]');
  const btn = document.getElementById("theme-toggle");
  const mql = window.matchMedia("(prefers-color-scheme: dark)");

  const renderedScheme = () => {
    if (meta.content === "light" || meta.content === "dark") return meta.content;
    return mql.matches ? "dark" : "light";
  };

  if (btn) {
    btn.addEventListener("click", () => {
      const target = renderedScheme() === "dark" ? "light" : "dark";
      const system = mql.matches ? "dark" : "light";
      try {
        if (target === system) {
          localStorage.removeItem("color-scheme");
          meta.content = "light dark";
        } else {
          localStorage.setItem("color-scheme", target);
          meta.content = target;
        }
      } catch {
        meta.content = target === system ? "light dark" : target;
      }
    });
  }

  window.addEventListener("storage", (e) => {
    if (e.key === "color-scheme") {
      meta.content = e.newValue === "light" || e.newValue === "dark" ? e.newValue : "light dark";
    }
  });

  // Accessible tabs with hidden="until-found" & beforematch sync
  const tabs = Array.from(document.querySelectorAll('[role="tab"]'));
  const panels = Array.from(document.querySelectorAll('[role="tabpanel"]'));

  const selectTab = (selected) => {
    for (const tab of tabs) {
      const active = tab === selected;
      tab.setAttribute("aria-selected", String(active));
      tab.toggleAttribute("focusgroupstart", active);
    }
    for (const panel of panels) {
      const match = panel.getAttribute("aria-labelledby") === selected.id;
      if (match) {
        panel.removeAttribute("hidden");
        panel.setAttribute("tabindex", "0");
      } else {
        panel.hidden = "until-found";
        panel.removeAttribute("tabindex");
      }
    }
    selected.scrollIntoView({ block: "nearest", inline: "nearest" });
  };

  for (const tab of tabs) {
    tab.addEventListener("click", () => selectTab(tab));
    tab.addEventListener("focus", () => selectTab(tab));
    tab.addEventListener("keydown", (e) => {
      if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
      const idx = tabs.indexOf(tab);
      const next = e.key === "ArrowRight"
        ? tabs[(idx + 1) % tabs.length]
        : tabs[(idx - 1 + tabs.length) % tabs.length];
      e.preventDefault();
      next.focus();
    });
  }

  for (const panel of panels) {
    panel.addEventListener("beforematch", () => {
      const tab = document.getElementById(panel.getAttribute("aria-labelledby"));
      if (tab) selectTab(tab);
    });
  }

  // Native <dialog> lightbox with light-dismiss fallback
  const dialog = document.getElementById("lightbox");
  const img = document.getElementById("lightbox-img");
  const title = document.getElementById("lightbox-title");

  for (const trigger of document.querySelectorAll("[data-lightbox], [data-lightbox-light]")) {
    trigger.addEventListener("click", () => {
      const scheme = renderedScheme();
      const src = trigger.dataset.lightbox ||
        (scheme === "dark" ? trigger.dataset.lightboxDark : trigger.dataset.lightboxLight);
      img.src = src;
      img.alt = trigger.dataset.lightboxCaption || "Link Vein screenshot";
      title.textContent = trigger.dataset.lightboxCaption || "Screenshot Preview";
      dialog.showModal();
    });
  }

  if (dialog && !("closedBy" in HTMLDialogElement.prototype)) {
    const outside = (e) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    let pressedOutside = false;
    dialog.addEventListener("pointerdown", (e) => { pressedOutside = outside(e); });
    dialog.addEventListener("pointerup", (e) => { if (pressedOutside && outside(e)) dialog.close(); });
  }
})();
