document.addEventListener("DOMContentLoaded", function () {
  /* Floating WhatsApp + scroll-to-top buttons (right side, every page) */
  var fab = document.createElement("div");
  fab.className = "fab-stack";
  fab.innerHTML =
    '<button type="button" class="fab fab-top" aria-label="Scroll to top"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5l-7 7 1.4 1.4L11 8.8V20h2V8.8l4.6 4.6L19 12z"/></svg></button>' +
    '<a class="fab fab-wa" href="https://wa.me/919011280661?text=Hello%20Loveleena%20Beauty%20Parlour%2C%20I%20would%20like%20to%20book%20an%20appointment." target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.9L2 22l5.25-1.5A9.9 9.9 0 1 0 12.04 2Zm0 18.1c-1.5 0-2.9-.4-4.1-1.1l-.3-.2-3.1.9.9-3-.2-.3a8.1 8.1 0 1 1 6.8 3.7Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-1.4-.7-2.4-1.3-3.3-2.9-.2-.3.2-.3.7-1.1.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.7.7-1 1.5-1 2.4.1 1 .5 1.9 1.1 2.7 1.300 1.700 2.9 3 5 3.8.7.3 1.200.4 1.700.3.6-.1 1.5-.6 1.700-1.200.2-.6.2-1.1.2-1.200-.1-.1-.3-.2-.5-.3Z"/></svg></a>';
  document.body.appendChild(fab);
  var topBtn = fab.querySelector(".fab-top");
  var toggleTop = function () { topBtn.classList.toggle("is-shown", window.scrollY > 600); };
  window.addEventListener("scroll", toggleTop, { passive: true });
  toggleTop();
  topBtn.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });
});

