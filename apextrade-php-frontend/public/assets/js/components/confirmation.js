/**
 * Confirmation Dialog Component
 * 
 * Reusable modal for confirming destructive actions
 * Supports multiple action types with appropriate warning messages
 */

class ConfirmationDialog {
    constructor() {
        this.modalElement = null;
        this.modalInstance = null;
        this.onConfirm = null;
        this.onCancel = null;
        this.actionType = 'generic';
        this.initModal();
    }
    
    /**
     * Initialize the confirmation modal
     */
    initModal() {
        // Check if modal already exists
        this.modalElement = document.getElementById('confirmationModal');
        
        if (!this.modalElement) {
            this.createModal();
        }
        
        // Initialize Bootstrap modal instance
        this.modalInstance = new bootstrap.Modal(this.modalElement);
        
        this.setupEventListeners();
    }
    
    /**
     * Create the confirmation modal HTML
     */
    createModal() {
        const modal = document.createElement('div');
        modal.id = 'confirmationModal';
        modal.className = 'modal fade';
        modal.setAttribute('tabindex', '-1');
        modal.setAttribute('data-bs-backdrop', 'static');
        modal.setAttribute('data-bs-keyboard', 'false');
        
        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white" id="confirmationHeader">
                        <h5 class="modal-title">
                            <i class="bi bi-exclamation-triangle"></i> 
                            <span id="confirmationTitle">Confirm Action</span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="confirmationWarningBox" class="alert alert-warning d-none">
                            <i class="bi bi-info-circle"></i>
                            <span id="confirmationWarning"></span>
                        </div>
                        <p id="confirmationMessage" class="mb-3">Are you sure you want to proceed with this action?</p>
                        <div id="confirmationDetails" class="text-muted small d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="button" class="btn btn-danger" id="confirmationConfirmBtn">
                            <i class="bi bi-check-circle"></i> Confirm
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        this.modalElement = modal;
    }
    
    /**
     * Setup event listeners for the modal
     */
    setupEventListeners() {
        const confirmBtn = this.modalElement.querySelector('#confirmationConfirmBtn');
        const cancelBtn = this.modalElement.querySelector('[data-bs-dismiss="modal"]');
        
        confirmBtn.addEventListener('click', () => {
            if (this.onConfirm) {
                this.onConfirm();
            }
            this.close();
        });
        
        // Handle cancel through Bootstrap event
        this.modalElement.addEventListener('hidden.bs.modal', () => {
            if (this.onCancel) {
                this.onCancel();
            }
        });
    }
    
