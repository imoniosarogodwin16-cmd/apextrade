/**
 * TradersUI - Main JavaScript controller for the copy trading page
 * Handles filtering, search, copy modal, animations, and notifications
 */
class TradersUI {
    constructor() {
        this.searchTimeout = null;
        this.searchDelay = 300; // ms
        this.currentTraderId = null;
        this.currentTraderData = null;
        
        this.init();
    }
    
    init() {
        this.initFilters();
        this.initCopyModal();
        this.initAnimations();
        this.initToasts();
    }
    
    /**
     * Initialize filter controls with debouncing
     */
    initFilters() {
        const searchInput = document.getElementById('trader-search');
        const riskFilter = document.getElementById('risk-filter');
        const sortSelect = document.getElementById('sort-select');
        const clearFiltersBtn = document.getElementById('clear-filters');
        
        // Debounced search input
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => {
                    this.applyFilters();
                }, this.searchDelay);
            });
            
            // Also trigger on Enter key
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    clearTimeout(this.searchTimeout);
                    this.applyFilters();
                }
            });
        }
        
        // Risk level filter
        if (riskFilter) {
            riskFilter.addEventListener('change', () => {
                this.applyFilters();
            });
        }
        
        // Sort select
        if (sortSelect) {
            sortSelect.addEventListener('change', () => {
                this.applyFilters();
            });
        }
        
        // Clear filters button
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.clearFilters();
            });
        }
        
        // Update result count on page load
        this.updateResultCount();
    }
    
    /**
     * Apply current filter values and reload page with query parameters
     */
    applyFilters() {
        const searchInput = document.getElementById('trader-search');
        const riskFilter = document.getElementById('risk-filter');
        const sortSelect = document.getElementById('sort-select');
        
        const params = new URLSearchParams();
        
        // Add search parameter
        if (searchInput && searchInput.value.trim()) {
            params.set('search', searchInput.value.trim());
        }
        
        // Add risk filter parameter
        if (riskFilter && riskFilter.value && riskFilter.value !== 'all') {
            params.set('risk', riskFilter.value);
        }
        
        // Add sort parameter
        if (sortSelect && sortSelect.value) {
            params.set('sort', sortSelect.value);
        }
        
        // Redirect to traders page with new parameters
        const queryString = params.toString();
        window.location.href = '/traders' + (queryString ? '?' + queryString : '');
    }
    
    /**
     * Clear all filters and return to default view
     */
    clearFilters() {
        window.location.href = '/traders';
    }
    
    /**
     * Update the result count display
     */
    updateResultCount() {
        const resultCountEl = document.getElementById('result-count');
        const traderCards = document.querySelectorAll('.trader-card, .trader-card-featured');
        
        if (resultCountEl && traderCards.length > 0) {
            const count = traderCards.length;
            resultCountEl.textContent = `${count} trader${count !== 1 ? 's' : ''}`;
        }
    }
    
    /**
     * Initialize copy trading modal
     */
    initCopyModal() {
        // Get all copy buttons
        const copyButtons = document.querySelectorAll('.copy-btn');
        
        copyButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Get trader data from button or parent card
                const traderId = btn.getAttribute('data-trader');
                const traderCard = btn.closest('[data-trader-id]');
                
                if (traderCard) {
                    const traderData = {
                        id: traderCard.getAttribute('data-trader-id'),
                        name: traderCard.getAttribute('data-trader-name'),
                        username: traderCard.getAttribute('data-trader-username'),
                        roi: parseFloat(traderCard.getAttribute('data-trader-roi')) || 0,
                        winRate: parseFloat(traderCard.getAttribute('data-trader-winrate')) || 0,
                        risk: traderCard.getAttribute('data-trader-risk') || 'Medium',
                        avatar: traderCard.getAttribute('data-trader-avatar')
                    };
                    
                    this.openCopyModal(traderData);
                }
            });
        });
        
        // Close modal handlers
        const modalOverlay = document.getElementById('copyModal');
        const closeBtn = document.querySelector('.modal-close');
        
        if (modalOverlay) {
            modalOverlay.addEventListener('click', (e) => {
                if (e.target === modalOverlay) {
                    this.closeCopyModal();
                }
            });
        }
        
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                this.closeCopyModal();
            });
        }
        
        // Investment amount input validation and ROI calculation
        const amountInput = document.getElementById('copyAmount');
        if (amountInput) {
            amountInput.addEventListener('input', () => {
                this.updateProjectedReturn();
                this.validateAmount();
            });
        }
        
        // Confirm copy button
        const confirmBtn = document.querySelector('.copy-modal-footer .btn-primary');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                this.confirmCopy();
            });
        }
    }
    
    /**
     * Open copy modal for a trader
     * @param {Object} traderData - Trader information
     */
    openCopyModal(traderData) {
        this.currentTraderData = traderData;
        
        // Update modal content
        const modalNameEl = document.getElementById('modalTraderName');
        const modalRoiEl = document.getElementById('modalTraderRoi');
        
        if (modalNameEl) {
            modalNameEl.textContent = traderData.name || traderData.username;
        }
        
        if (modalRoiEl) {
            const roi = traderData.roi || 0;
            modalRoiEl.textContent = (roi >= 0 ? '+' : '') + roi.toFixed(1) + '%';
            modalRoiEl.className = roi >= 0 ? 'positive' : 'negative';
        }
        
        // Reset amount to default
        const amountInput = document.getElementById('copyAmount');
        if (amountInput) {
            amountInput.value = 1000;
        }
        
        // Update projected return
        this.updateProjectedReturn();
        
        // Show modal with animation
        const modal = document.getElementById('copyModal');
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('modal-entering');
            
            // Trigger animation
            requestAnimationFrame(() => {
                modal.classList.remove('modal-entering');
                modal.classList.add('modal-active');
            });
        }
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }
    
    /**
     * Close copy modal
     */
    closeCopyModal() {
        const modal = document.getElementById('copyModal');
        if (modal) {
            modal.classList.remove('modal-active');
            modal.classList.add('modal-exiting');
            
            setTimeout(() => {
                modal.style.display = 'none';
                modal.classList.remove('modal-exiting');
            }, 300);
        }
        
        // Re-enable body scroll
        document.body.style.overflow = '';
        
        this.currentTraderData = null;
    }
    
    /**
     * Update projected return calculation
     */
    updateProjectedReturn() {
        if (!this.currentTraderData) return;
        
        const amountInput = document.getElementById('copyAmount');
        const estimatedReturnEl = document.getElementById('modalEstimatedReturn');
        
        if (!amountInput || !estimatedReturnEl) return;
        
        const amount = parseFloat(amountInput.value) || 0;
        const roi = this.currentTraderData.roi || 0;
        
        // Calculate projected monthly return
        const projectedReturn = (amount * roi) / 100;
        
        estimatedReturnEl.textContent = '$' + projectedReturn.toFixed(2);
        estimatedReturnEl.className = projectedReturn >= 0 ? 'positive' : 'negative';
    }
    
    /**
     * Validate investment amount
     */
    validateAmount() {
        const amountInput = document.getElementById('copyAmount');
        if (!amountInput) return true;
        
        const amount = parseFloat(amountInput.value);
        const minAmount = 100;
        
        // Remove any existing error
        let errorEl = amountInput.parentElement.querySelector('.input-error');
        if (errorEl) {
            errorEl.remove();
        }
        
        if (isNaN(amount) || amount < minAmount) {
            // Add error message
            errorEl = document.createElement('span');
            errorEl.className = 'input-error';
            errorEl.textContent = `Minimum investment is $${minAmount}`;
            errorEl.style.color = '#ef4444';
            errorEl.style.fontSize = '0.75rem';
            errorEl.style.marginTop = '0.25rem';
            errorEl.style.display = 'block';
            
            amountInput.parentElement.appendChild(errorEl);
            amountInput.style.borderColor = '#ef4444';
            
            return false;
        }
        
        amountInput.style.borderColor = '';
        return true;
    }
    
    /**
     * Confirm copy trade and submit to backend
     */
    async confirmCopy() {
        if (!this.currentTraderData) return;
        
        // Validate amount
        if (!this.validateAmount()) {
            this.showNotification('Please enter a valid investment amount', 'error');
            return;
        }
        
        const amountInput = document.getElementById('copyAmount');
        const modeSelect = document.getElementById('copyMode');
        
        const amount = parseFloat(amountInput.value);
        const mode = modeSelect ? modeSelect.value : 'smart';
        
        const copyData = {
            trader_id: this.currentTraderData.id,
            amount: amount,
            mode: mode
        };
        
        try {
            // Show loading state
            const confirmBtn = document.querySelector('.copy-modal-footer .btn-primary');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Processing...';
            }
            
            const response = await fetch('/portfolio/copy', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(copyData)
            });
            
            const result = await response.json();
            
            if (response.ok && result.success) {
                this.showNotification('Successfully copied trader!', 'success');
                this.closeCopyModal();
                
                // Redirect to portfolio after a short delay
                setTimeout(() => {
                    window.location.href = '/portfolio';
                }, 1500);
            } else {
                throw new Error(result.message || 'Failed to copy trader');
            }
        } catch (error) {
            console.error('Copy trade error:', error);
            this.showNotification(error.message || 'Failed to copy trader. Please try again.', 'error');
            
            // Reset button
            const confirmBtn = document.querySelector('.copy-modal-footer .btn-primary');
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm Copy';
            }
        }
    }
    
    /**
     * Initialize smooth animations
     */
    initAnimations() {
        // Card hover animations are handled by CSS
        // This method can be extended for additional JavaScript-driven animations
        
        // Add stagger animation to cards on page load
        const cards = document.querySelectorAll('.trader-card, .trader-card-featured');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 50); // Stagger by 50ms
        });
    }
    
    /**
     * Initialize toast notification system
     */
    initToasts() {
        // Create toast container if it doesn't exist
        if (!document.getElementById('toast-container')) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                display: flex;
                flex-direction: column;
                gap: 10px;
                pointer-events: none;
            `;
            document.body.appendChild(container);
        }
    }
    
    /**
     * Show notification toast
     * @param {string} message - Notification message
     * @param {string} type - Notification type (success|error|info)
     */
    showNotification(message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        // Set colors based on type
        const colors = {
            success: { bg: '#10b981', border: '#059669' },
            error: { bg: '#ef4444', border: '#dc2626' },
            info: { bg: '#3b82f6', border: '#2563eb' }
        };
        
        const color = colors[type] || colors.info;
        
        toast.style.cssText = `
            background: ${color.bg};
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid ${color.border};
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            font-size: 0.875rem;
            font-weight: 500;
            pointer-events: auto;
            cursor: pointer;
            transform: translateX(400px);
            opacity: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
            max-width: 300px;
        `;
        
        toast.textContent = message;
        container.appendChild(toast);
        
        // Trigger entrance animation
        requestAnimationFrame(() => {
            toast.style.transform = 'translateX(0)';
            toast.style.opacity = '1';
        });
        
        // Auto-dismiss after 4 seconds
        const dismissTimeout = setTimeout(() => {
            this.dismissToast(toast);
        }, 4000);
        
        // Click to dismiss
        toast.addEventListener('click', () => {
            clearTimeout(dismissTimeout);
            this.dismissToast(toast);
        });
    }
    
    /**
     * Dismiss a toast notification
     * @param {HTMLElement} toast - Toast element to dismiss
     */
    dismissToast(toast) {
        toast.style.transform = 'translateX(400px)';
        toast.style.opacity = '0';
        
        setTimeout(() => {
            if (toast.parentElement) {
                toast.parentElement.removeChild(toast);
            }
        }, 300);
    }
}

// Global functions for inline event handlers (legacy support)
function applyFilter(filterType, value) {
    if (window.tradersUI) {
        window.tradersUI.applyFilters();
    }
}

function closeCopyModal() {
    if (window.tradersUI) {
        window.tradersUI.closeCopyModal();
    }
}

function confirmCopy() {
    if (window.tradersUI) {
        window.tradersUI.confirmCopy();
    }
}

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.tradersUI = new TradersUI();
    });
} else {
    window.tradersUI = new TradersUI();
}
