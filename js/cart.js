
/* Cart and totals */
document.addEventListener("DOMContentLoaded", () => {
  const list = document.querySelector("#cart-items");
  if (!list) return;
  const subtotalEl = document.querySelector("#cart-subtotal");
  const gstEl = document.querySelector("#cart-gst");
  const shippingEl = document.querySelector("#cart-shipping");
  const discountEl = document.querySelector("#cart-discount");
  const totalEl = document.querySelector("#cart-total");
  let discountRate = Number(localStorage.getItem("shineon_discount") || 0);

  function totals(cart) {
    const subtotal = cart.reduce((sum,item) => sum + Number(item.price||0)*Number(item.quantity||1),0);
    const discount = subtotal * discountRate;
    const taxable = Math.max(0, subtotal-discount);
    const gst = taxable * .18;
    const shipping = subtotal === 0 || subtotal >= 999 ? 0 : 80;
    return {subtotal,discount,gst,shipping,total:taxable+gst+shipping};
  }

  function render() {
    const cart = ShineOn.getCart();
    if (!cart.length) {
      list.innerHTML = `<div class="empty-state card-premium"><i class="fa-solid fa-cart-shopping"></i><h2>Your cart is empty</h2><p>Explore the ShineOn catalog and add the products you need.</p><a class="btn btn-brand" href="products.html">Browse Products</a></div>`;
    } else {
      list.innerHTML = cart.map(item => `
        <div class="cart-item" data-cart-id="${item.id}">
          <img src="${item.image}" alt="${ShineOn.escapeHTML(item.name)}">
          <div>
            <a class="fw-bold fs-5" href="product-details.html?slug=${encodeURIComponent(item.slug)}">${ShineOn.escapeHTML(item.name)}</a>
            <div class="text-muted-custom small">Size: ${ShineOn.escapeHTML(item.size || "Standard")}</div>
            <div class="qty-control mt-3">
              <button type="button" data-cart-qty="-1">−</button><input value="${item.quantity}" readonly><button type="button" data-cart-qty="1">+</button>
            </div>
            <button class="btn btn-link text-danger p-0 ms-3" type="button" data-cart-remove><i class="fa-solid fa-trash"></i> Remove</button>
          </div>
          <div class="cart-price text-end fw-bold">${ShineOn.formatCurrency(Number(item.price||0)*Number(item.quantity))}</div>
        </div>`).join("");
    }
    const t = totals(cart);
    subtotalEl.textContent = ShineOn.formatCurrency(t.subtotal);
    gstEl.textContent = ShineOn.formatCurrency(t.gst);
    shippingEl.textContent = t.shipping ? ShineOn.formatCurrency(t.shipping) : "Free";
    discountEl.textContent = `− ${ShineOn.formatCurrency(t.discount)}`;
    totalEl.textContent = ShineOn.formatCurrency(t.total);
    localStorage.setItem("shineon_checkout_totals",JSON.stringify(t));
  }

  list.addEventListener("click", event => {
    const row = event.target.closest("[data-cart-id]");
    if (!row) return;
    let cart = ShineOn.getCart();
    const item = cart.find(i => Number(i.id) === Number(row.dataset.cartId));
    if (event.target.closest("[data-cart-remove]")) {
      cart = cart.filter(i => Number(i.id) !== Number(row.dataset.cartId));
    }
    const qty = event.target.closest("[data-cart-qty]");
    if (qty && item) item.quantity = Math.max(1, Number(item.quantity)+Number(qty.dataset.cartQty));
    ShineOn.saveCart(cart); render();
  });

  document.querySelector("#coupon-form")?.addEventListener("submit", event => {
    event.preventDefault();
    const code = document.querySelector("#coupon-code").value.trim().toUpperCase();
    if (code === "SHINE10") {
      discountRate = .10; localStorage.setItem("shineon_discount",".10");
      ShineOn.toast("Coupon applied: 10% discount.", "success"); render();
    } else {
      ShineOn.toast("Invalid demo coupon. Try SHINE10.", "warning");
    }
  });
  render();
});
