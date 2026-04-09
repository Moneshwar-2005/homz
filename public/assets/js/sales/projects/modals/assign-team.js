// Manage Team Modal JavaScript
(function () {
  console.log("Manage Team JS Loaded");
  const allOptions = {};
  let originalDesignerItems = [];
  let originalOtherItems = [];

  window.manageTeam = function manageTeam(token) {
    const modalEl = document.getElementById("assignTeamModal");
    if (!modalEl) {
      console.error("Manage Team modal not found");
      return;
    }
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    const tokenField = document.getElementById("assign_project_token");
    if (tokenField) tokenField.value = token;

    const dropdowns = [
      "assign_rm", 
      "assign_branch_head", 
      "assign_city_head", 
      "assign_qc_head", 
      "assign_qc_member", 
      "assign_project_manager", 
      "assign_zonal_manager", 
      "assign_crm"
    ];
    const roleMap = {
      assign_rm: "Relationship Manager",
      assign_branch_head: "Branch Head",
      assign_city_head: "City Head",
      assign_qc_head: "QC Head",
      assign_qc_member: "QC Member",
      assign_project_manager: "Project Manager",
      assign_zonal_manager: "Zonal Manager",
      assign_crm: "CRM"
    };

    if (Object.keys(allOptions).length === 0) {
      dropdowns.forEach((id) => {
        const el = document.getElementById(id);
        if (el && el.options) {
          allOptions[id] = Array.from(el.options).map(opt => opt.cloneNode(true));
        }
      });

      const items = document.querySelectorAll('#designer_list .designer-item');
      if (items && items.length > 0) {
        originalDesignerItems = Array.from(items).map(item => item.cloneNode(true));
      }

      const otherItems = document.querySelectorAll('#other_list .other-item');
      if (otherItems && otherItems.length > 0) {
        originalOtherItems = Array.from(otherItems).map(item => item.cloneNode(true));
      }
    }

    fetch(window.BASE_PATH + "/api/project/get?token=" + token)
      .then((r) => r.json())
      .then((data) => {
        const projectIdField = document.getElementById("assign_project_id");
        if (projectIdField) projectIdField.value = data.id;

        const cityId = data.city;
        const branchId = data.branch_id;

        // Reset searches
        const searchInput = document.getElementById('designerSearch');
        if (searchInput) searchInput.value = '';
        const otherSearchInput = document.getElementById('otherSearch');
        if (otherSearchInput) otherSearchInput.value = '';

        // 1. Handle Select Dropdowns
        dropdowns.forEach((id) => {
          const el = document.getElementById(id);
          if (!el || !allOptions[id] || allOptions[id].length === 0) return;

          el.innerHTML = "";
          if (allOptions[id][0]) {
            el.appendChild(allOptions[id][0].cloneNode(true));
          }

          allOptions[id].slice(1).forEach((opt) => {
            if (!opt) return;
            // Removed location filtering for roles as requested global visibility,
            // but we can re-add if needed.
            el.appendChild(opt.cloneNode(true));
          });

          const role = roleMap[id];
          const current = (data.team || []).find(m => m.role === role);
          
          if (current) {
            el.value = current.employee_id;
          } else {
            // Auto-assign login for Branch Head and City Head
            if (id === 'assign_branch_head' && data.master_branch_head_id) {
              el.value = data.master_branch_head_id;
            } else if (id === 'assign_city_head' && data.master_city_head_id) {
              el.value = data.master_city_head_id;
            } else {
              el.value = "";
            }
          }
        });

        // 2. Handle Designer & Other Lists
        updateDesignerList(data.team || [], cityId, branchId);
        if (typeof updateOtherList === 'function') updateOtherList(data.team || []);

        modal.show();
      })
      .catch(err => {
        console.error("Error fetching project data:", err);
        alert("Failed to load project team data");
      });
  };

  function updateDesignerList(team, cityId, branchId, filter = '') {
    const designerContainer = document.getElementById("designer_list");
    if (!designerContainer || originalDesignerItems.length === 0) return;

    designerContainer.innerHTML = "";
    const activeDesigners = (team || []).filter(m => m.role === "Designer").map(m => String(m.employee_id));
    const search = filter.toLowerCase();

    let count = 0;
    originalDesignerItems.forEach(item => {
      if (!item) return;
      const optCity = item.dataset.cityId;
      const optBranch = item.dataset.branchId;
      const empId = String(item.dataset.id);
      const name = item.dataset.name || '';
      const position = item.dataset.position || '';

      let show = true;
      if (cityId && optCity && optCity != cityId) show = false;
      if (branchId && optBranch && optBranch != branchId) show = false;

      // Apply search filter if present
      if (search && !name.includes(search) && !position.includes(search)) show = false;

      if (show) {
        const newItem = item.cloneNode(true);
        const radio = newItem.querySelector('.designer-radio');
        if (radio) {
          radio.checked = activeDesigners.includes(empId);
          if (radio.checked) newItem.classList.add('selected');
          else newItem.classList.remove('selected');
        }
        designerContainer.appendChild(newItem);
        count++;
      }
    });

    const countEl = document.getElementById('designerCount');
    if (countEl) countEl.innerText = count + ' found';
  }

  function updateOtherList(team) {
    const otherContainer = document.getElementById("other_list");
    if (!otherContainer || !originalOtherItems || originalOtherItems.length === 0) return;

    otherContainer.innerHTML = "";
    const activeOthers = (team || []).filter(m => m.role === "Other").map(m => String(m.employee_id));

    let count = 0;
    originalOtherItems.forEach(item => {
      if (!item) return;
      const empId = String(item.dataset.id);

      const newItem = item.cloneNode(true);
      const checkbox = newItem.querySelector('input[type="checkbox"]');
      if (checkbox) {
        checkbox.checked = activeOthers.includes(empId);
        if (checkbox.checked) newItem.classList.add('selected');
        else newItem.classList.remove('selected');
      }
      otherContainer.appendChild(newItem);
      count++;
    });

    const countEl = document.getElementById('otherCount');
    if (countEl) countEl.innerText = count + ' available';
  }

  window.assignTeam = window.manageTeam;

  // Handle item clicks and styling (delegated)
  document.addEventListener('change', function (e) {
    if (e.target.classList.contains('designer-radio')) {
      const isRadio = e.target.type === 'radio';
      const item = e.target.closest('.designer-item');
      const container = e.target.closest('#designer_list');

      if (isRadio && container) {
        container.querySelectorAll('.designer-item').forEach(i => i.classList.remove('selected'));
      }

      if (item) {
        if (e.target.checked) item.classList.add('selected');
        else if (!isRadio) item.classList.remove('selected');
      }
    }

    if (e.target.classList.contains('other-checkbox')) {
      const item = e.target.closest('.designer-item');
      if (item) {
        if (e.target.checked) item.classList.add('selected');
        else item.classList.remove('selected');
      }
    }
  });

  // Form submission handler
  function initForm() {
    const modalEl = document.getElementById("assignTeamModal");
    const form = modalEl?.querySelector("form");
    if (!form) return;

    // Search input listener
    const searchInput = document.getElementById('designerSearch');
    if (searchInput) {
      searchInput.addEventListener('input', function (e) {
        const filter = e.target.value.toLowerCase();
        const items = document.querySelectorAll('#designer_list .designer-item');
        const emptyState = document.getElementById('designerNoResults');
        let count = 0;

        items.forEach(item => {
          const name = item.dataset.name || '';
          const pos = item.dataset.position || '';
          if (name.includes(filter) || pos.includes(filter)) {
            item.style.display = 'flex';
            count++;
          } else {
            item.style.display = 'none';
          }
        });

        if (emptyState) emptyState.style.display = count === 0 ? 'block' : 'none';

        const countEl = document.getElementById('designerCount');
        if (countEl) countEl.innerText = count + ' found';
      });
    }

    const otherSearchInput = document.getElementById('otherSearch');
    if (otherSearchInput) {
      otherSearchInput.addEventListener('input', function (e) {
        const filter = e.target.value.toLowerCase();
        const items = document.querySelectorAll('#other_list .other-item');
        const emptyState = document.getElementById('otherNoResults');
        let count = 0;

        items.forEach(item => {
          const name = item.dataset.name || '';
          const pos = item.dataset.position || '';
          if (name.includes(filter) || pos.includes(filter)) {
            item.style.display = 'flex';
            count++;
          } else {
            item.style.display = 'none';
          }
        });

        if (emptyState) emptyState.style.display = count === 0 ? 'block' : 'none';

        const countEl = document.getElementById('otherCount');
        if (countEl) countEl.innerText = count + ' available';
      });
    }

    form.onsubmit = function (e) {
      e.preventDefault();

      const formData = new FormData(this);

      const projId = document.getElementById("assign_project_id")?.value;
      if (projId && !formData.has('id')) formData.append('id', projId);

      fetch(this.action, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((res) => {
          if (res.success) {
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();

            if (typeof erpTable !== "undefined" && erpTable.state && erpTable.state["salesTable"]) {
              erpTable.load("salesTable");
            } else {
              location.reload();
            }
          } else {
            alert(res.message || "Error updating team");
          }
        })
        .catch(async (err) => {
          console.error("Submission error:", err);
          alert("Connection error occurred while updating team. This may be due to a server-side error or invalid data format.");
        });
    };
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initForm);
  } else {
    initForm();
  }
})();






