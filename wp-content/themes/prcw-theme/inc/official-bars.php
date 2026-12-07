<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Obtiene la API key de LocationIQ sin exponerla en el repo.
 * Prioridad: constante PRCW_LOCATIONIQ_API_KEY > LOCATIONIQ_API_KEY > option > ACF option > filtro.
 * Define en wp-config.php: define('PRCW_LOCATIONIQ_API_KEY', 'pk.xxx');
 * O en .wp-env.json: "config": { "PRCW_LOCATIONIQ_API_KEY": "pk.xxx" }
 * O via filtro: add_filter('prcw_locationiq_api_key', fn() => 'pk.xxx');
 */
function prcw_get_locationiq_api_key() {
    if ( defined( 'PRCW_LOCATIONIQ_API_KEY' ) && PRCW_LOCATIONIQ_API_KEY ) {
        return PRCW_LOCATIONIQ_API_KEY;
    }
    if ( defined( 'LOCATIONIQ_API_KEY' ) && LOCATIONIQ_API_KEY ) {
        return LOCATIONIQ_API_KEY;
    }
    $opt = get_option( 'prcw_locationiq_api_key' );
    if ( $opt ) {
        return $opt;
    }
    if ( function_exists( 'get_field' ) ) {
        $acf = get_field( 'locationiq_api_key', 'option' );
        if ( $acf ) {
            return $acf;
        }
    }
    return apply_filters( 'prcw_locationiq_api_key', '' );
}

/**
 * Fuerza el redirect a checkout (en vez de al carrito)
 * SOLO cuando se agrega uno de los 2 productos de Official Bars.
 */
function prcw_bar_subscription_redirect_to_checkout( $url ) {
    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_checkout_url' ) ) {
        return $url;
    }

    if ( isset( $_GET['add-to-cart'] ) ) {
        $product_id  = absint( wp_unslash( $_GET['add-to-cart'] ) );
        $new_id      = function_exists( 'prcw_get_bar_new_product_id' ) ? prcw_get_bar_new_product_id() : 119926;
        $renewal_id  = function_exists( 'prcw_get_bar_renewal_product_id' ) ? prcw_get_bar_renewal_product_id() : 119930;
        $allowed_ids = array_filter( array( $new_id, $renewal_id ) );

        if ( $product_id > 0 && in_array( $product_id, $allowed_ids, true ) ) {
            return wc_get_checkout_url();
        }
    }
    return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'prcw_bar_subscription_redirect_to_checkout' );

/**
 * JS: actualiza el precio en vivo según la selección, y redirige a checkout
 * después de un envío exitoso — SOLO si el formulario tiene el campo
 * "subscription-type" (así no afecta a ningún otro CF7 del sitio).
 */
