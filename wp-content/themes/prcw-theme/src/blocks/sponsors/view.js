const initSponsorsBlocks = () => {
  document.querySelectorAll(".prcw-sponsors").forEach((block) => {
    const tabs = Array.from(block.querySelectorAll(".prcw-sponsors__tab"));
    const panels = Array.from(block.querySelectorAll(".prcw-sponsors__panel"));

    if (!tabs.length || !panels.length) {
      return;
    }

    let currentIndex = Math.max(
      0,
      tabs.findIndex((t) => t.classList.contains("is-active")),
    );
    let timer = null;
    const intervalMs = parseInt(
      block.getAttribute("data-autoplay") || "2000",
      10,
    );

    const activateTab = (index) => {
      currentIndex = ((index % tabs.length) + tabs.length) % tabs.length;
      const activeTab = tabs[currentIndex];
      const target = activeTab ? activeTab.getAttribute("data-tab") : "";

      tabs.forEach((t, idx) => {
        const isCurrent = idx === currentIndex;
        t.classList.toggle("is-active", isCurrent);
        t.setAttribute("aria-selected", isCurrent ? "true" : "false");
      });

      panels.forEach((p) => {
        p.classList.toggle("is-active", p.getAttribute("data-tab") === target);
      });
    };

    const stopAutoplay = () => {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    const startAutoplay = () => {
      stopAutoplay();
      if (tabs.length > 1 && intervalMs > 0) {
        timer = setInterval(() => {
          if (document.documentElement.classList.contains("has-modal-open")) {
            return;
          }
          activateTab(currentIndex + 1);
        }, intervalMs);
      }
    };

    tabs.forEach((tab, idx) => {
      tab.addEventListener("click", () => {
        activateTab(idx);
        startAutoplay();
      });
    });

    block.addEventListener("mouseenter", stopAutoplay);
    block.addEventListener("mouseleave", startAutoplay);
    block.addEventListener("focusin", stopAutoplay);
    block.addEventListener("focusout", startAutoplay);

    startAutoplay();
  });
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initSponsorsBlocks);
} else {
  initSponsorsBlocks();
}
