// Project View Page JavaScript
function editProject(token) {
  window.location.href = window.BASE_PATH + "/projects?edit=" + token;
}

document.addEventListener("DOMContentLoaded", function () {
  // Tab activation from URL parameter
  const urlParams = new URLSearchParams(window.location.search);
  const activeTab = urlParams.get("tab");
  if (activeTab) {
    const tabBtn = document.querySelector(`[data-bs-target="#${activeTab}"]`);
    if (tabBtn) {
      const tab = new bootstrap.Tab(tabBtn);
      tab.show();
    }
  }

  // Global File Size Validation
  document.addEventListener(
    "change",
    function (e) {
      if (e.target && e.target.type === "file") {
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (e.target.files && e.target.files.length > 0) {
          const file = e.target.files[0];
          if (file.size > maxSize) {
            alert("File is too large! Maximum allowed size is 5MB.");
            e.target.value = ""; // Clear the input
          }
        }
      }
    },
    true,
  );
});