function prcw_official_bars_script() {
    if ( ! shortcode_exists( 'contact-form-7' ) && ! class_exists( 'WPCF7' ) ) {
        return;
    }

    $locationiq_key     = prcw_get_locationiq_api_key();
    $new_product_id     = function_exists( 'prcw_get_bar_new_product_id' ) ? prcw_get_bar_new_product_id() : 119926;
    $renewal_product_id = function_exists( 'prcw_get_bar_renewal_product_id' ) ? prcw_get_bar_renewal_product_id() : 119930;
    $wc_active          = class_exists( 'WooCommerce' );
    ?>
    <script>
    document.addEventListener('wpcf7mailsent', function (event) {
        var form = event.target;
        var selected = form.querySelector('input[name="subscription-type"]:checked');

        if (!selected) {
            return; // no es nuestro formulario, no hacemos nada
        }

        var wcActive = <?php echo $wc_active ? 'true' : 'false'; ?>;
        var productId = 0;

        if (selected.value === 'New Subscription') {
            productId = <?php echo intval( $new_product_id ); ?>;
        } else if (selected.value === 'Subscription Renewal') {
            productId = <?php echo intval( $renewal_product_id ); ?>;
        }

        if (wcActive && productId > 0) {
            window.location.href = '<?php echo esc_url( home_url( '/' ) ); ?>?add-to-cart=' + productId;
        }
    }, false);

    document.addEventListener('change', function (e) {
        if (e.target.name === 'subscription-type') {
            var priceEl = document.getElementById('prcw-subscription-price');
            if (!priceEl) return;
            if (e.target.value === 'New Subscription') {
                priceEl.textContent = '$450.00';
            } else if (e.target.value === 'Subscription Renewal') {
                priceEl.textContent = '$400.00';
            }
        }
    });
// Autocomplete de dirección con LocationIQ (requiere API key configurada vía constante/filtro)
    (function () {
        var input = document.querySelector('input[name="bar-address"]');
        if (!input) return;

        var locationIqKey = '<?php echo esc_js( $locationiq_key ); ?>';
        if (!locationIqKey) {
            console.warn('PRCW: LocationIQ API key no configurada. Define PRCW_LOCATIONIQ_API_KEY en wp-config.php o en PRCW Settings.');
            return;
        }

        var wrapper = document.createElement('div');
        wrapper.className = 'prcw-address-autocomplete';
        input.parentNode.insertBefore(wrapper, input.nextSibling);
        wrapper.appendChild(input);

        var list = document.createElement('ul');
        list.className = 'prcw-address-suggestions';
        wrapper.appendChild(list);

        var mapContainer = document.getElementById('prcw-address-map');
        var mapIframe = null;
        if (mapContainer) {
            mapIframe = document.createElement('iframe');
            mapIframe.title = 'Bar Location Preview';
            mapIframe.loading = 'lazy';
            mapIframe.src = 'https://www.openstreetmap.org/export/embed.html?bbox=-67.35%2C17.85%2C-65.20%2C18.58&layer=mapnik';
            mapContainer.innerHTML = '';
            mapContainer.appendChild(mapIframe);
        }

        var debounceTimer;

        input.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            var query = input.value.trim();

            if (query.length < 3) {
                list.innerHTML = '';
                return;
            }

            list.innerHTML = '<li class="prcw-address-loading">Searching, please wait...</li>';

            debounceTimer = setTimeout(function () {
                var controller = new AbortController();
                var timeoutId = setTimeout(function () { controller.abort(); }, 5000);

                fetch('https://api.locationiq.com/v1/autocomplete?key=' + encodeURIComponent(locationIqKey) + '&q=' + encodeURIComponent(query) + '&countrycodes=pr,us&limit=5', { signal: controller.signal })
                    .then(function (res) {
                        clearTimeout(timeoutId);
                        if (!res.ok) {
                            return [];
                        }
                        return res.json();
                    })
                    .then(function (data) {
                        list.innerHTML = '';
                        if (!Array.isArray(data) || !data.length) return;

                        data.forEach(function (place) {
                            var li = document.createElement('li');
                            li.textContent = place.display_name;
                            li.addEventListener('click', function () {
                                input.value = place.display_name;
                                var cityInput = document.querySelector('input[name="bar-city"]');
                                if (cityInput && place.address) {
                                    var detectedCity = place.address.city || place.address.town || place.address.village || place.address.county || '';
                                    if (detectedCity) {
                                        cityInput.value = detectedCity;
                                    }
                                }
                                if (mapIframe && place.lat && place.lon) {
                                    var lat = parseFloat(place.lat);
                                    var lon = parseFloat(place.lon);
                                    if (!isNaN(lat) && !isNaN(lon)) {
                                        var delta = 0.006;
                                        var bbox = [lon - delta, lat - delta, lon + delta, lat + delta].join('%2C');
                                        mapIframe.src = 'https://www.openstreetmap.org/export/embed.html?bbox=' + bbox + '&layer=mapnik&marker=' + encodeURIComponent(lat + ',' + lon);
                                    }
                                }
                                list.innerHTML = '';
                            });
                            list.appendChild(li);
                        });
                    })
                    .catch(function () {
                        list.innerHTML = '';
                    });
            }, 250);
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                list.innerHTML = '';
            }
        });
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'prcw_official_bars_script' );

/**
 * Extrae latitud y longitud de una URL o fragmento HTML de Google Maps.
 * Prioriza el pin exacto (!3dLAT!4dLNG) antes que el centro del viewport (@LAT,LNG).
 */
function prcw_extract_coords_from_maps_string( $text ) {
    $text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
    $decoded = rawurldecode( $text );

    $patterns = array(
        '/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/',
        '/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',
        '/[?&](?:q|query|ll|center)=(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',
        '/\/search\/(-?\d{1,2}\.\d+),\+?(-?\d{1,3}\.\d+)/',
    );

    foreach ( array( $text, $decoded ) as $haystack ) {
        foreach ( $patterns as $pattern ) {
            if ( preg_match( $pattern, $haystack, $m ) ) {
                $lat = floatval( $m[1] );
                $lng = floatval( $m[2] );
                if ( $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 ) {
                    return array(
                        'lat' => round( $lat, 6 ),
                        'lng' => round( $lng, 6 ),
                    );
                }
            }
        }
    }

    return null;
}

/**
 * Valida que una URL pertenezca exclusivamente a dominios oficiales de Google Maps.
 */
