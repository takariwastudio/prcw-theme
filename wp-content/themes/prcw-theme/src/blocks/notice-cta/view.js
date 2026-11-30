(function () {
  function sanitizeModalBullets(modal) {
    if (!modal || modal.dataset.bulletsCleaned === "1") {
      return;
    }
    modal.dataset.bulletsCleaned = "1";
    const items = modal.querySelectorAll(".prcw-notice-cta__modal-body ul li");
    items.forEach((li) => {
      const walker = document.createTreeWalker(li, NodeFilter.SHOW_TEXT);
      const firstText = walker.nextNode();
      if (firstText && firstText.nodeValue) {
        firstText.nodeValue = firstText.nodeValue.replace(
          /^\s*[\u25B8\u25B6\u2023\u25BA]\s*/,
          "",
        );
      }
    });
  }

  function closeModal(modal) {
    if (!modal) {
      return;
    }
    modal.classList.remove("is-open");
    modal.setAttribute("hidden", "");
    document.body.style.overflow = "";

    const trigger = document.querySelector(
      '[aria-controls="' + modal.id + '"]',
    );
    if (trigger) {
      trigger.setAttribute("aria-expanded", "false");
      trigger.focus();
    }
  }

  document.addEventListener("click", (e) => {
    const trigger = e.target.closest(".prcw-notice-cta__link--modal");
    if (trigger) {
      e.preventDefault();
      const modalId = trigger.getAttribute("aria-controls");
      const modal = modalId ? document.getElementById(modalId) : null;
      if (modal) {
        if (modal.parentNode !== document.body) {
          document.body.appendChild(modal);
        }
        sanitizeModalBullets(modal);
        modal.removeAttribute("hidden");
        modal.classList.add("is-open");
        trigger.setAttribute("aria-expanded", "true");
        document.body.style.overflow = "hidden";

        const closeBtn = modal.querySelector(".prcw-notice-cta__modal-close");
        if (closeBtn) {
          closeBtn.focus();
        }
      }
      return;
    }

    const closeTarget = e.target.closest("[data-modal-close]");
    if (closeTarget) {
      const modal = closeTarget.closest(".prcw-notice-cta__modal");
      closeModal(modal);
    }
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      const openModal = document.querySelector(
        ".prcw-notice-cta__modal.is-open",
      );
      if (openModal) {
        closeModal(openModal);
      }
    }
  });
})();
