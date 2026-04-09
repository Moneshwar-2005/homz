window.erpTable = {
  version: "1.1-debug",
  state: {},

  init(id, endpoint, searchFields, defaultHidden = [], defaultFilters = {}) {
    this.state[id] = {
      endpoint,
      searchFields,
      page: 1,
      limit: 10,
      search: "",
      filters: defaultFilters,
      hiddenColumns: defaultHidden,
      sort: "",
      order: "asc",
      showFilters: false
    };
    this.renderStyles(id);
    this.refreshFilterTags(id);
    this.load(id);
  },

  toggleFilters(id) {
    const s = this.state[id];
    s.showFilters = !s.showFilters;
    const section = document.querySelector(`#filter_section_${id}`);
    if (section) {
      if (s.showFilters) {
        section.classList.remove('d-none');
        section.classList.add('animate__animated', 'animate__fadeInDown');
      } else {
        section.classList.add('d-none');
      }
    }
  },

  removeFilter(id, key) {
    if (this.state[id].filters[key]) {
      delete this.state[id].filters[key];
      const select = document.getElementById(`filter_${key}`);
      if (select) select.value = "";
      this.state[id].page = 1;
      this.load(id);
    }
  },

  refreshFilterTags(id) {
    const s = this.state[id];
    const container = document.getElementById(`active_filters_${id}`);
    if (!container) return;

    container.innerHTML = "";
    const dataExtra = container.getAttribute('data-excluded-tags');
    let excludedKeys = ['search']; // Only core logic should be hard-excluded by default
    if (dataExtra) {
      try {
        const parsed = JSON.parse(dataExtra);
        if (Array.isArray(parsed)) excludedKeys = [...excludedKeys, ...parsed];
      } catch (e) { }
    }

    let hasFilters = false;
    Object.keys(s.filters).forEach(key => {
      if (excludedKeys.includes(key)) return;

      const val = s.filters[key];
      if (val && val !== "") {
        hasFilters = true;
        // Find the label from the select option if possible
        const select = document.getElementById(`filter_${key}`);
        let label = val;
        let displayName = key.replace('_', ' ');

        if (select) {
          const opt = Array.from(select.options).find(o => o.value === val);
          if (opt && opt.value !== "") {
            label = opt.text;
            const labelEl = select.previousElementSibling;
            if (labelEl) displayName = labelEl.innerText;
          }
        }

        const tag = document.createElement("span");
        tag.className = "badge bg-light text-dark border rounded-pill px-3 py-2 me-2 mb-2 d-inline-flex align-items-center animate__animated animate__fadeIn";
        tag.style.fontSize = "0.80rem";
        tag.style.boxShadow = "0 2px 4px rgba(0,0,0,0.03)";
        tag.innerHTML = `
          <span class="text-muted small text-uppercase fw-bold me-2" style="font-size:0.6rem; letter-spacing:0.3px">${displayName}:</span>
          <span class="fw-bold">${label}</span>
          <i class="bi bi-x-circle-fill ms-2 cursor-pointer text-secondary" 
             style="font-size: 0.9rem; transition: color 0.2s;"
             onmouseover="this.classList.remove('text-secondary'); this.classList.add('text-danger')"
             onmouseout="this.classList.remove('text-danger'); this.classList.add('text-secondary')"
             onclick="erpTable.removeFilter('${id}', '${key}')"></i>
        `;
        container.appendChild(tag);
      }
    });

    if (!hasFilters) {
      container.innerHTML = "";
    }
  },

  search(id, value) {
    this.state[id].search = value;
    this.state[id].page = 1;
    this.load(id);
  },

  filter(id, key, value) {
    this.state[id].filters[key] = value;
    this.state[id].page = 1;
    this.load(id);
    this.refreshFilterTags(id);
  },

  clearFilters(id) {
    if (this.state[id]) {
      const s = this.state[id];
      const container = document.getElementById(`active_filters_${id}`);
      const dataExtra = container ? container.getAttribute('data-excluded-tags') : null;
      let excludedKeys = [];
      if (dataExtra) {
        try {
          const parsed = JSON.parse(dataExtra);
          if (Array.isArray(parsed)) excludedKeys = parsed;
        } catch (e) { }
      }

      // Preserve only excluded filters (like 'tab')
      const newFilters = {};
      excludedKeys.forEach(key => {
        if (s.filters[key] !== undefined) {
          newFilters[key] = s.filters[key];
        }
      });

      s.filters = newFilters;
      s.page = 1;
      s.search = "";

      const searchBox = document.getElementById(`search_${id}`);
      if (searchBox) searchBox.value = "";

      // Reset all filter inputs in the UI except protected ones
      document.querySelectorAll(`#filter_section_${id} select`).forEach(select => {
        const key = select.id.replace('filter_', '');
        if (!excludedKeys.includes(key)) {
          select.value = "";
        }
      });

      this.load(id);
      this.refreshFilterTags(id);
    }
  },

  getFilters(id) {
    return this.state[id] ? this.state[id].filters : {};
  },

  getSearch(id) {
    return this.state[id] ? this.state[id].search : "";
  },

  sortBy(id, key) {
    const s = this.state[id];
    if (s.sort === key) {
      s.order = s.order === "asc" ? "desc" : "asc";
    } else {
      s.sort = key;
      s.order = "asc";
    }
    s.page = 1;
    this.updateSortIcons(id);
    this.load(id);
  },

  updateSortIcons(id) {
    const s = this.state[id];
    const ths = document.querySelectorAll(`#${id} thead th[data-sort]`);
    ths.forEach((th) => {
      const icon = th.querySelector("i.sort-icon");
      if (icon) {
        if (th.dataset.sort === s.sort) {
          icon.className = `bi bi-sort-${s.order === "asc" ? "up" : "down"} sort-icon ms-1 text-primary`;
        } else {
          icon.className = "bi bi-arrow-down-up sort-icon ms-1 opacity-25";
        }
      }
    });
  },

  setLimit(id, limit) {
    this.state[id].limit = limit;
    this.state[id].page = 1;
    this.load(id);
  },

  toggleColumn(id, key) {
    const s = this.state[id];
    const idx = s.hiddenColumns.indexOf(key);
    if (idx === -1) {
      s.hiddenColumns.push(key);
    } else {
      s.hiddenColumns.splice(idx, 1);
    }
    this.renderStyles(id);
  },

  page(id, page) {
    this.state[id].page = page;
    this.load(id);
  },

  load(id) {
    const s = this.state[id];
    const params = new URLSearchParams({
      page: s.page,
      limit: s.limit,
      search: s.search,
      sort: s.sort,
      order: s.order,
      ...s.filters,
    });

    fetch(`${s.endpoint}?${params}`)
      .then((r) => r.json())
      .then((res) => {
        document.querySelector(`#${id} tbody`).innerHTML = res.rows;
        this.renderPagination(id, res.pagination);
        this.refreshFilterTags(id);
        document.dispatchEvent(new CustomEvent('erpTableLoaded', { detail: { id } }));
      });
  },

  renderPagination(id, p) {
    const info = document.getElementById(`pagination_info_${id}`);
    if (info) {
      const start = (p.total_records === 0) ? 0 : (this.state[id].page - 1) * this.state[id].limit + 1;
      const end = Math.min(this.state[id].page * this.state[id].limit, p.total_records);
      info.innerText = `Showing ${start} to ${end} of ${p.total_records} entries`;
    }

    const ul = document.getElementById(id + "_pagination");
    ul.innerHTML = "";

    const current = p.current;
    const total = p.total;
    const maxVisible = 5;

    if (total <= 1) return;

    // Previous
    ul.innerHTML += `
        <li class="page-item ${current === 1 ? "disabled" : ""}">
            <a class="page-link" href="#"
               onclick="erpTable.page('${id}', ${current - 1})">Previous</a>
        </li>
    `;

    // Page numbers with ellipsis
    const pages = [];
    const delta = 2;

    for (let i = 1; i <= total; i++) {
      if (
        i === 1 ||
        i === total ||
        (i >= current - delta && i <= current + delta)
      ) {
        pages.push(i);
      }
    }

    let last = null;
    for (let i of pages) {
      if (last !== null) {
        if (i - last === 2) {
          const p = last + 1;
          ul.innerHTML += `
                <li class="page-item ${p === current ? "active" : ""}">
                    <a class="page-link" href="#"
                       onclick="erpTable.page('${id}', ${p})">${p}</a>
                </li>
            `;
        } else if (i - last > 2) {
          ul.innerHTML += `
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            `;
        }
      }
      ul.innerHTML += `
            <li class="page-item ${i === current ? "active" : ""}">
                <a class="page-link" href="#"
                   onclick="erpTable.page('${id}', ${i})">${i}</a>
            </li>
        `;
      last = i;
    }

    // Next
    ul.innerHTML += `
        <li class="page-item ${current === total ? "disabled" : ""}">
            <a class="page-link" href="#"
               onclick="erpTable.page('${id}', ${current + 1})">Next</a>
        </li>
    `;
  },

  renderStyles(id) {
    let style = document.getElementById(`style-${id}`);
    if (!style) {
      style = document.createElement("style");
      style.id = `style-${id}`;
      document.head.appendChild(style);
    }
    const s = this.state[id];
    const css = s.hiddenColumns
      .map((key) => `#${id} .col-${key} { display: none !important; }`)
      .join("\n");
    style.textContent = css;
  },
};
