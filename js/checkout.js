
/* Checkout flow and local/API order creation */
document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("#checkout-form");
  if (!form) return;
  const itemsHost = document.querySelector("#checkout-items");
  const totalHost = document.querySelector("#checkout-total");
  const cart = ShineOn.getCart();
  let totals = JSON.parse(localStorage.getItem("shineon_checkout_totals") || "{}");
  if (!Number.isFinite(Number(totals.total))) {
    const subtotal = cart.reduce((sum,item)=>sum+Number(item.price||0)*Number(item.quantity||1),0);
    const discountRate = Number(localStorage.getItem("shineon_discount") || 0);
    const discount = subtotal * discountRate;
    const taxable = Math.max(0, subtotal - discount);
    const gst = taxable * .18;
    const shipping = subtotal === 0 || subtotal >= 999 ? 0 : 80;
    totals = {subtotal,discount,gst,shipping,total:taxable+gst+shipping};
  }

  if (!cart.length) {
    document.querySelector("#checkout-content").innerHTML = `<div class="empty-state card-premium"><i class="fa-solid fa-cart-shopping"></i><h2>No items to checkout</h2><a class="btn btn-brand" href="products.html">Browse Products</a></div>`;
    return;
  }
  itemsHost.innerHTML = cart.map(item => `
    <div class="d-flex align-items-center gap-3 py-2 border-bottom">
      <img src="${item.image}" alt="" width="62" height="62" class="rounded-3 object-cover">
      <div class="flex-grow-1"><strong>${ShineOn.escapeHTML(item.name)}</strong><small class="d-block text-muted-custom">${item.quantity} × ${ShineOn.formatCurrency(item.price)}</small></div>
      <strong>${ShineOn.formatCurrency(item.quantity*item.price)}</strong>
    </div>`).join("");
  totalHost.textContent = ShineOn.formatCurrency(totals.total || cart.reduce((s,i)=>s+i.price*i.quantity,0));

  const same = document.querySelector("#same-address");
  const shipping = document.querySelector("#shipping-address-fields");
  same?.addEventListener("change", () => shipping.classList.toggle("d-none", same.checked));

  form.addEventListener("submit", async event => {
    event.preventDefault();
    if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
    const button = form.querySelector('[type="submit"]');
    button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Placing Order';
    const data = Object.fromEntries(new FormData(form).entries());
    const payload = {customer:data,items:cart,totals,payment_method:data.payment_method};
    let orderNumber = `SH${Date.now().toString().slice(-9)}`;
    try {
      const response = await ShineOn.fetchJSON(`${ShineOn.API_BASE}/orders.php`, {
        method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)
      });
      orderNumber = response.order_number || orderNumber;
    } catch {
      const orders = JSON.parse(localStorage.getItem("shineon_orders") || "[]");
      orders.unshift({...payload,order_number:orderNumber,status:"Order Received",created_at:new Date().toISOString()});
      localStorage.setItem("shineon_orders",JSON.stringify(orders));
    }
    localStorage.removeItem("shineon_cart");
    localStorage.removeItem("shineon_discount");
    localStorage.removeItem("shineon_checkout_totals");
    document.querySelector("#checkout-content").innerHTML = `
      <div class="card-premium p-5 text-center">
        <div class="icon-box mx-auto mb-3"><i class="fa-solid fa-check"></i></div>
        <h1 class="section-title fs-2">Order placed successfully</h1>
        <p>Your order reference is <strong>${orderNumber}</strong>. Save this number for tracking.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
          <a class="btn btn-brand" href="track-order.html?order=${orderNumber}">Track Order</a>
          <a class="btn btn-outline-brand" href="products.html">Continue Shopping</a>
        </div>
      </div>`;
    window.scrollTo({top:0,behavior:"smooth"});
  });
});