function prcw_is_allowed_google_maps_url( $url ) {
    $parts = wp_parse_url( $url );
    if ( empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
        return false;
    }
    if ( empty( $parts['host'] ) ) {
        return false;
    }

    $host = strtolower( $parts['host'] );
    $allowed_exact = array(
        'maps.app.goo.gl',
        'goo.gl',
        'g.co',
        'google.com',
        'www.google.com',
        'maps.google.com',
    );

    if ( in_array( $host, $allowed_exact, true ) ) {
        return true;
    }

    return (bool) preg_match( '/^(?:www\.|maps\.)?google\.[a-z.]{2,6}$/', $host );
}

/**
 * Endpoint AJAX autenticado para resolver enlaces cortos de Google Maps (maps.app.goo.gl, goo.gl/maps, etc.)
 * y devolver lat/lng automáticamente al editor de Official Bars.
 */
function prcw_ajax_resolve_maps_coords() {
    check_ajax_referer( 'prcw_resolve_maps_coords', 'nonce' );

    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'message' => 'Permiso denegado.' ), 403 );
    }

    $url = isset( $_POST['url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ) ) ) : '';
    if ( '' === $url || ! prcw_is_allowed_google_maps_url( $url ) ) {
        wp_send_json_error( array( 'message' => 'URL de Google Maps no válida.' ), 400 );
    }

    // 1. Intento directo sobre la URL recibida
    $coords = prcw_extract_coords_from_maps_string( $url );
    if ( $coords ) {
        wp_send_json_success( $coords );
    }

    // 2. Seguir redirecciones de forma controlada (máximo 5 saltos, validando host en cada salto)
    $current_url = $url;
    $last_body   = '';

    for ( $hop = 0; $hop < 5; $hop++ ) {
        if ( ! prcw_is_allowed_google_maps_url( $current_url ) ) {
            break;
        }

        $response = wp_remote_get(
            $current_url,
            array(
                'timeout'     => 6,
                'redirection' => 0,
                'user-agent'  => 'Mozilla/5.0 (compatible; PRCW-Theme/1.2; +https://prcocktailweek.com)',
                'headers'     => array(
                    'Accept-Language' => 'en-US,en;q=0.9',
                ),
            )
        );

        if ( is_wp_error( $response ) ) {
            break;
        }

        $code     = (int) wp_remote_retrieve_response_code( $response );
        $location = wp_remote_retrieve_header( $response, 'location' );

        if ( $code >= 300 && $code < 400 && ! empty( $location ) ) {
            if ( is_array( $location ) ) {
                $location = end( $location );
            }
            $next_url = trim( (string) $location );
            if ( str_starts_with( $next_url, '/' ) ) {
                $p        = wp_parse_url( $current_url );
                $next_url = ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? 'www.google.com' ) . $next_url;
            }

            $coords = prcw_extract_coords_from_maps_string( $next_url );
            if ( $coords ) {
                wp_send_json_success( $coords );
            }

            $current_url = $next_url;
            continue;
        }

        $last_body = (string) wp_remote_retrieve_body( $response );
        break;
    }

    // 3. Fallback: buscar coordenadas en la respuesta HTML final (meta og:image center= / !3d...!4d...)
    if ( '' !== $last_body ) {
        $coords = prcw_extract_coords_from_maps_string( $last_body );
        if ( $coords ) {
            wp_send_json_success( $coords );
        }
    }

    wp_send_json_error( array( 'message' => 'No se encontraron coordenadas en ese enlace.' ), 404 );
}
add_action( 'wp_ajax_prcw_resolve_maps_coords', 'prcw_ajax_resolve_maps_coords' );

/**
 * Script en el editor de WordPress / ACF: al pegar un link de Google Maps en cualquier fila de Bares,
 * llena automáticamente los campos Latitud y Longitud (funciona con links largos y links cortos maps.app.goo.gl).
 */
