
/* Authentication forms with PHP API and local demo fallback */
document.addEventListener("DOMContentLoaded", () => {
  const resetToken = new URLSearchParams(location.search).get("token");
  if (resetToken) {
    const tokenInput = document.querySelector('input[name="token"]');
    if (tokenInput) tokenInput.value = resetToken;
  }
  document.querySelectorAll("[data-auth-form]").forEach(form => {
    form.addEventListener("submit", async event => {
      event.preventDefault();
      if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
      const type = form.dataset.authForm;
      const payload = Object.fromEntries(new FormData(form).entries());
      if (type === "register" && payload.password !== payload.password_confirmation) {
        ShineOn.toast("Passwords do not match.", "danger"); return;
      }
      const button = form.querySelector('[type="submit"]');
      const original = button.innerHTML; button.disabled=true; button.innerHTML='<span class="spinner-border spinner-border-sm"></span> Please wait';
      try {
        const response = await ShineOn.fetchJSON(`${ShineOn.API_BASE}/auth/${type}.php`, {
          method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)
        });
        ShineOn.toast(response.message || "Completed successfully.", "success");
        if (response.user) localStorage.setItem("shineon_user",JSON.stringify(response.user));
        if (type === "login" || type === "register") setTimeout(()=>location.href="profile.html",700);
      } catch {
        if (type === "login" && payload.email && payload.password) {
          localStorage.setItem("shineon_user",JSON.stringify({name:payload.email.split("@")[0],email:payload.email,demo:true}));
          ShineOn.toast("Demo login active. Configure MySQL for server authentication.", "warning");
          setTimeout(()=>location.href="profile.html",700);
        } else if (type === "register") {
          localStorage.setItem("shineon_user",JSON.stringify({name:payload.name,email:payload.email,phone:payload.phone,demo:true}));
          ShineOn.toast("Demo account saved locally.", "warning");
          setTimeout(()=>location.href="profile.html",700);
        } else {
          ShineOn.toast("Request saved for demo. Configure email delivery in backend settings.", "warning");
        }
      } finally {button.disabled=false;button.innerHTML=original;}
    });
  });
});
