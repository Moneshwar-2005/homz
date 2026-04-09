<?php
/**
 * Global Smart Search Component
 * Accessible via CTRL + K
 */
?>
<div class="modal fade" id="smartSearchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
      <div class="modal-body p-0">
        <div class="d-flex align-items-center p-3 border-bottom bg-light">
          <i class="bi bi-search fs-4 text-muted me-3"></i>
          <input type="text" id="globalSmartSearchInput" class="form-control border-0 bg-transparent shadow-none fs-5 py-2" placeholder="Search projects, estimates, or menu items..." autocomplete="off">
          <kbd class="ms-2 d-none d-md-inline-block bg-white text-muted border px-2 py-1 small">ESC</kbd>
        </div>
        <div id="smartSearchResults" class="overflow-auto" style="max-height: 450px;">
          <div class="p-4 text-center text-muted">
            <i class="bi bi-command display-6 d-block mb-3 opacity-25"></i>
            <p class="small fw-bold mb-0">Type to search across the entire ERP system...</p>
            <p class="extra-small opacity-50 mt-1">Pro tip: Use arrow keys to navigate</p>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light py-2 px-3 border-top d-flex justify-content-between">
        <div class="d-flex gap-3 extra-small fw-bold text-muted">
          <span><kbd class="bg-white border px-1">↑↓</kbd> Navigate</span>
          <span><kbd class="bg-white border px-1">ENTER</kbd> Select</span>
        </div>
        <div class="extra-small fw-bold text-muted">
            SMART SEARCH v1.0
        </div>
      </div>
    </div>
  </div>
</div>

<style>
    #smartSearchModal .modal-content { background: #fff; }
    #smartSearchResults .search-item {
        padding: 12px 20px; cursor: pointer; border-bottom: 1px solid rgba(0,0,0,0.02);
        display: flex; align-items: center; justify-content: space-between; transition: all 0.2s;
    }
    #smartSearchResults .search-item:hover, #smartSearchResults .search-item.active {
        background: #f8fafc; border-left: 4px solid #0f172a;
    }
    #smartSearchResults .item-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: #e2e8f0; color: #475569; }
    .search-type-badge { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; padding: 2px 8px; border-radius: 4px; background: #f1f5f9; color: #64748b; }
</style>

<script>
$(document).ready(function() {
    const searchModal = new bootstrap.Modal(document.getElementById('smartSearchModal'));
    const $input = $('#globalSmartSearchInput');
    const $results = $('#smartSearchResults');
    let searchTimeout;

    // Hotkey: CTRL + K
    $(document).on('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            searchModal.show();
        }
    });

    $('#smartSearchModal').on('shown.bs.modal', function () {
        $input.focus();
    });

    $input.on('input', function() {
        const query = $(this).val().trim();
        clearTimeout(searchTimeout);

        if (query.length < 2) {
            $results.html(`<div class="p-4 text-center text-muted"><p class="small fw-bold m-0">Type at least 2 characters...</p></div>`);
            return;
        }

        searchTimeout = setTimeout(() => {
            $results.html('<div class="p-5 text-center"><div class="spinner-border spinner-border-sm text-dark opacity-25"></div></div>');
            
            $.ajax({
                url: '<?= BASE_PATH ?>/api/search/smart',
                method: 'GET',
                data: { q: query },
                success: function(response) {
                    if (response.success && response.data.length > 0) {
                        let html = '';
                        response.data.forEach((item, index) => {
                            html += `
                                <div class="search-item" data-url="${item.url}" onclick="window.location.href='${item.url}'">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="item-icon"><i class="bi ${item.icon || 'bi-file-earmark'}"></i></div>
                                        <div>
                                            <div class="small fw-800 text-dark">${item.title}</div>
                                            <div class="extra-small text-muted">${item.subtitle || ''}</div>
                                        </div>
                                    </div>
                                    <span class="search-type-badge">${item.type}</span>
                                </div>
                            `;
                        });
                        $results.html(html);
                    } else {
                        $results.html('<div class="p-5 text-center text-muted"><p class="small fw-bold">No results found for "'+query+'"</p></div>');
                    }
                }
            });
        }, 300);
    });

    // Arrow Key Navigation
    $input.on('keydown', function(e) {
        const $items = $results.find('.search-item');
        let index = $items.index($results.find('.search-item.active'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            index = (index + 1) % $items.length;
            $items.removeClass('active').eq(index).addClass('active');
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            index = (index - 1 + $items.length) % $items.length;
            $items.removeClass('active').eq(index).addClass('active');
        } else if (e.key === 'Enter') {
            const activeUrl = $results.find('.search-item.active').data('url');
            if (activeUrl) window.location.href = activeUrl;
        }
    });
});
</script>
