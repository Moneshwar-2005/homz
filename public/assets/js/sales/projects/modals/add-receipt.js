// Add Receipt Modal JavaScript
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("addReceiptForm");
  if (!form) return;

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML =
      '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    const formData = new FormData(this);
    fetch(window.BASE_PATH + "/api/project/receipt/save", {
      method: "POST",
      body: formData,
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          location.reload();
        } else {
          alert(data.message || "Failed to save receipt");
          btn.disabled = false;
          btn.innerHTML = "Save Receipt";
        }
      })
      .catch((err) => {
        console.error(err);
        btn.disabled = false;
        btn.innerHTML = "Save Receipt";
      });
  });
});
