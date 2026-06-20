/**
 * ApexTrade Admin Panel JavaScript
 */

// ============================================================================
// ERROR HANDLING
// ============================================================================

/**
 * Error alert box component
 */
const ErrorAlert = {
    container: null,

    /**
     * Initialize the error container
     */
    init() {
        if (this.container) return;
        
        this.container = document.createElement('div');
        this.container.id = 'errorAlertContainer';
        this.container.className = 'error-alert-container';
        this.container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
            animation: slideIn 0.3s ease-out;
        `;
        document.body.appendChild(this.container);
    },

    /**
     * Show an error alert
     * @param {string} title Error title/heading
     * @param {string} message Error message details
     * @param {string} type Error type (error, warning, info)
     * @param {number} duration Duration to show alert (0 = manual dismiss)
     */
    show(title, message, type = 'error', duration = 0) {
        this.init();

        const alertId = 'alert-' + Date.now();
        const alertClass = type === 'error' ? 'alert-danger' : type === 'warning' ? 'alert-warning' : 'alert-info';

        const alertElement = document.createElement('div');
        alertElement.id = alertId;
        alertElement.className = `alert ${alertClass} alert-dismissible fade show`;
        alertElement.setAttribute('role', 'alert');
        alertElement.style.cssText = `
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        `;

        alertElement.innerHTML = `
            <strong>${escapeHtml(title)}</strong>
            <div class="mt-2">${escapeHtml(message)}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;

        this.container.appendChild(alertElement);

        // Add Bootstrap alert functionality
        new bootstrap.Alert(alertElement);

        // Auto-dismiss after duration
        if (duration > 0) {
            setTimeout(() => {
                const alert = bootstrap.Alert.getInstance(alertElement);
                if (alert) alert.close();
            }, duration);
        }

        return alertElement;
    },

    /**
     * Show validation error alert
     */
    showValidationError(errors) {
        const errorList = Array.isArray(errors) 
            ? errors.join('\n') 
            : errors;
        
        this.show(
            'Validation Error',
            errorList,
            'warning',
            0
        );
    },

    /**
     * Show API error alert
     */
    showApiError(errorResponse) {
        const message = errorResponse.error 
            || errorResponse.message 
            || 'An unexpected error occurred. Please try again.';
        
        const title = this.getErrorTitle(errorResponse.status);
        
        this.show(
            title,
            message,
            'error',
            0
        );
    },

    /**
     * Get appropriate error title based on status code
     */
    getErrorTitle(status) {
        switch (status) {
            case 401:
                return 'Session Expired';
            case 403:
                return 'Access Denied';
            case 404:
                return 'Not Found';
            case 409:
                return 'Conflict';
            case 422:
                return 'Validation Error';
            case 429:
                return 'Too Many Requests';
            case 500:
                return 'Server Error';
            case 503:
                return 'Service Unavailable';
            default:
                return 'Error';
        }
    },

    /**
     * Clear all alerts
     */
    clearAll() {
        if (this.container) {
            this.container.innerHTML = '';
        }
    }
};

/**
 * Global error handler for uncaught errors
 */
window.addEventListener('error', (event) => {
    console.error('[Uncaught Error]', {
        message: event.message,
        source: event.filename,
        lineno: event.lineno,
        colno: event.colno,
        error: event.error
    });

    ErrorAlert.show(
        'Unexpected Error',
        'An unexpected error occurred. Please refresh the page and try again.',
        'error',
        8000
    );
});

/**
 * Global handler for unhandled promise rejections
 */
window.addEventListener('unhandledrejection', (event) => {
    console.error('[Unhandled Promise Rejection]', {
        reason: event.reason,
        promise: event.promise
    });

    ErrorAlert.show(
        'Request Failed',
        'An error occurred while processing your request. Please try again.',
        'error',
        8000
    );
});

// ============================================================================
// ENHANCED API REQUEST FUNCTION
// ============================================================================

/**
 * Make API request with enhanced error handling
 * @param {string} url API endpoint URL
 * @param {string} method HTTP method (GET, POST, PUT, DELETE)
 * @param {object} data Request body data
 * @returns {Promise<object>} Response data or null if error
 */