document.addEventListener("DOMContentLoaded", function () {
  /* Header solid-on-scroll */
  var header = document.querySelector(".site-header");
  if (header) {
    var onScroll = function () {
      if (window.scrollY > 40) header.classList.add("is-scrolled");
      else header.classList.remove("is-scrolled");
    };
    var ticking = false;
    window.addEventListener("scroll", function () {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(function () { onScroll(); ticking = false; });
    }, { passive: true });
    onScroll();
  }

  /* Reveal-on-scroll / on-load animations */
  var revealEls = Array.prototype.filter.call(document.querySelectorAll("[data-reveal]"), function (el) {
    return !el.closest(".glow, .quote-section");
  });
  if (revealEls.length) {
    if ("IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
      revealEls.forEach(function (el) { io.observe(el); });
    } else {
      revealEls.forEach(function (el) { el.classList.add("is-visible"); });
    }
  }

  /* "Glow with Loveleena" and founder quote: the entrance replays each time the section scrolls into view */
  var glowEls = document.querySelectorAll(".glow [data-reveal], .quote-section [data-reveal]");
  if ("IntersectionObserver" in window) {
    var glowIo = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.intersectionRatio >= 0.3) entry.target.classList.add("is-visible");
        else if (!entry.isIntersecting) entry.target.classList.remove("is-visible");
      });
    }, { threshold: [0, 0.3] });
    glowEls.forEach(function (el) { glowIo.observe(el); });
  } else {
    glowEls.forEach(function (el) { el.classList.add("is-visible"); });
  }

  /* Reviews: replay the entrance whenever the section comes back into view */
  var reviews = document.querySelector(".reviews-section");
  if (reviews && "IntersectionObserver" in window) {
    new IntersectionObserver(function (entries) {
      var entry = entries[entries.length - 1];
      if (entry.intersectionRatio >= 0.2) reviews.classList.add("is-in");
      else if (!entry.isIntersecting) reviews.classList.remove("is-in");
    }, { threshold: [0, 0.2] }).observe(reviews);
  } else if (reviews) {
    reviews.classList.add("is-in");
  }

  /* Number counters: count from 0 up to the figure in the page. data-since="2005"
     works out the years from that start year, so it stays current. */
  var counters = document.querySelectorAll("[data-count]");
  if (counters.length) {
    var still = window.matchMedia("(prefers-reduced-motion: reduce)").matches || !("IntersectionObserver" in window);
    Array.prototype.forEach.call(counters, function (el) {
      var since = Number(el.getAttribute("data-since"));
      var target = since ? new Date().getFullYear() - since : Number(el.textContent);
      el.textContent = target;
      if (still) return;
      el.textContent = "0";
      var countIo = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        countIo.disconnect();
        var start = 0;
        var step = function (now) {
          if (!start) start = now;
          var p = Math.min((now - start) / 2000, 1);
          el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
          if (p < 1) requestAnimationFrame(step);
        };
        setTimeout(function () { requestAnimationFrame(step); }, 500);
      }, { threshold: 0.6 });
      countIo.observe(el.closest("li") || el);
    });
  }

  /* Mobile nav toggle */
  var toggle = document.querySelector(".nav-toggle");
  var navLinks = document.querySelector(".nav-links");
  if (toggle && navLinks) {
    /* "Book Your Date" inside the sidebar, copied from the header button */
    var bookBtn = document.querySelector(".header-actions .btn-cream");
    if (bookBtn) {
      var navBook = bookBtn.cloneNode(true);
      navBook.classList.add("nav-book");
      navLinks.appendChild(navBook);
    }
    var backdrop = document.createElement("div");
    backdrop.className = "nav-backdrop";
    navLinks.parentNode.appendChild(backdrop);
    toggle.setAttribute("aria-expanded", "false");
    var setMenu = function (open) {
      navLinks.classList.toggle("is-open", open);
      backdrop.classList.toggle("is-open", open);
      toggle.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", String(open));
      document.documentElement.style.overflow = open ? "hidden" : "";
    };
    toggle.addEventListener("click", function () {
      setMenu(!navLinks.classList.contains("is-open"));
    });
    backdrop.addEventListener("click", function () { setMenu(false); });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") setMenu(false);
    });
    window.addEventListener("resize", function () {
      if (window.innerWidth > 1100) setMenu(false);
    });
    navLinks.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () { setMenu(false); });
    });
  }

  /* Hero carousel */
  var slides = document.querySelectorAll(".hero-slide");
  var dots = document.querySelectorAll(".hero-dots button");
  if (slides.length) {
    var current = 0;
    /* Home hero: run the text entrance again on every slide change */
    var heroText = document.querySelectorAll(".hero--home .hero-mark, .hero--home .hl, .hero--home .hero-content p, .hero--home .hero-actions");
    var replayText = function () {
      heroText.forEach(function (el) { el.style.animation = "none"; });
      if (heroText.length) void heroText[0].offsetWidth;
      heroText.forEach(function (el) { el.style.animation = ""; });
    };
    var showSlide = function (index) {
      slides.forEach(function (s, i) { s.classList.toggle("is-active", i === index); });
      dots.forEach(function (d, i) { d.classList.toggle("is-active", i === index); });
      /* phones: the text stays put and only the photo changes */
      if (index !== current && !window.matchMedia("(max-width: 700px)").matches) replayText();
      current = index;
    };
    dots.forEach(function (dot, i) {
      dot.addEventListener("click", function () { showSlide(i); autoplay(); });
    });
    var timer;
    var autoplay = function () {
      clearInterval(timer);
      timer = setInterval(function () {
        showSlide((current + 1) % slides.length);
      }, 2000);
    };
    [[".hero-arrow--prev", -1], [".hero-arrow--next", 1]].forEach(function (pair) {
      var arrow = document.querySelector(pair[0]);
      if (arrow) arrow.addEventListener("click", function () {
        showSlide((current + pair[1] + slides.length) % slides.length);
        autoplay();
      });
    });
    autoplay();
  }

  /* Services cards pagination: 2 rows a page (4 cards on phones) with Back / Next */
  var phone = window.matchMedia("(max-width: 640px)");
  document.querySelectorAll(".svc-cards").forEach(function (grid) {
    var cards = Array.prototype.slice.call(grid.children);
    var pager = document.createElement("nav");
    pager.className = "svc-pager";
    pager.setAttribute("aria-label", "Service pages");
    grid.after(pager);
    var page = 0;
    var render = function () {
      var size = phone.matches ? 4 : 8;
      var total = Math.ceil(cards.length / size);
      page = Math.max(0, Math.min(page, total - 1));
      cards.forEach(function (card, i) {
        card.hidden = Math.floor(i / size) !== page;
        card.style.setProperty("--i", phone.matches ? 0 : i % 4);
      });
      pager.textContent = "";
      pager.hidden = total < 2;
      var add = function (label, target, disabled) {
        var b = document.createElement("button");
        b.type = "button";
        b.textContent = label;
        b.disabled = disabled;
        if (label === String(page + 1)) b.setAttribute("aria-current", "page");
        b.addEventListener("click", function () {
          page = target;
          render();
          /* the visitor is already at the grid, so animate the new page straight away */
          cards.forEach(function (card) { if (!card.hidden) card.classList.add("is-in"); });
          grid.scrollIntoView({ block: "start", behavior: "smooth" });
        });
        pager.appendChild(b);
      };
      add("Back", page - 1, page === 0);
      for (var n = 0; n < total; n++) add(String(n + 1), n, false);
      add("Next", page + 1, page === total - 1);
    };
    if (phone.addEventListener) phone.addEventListener("change", function () { page = 0; render(); });
    render();

    var still = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!still && "IntersectionObserver" in window) {
      grid.classList.add("is-reveal");
      var seen = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("is-in");
          seen.unobserve(entry.target);
        });
      }, { threshold: 0.15 });
      cards.forEach(function (card) { seen.observe(card); });
      /* after a tab click the new cards must never stay hidden: animate them as they appear */
      document.querySelectorAll(".tab-btn").forEach(function (tab) {
        tab.addEventListener("click", function () {
          cards.forEach(function (card) { card.classList.add("is-in"); });
        });
      });
    }
  });

  /* Services tab switcher */
  var tabButtons = document.querySelectorAll(".tab-btn");
  var panels = document.querySelectorAll(".service-panel");
  if (tabButtons.length) {
    tabButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var target = btn.getAttribute("data-tab");
        if (!target) return;
        tabButtons.forEach(function (b) { b.classList.remove("is-active"); });
        panels.forEach(function (p) { p.classList.remove("is-active"); });
        btn.classList.add("is-active");
        var panel = document.querySelector('.service-panel[data-panel="' + target + '"]');
        if (panel) panel.classList.add("is-active");
      });
    });
    var hashTab = location.hash.replace("#", "");
    if (hashTab) {
      var hashBtn = document.querySelector('.tab-btn[data-tab="' + hashTab + '"]');
      if (hashBtn) hashBtn.click();
    }
  }

  /* Reviews slider */
  var rTrack = document.querySelector(".review-grid");
  if (rTrack) {
    var rPrev = document.querySelector(".review-prev");
    var rNext = document.querySelector(".review-next");
    var rStep = function () {
      var card = rTrack.querySelector(".review-card");
      return card ? card.offsetWidth + 26 : rTrack.clientWidth;
    };
    var rUpdate = function () {
      var max = rTrack.scrollWidth - rTrack.clientWidth - 2;
      rPrev.disabled = rTrack.scrollLeft <= 2;
      rNext.disabled = rTrack.scrollLeft >= max;
      rTrack.parentNode.classList.toggle("no-overflow", rTrack.scrollWidth <= rTrack.clientWidth + 2);
    };
    rPrev.addEventListener("click", function () { rTrack.scrollBy({ left: -rStep(), behavior: "smooth" }); });
    rNext.addEventListener("click", function () { rTrack.scrollBy({ left: rStep(), behavior: "smooth" }); });
    rTrack.addEventListener("scroll", rUpdate, { passive: true });
    window.addEventListener("resize", rUpdate);
    rUpdate();
  }

  /* Fetch a page as soon as the visitor points at or touches its link, so the click feels instant */
  var prefetched = {};
  var prefetch = function (e) {
    var a = e.target.closest && e.target.closest("a[href]");
    if (!a || a.origin !== location.origin || a.pathname === location.pathname) return;
    if (!/(\.html|\/)$/.test(a.pathname) || prefetched[a.pathname]) return;
    prefetched[a.pathname] = true;
    var link = document.createElement("link");
    link.rel = "prefetch";
    link.href = a.pathname;
    document.head.appendChild(link);
  };
  document.addEventListener("pointerover", prefetch, { passive: true });
  document.addEventListener("touchstart", prefetch, { passive: true });

  /* Close mobile menu with Escape */
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && navLinks) navLinks.classList.remove("is-open");
  });

  /* Gallery: filter + lightbox */
  function initGallery() {
  var gItems = Array.prototype.slice.call(document.querySelectorAll(".g-item"));
  if (gItems.length) {
    var filterBtns = document.querySelectorAll("[data-filter]");
    filterBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var f = btn.getAttribute("data-filter");
        filterBtns.forEach(function (b) { b.classList.remove("is-active"); });
        btn.classList.add("is-active");
        gItems.forEach(function (it) {
          var show = f === "all" || it.getAttribute("data-cat") === f;
          it.classList.toggle("is-hidden", !show);
          it.classList.remove("is-fading");
        });
      });
    });

    var lb = document.querySelector(".lightbox");
    var lbImg = lb.querySelector("img");
    var lbCount = lb.querySelector(".lb-count");
    var lbIndex = 0;
    var visible = function () { return gItems.filter(function (i) { return !i.classList.contains("is-hidden"); }); };
    var openAt = function (list, i) {
      lbIndex = (i + list.length) % list.length;
      var img = list[lbIndex].querySelector("img");
      lbImg.src = img.getAttribute("data-full") || img.src;
      lbImg.alt = img.alt;
      lbCount.textContent = (lbIndex + 1) + " / " + list.length;
      lb.classList.add("is-open");
      document.body.style.overflow = "hidden";
    };
    var closeLb = function () { lb.classList.remove("is-open"); document.body.style.overflow = ""; };
    gItems.forEach(function (it) {
      it.addEventListener("click", function () { var l = visible(); openAt(l, l.indexOf(it)); });
    });
    lb.querySelector(".lb-close").addEventListener("click", closeLb);
    lb.querySelector(".lb-prev").addEventListener("click", function () { openAt(visible(), lbIndex - 1); });
    lb.querySelector(".lb-next").addEventListener("click", function () { openAt(visible(), lbIndex + 1); });
    lb.addEventListener("click", function (e) { if (e.target === lb) closeLb(); });
    document.addEventListener("keydown", function (e) {
      if (!lb.classList.contains("is-open")) return;
      if (e.key === "Escape") closeLb();
      if (e.key === "ArrowLeft") openAt(visible(), lbIndex - 1);
      if (e.key === "ArrowRight") openAt(visible(), lbIndex + 1);
    });
  }

  }

  /* Awards showcase: seamless loop along a gentle 3D curve */
  function initAwards() {
  var awards = document.querySelector(".awards");
  if (awards && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    var awMarquee = awards.querySelector(".aw-marquee");
    var awTrack = awards.querySelector(".aw-track");
    var awGroup = awards.querySelector(".aw-group");
    var awPause = awards.querySelector(".aw-pause");
    var awCards = [];
    var awShift = 0, awView = 0, awOffset = 0, awLast = 0, awFrame = 0;
    var awFocus = false, awStopped = false, awVisible = true;

    Array.prototype.forEach.call(awGroup.children, function (card, i) {
      card.style.setProperty("--aw-delay", (i * 0.7) + "s");
    });

    var awDraw = function () {
      var half = awView / 2;
      awTrack.style.transform = "translate3d(" + (-awOffset) + "px,0,0)";
      awCards.forEach(function (c) {
        /* -1 at the left edge, 0 in the middle, 1 at the right edge */
        var d = Math.max(-1.2, Math.min(1.2, (c.center - awOffset - half) / half));
        c.el.style.transform = "perspective(900px) rotateY(" + (-30 * d) + "deg) scale(" + (1 + 0.17 * d * d) + ")";
      });
    };

    var awBuild = function () {
      awShift = awGroup.offsetWidth;
      awView = awMarquee.clientWidth;
      if (!awShift) return;
      /* enough copies to cover the screen while one group scrolls away */
      var copies = Math.ceil(awView / awShift) + 1;
      while (awTrack.children.length < copies) {
        var clone = awGroup.cloneNode(true);
        clone.setAttribute("aria-hidden", "true");
        clone.querySelectorAll("[tabindex]").forEach(function (el) { el.removeAttribute("tabindex"); });
        awTrack.appendChild(clone);
      }
      awards.classList.add("is-looping");
      awCards = Array.prototype.map.call(awTrack.querySelectorAll(".aw-card"), function (card) {
        return { el: card.firstElementChild, center: card.offsetLeft + card.offsetWidth / 2 };
      });
      awDraw();
    };

    var awTick = function (now) {
      var seconds = Math.min(now - awLast, 50) / 1000;
      awLast = now;
      if (!awFocus && !awStopped) {
        awOffset = (awOffset + 32 * seconds) % awShift; /* 32px per second */
        awDraw();
      }
      awFrame = awVisible ? requestAnimationFrame(awTick) : 0;
    };

    awBuild();
    window.addEventListener("resize", awBuild);
    awFrame = requestAnimationFrame(awTick);

    awMarquee.addEventListener("focusin", function (e) {
            /* keyboard users: bring the focused card to the middle */
      if (e.target.matches(":focus-visible")) {
        awFocus = true;
        awOffset = (e.target.offsetLeft + e.target.offsetWidth / 2 - awView / 2 + awShift) % awShift;
        awMarquee.scrollLeft = 0;
        awDraw();
      }
    });
    awMarquee.addEventListener("focusout", function () { awFocus = false; });

    awPause.addEventListener("click", function () {
      awStopped = awards.classList.toggle("is-paused");
      awPause.setAttribute("aria-pressed", String(awStopped));
      awPause.textContent = awStopped ? "Play motion" : "Pause motion";
    });

    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (entries) {
        awVisible = entries[0].isIntersecting;
        awards.classList.toggle("is-offscreen", !awVisible);
        if (awVisible && !awFrame) { awLast = performance.now(); awFrame = requestAnimationFrame(awTick); }
      }).observe(awards);
    }
  }

  }

  /* Gallery photos come from Admin > Media (uploads/<category>/). With nothing
     uploaded yet, the sample photos already in the page stay as they are. */
  function loadMedia(done) {
    var masonry = document.querySelector(".masonry");
    var finished = false;
    var finish = function () { if (!finished) { finished = true; done(); } };
    if (!masonry || !window.fetch) { finish(); return; }

    function el(tag, cls, text) {
      var n = document.createElement(tag);
      if (cls) n.className = cls;
      if (text) n.textContent = text;
      return n;
    }

    function render(data) {
      var cats = data.categories || {};
      var items = data.items || [];
      var photos = items.filter(function (i) { return i.cat !== "awards"; });
      var awardItems = items.filter(function (i) { return i.cat === "awards"; });

      if (photos.length) {
        masonry.textContent = "";
        photos.forEach(function (it) {
          var label = it.caption || cats[it.cat] || "Photo";
          var btn = el("button", "g-item");
          btn.type = "button";
          btn.setAttribute("data-cat", it.cat);
          btn.setAttribute("aria-label", "View " + label);
          var img = el("img");
          img.src = it.thumb;
          img.setAttribute("data-full", it.full);
          img.alt = label;
          img.loading = "lazy";
          btn.appendChild(img);
          btn.appendChild(el("span", "g-cap", label));
          masonry.appendChild(btn);
        });

        /* filter tabs: All + every category that has photos + the awards link */
        var row = document.querySelector(".gallery-filter");
        if (row) {
          var awardsLink = row.querySelector("a.tab-btn");
          row.querySelectorAll("button.tab-btn").forEach(function (b) { b.remove(); });
          var used = {};
          photos.forEach(function (p) { used[p.cat] = true; });
          var add = function (key, label, active) {
            var b = el("button", "tab-btn" + (active ? " is-active" : ""), label);
            b.type = "button";
            b.setAttribute("data-filter", key);
            row.insertBefore(b, awardsLink);
          };
          add("all", "All", true);
          Object.keys(cats).forEach(function (k) { if (used[k]) add(k, cats[k]); });
        }
      }

      var awardsSec = document.querySelector(".awards");
      if (awardsSec) {
        if (awardItems.length) {
          var group = awardsSec.querySelector(".aw-group");
          group.textContent = "";
          awardItems.forEach(function (it) {
            var li = el("li", "aw-card aw-card--photo");
            li.tabIndex = 0;
            var tilt = el("div", "aw-tilt");
            var fig = el("figure", "aw-face");
            var media = el("div", "aw-media");
            var img = el("img");
            img.src = it.thumb;
            img.alt = it.caption || "Award";
            img.decoding = "async";
            media.appendChild(img);
            var cap = el("figcaption", "aw-cap");
            cap.appendChild(el("span", "", cats.awards || "Award"));
            cap.appendChild(document.createTextNode(it.caption || ""));
            fig.appendChild(media);
            fig.appendChild(cap);
            tilt.appendChild(fig);
            li.appendChild(tilt);
            group.appendChild(li);
          });
          awardsSec.removeAttribute("data-sample");
        } else if (photos.length) {
          /* real gallery but no awards yet: don't show stock-photo awards */
          awardsSec.style.display = "none";
          document.querySelectorAll('a.tab-btn[href="#awards"]').forEach(function (a) { a.hidden = true; });
        }
      }
    }

    fetch("/admin/api/media")
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) { if (data && data.items && data.items.length) { try { render(data); } catch (e) {} } finish(); })
      .catch(finish);
  }

  /* Gallery photos slide in from the side they sit on. Runs after the photos are
     loaded, so uploads from Admin > Media animate too. */
  function initGallerySlide() {
    var items = Array.prototype.slice.call(document.querySelectorAll(".masonry .g-item"));
    if (!items.length || !("IntersectionObserver" in window)) return;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        var box = el.parentNode.getBoundingClientRect();
        var mid = el.offsetLeft + el.offsetWidth / 2;
        var side = mid < box.width * 0.4 ? "left" : mid > box.width * 0.6 ? "right" : "up";
        el.setAttribute("data-side", side);
        void el.offsetWidth; /* apply the start position before animating */
        el.classList.add("gx-in");
        io.unobserve(el);
      });
    }, { threshold: 0.12 });
    items.forEach(function (el) {
      el.removeAttribute("data-reveal");
      el.classList.add("gx");
      io.observe(el);
    });
  }

  loadMedia(function () { initGallery(); initGallerySlide(); initAwards(); });

  /* Contact form: posts to the admin panel's enquiry endpoint (Admin > Enquiries) */
  var form = document.querySelector(".contact-form form");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var success = document.querySelector(".form-success");
      var button = form.querySelector("button[type=submit]");
      function show(msg, ok) {
        if (!success) return;
        success.textContent = msg;
        success.classList.add("is-visible");
        success.style.color = ok ? "" : "#b91c1c";
        success.scrollIntoView({ behavior: "smooth", block: "center" });
      }
      button.disabled = true;
      fetch("/admin/api/enquiry", { method: "POST", body: new URLSearchParams(new FormData(form)) })
        .then(function (r) { return r.json().catch(function () { return null; }); })
        .then(function (res) {
          if (res && res.ok) { form.reset(); show("Thank you! Your enquiry has been sent \u2014 we'll get back to you shortly.", true); }
          else show((res && res.error) || "Sorry, we could not send your enquiry. Please call us instead.", false);
        })
        .catch(function () { show("Sorry, we could not send your enquiry. Please call us instead.", false); })
        .then(function () { button.disabled = false; });
    });
  }

  /* Newsletter form (static) */
  var newsletter = document.querySelector(".newsletter-form");
  if (newsletter) {
    newsletter.addEventListener("submit", function (e) {
      e.preventDefault();
      var input = newsletter.querySelector("input");
      if (input) {
        input.value = "Subscribed!";
        setTimeout(function () { input.value = ""; }, 2000);
      }
    });
  }
});

// Services hero: repeat the tile columns so the wall covers the full width
(function () {
  var grid = document.querySelector('.menu-hero .tile-grid');
  if (!grid) return;
  var cols = Array.prototype.slice.call(grid.children);
  for (var i = cols.length; i < 11; i++) {
    var copy = cols[i % cols.length].cloneNode(true);
    copy.style.animationDirection = i % 2 ? 'reverse' : 'normal';
    copy.style.animationDelay = (-i * 7) + 's';
    grid.appendChild(copy);
  }
})();
