(function () {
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
