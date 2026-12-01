document.addEventListener("click", (e) => {
  const thumb = e.target.closest(".prcw-single-product__thumb");
  if (!thumb) {
    return;
  }

  const gallery = thumb.closest(".prcw-single-product__media");
  const mainImg = gallery
    ? gallery.querySelector(".prcw-single-product__main-image img")
    : null;
  const fullSrc = thumb.getAttribute("data-full-src");
  const fullAlt = thumb.getAttribute("data-full-alt") || "";

  if (!mainImg || !fullSrc) {
    return;
  }

  mainImg.removeAttribute("srcset");
  mainImg.removeAttribute("sizes");
  mainImg.setAttribute("src", fullSrc);
  mainImg.setAttribute("alt", fullAlt);

  gallery
    .querySelectorAll(".prcw-single-product__thumb")
    .forEach((btn) => btn.classList.remove("is-active"));
  thumb.classList.add("is-active");
});
