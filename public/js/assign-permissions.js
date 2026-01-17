/**
 * ERP v2 Assign Permissions JavaScript
 */

function filterEmployees() {
  const dropdown = document.getElementById("employeeDropdown");
  if (!dropdown) return;
  const q = document.getElementById("employee_search").value.toUpperCase();
  dropdown.querySelectorAll("a").forEach((a) => {
    a.style.display = a.textContent.toUpperCase().includes(q) ? "" : "none";
  });
}

function toggleSubs(id) {
  const subs = document.getElementById("subs" + id);
  const chevron = document.getElementById("chevron" + id);
  if (subs) subs.classList.toggle("hidden");
  if (chevron) chevron.classList.toggle("rotate");
}

function toggleScopeInputs() {
  const scopeEl = document.querySelector(
    'input[name="load_scope_type"]:checked',
  );
  if (!scopeEl) return;
  const scope = scopeEl.value;
  const citySel = document.getElementById("citySelection");
  const branchSel = document.getElementById("branchSelection");

  if (citySel) citySel.classList.toggle("hidden", scope !== "city");
  if (branchSel) branchSel.classList.toggle("hidden", scope !== "branch");

  if (scope === "all") {
    document
      .querySelectorAll(".branch-scope-checkbox")
      .forEach((cb) => (cb.checked = false));
    document
      .querySelectorAll(".city-scope-checkbox")
      .forEach((cb) => (cb.checked = true));
  } else if (scope === "city") {
    document
      .querySelectorAll(".branch-scope-checkbox")
      .forEach((cb) => (cb.checked = false));
  } else if (scope === "branch") {
    document
      .querySelectorAll(".city-scope-checkbox")
      .forEach((cb) => (cb.checked = false));
  }
}

function confirmLoadScope() {
  const modalElement = document.getElementById("loadPermissionModal");
  if (!modalElement) return;
  const modal = bootstrap.Modal.getInstance(modalElement);
  if (modal) modal.hide();
}

function openLoadPermissionModal(subId, subName, isCityScope, isBranchScope) {
  window.activeScopedSubId = subId;
  document.getElementById("modalSubPermissionName").textContent = subName;

  const cityRadio = document.getElementById("scopeCity");
  const branchRadio = document.getElementById("scopeBranch");
  const allRadio = document.getElementById("scopeAll");

  if (cityRadio)
    cityRadio.parentElement.style.display = isCityScope
      ? "inline-block"
      : "none";
  if (branchRadio)
    branchRadio.parentElement.style.display = isBranchScope
      ? "inline-block"
      : "none";

  const hasCities =
    document.querySelectorAll(".city-scope-checkbox:checked").length > 0;
  const hasBranches =
    document.querySelectorAll(".branch-scope-checkbox:checked").length > 0;

  if (isCityScope && (hasCities || !isBranchScope)) {
    if (cityRadio) cityRadio.checked = true;
  } else if (isBranchScope && (hasBranches || !isCityScope)) {
    if (branchRadio) branchRadio.checked = true;
  } else {
    if (allRadio) allRadio.checked = true;
  }

  toggleScopeInputs();
  const modalElement = document.getElementById("loadPermissionModal");
  if (modalElement) {
    const modal = new bootstrap.Modal(modalElement);
    modal.show();
  }
}

let globalSelected = false;
function toggleAllPermissions() {
  globalSelected = !globalSelected;
  document
    .querySelectorAll(".page-checkbox,.sub-checkbox")
    .forEach((cb) => (cb.checked = globalSelected));

  const btn = document.getElementById("globalToggleBtn");
  if (btn) {
    btn.textContent = globalSelected ? "Unselect All" : "Select All";
    btn.className = globalSelected
      ? "btn btn-dark btn-sm"
      : "btn btn-outline-dark btn-sm";
  }
}

function toggleModulePermissions(btn) {
  const key = btn.dataset.module;
  const selected = btn.dataset.selected === "true";

  document
    .querySelectorAll(`[data-module="${key}"]`)
    .forEach((cb) => (cb.checked = !selected));

  btn.dataset.selected = (!selected).toString();
  btn.textContent = !selected ? "Unselect All" : "Select All";
}

