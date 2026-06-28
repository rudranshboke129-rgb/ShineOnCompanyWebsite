
/* =========================================================
   ShineOn shared UI and utilities
   ========================================================= */
(() => {
  "use strict";

  const API_BASE = "backend/api";
  const DATA_BASE = "assets/data";

  const q = (selector, root = document) => root.querySelector(selector);
  const qa = (selector, root = document) => [...root.querySelectorAll(selector)];

  async function fetchJSON(url, options = {}) {
    const response = await fetch(url, options);
    if (!response.ok) throw new Error(`Request failed: ${response.status}`);
    return response.json();
  }

  async function getData(name) {
    try {
      const apiMap = {
        products: `${API_BASE}/products.php`,
        categories: `${API_BASE}/categories.php`,
        blogs: `${API_BASE}/blogs.php`,
        gallery: `${API_BASE}/gallery.php`,
        testimonials: `${API_BASE}/testimonials.php`
      };
      if (apiMap[name]) {
        const result = await fetchJSON(apiMap[name]);
        return result.data || result;
      }
    } catch (error) {
      console.info(`Using static ${name} data.`, error.message);
    }
    return fetchJSON(`${DATA_BASE}/${name}.json`);
  }

  function escapeHTML(value = "") {
    return String(value).replace(/[&<>"']/g, char => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
    })[char]);
  }

  function formatCurrency(value) {
    if (value === null || value === undefined || value === "") return "Contact for price";
    return new Intl.NumberFormat("en-IN", {
      style: "currency", currency: "INR", maximumFractionDigits: 0
    }).format(Number(value));
  }

  function getCart() {
    try { return JSON.parse(localStorage.getItem("shineon_cart") || "[]"); }
    catch { return []; }
  }

  function saveCart(cart) {
    localStorage.setItem("shineon_cart", JSON.stringify(cart));
    updateCartCount();
    document.dispatchEvent(new CustomEvent("shineon:cart-updated", { detail: cart }));
  }

  function addToCart(product, quantity = 1) {
    const cart = getCart();
    const existing = cart.find(item => Number(item.id) === Number(product.id));
    if (existing) existing.quantity += Number(quantity);
    else cart.push({
      id: product.id, slug: product.slug, name: product.name, price: Number(product.price || 0),
      image: product.image, sku: product.specifications?.SKU || product.sku || "", size: product.sizes?.[0] || "Standard", quantity: Number(quantity)
    });
    saveCart(cart);
    toast(`${product.name} added to cart.`, "success");
  }

  function getWishlist() {
    try { return JSON.parse(localStorage.getItem("shineon_wishlist") || "[]"); }
    catch { return []; }
  }

  function toggleWishlist(product) {
    const list = getWishlist();
    const index = list.findIndex(item => Number(item.id) === Number(product.id));
    if (index >= 0) {
      list.splice(index, 1);
      toast(`${product.name} removed from wishlist.`, "info");
    } else {
      list.push({ id: product.id, slug: product.slug, name: product.name, image: product.image, price: product.price });
      toast(`${product.name} saved to wishlist.`, "success");
    }
    localStorage.setItem("shineon_wishlist", JSON.stringify(list));
    updateWishlistCount();
  }

  function toggleCompare(product) {
    let list = JSON.parse(localStorage.getItem("shineon_compare") || "[]");
    const exists = list.some(item => Number(item.id) === Number(product.id));
    if (exists) {
      list = list.filter(item => Number(item.id) !== Number(product.id));
      toast(`${product.name} removed from comparison.`, "info");
    } else if (list.length >= 4) {
      toast("You can compare up to four products.", "warning");
      return;
    } else {
      list.push(product);
      toast(`${product.name} added to comparison.`, "success");
    }
    localStorage.setItem("shineon_compare", JSON.stringify(list));
  }

  function updateCartCount() {
    const count = getCart().reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    qa("[data-cart-count]").forEach(el => el.textContent = count);
  }

  function updateWishlistCount() {
    const count = getWishlist().length;
    qa("[data-wishlist-count]").forEach(el => el.textContent = count);
  }

  function toast(message, type = "info") {
    let container = q(".toast-container");
    if (!container) {
      container = document.createElement("div");
      container.className = "toast-container position-fixed top-0 end-0 p-3";
      document.body.appendChild(container);
    }
    const icon = { success: "check-circle", warning: "triangle-exclamation", danger: "circle-exclamation", info: "circle-info" }[type] || "circle-info";
    const bg = { success: "text-bg-success", warning: "text-bg-warning", danger: "text-bg-danger", info: "text-bg-primary" }[type] || "text-bg-primary";
    const element = document.createElement("div");
    element.className = `toast align-items-center border-0 ${bg}`;
    element.setAttribute("role", "alert");
    element.innerHTML = `
      <div class="d-flex">
        <div class="toast-body"><i class="fa-solid fa-${icon} me-2"></i>${escapeHTML(message)}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>`;
    container.appendChild(element);
    const instance = new bootstrap.Toast(element, { delay: 3200 });
    instance.show();
    element.addEventListener("hidden.bs.toast", () => element.remove());
  }

  function productCard(product) {
    const price = product.price ? formatCurrency(product.price) : "Request quote";
    return `
      <article class="card-premium product-card" data-product-id="${product.id}">
        <div class="product-media">
          ${product.badge ? `<span class="product-badge">${escapeHTML(product.badge)}</span>` : ""}
          <img src="${escapeHTML(product.image)}" alt="${escapeHTML(product.name)}" loading="lazy">
          <div class="product-actions">
            <button type="button" data-action="wishlist" title="Add to wishlist"><i class="fa-regular fa-heart"></i></button>
            <button type="button" data-action="compare" title="Compare"><i class="fa-solid fa-code-compare"></i></button>
            <a href="product-details.html?slug=${encodeURIComponent(product.slug)}" title="View details"><i class="fa-regular fa-eye"></i></a>
          </div>
        </div>
        <div class="product-body">
          <div class="product-category">${escapeHTML(product.category)}</div>
          <h3 class="product-title"><a href="product-details.html?slug=${encodeURIComponent(product.slug)}">${escapeHTML(product.name)}</a></h3>
          <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <div class="product-rating">${'<i class="fa-solid fa-star"></i>'.repeat(5)} <span class="text-muted-custom ms-1">(${product.review_count || 0})</span></div>
            <div class="price">${price}</div>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-brand flex-grow-1" type="button" data-action="add-cart"><i class="fa-solid fa-cart-plus"></i> Add</button>
            <a class="btn btn-outline-brand" href="contact.html?product=${encodeURIComponent(product.name)}" aria-label="Inquiry"><i class="fa-regular fa-message"></i></a>
          </div>
        </div>
      </article>`;
  }

  function bindProductActions(container, products) {
    container.addEventListener("click", event => {
      const actionButton = event.target.closest("[data-action]");
      if (!actionButton) return;
      const card = actionButton.closest("[data-product-id]");
      const product = products.find(item => Number(item.id) === Number(card?.dataset.productId));
      if (!product) return;
      const action = actionButton.dataset.action;
      if (action === "add-cart") addToCart(product);
      if (action === "wishlist") toggleWishlist(product);
      if (action === "compare") toggleCompare(product);
    });
  }

  function headerHTML() {
    const page = document.body.dataset.page || "";
    const active = name => page === name ? "active" : "";
    return `
      <div class="topbar">
        <div class="container d-flex justify-content-between align-items-center">
          <div class="topbar-left d-flex gap-4">
            <span><i class="fa-solid fa-location-dot me-2 text-lime"></i>Indore, Madhya Pradesh</span>
            <span><i class="fa-regular fa-clock me-2 text-lime"></i>Mon–Sat: 9:00 AM–7:00 PM</span>
          </div>
          <div class="ms-auto d-flex gap-3">
            <a href="tel:+919244610069"><i class="fa-solid fa-phone me-1"></i> +91 92446 10069</a>
            <a href="dealer-inquiry.html">Dealer Inquiry</a>
          </div>
        </div>
      </div>
      <header class="site-header">
        <nav class="navbar navbar-expand-lg">
          <div class="container">
            <a class="navbar-brand" href="index.html">
              <img class="brand-logo" src="assets/images/ui/shineon-logo-panel.webp" alt="ShineOn logo">
              <span class="brand-word"><strong>ShineOn</strong><small>CLEANER. BRIGHTER. BETTER</small></span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Open navigation">
              <i class="fa-solid fa-bars-staggered"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
              <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link ${active("home")}" href="index.html">Home</a></li>
                <li class="nav-item"><a class="nav-link ${active("about")}" href="about.html">About</a></li>
                <li class="nav-item dropdown position-static">
                  <a class="nav-link dropdown-toggle ${active("products")}" href="products.html" data-bs-toggle="dropdown">Products</a>
                  <div class="dropdown-menu mega-menu start-50 translate-middle-x">
                    <div class="row g-2">
                      <div class="col-md-6">
                        <a class="mega-link" href="category-floor-care.html"><i class="fa-solid fa-broom"></i><span><strong>Floor Care</strong><small>Phenyl, floor cleaner and polish products</small></span></a>
                        <a class="mega-link" href="category-bathroom-toilet.html"><i class="fa-solid fa-toilet"></i><span><strong>Bathroom & Toilet</strong><small>Quick-action washroom cleaning range</small></span></a>
                        <a class="mega-link" href="category-hygiene-personal-care.html"><i class="fa-solid fa-hands-bubbles"></i><span><strong>Hygiene Products</strong><small>Hand wash, body wash and fresheners</small></span></a>
                      </div>
                      <div class="col-md-6">
                        <a class="mega-link" href="category-tools-accessories.html"><i class="fa-solid fa-toolbox"></i><span><strong>Tools & Accessories</strong><small>Mops, brushes, bottles and cloths</small></span></a>
                        <a class="mega-link" href="category-waste-management.html"><i class="fa-solid fa-trash-can"></i><span><strong>Waste Management</strong><small>Garbage bags and rolls</small></span></a>
                        <a class="mega-link" href="products.html"><i class="fa-solid fa-layer-group"></i><span><strong>View Full Catalog</strong><small>Search all ShineOn products</small></span></a>
                      </div>
                    </div>
                  </div>
                </li>
                <li class="nav-item"><a class="nav-link ${active("gallery")}" href="gallery.html">Gallery</a></li>
                <li class="nav-item"><a class="nav-link ${active("blog")}" href="blog.html">Blog</a></li>
                <li class="nav-item"><a class="nav-link ${active("contact")}" href="contact.html">Contact</a></li>
              </ul>
              <div class="header-actions">
                <button class="icon-btn desktop-only" type="button" data-open-search title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                <button class="icon-btn desktop-only" type="button" data-theme-toggle title="Switch theme"><i class="fa-regular fa-moon"></i></button>
                <a class="icon-btn desktop-only" href="wishlist.html" title="Wishlist"><i class="fa-regular fa-heart"></i><span class="count-badge" data-wishlist-count>0</span></a>
                <a class="icon-btn" href="cart.html" title="Cart"><i class="fa-solid fa-cart-shopping"></i><span class="count-badge" data-cart-count>0</span></a>
                <a class="btn btn-brand d-none d-xl-inline-flex" href="products.html"><i class="fa-solid fa-bag-shopping"></i> Shop Now</a>
              </div>
            </div>
          </div>
        </nav>
      </header>`;
  }

  function footerHTML() {
    return `
      <section class="container">
        <div class="newsletter">
          <div class="row align-items-center g-3">
            <div class="col-lg-6">
              <span class="badge-soft bg-white text-brand mb-2">Cleaning insights & offers</span>
              <h2 class="h3 fw-bold mb-1">Get ShineOn updates in your inbox</h2>
              <p class="mb-0 opacity-75">Product launches, practical cleaning tips and bulk-order offers.</p>
            </div>
            <div class="col-lg-6">
              <form class="d-flex flex-column flex-sm-row gap-2" data-api-form="newsletter">
                <input class="form-control" type="email" name="email" placeholder="Enter your email address" required aria-label="Email address">
                <button class="btn btn-lime flex-shrink-0" type="submit">Subscribe <i class="fa-solid fa-arrow-right"></i></button>
              </form>
            </div>
          </div>
        </div>
      </section>
      <footer class="site-footer">
        <div class="container">
          <div class="row g-4">
            <div class="col-lg-4">
              <div class="d-flex align-items-center gap-3 mb-3">
                <img class="footer-logo" src="assets/images/ui/shineon-logo-panel.webp" alt="ShineOn">
                <div><h3 class="h4 text-white fw-bold mb-0">ShineOn</h3><small>Cleaner. Brighter. Better</small></div>
              </div>
              <p>Cleaning and hygiene products, practical accessories and value combos for homes, businesses and institutional requirements.</p>
              <div class="social-links">
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                <a href="https://wa.me/919244610069" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
              </div>
            </div>
            <div class="col-6 col-lg-2">
              <h4 class="footer-title h6">Company</h4>
              <ul class="footer-links">
                <li><a href="about.html">About Us</a></li><li><a href="gallery.html">Gallery</a></li>
                <li><a href="blog.html">Blog</a></li><li><a href="faq.html">FAQ</a></li>
                <li><a href="contact.html">Contact</a></li>
              </ul>
            </div>
            <div class="col-6 col-lg-2">
              <h4 class="footer-title h6">Business</h4>
              <ul class="footer-links">
                <li><a href="products.html">Product Catalog</a></li><li><a href="dealer-inquiry.html">Dealer Inquiry</a></li>
                <li><a href="distributor.html">Become Distributor</a></li><li><a href="support.html">Customer Support</a></li>
                <li><a href="track-order.html">Track Order</a></li>
              </ul>
            </div>
            <div class="col-lg-4">
              <h4 class="footer-title h6">Contact</h4>
              <ul class="footer-links">
                <li><i class="fa-solid fa-phone me-2 text-lime"></i><a href="tel:+919244610069">+91 92446 10069</a></li>
                <li><i class="fa-solid fa-envelope me-2 text-lime"></i><a href="mailto:hello@shineonclean.in">hello@shineonclean.in</a></li>
                <li><i class="fa-solid fa-location-dot me-2 text-lime"></i>Indore, Madhya Pradesh, India</li>
              </ul>
              <small class="opacity-75">The email and exact address are placeholders because they were not listed in the uploaded brochure.</small>
            </div>
          </div>
          <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>© <span data-current-year></span> ShineOn. All rights reserved.</span>
            <span><a href="privacy-policy.html">Privacy</a> · <a href="terms.html">Terms</a> · <a href="returns.html">Returns</a> · <a href="shipping-policy.html">Shipping</a></span>
          </div>
        </div>
      </footer>`;
  }

  function globalWidgets() {
    return `
      <div id="preloader"><div class="loader-ring"></div><img class="loader-logo" src="assets/icons/favicon.png" alt=""></div>
      <a class="whatsapp-float" href="https://wa.me/919244610069?text=Hello%20ShineOn%2C%20I%20would%20like%20a%20product%20quotation." target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
      <button class="back-to-top" type="button" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></button>
      <div class="live-chat">
        <button class="icon-btn" type="button" data-chat-toggle aria-label="Open live chat"><i class="fa-regular fa-comments"></i></button>
        <div class="chat-panel glass-card text-white"><strong>ShineOn Support</strong><p class="small mb-2">Live chat placeholder. Connect your preferred chat service here.</p><a class="btn btn-lime btn-sm" href="support.html">Open Support</a></div>
      </div>
      <div class="search-overlay">
        <div class="search-box">
          <div class="d-flex gap-2">
            <input class="form-control form-control-lg" data-global-search placeholder="Search products..." autocomplete="off">
            <button class="icon-btn flex-shrink-0" type="button" data-close-search><i class="fa-solid fa-xmark"></i></button>
          </div>
          <div class="search-results mt-2"></div>
        </div>
      </div>
      <div class="lightbox"><button class="icon-btn position-absolute top-0 end-0 m-3" type="button" data-lightbox-close><i class="fa-solid fa-xmark"></i></button><img src="" alt="Gallery preview"></div>
      <div class="cookie-banner">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
          <div class="flex-grow-1"><strong>Cookie notice</strong><div class="small text-muted-custom">This demo uses local storage for cart, wishlist, theme and consent preferences.</div></div>
          <div class="d-flex gap-2"><button class="btn btn-outline-brand btn-sm" data-cookie-decline>Essential only</button><button class="btn btn-brand btn-sm" data-cookie-accept>Accept</button></div>
        </div>
      </div>`;
  }

  async function initSearch() {
    const overlay = q(".search-overlay");
    if (!overlay) return;
    const input = q("[data-global-search]");
    const results = q(".search-results");
    let products = [];
    try { products = await getData("products"); } catch {}
    const render = () => {
      const value = input.value.trim().toLowerCase();
      if (!value) { results.innerHTML = '<div class="p-3 text-muted-custom">Start typing a product name or category.</div>'; return; }
      const matches = products.filter(p => `${p.name} ${p.category}`.toLowerCase().includes(value)).slice(0, 8);
      results.innerHTML = matches.length ? matches.map(p => `
        <a class="search-result" href="product-details.html?slug=${encodeURIComponent(p.slug)}">
          <img src="${p.image}" alt=""><span><strong>${escapeHTML(p.name)}</strong><small class="d-block text-muted-custom">${escapeHTML(p.category)}</small></span>
        </a>`).join("") : '<div class="p-3 text-muted-custom">No matching products found.</div>';
    };
    qa("[data-open-search]").forEach(button => button.addEventListener("click", () => { overlay.classList.add("open"); setTimeout(() => input.focus(), 60); }));
    q("[data-close-search]")?.addEventListener("click", () => overlay.classList.remove("open"));
    overlay.addEventListener("click", event => { if (event.target === overlay) overlay.classList.remove("open"); });
    input.addEventListener("input", render);
    render();
  }

  function initTheme() {
    const saved = localStorage.getItem("shineon_theme") || "light";
    document.documentElement.dataset.theme = saved;
    qa("[data-theme-toggle]").forEach(button => {
      const refresh = () => button.innerHTML = document.documentElement.dataset.theme === "dark" ? '<i class="fa-regular fa-sun"></i>' : '<i class="fa-regular fa-moon"></i>';
      refresh();
      button.addEventListener("click", () => {
        const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
        document.documentElement.dataset.theme = next;
        localStorage.setItem("shineon_theme", next);
        refresh();
      });
    });
  }

  function initScrolling() {
    const header = q(".site-header");
    const back = q(".back-to-top");
    const update = () => {
      header?.classList.toggle("scrolled", window.scrollY > 30);
      back?.classList.toggle("show", window.scrollY > 500);
    };
    window.addEventListener("scroll", update, { passive: true });
    back?.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
    update();
  }

  function initCounters() {
    const counters = qa("[data-counter]");
    if (!counters.length) return;
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting || entry.target.dataset.done) return;
      entry.target.dataset.done = "true";
      const target = Number(entry.target.dataset.counter);
      const suffix = entry.target.dataset.suffix || "";
      const start = performance.now();
      const duration = 1300;
      const animate = time => {
        const progress = Math.min((time - start) / duration, 1);
        entry.target.textContent = Math.floor(target * (1 - Math.pow(1 - progress, 3))) + suffix;
        if (progress < 1) requestAnimationFrame(animate);
      };
      requestAnimationFrame(animate);
    }), { threshold: .5 });
    counters.forEach(counter => observer.observe(counter));
  }

  function initApiForms() {
    qa("[data-api-form]").forEach(form => {
      form.addEventListener("submit", async event => {
        event.preventDefault();
        if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
        const type = form.dataset.apiForm;
        const endpoint = {
          newsletter: "forms/newsletter.php", contact: "forms/contact.php",
          dealer: "forms/dealer.php", distributor: "forms/distributor.php", support: "forms/support.php"
        }[type];
        const button = q('[type="submit"]', form);
        const original = button?.innerHTML;
        if (button) { button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sending'; }
        const payload = Object.fromEntries(new FormData(form).entries());
        try {
          const response = await fetchJSON(`${API_BASE}/${endpoint}`, {
            method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload)
          });
          toast(response.message || "Submitted successfully.", "success");
        } catch (error) {
          const saved = JSON.parse(localStorage.getItem("shineon_offline_forms") || "[]");
          saved.push({ type, payload, submitted_at: new Date().toISOString() });
          localStorage.setItem("shineon_offline_forms", JSON.stringify(saved));
          toast("Saved locally. Configure the database to receive submissions on the server.", "warning");
        } finally {
          if (button) { button.disabled = false; button.innerHTML = original; }
          form.reset(); form.classList.remove("was-validated");
          q(".success-panel", form.parentElement)?.style.setProperty("display", "block");
        }
      });
    });
  }

  function initCookie() {
    const banner = q(".cookie-banner");
    if (!banner || localStorage.getItem("shineon_cookie_choice")) return;
    setTimeout(() => banner.classList.add("show"), 1200);
    q("[data-cookie-accept]")?.addEventListener("click", () => { localStorage.setItem("shineon_cookie_choice", "accepted"); banner.classList.remove("show"); });
    q("[data-cookie-decline]")?.addEventListener("click", () => { localStorage.setItem("shineon_cookie_choice", "essential"); banner.classList.remove("show"); });
  }

  function initLightbox() {
    const lightbox = q(".lightbox");
    if (!lightbox) return;
    document.addEventListener("click", event => {
      const trigger = event.target.closest("[data-lightbox]");
      if (!trigger) return;
      const image = trigger.dataset.lightbox || trigger.getAttribute("src");
      q("img", lightbox).src = image;
      lightbox.classList.add("open");
    });
    q("[data-lightbox-close]")?.addEventListener("click", () => lightbox.classList.remove("open"));
    lightbox.addEventListener("click", event => { if (event.target === lightbox) lightbox.classList.remove("open"); });
  }

  document.addEventListener("DOMContentLoaded", async () => {
    document.body.insertAdjacentHTML("afterbegin", globalWidgets());
    const headerHost = q("#site-header");
    const footerHost = q("#site-footer");
    if (headerHost) headerHost.innerHTML = headerHTML();
    if (footerHost) footerHost.innerHTML = footerHTML();

    qa("[data-current-year]").forEach(el => el.textContent = new Date().getFullYear());
    updateCartCount();
    updateWishlistCount();
    initTheme();
    initScrolling();
    initCounters();
    initApiForms();
    initCookie();
    initLightbox();
    initSearch();

    q("[data-chat-toggle]")?.addEventListener("click", () => q(".live-chat")?.classList.toggle("open"));
    window.addEventListener("load", () => setTimeout(() => q("#preloader")?.classList.add("hidden"), 220));

    if (window.AOS) AOS.init({ duration: 780, once: true, offset: 60 });
    if (window.Swiper) {
      qa(".product-swiper").forEach(el => new Swiper(el, {
        slidesPerView: 1.2, spaceBetween: 18, navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
        breakpoints: { 576: { slidesPerView: 2.1 }, 992: { slidesPerView: 3.2 }, 1200: { slidesPerView: 4 } }
      }));
      qa(".testimonial-swiper").forEach(el => new Swiper(el, {
        slidesPerView: 1, spaceBetween: 22, autoplay: { delay: 4500 }, pagination: { el: ".swiper-pagination", clickable: true },
        breakpoints: { 768: { slidesPerView: 2 }, 1200: { slidesPerView: 3 } }
      }));
    }
  });

  window.ShineOn = {
    API_BASE, DATA_BASE, q, qa, getData, fetchJSON, escapeHTML, formatCurrency,
    getCart, saveCart, addToCart, getWishlist, toggleWishlist, toggleCompare,
    productCard, bindProductActions, toast
  };
})();