async function apiRequest(url, method = 'GET', data = null) {
    LoadingIndicator.show();
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            timeout: 30000
        };
        
        if (data) {
            options.body = JSON.stringify(data);
        }
        
        // Add request timeout
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), options.timeout);
        options.signal = controller.signal;

        const response = await fetch(url, options);
        clearTimeout(timeoutId);

        // Handle unauthorized access
        if (response.status === 401) {
            console.warn('[API Error] 401 Unauthorized - redirecting to login');
            ErrorAlert.show(
                'Session Expired',
                'Your session has expired. You will be redirected to login.',
                'warning',
                2000
            );
            setTimeout(() => {
                window.location.href = '/admin/index.php';
            }, 2000);
            return null;
        }

        // Try to parse response as JSON
        let responseData = {};
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            try {
                responseData = await response.json();
            } catch (parseError) {
                console.error('[API Response Parse Error]', parseError);
                responseData = { message: 'Invalid response format from server' };
            }
        } else {
            responseData = { message: response.statusText };
        }

        // Handle error responses
        if (!response.ok) {
            console.error('[API Error Response]', {
                status: response.status,
                statusText: response.statusText,
                url: url,
                method: method,
                response: responseData
            });

            ErrorAlert.showApiError({
                status: response.status,
                error: responseData.message || responseData.error || 'Request failed'
            });
            
            return null;
        }

        return responseData;
    } catch (error) {
        // Handle different error types
        if (error.name === 'AbortError') {
            console.error('[API Error] Request timeout');
            ErrorAlert.show(
                'Request Timeout',
                'The request took too long. Please check your connection and try again.',
                'error',
                0
            );
        } else if (error instanceof TypeError) {
            console.error('[API Error] Network error:', error.message);
            ErrorAlert.show(
                'Connection Error',
                'Unable to connect to the server. Please check your internet connection and try again.',
                'error',
                0
            );
        } else {
            console.error('[API Error] Unexpected error:', error);
            ErrorAlert.show(
                'Error',
                'An unexpected error occurred. Please try again.',
                'error',
                0
            );
        }
        return null;
    } finally {
        LoadingIndicator.hide();
    }
}



/**
 * Global loading indicator controller
 */
