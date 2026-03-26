<footer style="text-align: center;font-size:10px;">
  © 2016-<?php echo date("Y"); ?> Select Home Interior Designers Private Limited
</footer>
<a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i
    class="bi bi-arrow-up-short"></i></a>


<!-- Vendor JS Files -->
<script src="<?= BASE_PATH ?>/public/assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/chart.js/chart.umd.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/echarts/echarts.min.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/quill/quill.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/simple-datatables/simple-datatables.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/tinymce/tinymce.min.js"></script>
<script src="<?= BASE_PATH ?>/public/assets/vendor/php-email-form/validate.js"></script>

<script>
  document.querySelectorAll('[title]').forEach(el => {
    new bootstrap.Tooltip(el)
  })
</script>


<!-- Template Main JS File -->
<script src="<?= BASE_PATH ?>/public/assets/js/main.js"></script>
<script src="<?= BASE_PATH ?>/public/js/erp_ajax.js"></script>
<script src="<?= BASE_PATH ?>/public/js/erp_form_ajax.js"></script>
<script src="<?= BASE_PATH ?>/public/js/erp-advanced-table.js?v=1.2"></script>

<!-- Global File Validator & Helper -->
<script>
    (function () {
      const MAX_SIZE = 5 * 1024 * 1024; // 5MB

      function validateFile(input) {
        if (input.files && input.files[0]) {
          if (input.files[0].size > MAX_SIZE) {
            alert('File is too large! Maximum allowed size is 5MB.');
            input.value = '';
          }
        }
      }

      function addHint(input) {
        if (input.dataset.hasSizeHint) return;
        const hint = document.createElement('small');
        hint.className = 'text-muted ms-2';
        hint.style.fontSize = '0.75rem';
        hint.textContent = '(Max 5MB)';
        if (input.parentNode) {
          // Try to insert after, or append to parent
          if (input.nextSibling) {
            input.parentNode.insertBefore(hint, input.nextSibling);
          } else {
            input.parentNode.appendChild(hint);
          }
          input.dataset.hasSizeHint = 'true';
        }
      }

      // 1. Event Delegation for Validation
      document.addEventListener('change', function (e) {
        if (e.target && e.target.type === 'file') {
          validateFile(e.target);
        }
      }, true);

      // 2. Initial Run for Hints
      document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('input[type="file"]').forEach(addHint);
      });

      // 3. Observer for Dynamic Inputs
      const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === 1) { // Element
              if (node.tagName === 'INPUT' && node.type === 'file') {
                addHint(node);
              } else if (node.querySelectorAll) {
                node.querySelectorAll('input[type="file"]').forEach(addHint);
              }
            }
          });
        });
      });
      observer.observe(document.body, {
        childList: true,
        subtree: true
      });
    })();
</script>