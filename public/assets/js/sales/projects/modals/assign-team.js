// Assign Team Modal JavaScript
(function () {
  const allOptions = {};

  function assignTeam(token) {
    const modalEl = document.getElementById("assignTeamModal");
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    document.getElementById("assign_project_token").value = token;

    const dropdowns = ["assign_rm", "assign_designer", "assign_qc"];
    if (Object.keys(allOptions).length === 0) {
      dropdowns.forEach((id) => {
        allOptions[id] = Array.from(document.getElementById(id).options);
      });
    }

    fetch(window.BASE_PATH + "/api/project/get?token=" + token)
      .then((r) => r.json())
      .then((data) => {
        document.getElementById("assign_project_id").value = data.id;
        const cityId = data.city;
        const branchId = data.branch_id;

        [
          {
            id: "assign_rm",
            val: data.relationship_manager,
          },
          {
            id: "assign_designer",
            val: data.designer,
          },
          {
            id: "assign_qc",
            val: data.qc_team_member_id,
          },
        ].forEach((cfg) => {
          const el = document.getElementById(cfg.id);
          el.innerHTML = "";
          el.appendChild(allOptions[cfg.id][0]); // Placeholder

          allOptions[cfg.id].slice(1).forEach((opt) => {
            const optCity = opt.dataset.cityId;
            const optBranch = opt.dataset.branchId;

            let show = true;
            if (cityId && optCity && optCity != cityId) show = false;
            if (branchId && optBranch && optBranch != branchId) show = false;

            if (show) el.appendChild(opt);
          });
          el.value = cfg.val || "";
        });

        modal.show();
      });
  }
  window.assignTeam = assignTeam;

  // Form submission handler
  document.addEventListener("DOMContentLoaded", function () {
    const form = document
      .getElementById("assignTeamModal")
      ?.querySelector("form");
    if (!form) return;

    form.onsubmit = function (e) {
      e.preventDefault();
      const formData = new FormData(this);
      fetch(this.action, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((res) => {
          if (res.success) {
            bootstrap.Modal.getInstance(
              document.getElementById("assignTeamModal"),
            ).hide();
            if (typeof erpTable !== "undefined" && erpTable.load) {
              erpTable.load("salesTable");
            } else {
              location.reload();
            }
          } else {
            alert("Error updating assignment");
          }
        });
    };
  });
})();
