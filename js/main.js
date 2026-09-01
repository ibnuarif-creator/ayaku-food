(function () {
  "use strict";

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- Footer year ---------- */
  var yearEl = document.getElementById("year");
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  /* ---------- Navbar scroll state ---------- */
  var navbar = document.getElementById("navbar");
  function onScroll() {
    if (window.scrollY > 12) navbar.classList.add("is-scrolled");
    else navbar.classList.remove("is-scrolled");
  }
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  /* ---------- Mobile nav toggle ---------- */
  var toggle = document.getElementById("navToggle");
  var nav = document.getElementById("nav");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var open = nav.classList.toggle("is-open");
      toggle.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
    nav.querySelectorAll(".nav__link").forEach(function (link) {
      link.addEventListener("click", function () {
        nav.classList.remove("is-open");
        toggle.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* ---------- About slideshow ---------- */
  (function initSlideshow() {
    var root = document.getElementById("aboutSlideshow");
    if (!root) return;

    var slides = Array.prototype.slice.call(root.querySelectorAll(".slideshow__img"));
    var dots = Array.prototype.slice.call(root.querySelectorAll(".slideshow__dot"));
    if (slides.length < 2) return;

    var current = 0;
    var timer = null;
    var INTERVAL_MS = 1500;

    function goTo(index) {
      slides[current].classList.remove("is-active");
      dots[current] && dots[current].classList.remove("is-active");
      current = (index + slides.length) % slides.length;
      slides[current].classList.add("is-active");
      dots[current] && dots[current].classList.add("is-active");
    }

    function next() {
      goTo(current + 1);
    }

    function start() {
      if (reduceMotion) return;
      stop();
      timer = setInterval(next, INTERVAL_MS);
    }

    function stop() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    dots.forEach(function (dot, i) {
      dot.addEventListener("click", function () {
        goTo(i);
        start(); // restart the timer so it doesn't jump right after a manual click
      });
    });

    // Only pause-on-hover for devices with real mouse hover — on touch devices,
    // browsers can synthesize a "mouseenter" on first tap, which would otherwise
    // freeze the slideshow the moment someone touches the photo.
    if (window.matchMedia("(hover: hover)").matches) {
      root.addEventListener("mouseenter", stop);
      root.addEventListener("mouseleave", start);
    }

    start();
  })();

  var WHATSAPP_NUMBER = "6281319001831";
  var WHATSAPP_ICON =
    '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.05 2Zm5.8 14.13c-.24.68-1.4 1.3-1.93 1.38-.5.08-1.12.11-1.81-.11-.42-.13-.95-.31-1.64-.6-2.88-1.24-4.76-4.14-4.9-4.33-.14-.19-1.17-1.56-1.17-2.98 0-1.42.74-2.11 1.01-2.4.26-.29.57-.36.76-.36.19 0 .38 0 .55.01.18.01.41-.07.64.49.24.58.81 2 .88 2.15.07.15.12.32.02.51-.09.19-.14.31-.28.48-.14.17-.29.37-.42.5-.14.14-.29.29-.12.57.16.28.73 1.2 1.57 1.95 1.08.96 1.99 1.26 2.27 1.4.28.14.44.12.61-.07.16-.19.7-.81.89-1.09.19-.28.37-.23.63-.14.26.09 1.66.78 1.94.93.28.14.47.21.53.33.07.12.07.68-.17 1.36Z"/></svg>';

  function escapeHtml(str) {
    var div = document.createElement("div");
    div.textContent = str == null ? "" : String(str);
    return div.innerHTML;
  }

  function waLink(message) {
    return "https://wa.me/" + WHATSAPP_NUMBER + "?text=" + encodeURIComponent(message);
  }

  function productCardHtml(item) {
    var priceHtml =
      item.price != null && item.price !== ""
        ? '<span class="price">Rp' + Number(item.price).toLocaleString("id-ID") + "</span>"
        : '<span class="price price--ask">Hubungi Kami</span>';

    return (
      '<article class="product-card">' +
      '<div class="product-card__img"><img src="' +
      escapeHtml(item.image) +
      '" alt="' +
      escapeHtml(item.name) +
      ' Ayaku Food" loading="lazy"></div>' +
      '<div class="product-card__body">' +
      "<h3>" + escapeHtml(item.name) + "</h3>" +
      "<p>" + escapeHtml(item.description) + "</p>" +
      '<div class="product-card__footer">' +
      priceHtml +
      '<a href="' +
      waLink("Halo Ayaku Food, saya ingin order " + item.name) +
      '" target="_blank" rel="noopener" class="btn-icon" aria-label="Pesan ' +
      escapeHtml(item.name) +
      ' via WhatsApp">' +
      WHATSAPP_ICON +
      "</a>" +
      "</div></div></article>"
    );
  }

  var CTA_CARD_HTML =
    '<article class="product-card product-card--cta">' +
    '<div class="product-card__cta-content">' +
    "<h3>Order Rutin / Reseller?</h3>" +
    "<p>Tersedia kemasan bulk 100 pcs untuk kebutuhan reseller, katering, dan korporasi.</p>" +
    '<a href="' +
    waLink("Halo Ayaku Food, saya tertarik untuk order bulk/reseller") +
    '" target="_blank" rel="noopener" class="btn btn--dark btn--sm">Tanya Harga Bulk</a>' +
    "</div></article>";

  function loadHeroImage() {
    var heroImg = document.getElementById("heroImage");
    if (!heroImg) return Promise.resolve();

    return fetch("data/settings.json", { cache: "no-store" })
      .then(function (res) {
        if (!res.ok) throw new Error("Failed to load settings.json");
        return res.json();
      })
      .then(function (settings) {
        if (settings && settings.hero_image) {
          heroImg.src = settings.hero_image;
        }
      })
      .catch(function (err) {
        console.error("[Ayaku Food] Gagal memuat foto hero:", err);
      });
  }

  function renderMenu() {
    var grid = document.getElementById("menuGrid");
    if (!grid) return Promise.resolve();

    return fetch("data/menu.json", { cache: "no-store" })
      .then(function (res) {
        if (!res.ok) throw new Error("Failed to load menu.json");
        return res.json();
      })
      .then(function (items) {
        var html = (items || []).map(productCardHtml).join("");
        grid.innerHTML = html + CTA_CARD_HTML;
      })
      .catch(function (err) {
        console.error("[Ayaku Food] Gagal memuat menu:", err);
        grid.innerHTML =
          '<p class="menu__loading">Menu belum bisa dimuat. Silakan hubungi kami langsung via WhatsApp.</p>' +
          CTA_CARD_HTML;
      });
  }

  function initDynamicBehaviors() {
    /* ---------- Scroll-spy active link ---------- */
    var sections = Array.prototype.slice.call(document.querySelectorAll("main section[id]"));
    var navLinks = Array.prototype.slice.call(document.querySelectorAll(".nav__link"));
    if (sections.length && navLinks.length && "IntersectionObserver" in window) {
      var spyObserver = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            var id = entry.target.getAttribute("id");
            navLinks.forEach(function (link) {
              link.classList.toggle("is-active", link.getAttribute("href") === "#" + id);
            });
          });
        },
        { rootMargin: "-45% 0px -50% 0px", threshold: 0 }
      );
      sections.forEach(function (s) { spyObserver.observe(s); });
    }

    /* ---------- Reveal-on-scroll ---------- */
    var revealEls = Array.prototype.slice.call(document.querySelectorAll("[data-reveal]"));
    if (revealEls.length) {
      revealEls.forEach(function (el) {
        var delay = el.getAttribute("data-reveal-delay");
        if (delay) el.style.setProperty("--d", delay + "ms");
        if (el.getAttribute("data-reveal") === "stagger") {
          Array.prototype.forEach.call(el.children, function (child, i) {
            child.style.setProperty("--d", i * 90 + "ms");
          });
        }
      });

      if ("IntersectionObserver" in window && !reduceMotion) {
        var revealObserver = new IntersectionObserver(
          function (entries, obs) {
            entries.forEach(function (entry) {
              if (entry.isIntersecting) {
                entry.target.classList.add("is-visible");
                obs.unobserve(entry.target);
              }
            });
          },
          { threshold: 0.15, rootMargin: "0px 0px -60px 0px" }
        );
        revealEls.forEach(function (el) { revealObserver.observe(el); });
      } else {
        revealEls.forEach(function (el) { el.classList.add("is-visible"); });
      }
    }

    /* ---------- Animated counters ---------- */
    var counters = Array.prototype.slice.call(document.querySelectorAll("[data-count]"));
    function animateCounter(el) {
      var target = parseInt(el.getAttribute("data-count"), 10) || 0;
      var isYear = el.getAttribute("data-format") === "year";
      var duration = 1400;
      var startTime = null;

      if (reduceMotion) {
        el.textContent = isYear ? target : target.toLocaleString("id-ID");
        return;
      }

      function step(ts) {
        if (startTime === null) startTime = ts;
        var progress = Math.min((ts - startTime) / duration, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        var value = Math.floor(eased * target);
        el.textContent = isYear ? value : value.toLocaleString("id-ID");
        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          el.textContent = isYear ? target : target.toLocaleString("id-ID");
        }
      }
      requestAnimationFrame(step);
    }

    if (counters.length && "IntersectionObserver" in window) {
      var counterObserver = new IntersectionObserver(
        function (entries, obs) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              animateCounter(entry.target);
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.6 }
      );
      counters.forEach(function (el) { counterObserver.observe(el); });
    }
  }

  loadHeroImage();
  renderMenu().then(initDynamicBehaviors);
})();
