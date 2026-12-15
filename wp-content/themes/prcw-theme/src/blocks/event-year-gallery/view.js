document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".prcw-event-year-gallery").forEach((block) => {
    const dataEl = block.querySelector(".prcw-event-year-gallery__data");
    if (!dataEl) return;

    let photos = [];
    try {
      photos = JSON.parse(dataEl.textContent);
    } catch (e) {
      return;
    }

    if (!Array.isArray(photos) || photos.length === 0) return;

    const lightbox = block.querySelector(".prcw-event-year-gallery__lightbox");
    const lightboxImg = block.querySelector(
      ".prcw-event-year-gallery__lightbox-img",
    );
    const stage = block.querySelector(
      ".prcw-event-year-gallery__lightbox-stage",
    );
    const counter = block.querySelector(
      ".prcw-event-year-gallery__lightbox-counter",
    );
    const downloadLink = block.querySelector(
      ".prcw-event-year-gallery__lightbox-download",
    );
    const closeBtn = block.querySelector(
      ".prcw-event-year-gallery__lightbox-close",
    );
    const prevBtn = block.querySelector(
      ".prcw-event-year-gallery__lightbox-prev",
    );
    const nextBtn = block.querySelector(
      ".prcw-event-year-gallery__lightbox-next",
    );
    const buttons = block.querySelectorAll(".prcw-event-year-gallery__photo");

    let currentIndex = 0;
    let lastFocused = null;
    let touchStartX = 0;

    function preloadIndex(index) {
      const item = photos[index];
      if (!item || !item.full) return;
      const img = new Image();
      img.src = item.full;
    }

    function renderCurrent() {
      const item = photos[currentIndex];
      if (!item) return;

      lightboxImg.src = item.full || "";
      lightboxImg.alt = item.alt || "";

      if (counter) {
        counter.textContent = `${currentIndex + 1} / ${photos.length}`;
      }

      if (downloadLink) {
        downloadLink.href = item.download || item.full || "#";
        downloadLink.setAttribute(
          "download",
          item.filename || `prcw-photo-${currentIndex + 1}.jpg`,
        );
      }

      if (photos.length <= 1) {
        if (prevBtn) prevBtn.hidden = true;
        if (nextBtn) nextBtn.hidden = true;
      } else {
        preloadIndex((currentIndex + 1) % photos.length);
        preloadIndex((currentIndex - 1 + photos.length) % photos.length);
      }
    }

    function openLightbox(index) {
      lastFocused = document.activeElement;
      currentIndex = index;
      renderCurrent();
      lightbox.classList.add("is-active");
      lightbox.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
      if (closeBtn) closeBtn.focus();
    }

    function closeLightbox() {
      lightbox.classList.remove("is-active");
      lightbox.setAttribute("aria-hidden", "true");
      document.body.style.overflow = "";
      if (lastFocused && typeof lastFocused.focus === "function") {
        lastFocused.focus();
      }
    }

    function showPrev() {
      currentIndex = (currentIndex - 1 + photos.length) % photos.length;
      renderCurrent();
    }

    function showNext() {
      currentIndex = (currentIndex + 1) % photos.length;
      renderCurrent();
    }

    buttons.forEach((btn) => {
      btn.addEventListener("click", () => {
        const idx = parseInt(btn.getAttribute("data-lightbox-index"), 10);
        if (!Number.isNaN(idx)) {
          openLightbox(idx);
        }
      });
    });

    if (closeBtn) closeBtn.addEventListener("click", closeLightbox);
    if (prevBtn) prevBtn.addEventListener("click", showPrev);
    if (nextBtn) nextBtn.addEventListener("click", showNext);

    lightbox.addEventListener("click", (e) => {
      if (e.target === lightbox || e.target === stage) {
        closeLightbox();
      }
    });

    lightbox.addEventListener(
      "touchstart",
      (e) => {
        if (e.touches && e.touches.length === 1) {
          touchStartX = e.touches[0].clientX;
        }
      },
      { passive: true },
    );

    lightbox.addEventListener(
      "touchend",
      (e) => {
        if (!e.changedTouches || e.changedTouches.length !== 1) return;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 48) {
          if (deltaX > 0) {
            showPrev();
          } else {
            showNext();
          }
        }
      },
      { passive: true },
    );

    document.addEventListener("keydown", (e) => {
      if (!lightbox.classList.contains("is-active")) return;
      if (e.key === "Escape") closeLightbox();
      if (e.key === "ArrowLeft") showPrev();
      if (e.key === "ArrowRight") showNext();
    });
  });
});
