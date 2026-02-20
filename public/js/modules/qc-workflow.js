/**
 * QC Workflow Module
 * Handles client-side logic for QC permissions, status indicators, and restrictions.
 */

const QCWorkflow = {
    config: {
        canEdit: true,
        editReason: '',
        editWarning: '',
        canDownload: true,
        downloadReason: '',
        qcStatus: 'pending',
        isQCHead: false,
        requiresQC: false
    },

    init(config) {
        this.config = { ...this.config, ...config };

        // Only run if QC is required (booked estimates)
        if (!this.config.requiresQC) return;

        this.renderStatusIndicator();
        this.handleEditPermissions();
        this.handleDownloadButton();
        this.showBanners();

        console.log('QC Workflow initialized', this.config);
    },

    renderStatusIndicator() {
        const indicator = document.createElement('div');
        indicator.className = 'qc-status-indicator';

        const labels = {
            'pending': 'QC Pending',
            'sent_to_qc': 'Sent to QC',
            'qc_in_progress': 'QC In Progress',
            'qc_approved': 'QC Approved',
            'qc_rejected': 'QC Rejected'
        };

        const badges = {
            'pending': 'qc-pending',
            'sent_to_qc': 'qc-sent',
            'qc_in_progress': 'qc-in-progress',
            'qc_approved': 'qc-approved',
            'qc_rejected': 'qc-rejected'
        };

        const statusLabel = labels[this.config.qcStatus] || 'Unknown';
        const badgeClass = badges[this.config.qcStatus] || 'qc-pending';

        indicator.innerHTML = `
            <div class="qc-label">QC Status</div>
            <span class="badge ${badgeClass} qc-status-badge">${statusLabel}</span>
        `;

        document.body.appendChild(indicator);
    },

    handleEditPermissions() {
        if (this.config.canEdit) return;

        const disableInputs = (container) => {
            const inputs = container.querySelectorAll('input, select, textarea, button:not(.btn-close):not([data-bs-dismiss])');
            inputs.forEach(el => {
                el.disabled = true;
                el.classList.add('form-disabled');
            });
        };

        // Initial disable
        const form = document.getElementById('fiveStepForm') || document.getElementById('estimateForm');
        // If main form found, disable it specifically (or fallback to container)

        const container = document.querySelector('.col-lg-12'); // Main container fallback
        const target = form || container;

        if (target) {
            disableInputs(target);
            target.classList.add('form-disabled');

            // Observe for future additions (dynamic rows)
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length) {
                        disableInputs(mutation.target); // Re-scan modified target
                    }
                });
            });

            observer.observe(target, {
                childList: true,
                subtree: true
            });
        }
    },

    handleDownloadButton() {
        // Find download button(s) - adjust selector based on actual button
        const downloadBtns = document.querySelectorAll('a[href*="/estimates/download/"], button[onclick*="download"]');

        downloadBtns.forEach(btn => {
            if (!this.config.canDownload) {
                btn.classList.add('btn-download-disabled');
                btn.classList.add('disabled');
                btn.setAttribute('aria-disabled', 'true');
                btn.setAttribute('data-reason', this.config.downloadReason);
                btn.onclick = (e) => {
                    e.preventDefault();
                    alert(this.config.downloadReason);
                    return false;
                };
            }
        });
    },

    showBanners() {
        const container = document.querySelector('.col-lg-12');
        if (!container) return;

        // Error Banner (Can't Edit)
        if (!this.config.canEdit) {
            const banner = document.createElement('div');
            banner.className = 'qc-error-banner';
            banner.innerHTML = `
                <i class="bi bi-lock-fill"></i>
                <div class="error-content">
                    <div class="error-title">Editing Restricted</div>
                    <p class="error-message">${this.config.editReason || 'This estimate is currently locked for QC review.'}</p>
                </div>
            `;
            container.insertBefore(banner, container.querySelector('nav'));
        }

        // Warning Banner (Edit Warning)
        if (this.config.canEdit && this.config.editWarning) {
            const banner = document.createElement('div');
            banner.className = 'qc-warning-banner';
            banner.innerHTML = `
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div class="warning-content">
                    <div class="warning-title">Warning</div>
                    <p class="warning-message">${this.config.editWarning}</p>
                </div>
            `;
            container.insertBefore(banner, container.querySelector('nav'));
        }
    },

    // Helper to highlight edited rows
    highlightEditedRow(rowElement) {
        rowElement.classList.add('qc-edited-row');
    },

    sendToQC() {
        if (!confirm('Are you sure you want to send this estimate to QC?')) return;

        const estimateId = document.getElementById('estimateIdInput')?.value || document.getElementById('estimateId')?.value;
        if (!estimateId) return alert('Estimate ID not found');

        const btn = document.getElementById('btnSendToQC');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';

        const basePath = window.BASE_PATH || window.BASE_URL || '';
        fetch(basePath + '/api/estimate/send-to-qc', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'estimate_id=' + estimateId
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Estimate sent to QC successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while sending to QC.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    }
};

// Expose to global scope
window.QCWorkflow = QCWorkflow;