document.addEventListener("DOMContentLoaded", () => {
  // Initial data setup from global window object (injected by PHP)
  const { userPages, userSubs, employees, userCities, userBranches } =
    window.PERMISSION_DATA || {};
  let currentUserUserId = null;

  // Employee Selection
  document.querySelectorAll("#employeeDropdown a").forEach((a) => {
    a.onclick = (e) => {
      e.preventDefault();
      const id = a.dataset.id;
      const employee = employees.find((emp) => emp.employee_id === id);
      currentUserUserId = employee ? employee.user_id : null;

      const searchInput = document.getElementById("employee_search");
      const idInput = document.getElementById("employee_id");
      const dropdown = document.getElementById("employeeDropdown");

      if (searchInput) searchInput.value = a.textContent.trim();
      if (idInput) idInput.value = id;
      if (dropdown) dropdown.classList.remove("show");

      // Reset
      document
        .querySelectorAll("input[type=checkbox]")
        .forEach((cb) => (cb.checked = false));

      if (userPages && userPages[id]) {
        userPages[id].forEach((pid) => {
          const p = document.getElementById("page" + pid);
          if (p) p.checked = true;
        });
      }

      if (userSubs && userSubs[id]) {
        userSubs[id].forEach((sid) => {
          const s = document.getElementById("sub" + sid);
          if (s) s.checked = true;
        });
      }

      if (currentUserUserId && userCities && userBranches) {
        // userCities is { userId: { subId: [cityId, ...] } }
        const cityObj = userCities[currentUserUserId] || {};
        const branchObj = userBranches[currentUserUserId] || {};

        // Flatten all scoped cities/branches for the shared modal inputs
        const cities = Object.values(cityObj).flat();
        const branches = Object.values(branchObj).flat();

        if (cities.length > 0) {
          const scopeCity = document.getElementById("scopeCity");
          if (scopeCity) scopeCity.checked = true;
          cities.forEach((cid) => {
            const cb = document.getElementById("scope_city_" + cid);
            if (cb) cb.checked = true;
          });
        } else if (branches.length > 0) {
          const scopeBranch = document.getElementById("scopeBranch");
          if (scopeBranch) scopeBranch.checked = true;
          branches.forEach((bid) => {
            const cb = document.getElementById("scope_branch_" + bid);
            if (cb) cb.checked = true;
          });
        } else {
          const scopeAll = document.getElementById("scopeAll");
          if (scopeAll) scopeAll.checked = true;
        }
        toggleScopeInputs();
      }

      document.querySelectorAll(".page-checkbox").forEach((p) => {
        const page = p.dataset.page;
        const hasSub =
          document.querySelectorAll(
            `.sub-checkbox[data-page="${page}"]:checked`,
          ).length > 0;
        if (hasSub) p.checked = true;
      });
    };
  });

  // Page -> Sub Sync
  document.querySelectorAll(".page-checkbox").forEach((p) => {
    p.onchange = () => {
      if (!p.checked) {
        document
          .querySelectorAll(`.sub-checkbox[data-page="${p.dataset.page}"]`)
          .forEach((s) => (s.checked = false));
      }
    };
  });

  // Sub -> Page Sync and Modal Trigger
  document.querySelectorAll(".sub-checkbox").forEach((s) => {
    const triggerModal = () => {
      const isCityScope = s.dataset.cityScope === "1";
      const isBranchScope = s.dataset.branchScope === "1";
      if (s.checked && (isCityScope || isBranchScope)) {
        const subName = s.nextElementSibling.textContent.trim();
        openLoadPermissionModal(
          parseInt(s.value),
          subName,
          isCityScope,
          isBranchScope,
        );
      }
    };

    s.onchange = () => {
      const page = s.dataset.page;
      triggerModal();
      const pageCb = document.getElementById("page" + page);
      if (pageCb)
        pageCb.checked =
          document.querySelectorAll(
            `.sub-checkbox[data-page="${page}"]:checked`,
          ).length > 0;
    };

    const label = s.nextElementSibling;
    if (label && label.classList.contains("scoped-label")) {
      label.addEventListener("click", (e) => {
        if (s.checked) {
          e.preventDefault();
          triggerModal();
        }
      });
    }
  });

  // Module Search
  const permissionSearch = document.getElementById("permissionSearch");
  if (permissionSearch) {
    permissionSearch.addEventListener("keyup", () => {
      const q = permissionSearch.value.toLowerCase().trim();
      document.querySelectorAll(".module-section").forEach((m) => {
        m.style.display = !q || m.dataset.moduleName.includes(q) ? "" : "none";
      });
    });
  }

  // Dropdown Closing
  document.addEventListener("click", (e) => {
    const searchInput = document.getElementById("employee_search");
    const dropdown = document.getElementById("employeeDropdown");
    if (
      searchInput &&
      dropdown &&
      !searchInput.contains(e.target) &&
      !dropdown.contains(e.target)
    ) {
      dropdown.classList.remove("show");
    }
  });
});
