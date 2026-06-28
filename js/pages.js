
/* Dynamic page sections: home, gallery, blog, FAQ, wishlist, compare, profile and tracking */
document.addEventListener("DOMContentLoaded", async () => {
  const page = document.body.dataset.page;

  if (page === "home") {
    const [products,categories,testimonials] = await Promise.all([
      ShineOn.getData("products"),ShineOn.getData("categories"),ShineOn.getData("testimonials")
    ]);
    const productHost = document.querySelector("#featured-products");
    productHost.innerHTML = products.filter(p=>p.featured).slice(0,8).map(p=>`<div class="swiper-slide">${ShineOn.productCard(p)}</div>`).join("");
    ShineOn.bindProductActions(productHost,products);
    document.querySelector("#home-categories").innerHTML = categories.slice(0,8).map(c=>`
      <div class="col-sm-6 col-lg-3" data-aos="fade-up">
        <a class="card-premium category-card d-flex" href="category-${c.slug}.html">
          <div><div class="category-icon"><i class="fa-solid ${c.icon}"></i></div><h3>${ShineOn.escapeHTML(c.name)}</h3><p>${ShineOn.escapeHTML(c.description)}</p></div>
          <span class="arrow"><i class="fa-solid fa-arrow-right"></i></span>
        </a>
      </div>`).join("");
    document.querySelector("#testimonial-list").innerHTML = testimonials.map(t=>`
      <div class="swiper-slide"><article class="card-premium testimonial-card">
        <div class="quote">“</div><div class="stars mb-3">${'<i class="fa-solid fa-star"></i>'.repeat(t.rating)}</div>
        <p>${ShineOn.escapeHTML(t.text)}</p><strong>${ShineOn.escapeHTML(t.name)}</strong><small class="d-block text-muted-custom">${ShineOn.escapeHTML(t.role)}</small>
      </article></div>`).join("");
    const productSwiperEl = document.querySelector(".product-swiper");
    const testimonialSwiperEl = document.querySelector(".testimonial-swiper");
    if (productSwiperEl?.swiper) productSwiperEl.swiper.update();
    else if (productSwiperEl && window.Swiper) new Swiper(productSwiperEl,{slidesPerView:1.2,spaceBetween:18,navigation:{nextEl:".swiper-button-next",prevEl:".swiper-button-prev"},breakpoints:{576:{slidesPerView:2.1},992:{slidesPerView:3.2},1200:{slidesPerView:4}}});
    if (testimonialSwiperEl?.swiper) testimonialSwiperEl.swiper.update();
    else if (testimonialSwiperEl && window.Swiper) new Swiper(testimonialSwiperEl,{slidesPerView:1,spaceBetween:22,autoplay:{delay:4500},pagination:{el:".swiper-pagination",clickable:true},breakpoints:{768:{slidesPerView:2},1200:{slidesPerView:3}}});
  }

  if (page === "gallery") {
    const items = await ShineOn.getData("gallery");
    const host = document.querySelector("#gallery-grid");
    const filters = document.querySelector("#gallery-filters");
    const types = ["All",...new Set(items.map(i=>i.type))];
    filters.innerHTML = types.map((t,i)=>`<button class="btn ${i===0?"btn-brand":"btn-outline-brand"}" data-gallery-filter="${t}">${t}</button>`).join("");
    const render = type => {
      const visible = type==="All"?items:items.filter(i=>i.type===type);
      host.innerHTML=visible.map(i=>`<div class="col-sm-6 col-lg-4"><div class="gallery-item card-premium" data-lightbox="${i.image}"><img src="${i.image}" alt="${ShineOn.escapeHTML(i.title)}" loading="lazy"><div class="gallery-overlay"><small>${i.type}</small><h3 class="h5 mb-0">${ShineOn.escapeHTML(i.title)}</h3></div></div></div>`).join("");
    };
    filters.addEventListener("click",e=>{const b=e.target.closest("[data-gallery-filter]");if(!b)return;filters.querySelectorAll(".btn").forEach(x=>x.className="btn btn-outline-brand");b.className="btn btn-brand";render(b.dataset.galleryFilter)});
    render("All");
  }

  if (page === "blog") {
    const blogs = await ShineOn.getData("blogs");
    const host=document.querySelector("#blog-grid"),search=document.querySelector("#blog-search"),category=document.querySelector("#blog-category");
    category.innerHTML='<option value="">All categories</option>'+[...new Set(blogs.map(b=>b.category))].map(c=>`<option>${c}</option>`).join("");
    const render=()=>{const term=search.value.toLowerCase(),cat=category.value;const list=blogs.filter(b=>(!term||`${b.title} ${b.excerpt}`.toLowerCase().includes(term))&&(!cat||b.category===cat));host.innerHTML=list.map(b=>`
      <div class="col-md-6 col-xl-4"><article class="card-premium blog-card h-100"><img class="blog-image" src="${b.image}" alt="${ShineOn.escapeHTML(b.title)}"><div class="p-4"><div class="blog-meta"><span>${b.category}</span><span>${new Date(b.date).toLocaleDateString("en-IN",{dateStyle:"medium"})}</span></div><h2 class="h4 fw-bold my-3">${ShineOn.escapeHTML(b.title)}</h2><p class="text-muted-custom">${ShineOn.escapeHTML(b.excerpt)}</p><a class="btn btn-outline-brand" href="blog-details.html?slug=${b.slug}">Read Article</a></div></article></div>`).join("")||'<div class="empty-state">No articles found.</div>'};
    search.addEventListener("input",render);category.addEventListener("change",render);render();
    const compactPost = b => `<a class="d-flex gap-3 py-3 border-bottom" href="blog-details.html?slug=${b.slug}"><img src="${b.image}" width="72" height="72" class="rounded-3 object-cover" alt=""><span><strong class="d-block">${ShineOn.escapeHTML(b.title)}</strong><small class="text-muted-custom">${new Date(b.date).toLocaleDateString("en-IN",{dateStyle:"medium"})}</small></span></a>`;
    const recentHost=document.querySelector("#recent-posts"),popularHost=document.querySelector("#popular-posts");
    if(recentHost)recentHost.innerHTML=[...blogs].sort((a,b)=>new Date(b.date)-new Date(a.date)).slice(0,3).map(compactPost).join("");
    if(popularHost)popularHost.innerHTML=[...blogs].reverse().slice(0,3).map(compactPost).join("");
  }

  if (page === "blog-details") {
    const blogs=await ShineOn.getData("blogs"),slug=new URLSearchParams(location.search).get("slug"),blog=blogs.find(b=>b.slug===slug)||blogs[0];
    document.querySelector("#blog-detail").innerHTML=`<img class="w-100 rounded-5 mb-4" style="max-height:520px;object-fit:cover" src="${blog.image}" alt=""><div class="blog-meta mb-3"><span>${blog.category}</span><span>${new Date(blog.date).toLocaleDateString("en-IN",{dateStyle:"long"})}</span></div><h1 class="section-title">${ShineOn.escapeHTML(blog.title)}</h1><p class="lead">${ShineOn.escapeHTML(blog.excerpt)}</p><p>${ShineOn.escapeHTML(blog.content)}</p><div class="alert alert-info">This is seeded demonstration content. Blog posts can be managed from the admin panel after database setup.</div>`;
  }

  if (page === "faq") {
    const faqs=await fetch("assets/data/faqs.json").then(r=>r.json()),host=document.querySelector("#faq-list"),search=document.querySelector("#faq-search");
    const render=()=>{const term=search.value.toLowerCase();host.innerHTML=faqs.filter(f=>`${f.question} ${f.answer} ${f.category}`.toLowerCase().includes(term)).map((f,i)=>`
      <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button ${i?"collapsed":""}" type="button" data-bs-toggle="collapse" data-bs-target="#faq${i}"><span class="badge-soft me-3">${f.category}</span>${ShineOn.escapeHTML(f.question)}</button></h2><div id="faq${i}" class="accordion-collapse collapse ${i?"":"show"}" data-bs-parent="#faq-list"><div class="accordion-body">${ShineOn.escapeHTML(f.answer)}</div></div></div>`).join("")||'<div class="empty-state">No matching questions.</div>'};search.addEventListener("input",render);render();
  }

  if (page === "wishlist") {
    const host=document.querySelector("#wishlist-grid");const render=()=>{const list=ShineOn.getWishlist();host.innerHTML=list.length?list.map(p=>`<div class="col-sm-6 col-lg-4">${ShineOn.productCard({...p,category:"Saved Product",review_count:0,badge:"Wishlist"})}</div>`).join(""):'<div class="empty-state card-premium"><i class="fa-regular fa-heart"></i><h2>Your wishlist is empty</h2><a class="btn btn-brand" href="products.html">Explore Products</a></div>';ShineOn.bindProductActions(host,list)};render();
  }

  if (page === "compare") {
    const host=document.querySelector("#compare-table"),list=JSON.parse(localStorage.getItem("shineon_compare")||"[]");
    host.innerHTML=list.length?`<table class="table align-middle"><thead><tr><th>Product</th>${list.map(p=>`<th><img src="${p.image}" width="120" height="120" class="rounded-3 object-cover d-block mb-2">${ShineOn.escapeHTML(p.name)}</th>`).join("")}</tr></thead><tbody>
      <tr><th>Category</th>${list.map(p=>`<td>${ShineOn.escapeHTML(p.category)}</td>`).join("")}</tr>
      <tr><th>Price</th>${list.map(p=>`<td>${p.price?ShineOn.formatCurrency(p.price):"Quote"}</td>`).join("")}</tr>
      <tr><th>Sizes</th>${list.map(p=>`<td>${(p.sizes||[]).join(", ")}</td>`).join("")}</tr>
      <tr><th>Features</th>${list.map(p=>`<td><ul>${(p.features||[]).slice(0,3).map(x=>`<li>${ShineOn.escapeHTML(x)}</li>`).join("")}</ul></td>`).join("")}</tr>
      <tr><th></th>${list.map(p=>`<td><a class="btn btn-brand" href="product-details.html?slug=${p.slug}">View Product</a></td>`).join("")}</tr></tbody></table>`:'<div class="empty-state"><i class="fa-solid fa-code-compare"></i><h2>No products selected</h2><p>Add up to four products from the catalog.</p><a class="btn btn-brand" href="products.html">Open Catalog</a></div>';
  }

  if (page === "profile") {
    let user=JSON.parse(localStorage.getItem("shineon_user")||"null");
    if(!user){
      try{const response=await ShineOn.fetchJSON(`${ShineOn.API_BASE}/auth/me.php`);user=response.user;localStorage.setItem("shineon_user",JSON.stringify(user));}catch{}
    }
    if(!user){document.querySelector("#profile-content").innerHTML='<div class="empty-state"><i class="fa-regular fa-user"></i><h2>Please sign in</h2><a class="btn btn-brand" href="login.html">Login</a></div>';return}
    let orders=JSON.parse(localStorage.getItem("shineon_orders")||"[]");
    try{const response=await ShineOn.fetchJSON(`${ShineOn.API_BASE}/orders.php`);if(Array.isArray(response.data))orders=response.data;}catch{}
    document.querySelectorAll("[data-user-name]").forEach(e=>e.textContent=user.name||"Customer");
    document.querySelector("[data-user-email]").textContent=user.email||"";
    document.querySelector("#profile-orders").innerHTML=orders.length?orders.map(o=>`<tr><td>${ShineOn.escapeHTML(o.order_number)}</td><td>${new Date(o.created_at).toLocaleDateString("en-IN")}</td><td>${ShineOn.escapeHTML(o.status)}</td><td>${ShineOn.formatCurrency(o.total??o.totals?.total??0)}</td><td><a href="track-order.html?order=${encodeURIComponent(o.order_number)}">Track</a>${o.id?` · <a href="backend/invoice.php?order=${encodeURIComponent(o.order_number)}" target="_blank">Invoice</a>`:""}</td></tr>`).join(""):'<tr><td colspan="5" class="text-center text-muted-custom py-4">No orders yet.</td></tr>';

    const addressHost=document.querySelector("#saved-address-list"),addressForm=document.querySelector("#saved-address-form");
    const getAddresses=()=>JSON.parse(localStorage.getItem("shineon_addresses")||"[]");
    const renderAddresses=()=>{
      const list=getAddresses();
      addressHost.innerHTML=list.length?list.map((a,index)=>`<div class="col-md-6"><div class="card-premium p-3 h-100"><div class="d-flex justify-content-between"><strong>${ShineOn.escapeHTML(a.label)}</strong><button class="btn btn-sm btn-link text-danger p-0" data-address-remove="${index}"><i class="fa-solid fa-trash"></i></button></div><small class="d-block text-muted-custom">${ShineOn.escapeHTML(a.recipient)} · ${ShineOn.escapeHTML(a.phone)}</small><p class="mb-0 mt-2">${ShineOn.escapeHTML(a.address)}, ${ShineOn.escapeHTML(a.city)}, ${ShineOn.escapeHTML(a.state)} ${ShineOn.escapeHTML(a.pincode)}</p></div></div>`).join(""):'<div class="col-12 text-muted-custom">No saved addresses yet.</div>';
    };
    addressHost?.addEventListener("click",event=>{const button=event.target.closest("[data-address-remove]");if(!button)return;const list=getAddresses();list.splice(Number(button.dataset.addressRemove),1);localStorage.setItem("shineon_addresses",JSON.stringify(list));renderAddresses();});
    addressForm?.addEventListener("submit",event=>{event.preventDefault();if(!addressForm.checkValidity()){addressForm.classList.add("was-validated");return}const list=getAddresses();list.push(Object.fromEntries(new FormData(addressForm).entries()));localStorage.setItem("shineon_addresses",JSON.stringify(list));addressForm.reset();renderAddresses();ShineOn.toast("Address saved.","success");});
    renderAddresses();

    document.querySelector("#logout-button")?.addEventListener("click",async()=>{try{await ShineOn.fetchJSON(`${ShineOn.API_BASE}/auth/logout.php`,{method:"POST"});}catch{}localStorage.removeItem("shineon_user");location.href="login.html"});
  }

  if (page === "track-order") {
    const form=document.querySelector("#tracking-form"),result=document.querySelector("#tracking-result"),param=new URLSearchParams(location.search).get("order");if(param)document.querySelector("#tracking-number").value=param;
    form.addEventListener("submit",async e=>{
      e.preventDefault();
      const number=document.querySelector("#tracking-number").value.trim();
      let order=null,source="local";
      try{const response=await ShineOn.fetchJSON(`${ShineOn.API_BASE}/orders.php?order_number=${encodeURIComponent(number)}`);order=response.data;source="server";}catch{
        const orders=JSON.parse(localStorage.getItem("shineon_orders")||"[]");order=orders.find(o=>o.order_number===number)||null;
      }
      const status=order?.status||"Order Received";
      const steps=["Order Received","Processing","Packed","Shipped","Delivered"];
      const current=Math.max(0,steps.indexOf(status));
      result.innerHTML=`<div class="card-premium p-4 mt-4"><h2 class="h4">Order ${ShineOn.escapeHTML(number)}</h2><p class="text-muted-custom">${order?`Status loaded from ${source==="server"?"the order database":"local demo storage"}.`:"Order not found. Check the reference or contact support."}</p>${order?`<div class="row g-3 text-center">${steps.map((step,index)=>`<div class="col"><div class="icon-box mx-auto ${index<=current?"":"opacity-50"}"><i class="fa-solid ${["fa-check","fa-box","fa-box-open","fa-truck","fa-house"][index]}"></i></div><small>${step}</small></div>`).join("")}</div>`:""}</div>`;
    });
    if(param)form.requestSubmit();
  }
});
