const initFullBleedImages = () => {
  const images = document.querySelectorAll(".prcw-full-bleed-image__img");
  if (!("IntersectionObserver" in window) || images.length === 0) {
    return;
  }

  const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;
  if (prefersReducedMotion) {
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting || entry.intersectionRatio > 0) {
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0, rootMargin: "0px 0px -20px 0px" },
  );

  const viewportTrigger =
    (window.innerHeight || document.documentElement.clientHeight || 800) * 0.92;

  images.forEach((img) => {
    const rect = img.getBoundingClientRect();
    if (rect.top < viewportTrigger) {
      return;
    }
    img.classList.add("is-animating");
    observer.observe(img);
  });
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initFullBleedImages);
} else {
  initFullBleedImages();
}