function prcw_admin_bars_maps_autofill_script() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        return;
    }

    $ajax_url = admin_url( 'admin-ajax.php' );
    $nonce    = wp_create_nonce( 'prcw_resolve_maps_coords' );
    ?>
    <script>
    (function () {
      if (window.__prcwMapsAutofillLoaded) return;
      window.__prcwMapsAutofillLoaded = true;

      var AJAX_URL = <?php echo wp_json_encode( $ajax_url ); ?>;
      var NONCE = <?php echo wp_json_encode( $nonce ); ?>;

      function extractCoordsLocal(url) {
        if (!url) return null;
        var decoded = url;
        try { decoded = decodeURIComponent(url); } catch (e) {}

        var patterns = [
          /!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/,
          /@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/,
          /[?&](?:q|query|ll|center)=(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/,
          /\/search\/(-?\d{1,2}\.\d+),\+?(-?\d{1,3}\.\d+)/
        ];

        var candidates = [url, decoded];
        for (var c = 0; c < candidates.length; c++) {
          for (var i = 0; i < patterns.length; i++) {
            var m = candidates[c].match(patterns[i]);
            if (m) {
              var lat = parseFloat(m[1]);
              var lng = parseFloat(m[2]);
              if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                return {
                  lat: Number(lat.toFixed(6)),
                  lng: Number(lng.toFixed(6))
                };
              }
            }
          }
        }
        return null;
      }

      function isShortGoogleMapsUrl(url) {
        return /^https?:\/\/(?:maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/|(?:www\.|maps\.)?google\.[a-z.]{2,6}\/maps)/i.test(url);
      }

      function setStatus(fieldWrap, text, color) {
        if (!fieldWrap) return;
        var badge = fieldWrap.querySelector('.prcw-maps-autofill-status');
        if (!badge) {
          badge = document.createElement('p');
          badge.className = 'prcw-maps-autofill-status';
          badge.style.margin = '6px 0 0';
          badge.style.fontSize = '12px';
          badge.style.fontWeight = '600';
          fieldWrap.appendChild(badge);
        }
        badge.textContent = text;
        badge.style.color = color || '#2b7a78';
      }

      function fillRowCoords(row, lat, lng, fieldWrap) {
        var latInput = row.querySelector('[data-name="lat"] input, [data-key="field_6a6a21a8bd94f"] input');
        var lngInput = row.querySelector('[data-name="lng"] input, [data-key="field_6a6a21c3bd950"] input');
        if (!latInput || !lngInput) return;

        latInput.value = String(lat);
        lngInput.value = String(lng);

        ['input', 'change'].forEach(function (evName) {
          latInput.dispatchEvent(new Event(evName, { bubbles: true }));
          lngInput.dispatchEvent(new Event(evName, { bubbles: true }));
        });

        setStatus(fieldWrap, '✓ Coordenadas detectadas (' + lat + ', ' + lng + ')', '#1e7e34');
      }

      function handleMapsInput(inputEl) {
        var fieldWrap = inputEl.closest('[data-name="maps_url"], [data-key="field_6a6a218cbd94e"]');
        if (!fieldWrap) return;
        var row = inputEl.closest('.acf-row');
        if (!row) return;

        var url = (inputEl.value || '').trim();
        if (!url || inputEl.dataset.prcwLastUrl === url) return;
        inputEl.dataset.prcwLastUrl = url;

        var localCoords = extractCoordsLocal(url);
        if (localCoords) {
          fillRowCoords(row, localCoords.lat, localCoords.lng, fieldWrap);
          return;
        }

        if (!isShortGoogleMapsUrl(url)) return;

        setStatus(fieldWrap, 'Detectando coordenadas del enlace corto...', '#666');

        var body = new URLSearchParams();
        body.append('action', 'prcw_resolve_maps_coords');
        body.append('nonce', NONCE);
        body.append('url', url);

        fetch(AJAX_URL, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.success && res.data && typeof res.data.lat !== 'undefined' && typeof res.data.lng !== 'undefined') {
              fillRowCoords(row, res.data.lat, res.data.lng, fieldWrap);
            } else {
              setStatus(fieldWrap, 'No se detectaron coordenadas automáticas; puedes copiar el enlace largo de la barra del navegador o escribirlas manualmente.', '#b35c00');
            }
          })
          .catch(function () {
            setStatus(fieldWrap, 'No se pudo consultar el enlace corto; intenta pegar la URL larga de Google Maps.', '#b35c00');
          });
      }

      document.addEventListener('change', function (e) {
        if (e.target && e.target.matches('[data-name="maps_url"] input, [data-key="field_6a6a218cbd94e"] input')) {
          handleMapsInput(e.target);
        }
      }, true);

      document.addEventListener('paste', function (e) {
        if (e.target && e.target.matches('[data-name="maps_url"] input, [data-key="field_6a6a218cbd94e"] input')) {
          var target = e.target;
          setTimeout(function () { handleMapsInput(target); }, 60);
        }
      }, true);
    })();
    </script>
    <?php
}
add_action( 'acf/input/admin_footer', 'prcw_admin_bars_maps_autofill_script' );
add_action( 'admin_footer-post.php', 'prcw_admin_bars_maps_autofill_script' );
add_action( 'admin_footer-post-new.php', 'prcw_admin_bars_maps_autofill_script' );
