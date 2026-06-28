
/* Product catalog: search, filters, sorting and pagination */
document.addEventListener("DOMContentLoaded", async () => {
  const grid = document.querySelector("#product-grid");
  if (!grid) return;

  const search = document.querySelector("#product-search");
  const categorySelect = document.querySelector("#category-filter");
  const sort = document.querySelector("#product-sort");
  const priceMax = document.querySelector("#price-max");
  const resultCount = document.querySelector("#result-count");
  const pagination = document.querySelector("#catalog-pagination");
  const categoryList = document.querySelector("#category-list");
  const clearButton = document.querySelector("#clear-filters");

  let products = await ShineOn.getData("products");
  const categories = await ShineOn.getData("categories");
  let page = 1;
  const perPage = 8;

  const urlCategory = document.body.dataset.category || new URLSearchParams(location.search).get("category");
  if (categorySelect) {
    categorySelect.innerHTML = '<option value="">All categories</option>' +
      categories.map(c => `<option value="${c.slug}">${ShineOn.escapeHTML(c.name)}</option>`).join("");
    if (urlCategory) categorySelect.value = urlCategory;
  }
  if (categoryList) {
    categoryList.innerHTML = categories.map(c => `
      <label class="d-flex gap-2 align-items-center mb-2">
        <input class="form-check-input mt-0 category-check" type="checkbox" value="${c.slug}">
        <span>${ShineOn.escapeHTML(c.name)}</span>
      </label>`).join("");
    if (urlCategory) {
      const check = categoryList.querySelector(`[value="${CSS.escape(urlCategory)}"]`);
      if (check) check.checked = true;
    }
  }

  function categorySlug(product) {
    return categories.find(c => c.name === product.category)?.slug || "";
  }

  function filteredProducts() {
    const term = (search?.value || "").trim().toLowerCase();
    const selectedChecks = [...document.querySelectorAll(".category-check:checked")].map(i => i.value);
    const selectedCategory = categorySelect?.value || "";
    const max = Number(priceMax?.value || 0);
    let list = products.filter(product => {
      const haystack = `${product.name} ${product.category} ${product.short_description}`.toLowerCase();
      const slug = categorySlug(product);
      const categoryMatch = selectedChecks.length ? selectedChecks.includes(slug) : (!selectedCategory || slug === selectedCategory);
      const priceMatch = !max || !product.price || Number(product.price) <= max;
      return (!term || haystack.includes(term)) && categoryMatch && priceMatch;
    });

    const mode = sort?.value || "featured";
    if (mode === "price-asc") list.sort((a,b) => (a.price ?? Infinity) - (b.price ?? Infinity));
    if (mode === "price-desc") list.sort((a,b) => (b.price ?? -1) - (a.price ?? -1));
    if (mode === "name") list.sort((a,b) => a.name.localeCompare(b.name));
    if (mode === "rating") list.sort((a,b) => b.rating - a.rating);
    if (mode === "featured") list.sort((a,b) => Number(b.featured) - Number(a.featured));
    return list;
  }

  function renderPagination(total) {
    if (!pagination) return;
    const pages = Math.max(1, Math.ceil(total / perPage));
    if (page > pages) page = pages;
    pagination.innerHTML = Array.from({length: pages}, (_,i) => i+1).map(i => `
      <li class="page-item ${i === page ? "active" : ""}">
        <button class="page-link" type="button" data-page="${i}">${i}</button>
      </li>`).join("");
  }

  function render() {
    const list = filteredProducts();
    const start = (page - 1) * perPage;
    const visible = list.slice(start, start + perPage);
    if (resultCount) resultCount.textContent = `${list.length} product${list.length === 1 ? "" : "s"}`;
    grid.innerHTML = visible.length
      ? visible.map(p => `<div class="col-sm-6 col-xl-4" data-aos="fade-up">${ShineOn.productCard(p)}</div>`).join("")
      : `<div class="col-12"><div class="empty-state card-premium"><i class="fa-solid fa-magnifying-glass"></i><h3>No products found</h3><p>Try another search or clear the selected filters.</p></div></div>`;
    renderPagination(list.length);
  }

  [search, categorySelect, sort, priceMax].filter(Boolean).forEach(control => control.addEventListener("input", () => { page = 1; render(); }));
  categoryList?.addEventListener("change", () => { page = 1; if (categorySelect) categorySelect.value = ""; render(); });
  pagination?.addEventListener("click", event => {
    const button = event.target.closest("[data-page]");
    if (!button) return;
    page = Number(button.dataset.page);
    render();
    grid.scrollIntoView({behavior:"smooth",block:"start"});
  });
  clearButton?.addEventListener("click", () => {
    if (search) search.value = "";
    if (categorySelect) categorySelect.value = "";
    if (sort) sort.value = "featured";
    if (priceMax) priceMax.value = "";
    document.querySelectorAll(".category-check").forEach(i => i.checked = false);
    page = 1; render();
  });

  ShineOn.bindProductActions(grid, products);
  render();

  const categoryTitle = document.querySelector("#category-page-title");
  const categoryDescription = document.querySelector("#category-page-description");
  if (categoryTitle && urlCategory) {
    const category = categories.find(c => c.slug === urlCategory);
    if (category) {
      categoryTitle.textContent = category.name;
      categoryDescription.textContent = category.description;
      document.title = `${category.name} | ShineOn`;
    }
  }
});