    /**
     * Show confirmation dialog for deleting a resource
     * @param {Object} options - Configuration options
     * @param {string} options.title - Resource type (e.g., "User", "Deposit")
     * @param {string} options.itemName - Specific item name (optional)
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     * @param {Array} options.warnings - Additional warning messages (optional)
     */
    delete(options) {
        this.actionType = 'delete';
        const title = options.title || 'Item';
        const itemName = options.itemName ? ` "${escapeHtml(options.itemName)}"` : '';
        
        this.setHeader('Confirm Delete', 'danger');
        this.setTitle(`Delete ${title}`);
        
        let message = `<strong>You are about to permanently delete${itemName}.</strong><br>`;
        message += `This action <strong>cannot be undone</strong>.`;
        
        const warnings = [
            'This operation is permanent and irreversible.',
            ...(options.warnings || [])
        ];
        
        this.setMessage(message);
        this.setWarnings(warnings);
        this.setConfirmButtonText('Delete', 'danger');
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Show confirmation dialog for ban/suspend actions
     * @param {Object} options - Configuration options
     * @param {string} options.action - "ban" or "suspend"
     * @param {string} options.itemName - Item/user name (optional)
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     */
    banOrSuspend(options) {
        const action = options.action || 'suspend';
        const isBan = action === 'ban';
        const headerColor = isBan ? 'danger' : 'warning';
        const actionLabel = isBan ? 'Ban' : 'Suspend';
        const itemName = options.itemName ? ` "${escapeHtml(options.itemName)}"` : '';
        
        this.actionType = action;
        this.setHeader(`Confirm ${actionLabel}`, headerColor);
        this.setTitle(`${actionLabel} User`);
        
        let message = `<strong>You are about to ${action}${itemName}.</strong><br>`;
        
        if (isBan) {
            message += 'The user will be completely banned from the platform and cannot access their account. ';
            message += 'They will need administrative intervention to restore access.';
        } else {
            message += 'The user will be temporarily suspended and unable to access their account. ';
            message += 'They can be reactivated later.';
        }
        
        const warnings = isBan 
            ? [
                'This is a severe action that should only be taken for serious violations.',
                'The user will receive a notification about the ban.',
                'All of the user\'s active positions and trades will be affected.'
              ]
            : [
                'The user will be unable to access their account immediately.',
                'All of the user\'s active positions will be paused.',
                'The user can be reactivated at any time.'
              ];
        
        this.setMessage(message);
        this.setWarnings(warnings);
        this.setConfirmButtonText(actionLabel, headerColor);
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Show confirmation dialog for force-close operations
     * @param {Object} options - Configuration options
     * @param {string} options.itemType - Type of item (e.g., "Copy Trading Position")
     * @param {string} options.itemName - Item name/ID (optional)
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     */
    forceClose(options) {
        this.actionType = 'forceClose';
        const itemType = options.itemType || 'Item';
        const itemName = options.itemName ? ` "${escapeHtml(options.itemName)}"` : '';
        
        this.setHeader('Confirm Force Close', 'warning');
        this.setTitle(`Force Close ${itemType}`);
        
        let message = `<strong>You are about to force close${itemName}.</strong><br>`;
        message += 'This will immediately terminate the relationship/position regardless of current state.';
        
        const warnings = [
            'This action will immediately close the relationship.',
            'Any pending trades or transactions may be affected.',
            'The affected users will be notified of this administrative action.',
            'This action is permanent and cannot be undone.'
        ];
        
        this.setMessage(message);
        this.setWarnings(warnings);
        this.setConfirmButtonText('Force Close', 'warning');
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Show confirmation dialog for approval actions
     * @param {Object} options - Configuration options
     * @param {string} options.itemType - Type of item (e.g., "Deposit")
     * @param {string} options.itemName - Item name/ID (optional)
     * @param {string} options.details - Additional details about approval (optional)
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     */
    approve(options) {
        this.actionType = 'approve';
        const itemType = options.itemType || 'Item';
        const itemName = options.itemName ? ` "${escapeHtml(options.itemName)}"` : '';
        
        this.setHeader('Confirm Approval', 'success');
        this.setTitle(`Approve ${itemType}`);
        
        let message = `<strong>Approve${itemName}?</strong><br>`;
        message += 'Please review all details before approving.';
        
        if (options.details) {
            message += `<br><br>${options.details}`;
        }
        
        const warnings = [
            'Make sure all information has been verified.',
            'This action is permanent and will be recorded in the audit log.'
        ];
        
        this.setMessage(message);
        this.setWarnings(warnings);
        this.setConfirmButtonText('Approve', 'success');
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Show confirmation dialog for reject actions
     * @param {Object} options - Configuration options
     * @param {string} options.itemType - Type of item (e.g., "KYC")
     * @param {string} options.itemName - Item name/ID (optional)
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     */
    reject(options) {
        this.actionType = 'reject';
        const itemType = options.itemType || 'Item';
        const itemName = options.itemName ? ` "${escapeHtml(options.itemName)}"` : '';
        
        this.setHeader('Confirm Rejection', 'danger');
        this.setTitle(`Reject ${itemType}`);
        
        let message = `<strong>Reject${itemName}?</strong><br>`;
        message += 'The user will be notified of the rejection.';
        
        const warnings = [
            'Please ensure a reason has been provided.',
            'The user will receive a notification with the rejection reason.',
            'This action will be recorded in the audit log.'
        ];
        
        this.setMessage(message);
        this.setWarnings(warnings);
        this.setConfirmButtonText('Reject', 'danger');
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Show a generic confirmation dialog
     * @param {Object} options - Configuration options
     * @param {string} options.title - Dialog title
     * @param {string} options.message - Dialog message
     * @param {string} options.confirmText - Confirm button text
     * @param {string} options.severity - "info", "success", "warning", or "danger" (default: "warning")
     * @param {Function} options.onConfirm - Callback when confirmed
     * @param {Function} options.onCancel - Callback when cancelled (optional)
     * @param {Array} options.warnings - Additional warning messages (optional)
     */
    confirm(options) {
        this.actionType = 'generic';
        
        const severity = options.severity || 'warning';
        const title = options.title || 'Confirm';
        const message = options.message || 'Are you sure you want to proceed?';
        const confirmText = options.confirmText || 'Confirm';
        
        this.setHeader(title, severity);
        this.setTitle(title);
        this.setMessage(message);
        
        if (options.warnings && options.warnings.length > 0) {
            this.setWarnings(options.warnings);
        }
        
        this.setConfirmButtonText(confirmText, severity);
        this.onConfirm = options.onConfirm;
        this.onCancel = options.onCancel || null;
        
        this.open();
    }
    
    /**
     * Set the modal header
     * @param {string} title - Header title
     * @param {string} color - Bootstrap color (primary, success, warning, danger, info)
     */
    setHeader(title, color = 'warning') {
        const header = this.modalElement.querySelector('#confirmationHeader');
        const titleElement = this.modalElement.querySelector('#confirmationTitle');
        
        // Remove all color classes and add the new one
        header.classList.remove('bg-primary', 'bg-success', 'bg-warning', 'bg-danger', 'bg-info');
        header.classList.add(`bg-${color}`);
        
        titleElement.textContent = title;
    }
    
    /**
     * Set the modal title (in header)
     * @param {string} title - Title text
     */
    setTitle(title) {
        const titleElement = this.modalElement.querySelector('#confirmationTitle');
        titleElement.textContent = title;
    }
    
    /**
     * Set the confirmation message
     * @param {string} message - Message HTML or text
     */
    setMessage(message) {
        const messageElement = this.modalElement.querySelector('#confirmationMessage');
        messageElement.innerHTML = message;
    }
    
    /**
     * Set warning messages
     * @param {Array} warnings - Array of warning message strings
     */
    setWarnings(warnings) {
        const warningBox = this.modalElement.querySelector('#confirmationWarningBox');
        const warningContent = this.modalElement.querySelector('#confirmationWarning');
        
        if (!warnings || warnings.length === 0) {
            warningBox.classList.add('d-none');
            return;
        }
        
        warningBox.classList.remove('d-none');
        
        if (warnings.length === 1) {
            warningContent.textContent = warnings[0];
        } else {
            const listHtml = warnings.map(w => `<li>${escapeHtml(w)}</li>`).join('');
            warningContent.innerHTML = `<ul class="mb-0 ps-3">${listHtml}</ul>`;
        }
    }
    
    /**
     * Set the confirm button text and color
     * @param {string} text - Button text
     * @param {string} color - Bootstrap color
     */
    setConfirmButtonText(text, color = 'danger') {
        const confirmBtn = this.modalElement.querySelector('#confirmationConfirmBtn');
        confirmBtn.textContent = text;
        
        // Remove all color classes and add the new one
        confirmBtn.classList.remove('btn-primary', 'btn-success', 'btn-warning', 'btn-danger', 'btn-info');
        confirmBtn.classList.add(`btn-${color}`);
    }
    
    /**
     * Open the confirmation modal
     */
    open() {
        if (this.modalInstance) {
            this.modalInstance.show();
        }
    }
    
    /**
     * Close the confirmation modal
     */
    close() {
        if (this.modalInstance) {
            this.modalInstance.hide();
        }
    }
}

// Create global instance
const confirmDialog = new ConfirmationDialog();

/**
 * Helper function to create a form submission callback
 * @param {string} formId - The ID of the form to submit
 * @returns {Function} Callback function that submits the form
 */
function createFormSubmitCallback(formId) {
    return function() {
        const form = document.getElementById(formId);
        if (form) {
            form.submit();
        }
    };
}

/**
 * Helper function to create an API call callback
 * @param {string} url - API endpoint URL
 * @param {string} method - HTTP method (GET, POST, etc)
 * @param {Object} data - Data to send (optional)
 * @returns {Function} Callback function that makes the API call
 */
function createApiCallCallback(url, method = 'POST', data = null) {
    return async function() {
        try {
            const response = await apiRequest(url, method, data);
            if (response.success || response.data) {
                showToast('Action completed successfully', 'success');
                // Refresh the page after a short delay
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showToast(response.message || 'An error occurred', 'danger');
            }
        } catch (error) {
            console.error('API call error:', error);
            showToast('An error occurred: ' + (error.message || 'Unknown error'), 'danger');
        }
    };
}

console.log('Confirmation Dialog component loaded');
