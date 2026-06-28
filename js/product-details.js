
/* Product details page */
document.addEventListener("DOMContentLoaded", async () => {
  const host = document.querySelector("#product-details");
  if (!host) return;

  const products = await ShineOn.getData("products");
  const slug = new URLSearchParams(location.search).get("slug") || products[0]?.slug;
  const product = products.find(p => p.slug === slug);
  if (!product) {
    host.innerHTML = '<div class="empty-state"><i class="fa-solid fa-box-open"></i><h2>Product not found</h2><a class="btn btn-brand" href="products.html">Return to catalog</a></div>';
    return;
  }

  document.title = `${product.name} | ShineOn`;
  document.querySelector("[data-product-breadcrumb]").textContent = product.name;
  const galleries = product.gallery?.length ? product.gallery : [product.image];

  host.innerHTML = `
    <div class="row g-5 align-items-start">
      <div class="col-lg-6" data-aos="fade-right">
        <div class="product-gallery-main">
          <img id="main-product-image" src="${product.image}" alt="${ShineOn.escapeHTML(product.name)}" data-lightbox="${product.image}">
          <span class="product-badge">${ShineOn.escapeHTML(product.badge || "ShineOn Product")}</span>
        </div>
        <div class="thumbnail-strip">
          ${galleries.map((image,index) => `<img class="thumbnail ${index===0?"active":""}" src="${image}" data-gallery-image="${image}" alt="">`).join("")}
        </div>
      </div>
      <div class="col-lg-6" data-aos="fade-left">
        <div class="product-category mb-2">${ShineOn.escapeHTML(product.category)}</div>
        <h1 class="details-title">${ShineOn.escapeHTML(product.name)}</h1>
        <div class="d-flex align-items-center gap-3 my-3">
          <div class="stars">${'<i class="fa-solid fa-star"></i>'.repeat(5)}</div>
          <span class="text-muted-custom">${product.rating} · ${product.review_count} reviews</span>
        </div>
        <p class="lead text-muted-custom">${ShineOn.escapeHTML(product.short_description)}</p>
        <div class="d-flex align-items-center gap-3 my-4">
          <div class="price fs-2">${product.price ? ShineOn.formatCurrency(product.price) : "Request quotation"}</div>
          <span class="badge-soft"><i class="fa-solid fa-box"></i> Available: ${product.sizes.map(ShineOn.escapeHTML).join(", ")}</span>
        </div>
        <div class="mb-4">
          <label class="form-label" for="product-size">Select size</label>
          <select class="form-select" id="product-size">${product.sizes.map(s => `<option>${ShineOn.escapeHTML(s)}</option>`).join("")}</select>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-4">
          <div class="qty-control">
            <button type="button" data-qty="-1">−</button><input id="product-quantity" value="1" readonly><button type="button" data-qty="1">+</button>
          </div>
          <button class="btn btn-brand flex-grow-1" id="detail-add-cart"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
          <button class="btn btn-lime flex-grow-1" id="detail-buy-now"><i class="fa-solid fa-bolt"></i> Buy Now</button>
          <button class="icon-btn" id="detail-wishlist" title="Wishlist"><i class="fa-regular fa-heart"></i></button>
        </div>
        <div class="row g-3 mb-4">
          <div class="col-sm-4"><div class="feature-card card-premium p-3 text-center"><i class="fa-solid fa-shield-halved text-brand"></i><small class="d-block fw-bold mt-2">Secure Inquiry</small></div></div>
          <div class="col-sm-4"><div class="feature-card card-premium p-3 text-center"><i class="fa-solid fa-truck-fast text-brand"></i><small class="d-block fw-bold mt-2">Delivery Quote</small></div></div>
          <div class="col-sm-4"><div class="feature-card card-premium p-3 text-center"><i class="fa-solid fa-headset text-brand"></i><small class="d-block fw-bold mt-2">Phone Support</small></div></div>
        </div>
        <a class="btn btn-outline-brand" href="contact.html?product=${encodeURIComponent(product.name)}"><i class="fa-regular fa-message"></i> Product Inquiry</a>
        <a class="btn btn-outline-brand ms-1" href="${product.brochure}" download><i class="fa-solid fa-download"></i> Brochure</a>
      </div>
    </div>
    <div class="row g-4 mt-5">
      <div class="col-lg-8">
        <div class="card-premium p-4 p-lg-5">
          <ul class="nav nav-pills gap-2 mb-4" role="tablist">
            <li><button class="btn btn-brand active" data-bs-toggle="pill" data-bs-target="#description">Description</button></li>
            <li><button class="btn btn-outline-brand" data-bs-toggle="pill" data-bs-target="#usage">Usage</button></li>
            <li><button class="btn btn-outline-brand" data-bs-toggle="pill" data-bs-target="#ingredients">Ingredients & Safety</button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="description">
              <p>${ShineOn.escapeHTML(product.description)}</p>
              <div class="row g-4">
                <div class="col-md-6"><h3 class="h5 fw-bold">Features</h3><ul>${product.features.map(x=>`<li>${ShineOn.escapeHTML(x)}</li>`).join("")}</ul></div>
                <div class="col-md-6"><h3 class="h5 fw-bold">Benefits</h3><ul>${product.benefits.map(x=>`<li>${ShineOn.escapeHTML(x)}</li>`).join("")}</ul></div>
              </div>
            </div>
            <div class="tab-pane fade" id="usage"><ol>${product.usage.map(x=>`<li class="mb-2">${ShineOn.escapeHTML(x)}</li>`).join("")}</ol></div>
            <div class="tab-pane fade" id="ingredients"><p>${ShineOn.escapeHTML(product.ingredients)}</p><div class="alert alert-warning"><strong>Safety:</strong> Read the product label before use, keep away from children and never mix cleaning chemicals unless written instructions specifically permit it.</div></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card-premium p-4">
          <h2 class="h5 fw-bold">Specifications</h2>
          <table class="table spec-table mb-0"><tbody>${Object.entries(product.specifications).map(([key,value])=>`<tr><td>${ShineOn.escapeHTML(key)}</td><td>${ShineOn.escapeHTML(value)}</td></tr>`).join("")}</tbody></table>
        </div>
      </div>
    </div>`;

  host.querySelectorAll("[data-gallery-image]").forEach(thumb => thumb.addEventListener("click", () => {
    host.querySelectorAll(".thumbnail").forEach(t => t.classList.remove("active"));
    thumb.classList.add("active");
    const main = document.querySelector("#main-product-image");
    main.src = thumb.dataset.galleryImage;
    main.dataset.lightbox = thumb.dataset.galleryImage;
  }));

  host.querySelectorAll("[data-qty]").forEach(button => button.addEventListener("click", () => {
    const input = document.querySelector("#product-quantity");
    input.value = Math.max(1, Math.min(99, Number(input.value) + Number(button.dataset.qty)));
  }));

  document.querySelector("#detail-add-cart").addEventListener("click", () => {
    const quantity = Number(document.querySelector("#product-quantity").value);
    const selected = {...product, sizes:[document.querySelector("#product-size").value]};
    ShineOn.addToCart(selected, quantity);
  });
  document.querySelector("#detail-buy-now").addEventListener("click", () => {
    const quantity = Number(document.querySelector("#product-quantity").value);
    const selected = {...product, sizes:[document.querySelector("#product-size").value]};
    ShineOn.addToCart(selected, quantity);
    location.href = "checkout.html";
  });
  document.querySelector("#detail-wishlist").addEventListener("click", () => ShineOn.toggleWishlist(product));

  const related = document.querySelector("#related-products");
  const relatedProducts = products.filter(p => p.category === product.category && p.id !== product.id).slice(0,4);
  related.innerHTML = relatedProducts.map(p => `<div class="col-sm-6 col-lg-3">${ShineOn.productCard(p)}</div>`).join("");
  ShineOn.bindProductActions(related, relatedProducts);

  const relatedSection = related.closest("section");
  relatedSection.insertAdjacentHTML("beforebegin", `
    <section class="section">
      <div class="container">
        <div class="row g-5">
          <div class="col-lg-7">
            <span class="section-kicker">Customer reviews</span>
            <h2 class="section-title fs-1">Verified feedback</h2>
            <div id="product-review-list"><div class="skeleton" style="height:160px"></div></div>
          </div>
          <div class="col-lg-5">
            <div class="card-premium form-card">
              <h2 class="h4 fw-bold">Write a review</h2>
              <p class="small text-muted-custom">A customer login and admin approval are required before publication.</p>
              <form id="product-review-form" class="needs-validation" novalidate>
                <div class="mb-3"><label class="form-label required">Your name</label><input class="form-control" name="name" required></div>
                <div class="mb-3"><label class="form-label required">Rating</label><select class="form-select" name="rating" required><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Average</option><option value="2">2 - Fair</option><option value="1">1 - Poor</option></select></div>
                <div class="mb-3"><label class="form-label">Review title</label><input class="form-control" name="title"></div>
                <div class="mb-3"><label class="form-label required">Review</label><textarea class="form-control" name="review" rows="5" required></textarea></div>
                <button class="btn btn-brand" type="submit">Submit Review</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>`);

  const reviewList = document.querySelector("#product-review-list");
  try {
    const response = await ShineOn.fetchJSON(`${ShineOn.API_BASE}/reviews.php?product_id=${product.id}`);
    const reviews = response.data || [];
    reviewList.innerHTML = reviews.length ? reviews.map(review => `
      <article class="card-premium p-4 mb-3">
        <div class="d-flex justify-content-between gap-3">
          <div><strong>${ShineOn.escapeHTML(review.name)}</strong><small class="d-block text-muted-custom">${ShineOn.escapeHTML(review.title || "Product review")}</small></div>
          <div class="stars">${'<i class="fa-solid fa-star"></i>'.repeat(Number(review.rating || 0))}</div>
        </div>
        <p class="mb-0 mt-3">${ShineOn.escapeHTML(review.review || "")}</p>
      </article>`).join("") : `<div class="card-premium p-4"><p class="mb-0 text-muted-custom">No approved customer reviews yet. The catalog rating is seeded demo content until verified reviews are collected.</p></div>`;
  } catch {
    reviewList.innerHTML = `<div class="card-premium p-4"><p class="mb-0 text-muted-custom">Customer reviews will appear here after the database is configured and reviews are approved.</p></div>`;
  }

  document.querySelector("#product-review-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const form = event.currentTarget;
    if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
    const payload = {...Object.fromEntries(new FormData(form).entries()), product_id: product.id};
    try {
      const response = await ShineOn.fetchJSON(`${ShineOn.API_BASE}/reviews.php`, {
        method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify(payload)
      });
      ShineOn.toast(response.message || "Review submitted.", "success");
      form.reset();
    } catch {
      ShineOn.toast("Please log in and configure the database before submitting a review.", "warning");
    }
  });
});
