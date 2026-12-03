/**
 * CC Hub — Dynamic Category Navbar, Horizontal Scroll Controls,
 * Viewport-Safe Mega-Menu Positioning, and Scroll-Aware Sticky Nav.
 */

(() => {
  "use strict";

  function initScrollControls(shell, inner) {
    const prevBtn = shell.querySelector(".category-scroll-btn--prev");
    const nextBtn = shell.querySelector(".category-scroll-btn--next");

    function update() {
      const maxScroll = Math.max(0, inner.scrollWidth - inner.clientWidth);
      const canScroll = maxScroll > 4;
      const left = inner.scrollLeft;

      shell.classList.toggle("is-scrollable", canScroll);
      shell.classList.toggle("is-fits", !canScroll);
      shell.classList.toggle("is-can-scroll-left", canScroll && left > 4);
      shell.classList.toggle("is-can-scroll-right", canScroll && left < maxScroll - 4);

      if (prevBtn) prevBtn.hidden = !(canScroll && left > 4);
      if (nextBtn) nextBtn.hidden = !(canScroll && left < maxScroll - 4);
    }

    function scrollByStep(dir) {
      const step = Math.max(220, Math.round(inner.clientWidth * 0.65));
      inner.scrollBy({ left: dir * step, behavior: "smooth" });
    }

    prevBtn?.addEventListener("click", (e) => {
      e.stopPropagation();
      scrollByStep(-1);
    });
    nextBtn?.addEventListener("click", (e) => {
      e.stopPropagation();
      scrollByStep(1);
    });

    inner.addEventListener("scroll", update, { passive: true });
    window.addEventListener("resize", update);

    // Mouse-wheel vertical-to-horizontal scroll when hovering the category bar
    inner.addEventListener(
      "wheel",
      (e) => {
        if (inner.scrollWidth <= inner.clientWidth + 4) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
          e.preventDefault();
          inner.scrollLeft += e.deltaY;
        }
      },
      { passive: false }
    );

    if (typeof ResizeObserver !== "undefined") {
      const ro = new ResizeObserver(update);
      ro.observe(inner);
      ro.observe(shell);
    }

    update();
    return { update };
  }

  function initMegaMenu(nav, shell, inner) {
    const dropdowns = Array.from(inner.querySelectorAll(".category-dropdown"));
    const panels = Array.from(shell.querySelectorAll(".mega-menu-stage > .mega-menu"));
    if (!dropdowns.length) return;

    const panelBySlug = new Map();
    panels.forEach((p) => panelBySlug.set(p.dataset.mega, p));

    const touchOrNarrowMq = window.matchMedia("(max-width: 1023px), (hover: none)");
    const mobileAccordionMq = window.matchMedia("(max-width: 640px)");
    let closeTimer = null;
    let activeSlug = null;

    function positionPanel(wrap, panel) {
      if (!panel) return;
      if (mobileAccordionMq.matches) {
        panel.style.removeProperty("--mega-left");
        panel.style.removeProperty("--mega-tx");
        return;
      }

      const shellRect = shell.getBoundingClientRect();
      const trigRect = wrap.getBoundingClientRect();
      const vw = document.documentElement.clientWidth || window.innerWidth;
      const safeMargin = 12;
      const maxPanelW = Math.min(1180, vw - safeMargin * 2);

      // Desired left edge in viewport coordinates, centered on the trigger item
      const trigCenter = trigRect.left + trigRect.width / 2;
      let viewLeft = trigCenter - maxPanelW / 2;
      viewLeft = Math.max(safeMargin, Math.min(viewLeft, vw - maxPanelW - safeMargin));

      const relLeft = Math.round(viewLeft - shellRect.left);
      panel.style.setProperty("--mega-left", `${relLeft}px`);
      panel.style.setProperty("--mega-tx", "0px");
    }

    function setExpanded(wrap, expanded) {
      wrap.classList.toggle("is-open", expanded);
      const trigger = wrap.querySelector(".category-item");
      if (trigger && trigger.hasAttribute("aria-expanded")) {
        trigger.setAttribute("aria-expanded", expanded ? "true" : "false");
      }
    }

    function openDropdown(wrap) {
      clearTimeout(closeTimer);
      const slug = wrap.dataset.mega;
      const panel = panelBySlug.get(slug);

      dropdowns.forEach((el) => {
        if (el !== wrap) setExpanded(el, false);
      });
      panels.forEach((p) => {
        if (p !== panel) {
          p.classList.remove("is-open");
          p.hidden = true;
        }
      });

      if (!panel) {
        activeSlug = null;
        return;
      }

      activeSlug = slug;
      panel.hidden = false;
      positionPanel(wrap, panel);
      // Force reflow so CSS transition plays cleanly
      void panel.offsetWidth;
      setExpanded(wrap, true);
      panel.classList.add("is-open");
    }

    function closeAll() {
      clearTimeout(closeTimer);
      activeSlug = null;
      dropdowns.forEach((el) => setExpanded(el, false));
      panels.forEach((p) => {
        p.classList.remove("is-open");
        p.hidden = true;
      });
    }

    function scheduleClose() {
      clearTimeout(closeTimer);
      closeTimer = window.setTimeout(closeAll, 150);
    }

    dropdowns.forEach((wrap, idx) => {
      const slug = wrap.dataset.mega;
      const panel = panelBySlug.get(slug);
      const trigger = wrap.querySelector(".category-item");

      wrap.addEventListener("mouseenter", () => {
        if (touchOrNarrowMq.matches) return;
        openDropdown(wrap);
      });

      wrap.addEventListener("mouseleave", () => {
        if (touchOrNarrowMq.matches) return;
        scheduleClose();
      });

      wrap.addEventListener("focusin", () => {
        if (touchOrNarrowMq.matches) return;
        openDropdown(wrap);
      });

      // Touch / Tablet / Mobile: first tap opens mega-menu; second tap follows category link
      trigger?.addEventListener("click", (e) => {
        if (!panel) return;
        if (!touchOrNarrowMq.matches) return;
        if (!wrap.classList.contains("is-open")) {
          e.preventDefault();
          openDropdown(wrap);
          wrap.scrollIntoView({ behavior: "smooth", inline: "nearest", block: "nearest" });
        }
      });

      // Keyboard arrow navigation across category items
      trigger?.addEventListener("keydown", (e) => {
        if (e.key === "ArrowRight") {
          e.preventDefault();
          const next = dropdowns[(idx + 1) % dropdowns.length]?.querySelector(".category-item");
          next?.focus();
          next?.scrollIntoView({ behavior: "smooth", inline: "nearest", block: "nearest" });
        } else if (e.key === "ArrowLeft") {
          e.preventDefault();
          const prev = dropdowns[(idx - 1 + dropdowns.length) % dropdowns.length]?.querySelector(".category-item");
          prev?.focus();
          prev?.scrollIntoView({ behavior: "smooth", inline: "nearest", block: "nearest" });
        } else if (e.key === "ArrowDown" && panel) {
          e.preventDefault();
          openDropdown(wrap);
          panel.querySelector("a")?.focus();
        }
      });
    });

    panels.forEach((panel) => {
      panel.addEventListener("mouseenter", () => {
        if (touchOrNarrowMq.matches) return;
        clearTimeout(closeTimer);
      });

      panel.addEventListener("mouseleave", () => {
        if (touchOrNarrowMq.matches) return;
        scheduleClose();
      });

      panel.querySelector(".mega-menu-close")?.addEventListener("click", (e) => {
        e.preventDefault();
        closeAll();
      });

      // Mobile accordion for nested subcategories (.mega-group.has-children)
      panel.querySelectorAll(".mega-group.has-children > .mega-heading").forEach((heading) => {
        heading.addEventListener("click", (e) => {
          if (!mobileAccordionMq.matches) return;
          const group = heading.closest(".mega-group");
          if (!group.classList.contains("is-expanded")) {
            e.preventDefault();
            group.classList.add("is-expanded");
          }
        });
      });
    });

    inner.addEventListener("scroll", () => {
      if (!activeSlug) return;
      const wrap = dropdowns.find((d) => d.dataset.mega === activeSlug);
      const panel = panelBySlug.get(activeSlug);
      if (wrap && panel && panel.classList.contains("is-open")) {
        positionPanel(wrap, panel);
      }
    }, { passive: true });

    window.addEventListener("resize", () => {
      if (!activeSlug) return;
      const wrap = dropdowns.find((d) => d.dataset.mega === activeSlug);
      const panel = panelBySlug.get(activeSlug);
      if (wrap && panel && panel.classList.contains("is-open")) {
        positionPanel(wrap, panel);
      }
    });

    document.addEventListener("click", (e) => {
      if (!shell.contains(e.target)) closeAll();
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && activeSlug) {
        const wrap = dropdowns.find((d) => d.dataset.mega === activeSlug);
        closeAll();
        wrap?.querySelector(".category-item")?.focus();
      }
    });
  }

  function initScrollAwareNav(nav, header) {
    const root = document.documentElement;
    let lastY = window.scrollY || window.pageYOffset || 0;
    let ticking = false;
    const delta = 6;

    function syncHeaderHeight() {
      const h = Math.round(header.getBoundingClientRect().height) || 88;
      root.style.setProperty("--header-h-sticky", `${h}px`);
      return h;
    }

    function syncNavHeight(hidden) {
      if (hidden) {
        root.style.setProperty("--category-nav-h", "0px");
        return;
      }
      const navH = Math.round(nav.getBoundingClientRect().height) || 114;
      root.style.setProperty("--category-nav-h", `${navH}px`);
    }

    function setHidden(hidden) {
      const isHidden = nav.classList.contains("is-scroll-hidden");
      if (hidden === isHidden) return;
      nav.classList.toggle("is-scroll-hidden", hidden);
      syncNavHeight(hidden);
    }

    function update() {
      ticking = false;
      const y = window.scrollY || window.pageYOffset || 0;
      const headerH = syncHeaderHeight();
      const topThreshold = Math.max(headerH, 72);
      const menuOpen = !!nav.querySelector(".mega-menu.is-open");

      if (y <= topThreshold || menuOpen) {
        setHidden(false);
        lastY = y;
        return;
      }

      if (y > lastY + delta) {
        setHidden(true);
      } else if (y < lastY - delta) {
        setHidden(false);
      }

      lastY = y;
    }

    function onScroll() {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(update);
    }

    syncHeaderHeight();
    syncNavHeight(false);
    update();

    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", () => {
      syncHeaderHeight();
      syncNavHeight(nav.classList.contains("is-scroll-hidden"));
    });

    if (typeof ResizeObserver !== "undefined") {
      const ro = new ResizeObserver(() => {
        syncHeaderHeight();
        if (!nav.classList.contains("is-scroll-hidden")) syncNavHeight(false);
      });
      ro.observe(header);
      ro.observe(nav);
    }
  }

  function init() {
    const nav = document.querySelector('nav.category-nav[aria-label="Product categories"]');
    if (!nav) return;

    const shell = nav.querySelector(".category-nav-shell") || nav;
    const inner = nav.querySelector(".category-nav-inner");
    if (inner) {
      initScrollControls(shell, inner);
      initMegaMenu(nav, shell, inner);
    }

    const header = document.querySelector("header.site-header");
    if (header) initScrollAwareNav(nav, header);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
