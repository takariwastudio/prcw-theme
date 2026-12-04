import L from "leaflet";
import "leaflet/dist/leaflet.css";
import markerIcon2x from "leaflet/dist/images/marker-icon-2x.png";
import markerIcon from "leaflet/dist/images/marker-icon.png";
import markerShadow from "leaflet/dist/images/marker-shadow.png";

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
  iconRetinaUrl: markerIcon2x,
  iconUrl: markerIcon,
  shadowUrl: markerShadow,
});

const createPopupContent = (point) => {
  const container = document.createElement("div");
  const name = point && point.name != null ? String(point.name).trim() : "";
  const city = point && point.city != null ? String(point.city).trim() : "";

  if (name) {
    const strong = document.createElement("strong");
    strong.textContent = name;
    container.appendChild(strong);
  }

  if (city) {
    if (name) {
      container.appendChild(document.createElement("br"));
    }
    container.appendChild(document.createTextNode(city));
  }

  return container;
};

const initBarsDirectory = () => {
  document.querySelectorAll(".prcw-bars-directory").forEach((block) => {
    const mapEl = block.querySelector(".prcw-bars-directory__map");
    const regionBtns = block.querySelectorAll(
      ".prcw-bars-directory__region-btn",
    );
    const filtersWrap = block.querySelector(".prcw-bars-directory__filters");
    const filters = block.querySelectorAll(".prcw-bars-directory__filter");
    const cards = block.querySelectorAll(".prcw-bars-directory__card");

    let activeRegion =
      block.getAttribute("data-default-region") ||
      block
        .querySelector(".prcw-bars-directory__region-btn.is-active")
        ?.getAttribute("data-region") ||
      "pr";
    let activeCity = "all";

    let map = null;
    let markers = [];
    let points = [];

    if (mapEl) {
      try {
        points = JSON.parse(mapEl.getAttribute("data-points") || "[]");
      } catch (e) {
        points = [];
      }

      try {
        const initialCenter =
          activeRegion === "usa" ? [37.0902, -95.7129] : [18.2208, -66.5901];
        const initialZoom = activeRegion === "usa" ? 4 : 9;

        map = L.map(mapEl).setView(initialCenter, initialZoom);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          attribution: "&copy; OpenStreetMap contributors",
          maxZoom: 19,
        }).addTo(map);

        markers = (Array.isArray(points) ? points : [])
          .filter((point) => {
            const lat = Number(point && point.lat);
            const lng = Number(point && point.lng);
            return (
              point &&
              point.lat !== "" &&
              point.lng !== "" &&
              Number.isFinite(lat) &&
              Number.isFinite(lng)
            );
          })
          .map((point) => {
            const marker = L.marker([Number(point.lat), Number(point.lng)]);
            marker.bindPopup(createPopupContent(point));
            marker.cityName =
              point && point.city != null ? String(point.city) : "";
            marker.region = point && point.region === "usa" ? "usa" : "pr";
            return marker;
          });
      } catch (err) {
        map = null;
      }
    }

    const applyFilters = () => {
      // 1. Mostrar solo las píldoras de ciudad correspondientes a la región activa
      let regionCityCount = 0;
      filters.forEach((btn) => {
        const btnCity = btn.getAttribute("data-city");
        const btnRegion = btn.getAttribute("data-region");
        if (btnCity === "all") {
          btn.style.display = "";
          btn.classList.toggle("is-active", activeCity === "all");
        } else {
          const inRegion = btnRegion === activeRegion;
          btn.style.display = inRegion ? "" : "none";
          btn.classList.toggle(
            "is-active",
            inRegion && btnCity === activeCity,
          );
          if (inRegion) {
            regionCityCount += 1;
          }
        }
      });

      if (filtersWrap) {
        filtersWrap.style.display = regionCityCount > 0 ? "" : "none";
      }

      // 2. Filtrar tarjetas por región activa + ciudad activa
      cards.forEach((card) => {
        const cardRegion = card.getAttribute("data-region") || "pr";
        const cardCity = card.getAttribute("data-city") || "";
        const matches =
          cardRegion === activeRegion &&
          (activeCity === "all" || cardCity === activeCity);
        card.style.display = matches ? "" : "none";
      });

      // 3. Filtrar pines y ajustar zoom del mapa exclusivamente a la región/ciudad activa
      if (map) {
        try {
          const visibleMarkers = [];
          markers.forEach((m) => {
            const matches =
              m.region === activeRegion &&
              (activeCity === "all" || m.cityName === activeCity);
            if (matches) {
              visibleMarkers.push(m);
              if (!map.hasLayer(m)) {
                m.addTo(map);
              }
            } else if (map.hasLayer(m)) {
              map.removeLayer(m);
            }
          });

          if (visibleMarkers.length) {
            const group = L.featureGroup(visibleMarkers);
            map.fitBounds(group.getBounds(), {
              padding: [32, 32],
              maxZoom: 14,
            });
          } else {
            map.setView(
              activeRegion === "usa"
                ? [37.0902, -95.7129]
                : [18.2208, -66.5901],
              activeRegion === "usa" ? 4 : 9,
            );
          }
        } catch (err) {
          // Si alguna coordenada es atípica, mantiene visibles las tarjetas sin bloquear la vista
        }
      }
    };

    regionBtns.forEach((btn) => {
      btn.addEventListener("click", () => {
        const nextRegion = btn.getAttribute("data-region") || "pr";
        if (nextRegion === activeRegion) {
          return;
        }
        activeRegion = nextRegion;
        activeCity = "all";
        regionBtns.forEach((b) => {
          const isCurrent = b === btn;
          b.classList.toggle("is-active", isCurrent);
          b.setAttribute("aria-selected", isCurrent ? "true" : "false");
        });
        applyFilters();
      });
    });

    filters.forEach((btn) => {
      btn.addEventListener("click", () => {
        activeCity = btn.getAttribute("data-city") || "all";
        applyFilters();
      });
    });

    applyFilters();
  });
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initBarsDirectory);
} else {
  initBarsDirectory();
}
