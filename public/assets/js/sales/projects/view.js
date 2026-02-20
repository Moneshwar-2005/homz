// Project View Page JavaScript
const projectForm = document.getElementById('projectForm');

function editProject(token) {
  fetch(window.BASE_PATH + '/api/project/get?token=' + token)
    .then(r => r.json())
    .then(data => {
      if (document.getElementById('proj_id')) document.getElementById('proj_id').value = data.id;
      if (document.getElementById('proj_name')) document.getElementById('proj_name').value = data.name;
      if (document.getElementById('proj_email')) document.getElementById('proj_email').value = data.email;
      if (document.getElementById('proj_contact')) document.getElementById('proj_contact').value = data.contact_no;
      if (document.getElementById('proj_alternate')) document.getElementById('proj_alternate').value = data.alternate_no;
      if (document.getElementById('proj_project_name')) document.getElementById('proj_project_name').value = data.project_name;
      if (document.getElementById('proj_address')) document.getElementById('proj_address').value = data.project_address;
      if (document.getElementById('proj_city')) document.getElementById('proj_city').value = data.city;
      if (document.getElementById('proj_branch')) document.getElementById('proj_branch').value = data.branch_id;
      if (document.getElementById('proj_house_type')) document.getElementById('proj_house_type').value = data.house_type;
      if (document.getElementById('proj_bhk')) document.getElementById('proj_bhk').value = data.bhk_type;

      if (document.getElementById('proj_pan')) document.getElementById('proj_pan').value = data.pan_number || '';
      if (document.getElementById('proj_flat_no')) document.getElementById('proj_flat_no').value = data.flat_no || '';
      if (document.getElementById('proj_floors')) document.getElementById('proj_floors').value = data.floors || '';
      if (document.getElementById('proj_gst')) document.getElementById('proj_gst').value = data.gst_percentage || '';
      if (document.getElementById('proj_present_address')) document.getElementById('proj_present_address').value = data.present_address || '';
      if (document.getElementById('proj_lead_id')) document.getElementById('proj_lead_id').value = data.lead_id || '';
      if (document.getElementById('proj_lead_source')) document.getElementById('proj_lead_source').value = data.lead_source || '';

      if (document.getElementById('projectOffcanvasLabel')) document.getElementById('projectOffcanvasLabel').innerText = 'Edit Project';

      const offcanvasElement = document.getElementById('projectOffcanvas');
      if (offcanvasElement) {
        const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasElement);
        bsOffcanvas.show();
      }
    });
}

if (projectForm) {
  projectForm.onsubmit = function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch(window.BASE_PATH + '/api/project/save', {
      method: 'POST',
      body: formData
    })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          const offcanvasElement = document.getElementById('projectOffcanvas');
          const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasElement);
          if (bsOffcanvas) bsOffcanvas.hide();
          window.location.reload();
        } else {
          alert('Error saving project: ' + (res.message || 'Unknown error'));
        }
      })
      .catch(err => {
        console.error(err);
        alert('Error saving project');
      });
  }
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