const LoadingIndicator = {
    overlay: null,
    requestCount: 0,
    
    /**
     * Initialize the loading overlay
     */
    init() {
        if (this.overlay) return;
        
        this.overlay = document.createElement('div');
        this.overlay.id = 'loadingOverlay';
        this.overlay.className = 'loading-overlay';
        this.overlay.innerHTML = `
            <div class="loading-content">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="loading-text mt-3">Loading...</p>
            </div>
        `;
        document.body.appendChild(this.overlay);
    },
    
    /**
     * Show loading indicator
     */
    show() {
        this.init();
        this.requestCount++;
        this.overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    },
    
    /**
     * Hide loading indicator
     */
    hide() {
        this.requestCount = Math.max(0, this.requestCount - 1);
        if (this.requestCount === 0) {
            this.overlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    },
    
    /**
     * Show loading indicator with custom message
     */
    showWithMessage(message) {
        this.show();
        if (this.overlay) {
            const textElement = this.overlay.querySelector('.loading-text');
            if (textElement) {
                textElement.textContent = message;
            }
        }
    },
    
    /**
     * Set loading message
     */
    setMessage(message) {
        if (this.overlay) {
            const textElement = this.overlay.querySelector('.loading-text');
            if (textElement) {
                textElement.textContent = message;
            }
        }
    }
};

/**
 * Set loading state for buttons and forms
 */
function setLoadingState(element, isLoading = true) {
    if (!element) return;
    
    if (isLoading) {
        element.disabled = true;
        element.classList.add('is-loading');
        element.dataset.originalText = element.innerHTML;
        element.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
    } else {
        element.disabled = false;
        element.classList.remove('is-loading');
        element.innerHTML = element.dataset.originalText || element.textContent;
    }
}

/**
 * Disable all buttons during loading
 */
function disableAllButtons(disabled = true) {
    const buttons = document.querySelectorAll('button, a.btn, input[type="submit"]');
    buttons.forEach(button => {
        if (button.id !== 'loadingOverlay') {
            button.disabled = disabled;
            if (disabled) {
                button.classList.add('opacity-50');
            } else {
                button.classList.remove('opacity-50');
            }
        }
    });
}

/**
 * Show loading overlay during async operations
 */
async function withLoadingOverlay(asyncFunc, message = 'Loading...') {
    LoadingIndicator.showWithMessage(message);
    try {
        return await asyncFunc();
    } finally {
        LoadingIndicator.hide();
    }
}

// ============================================================================
// TOAST NOTIFICATIONS
// ============================================================================

/**
 * Show a toast notification
 * @param {string} message - Toast message text
 * @param {string} type - Toast type: 'success', 'error', 'warning', 'info', 'danger', 'secondary', 'primary'
 * @param {number} duration - Auto-hide duration in milliseconds (0 = no auto-hide)
 */
function showToast(message, type = 'success', duration = 5000) {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) {
        console.warn('Toast container not found, logging message:', message);
        return;
    }
    
    // Map type aliases to Bootstrap color classes
    const typeMap = {
        'error': 'danger',
        'danger': 'danger',
        'warning': 'warning',
        'info': 'info',
        'success': 'success',
        'primary': 'primary',
        'secondary': 'secondary'
    };
    
    const bgType = typeMap[type] || 'success';
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white border-0 bg-${bgType}`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    // Add appropriate icon based on type
    let icon = '';
    switch(bgType) {
        case 'success':
            icon = '<i class="bi bi-check-circle me-2"></i>';
            break;
        case 'danger':
            icon = '<i class="bi bi-exclamation-circle me-2"></i>';
            break;
        case 'warning':
            icon = '<i class="bi bi-exclamation-triangle me-2"></i>';
            break;
        case 'info':
            icon = '<i class="bi bi-info-circle me-2"></i>';
            break;
        case 'primary':
            icon = '<i class="bi bi-info-circle me-2"></i>';
            break;
    }
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${icon}${escapeHtml(message)}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast, {
        autohide: duration > 0,
        delay: duration > 0 ? duration : 5000
    });
    
    bsToast.show();
    
    // Remove element after toast is hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

// Escape HTML for safe display
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Format currency
function formatCurrency(amount, decimals = 2) {
    return '$' + parseFloat(amount).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

// Format percentage
function formatPercentage(value, decimals = 2) {
    return parseFloat(value).toFixed(decimals) + '%';
}

// Format date
function formatDate(date, format = 'MMM dd, yyyy') {
    if (typeof date === 'string') {
        date = new Date(date);
    }
    
    const options = {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    };
    
    return date.toLocaleDateString('en-US', options);
}

// Confirm action - now uses the reusable confirmation dialog
function confirmAction(message = 'Are you sure?') {
    // For backwards compatibility, use generic confirm
    confirmDialog.confirm({
        title: 'Confirm Action',
        message: message,
        confirmText: 'Confirm',
        severity: 'warning'
    });
    
    // Return false to prevent form submission - form will be submitted in confirm callback
    return false;
}

/**
 * Confirm deletion of a resource
 * @param {Object} options - Configuration options
 * @param {string} options.title - Resource type (e.g., "User", "Deposit")
 * @param {string} options.itemName - Specific item name (optional)
 * @param {Function} options.onConfirm - Callback when confirmed
 * @param {Function} options.onCancel - Callback when cancelled (optional)
 * @param {Array} options.warnings - Additional warning messages (optional)
 */
function confirmDelete(options) {
    confirmDialog.delete(options);
}

/**
 * Confirm ban or suspend action
 * @param {Object} options - Configuration options
 * @param {string} options.action - "ban" or "suspend"
 * @param {string} options.itemName - User name (optional)
 * @param {Function} options.onConfirm - Callback when confirmed
 * @param {Function} options.onCancel - Callback when cancelled (optional)
 */
function confirmBanOrSuspend(options) {
    confirmDialog.banOrSuspend(options);
}

/**
 * Confirm force-close operation
 * @param {Object} options - Configuration options
 * @param {string} options.itemType - Type of item (e.g., "Copy Trading Position")
 * @param {string} options.itemName - Item name/ID (optional)
 * @param {Function} options.onConfirm - Callback when confirmed
 * @param {Function} options.onCancel - Callback when cancelled (optional)
 */
function confirmForceClose(options) {
    confirmDialog.forceClose(options);
}

/**
 * Confirm approval action
 * @param {Object} options - Configuration options
 * @param {string} options.itemType - Type of item (e.g., "Deposit")
 * @param {string} options.itemName - Item name/ID (optional)
 * @param {string} options.details - Additional details (optional)
 * @param {Function} options.onConfirm - Callback when confirmed
 * @param {Function} options.onCancel - Callback when cancelled (optional)
 */
function confirmApprove(options) {
    confirmDialog.approve(options);
}

/**
 * Confirm rejection action
 * @param {Object} options - Configuration options
 * @param {string} options.itemType - Type of item (e.g., "KYC")
 * @param {string} options.itemName - Item name/ID (optional)
 * @param {Function} options.onConfirm - Callback when confirmed
 * @param {Function} options.onCancel - Callback when cancelled (optional)
 */
function confirmReject(options) {
    confirmDialog.reject(options);
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success', 2000);
    }).catch(() => {
        showToast('Failed to copy to clipboard', 'danger', 2000);
    });
}

// Loading state
function goToPage(page, baseUrl) {
    const separator = baseUrl.includes('?') ? '&' : '?';
    window.location.href = baseUrl + separator + 'page=' + page;
}

// Sort table
function sortTable(column, order = 'asc') {
    const table = document.querySelector('table');
    if (!table) return;
    
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aValue = a.querySelectorAll('td')[column]?.textContent || '';
        const bValue = b.querySelectorAll('td')[column]?.textContent || '';
        
        // Try to parse as number
        const aNum = parseFloat(aValue.replace(/[^0-9.-]/g, ''));
        const bNum = parseFloat(bValue.replace(/[^0-9.-]/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return order === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Sort as string
        return order === 'asc' 
            ? aValue.localeCompare(bValue)
            : bValue.localeCompare(aValue);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

// Filter table
function filterTable(searchTerm, tableBodySelector = 'table tbody') {
    const tbody = document.querySelector(tableBodySelector);
    if (!tbody) return;
    
    const rows = tbody.querySelectorAll('tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm.toLowerCase())) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    return visibleCount;
}

// Export table to CSV
function exportTableToCSV(filename = 'export.csv', tableSelector = 'table') {
    const table = document.querySelector(tableSelector);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const csvRow = Array.from(cols).map(col => {
            // Escape quotes and wrap in quotes
            return '"' + col.textContent.replace(/"/g, '""') + '"';
        });
        csv.push(csvRow.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.click();
}

// Print page
function printPage() {
    window.print();
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', () => {
    // Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Bootstrap popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
    // Ctrl/Cmd + K - Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('input[placeholder*="Search"]');
        if (searchInput) searchInput.focus();
    }
    
    // Escape - Close modals
    if (e.key === 'Escape') {
        const modals = bootstrap.Modal.getInstance(document.querySelector('.modal.show'));
        if (modals) modals.hide();
    }
});

// Session timeout warning
let sessionTimeoutTimer = null;

function resetSessionTimer() {
    if (sessionTimeoutTimer) {
        clearTimeout(sessionTimeoutTimer);
    }
    
    // Set warning at 28 minutes
    sessionTimeoutTimer = setTimeout(() => {
        console.warn('Session will expire soon');
    }, 28 * 60 * 1000);
}

// Track activity
document.addEventListener('mousemove', resetSessionTimer);
document.addEventListener('click', resetSessionTimer);
document.addEventListener('keypress', resetSessionTimer);

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    // Initialize error alert container
    ErrorAlert.init();
    
    resetSessionTimer();
    
    // Initialize loading indicator
    LoadingIndicator.init();
    
    // Initialize expandable table rows
    initializeExpandableRows();
    
    // Initialize mobile-responsive enhancements
    initializeMobileResponsive();
    
    // Handle form submissions with loading state
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            // Validate form before submitting
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                // Show loading overlay for form submissions
                LoadingIndicator.show();
                // Also disable the button
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
            }
        });
    });
    
    // Handle link pagination with loading
    document.querySelectorAll('a[href*="page="], .page-link').forEach(link => {
        link.addEventListener('click', function(e) {
            // Only show loading for same-page pagination
            if (this.href && !this.href.includes('://')) {
                LoadingIndicator.show();
            }
        });
    });
});

/**
 * Initialize expandable table rows with Bootstrap collapse
 */
function initializeExpandableRows() {
    const expandToggles = document.querySelectorAll('.expand-toggle');
    
    expandToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            
            const targetId = this.getAttribute('data-bs-target');
            const collapseElement = document.querySelector(targetId);
            
            if (collapseElement) {
                // Use Bootstrap Collapse API
                const collapse = new bootstrap.Collapse(collapseElement, {
                    toggle: true
                });
            }
        });
    });
    
    // Handle collapse events to update icon
    const collapses = document.querySelectorAll('.collapse');
    collapses.forEach(collapseEl => {
        collapseEl.addEventListener('show.bs.collapse', function() {
            const toggleBtn = document.querySelector(`[data-bs-target="#${this.id}"]`);
            if (toggleBtn) {
                toggleBtn.classList.remove('collapsed');
                toggleBtn.setAttribute('aria-expanded', 'true');
            }
        });
        
        collapseEl.addEventListener('hide.bs.collapse', function() {
            const toggleBtn = document.querySelector(`[data-bs-target="#${this.id}"]`);
            if (toggleBtn) {
                toggleBtn.classList.add('collapsed');
                toggleBtn.setAttribute('aria-expanded', 'false');
            }
        });
    });
}

/**
 * Handle dismiss suspicious activity flag form submission
 */
async function handleDismiss(event) {
    event.preventDefault();
    const form = event.target;
    const flagId = form.querySelector('input[name="flag_id"]').value;
    const reason = form.querySelector('textarea[name="reason"]').value;
    
    // Validate reason length
    if (reason.trim().length < 10) {
        showToast('Dismissal reason must be at least 10 characters long', 'danger');
        return;
    }
    
    const submitBtn = form.querySelector('button[type="submit"]');
    setLoadingState(submitBtn, true);
    
    try {
        // Get CSRF token from form
        const csrfToken = form.querySelector('input[name="_csrf_token"]').value;
        
        const formData = new FormData(form);
        const data = {
            action: 'dismiss',
            flag_id: flagId,
            reason: reason,
            _csrf_token: csrfToken
        };
        
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Flag dismissed successfully', 'success');
            
            // Close the modal
            const modal = bootstrap.Modal.getInstance(form.closest('.modal'));
            if (modal) modal.hide();
            
            // Redirect or refresh
            setTimeout(() => {
                window.location.href = result.redirect || window.location.href;
            }, 1000);
        } else {
            showToast(result.message || 'Failed to dismiss flag', 'danger');
        }
    } catch (error) {
        console.error('Error dismissing flag:', error);
        showToast('Error dismissing flag: ' + error.message, 'danger');
    } finally {
        setLoadingState(submitBtn, false);
    }
}

/**
 * Handle escalate suspicious activity flag form submission
 */
async function handleEscalate(event) {
    event.preventDefault();
    const form = event.target;
    const flagId = form.querySelector('input[name="flag_id"]').value;
    const reason = form.querySelector('textarea[name="reason"]').value;
    
    // Validate reason length
    if (reason.trim().length < 10) {
        showToast('Escalation reason must be at least 10 characters long', 'danger');
        return;
    }
    
    const submitBtn = form.querySelector('button[type="submit"]');
    setLoadingState(submitBtn, true);
    
    try {
        // Get CSRF token from form
        const csrfToken = form.querySelector('input[name="_csrf_token"]').value;
        
        const data = {
            action: 'escalate',
            flag_id: flagId,
            reason: reason,
            _csrf_token: csrfToken
        };
        
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Flag escalated successfully', 'success');
            
            // Close the modal
            const modal = bootstrap.Modal.getInstance(form.closest('.modal'));
            if (modal) modal.hide();
            
            // Redirect or refresh
            setTimeout(() => {
                window.location.href = result.redirect || window.location.href;
            }, 1000);
        } else {
            showToast(result.message || 'Failed to escalate flag', 'danger');
        }
    } catch (error) {
        console.error('Error escalating flag:', error);
        showToast('Error escalating flag: ' + error.message, 'danger');
    } finally {
        setLoadingState(submitBtn, false);
    }
}

/**
 * Initialize suspicious activity action forms
 */
function initializeSuspiciousActivityForms() {
    // Find and attach handlers to dismiss and escalate forms
    const dismissForm = document.getElementById('dismissForm');
    const escalateForm = document.getElementById('escalateForm');
    
    if (dismissForm) {
        dismissForm.addEventListener('submit', handleDismiss);
    }
    
    if (escalateForm) {
        escalateForm.addEventListener('submit', handleEscalate);
    }
}

// Initialize suspicious activity forms when page loads
document.addEventListener('DOMContentLoaded', () => {
    initializeSuspiciousActivityForms();
});

console.log('Admin panel JavaScript loaded');

/**
 * Initialize mobile-responsive enhancements
 */
function initializeMobileResponsive() {
    // Wrap all tables with table-responsive for horizontal scrolling on mobile
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        // Only wrap if not already wrapped
        if (!table.parentElement.classList.contains('table-responsive')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-responsive';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
    
    // Optimize modals for mobile
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('shown.bs.modal', function() {
            // Prevent body scroll when modal is open
            document.body.style.overflow = 'hidden';
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            // Restore body scroll
            document.body.style.overflow = '';
        });
    });
    
    // Handle touch-friendly dropdown menus on mobile
    const dropdownButtons = document.querySelectorAll('[data-bs-toggle="dropdown"]');
    dropdownButtons.forEach(button => {
        // On mobile, add extra padding for touch
        if (window.innerWidth <= 767) {
            button.style.minHeight = '44px';
            button.style.display = 'flex';
            button.style.alignItems = 'center';
        }
    });
    
    // Optimize pagination for mobile
    const paginationContainers = document.querySelectorAll('.pagination');
    paginationContainers.forEach(container => {
        if (window.innerWidth <= 575) {
            const pageItems = container.querySelectorAll('.page-item');
            pageItems.forEach((item, index) => {
                const pageLink = item.querySelector('.page-link');
                if (pageLink && !pageLink.textContent.includes('Previous') && 
                    !pageLink.textContent.includes('Next') &&
                    !item.classList.contains('active')) {
                    // Hide non-adjacent page numbers
                    if (index > 3 && index < pageItems.length - 3) {
                        item.style.display = 'none';
                    }
                }
            });
        }
    });
    
    // Handle responsive sidebar on tablets and smaller
    if (window.innerWidth <= 991) {
        const sidebar = document.getElementById('adminSidebar');
        if (sidebar) {
            // Use Bootstrap's offcanvas functionality which is already set up
            // Just ensure the sidebar is accessible via the toggle button
            const toggleButton = document.querySelector('.navbar-toggler');
            if (toggleButton) {
                toggleButton.setAttribute('data-bs-toggle', 'offcanvas');
                toggleButton.setAttribute('data-bs-target', '#adminSidebar');
            }
        }
    }
    
    // Optimize input fields for touch
    const inputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="password"], input[type="number"], textarea, select');
    inputs.forEach(input => {
        // Ensure minimum touch target size
        const styles = window.getComputedStyle(input);
        const currentHeight = parseFloat(styles.height);
        if (currentHeight < 44) {
            input.style.minHeight = '44px';
        }
    });
    
    // Add swipe-to-dismiss functionality for alerts/toasts on mobile
    let touchStartX = 0;
    let touchEndX = 0;
    
    document.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].screenX;
    }, false);
    
    document.addEventListener('touchend', (e) => {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe(e.target);
    }, false);
    
    function handleSwipe(element) {
        if (touchEndX < touchStartX - 50) {
            // Swiped left - dismiss alert or toast
            const alert = element.closest('.alert');
            const toast = element.closest('.toast');
            
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            } else if (toast) {
                const bsToast = bootstrap.Toast.getInstance(toast);
                if (bsToast) bsToast.hide();
            }
        }
    }
}
