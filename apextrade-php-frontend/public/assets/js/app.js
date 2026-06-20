// Main Application JavaScript
document.addEventListener('DOMContentLoaded', () => {
    // Initialize API client
    const api = new Api('');
    
    // Copy trader form handler
    const copyForm = document.getElementById('copy-trader-form');
    if (copyForm) {
        copyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(copyForm);
            const data = {
                trader_id: formData.get('trader_id'),
                allocation: formData.get('allocation'),
                stop_loss_percent: formData.get('stop_loss_percent'),
            };
            
            const response = await api.post('/portfolio/copy', data);
            
            if (response.success) {
                Toast.success('Trader copied successfully');
                const modal = new Modal('copy-trader-modal');
                modal.close();
                
                // Reload page to show updated portfolio
                setTimeout(() => location.reload(), 1000);
            } else {
                const errors = response.data?.errors || {};
                displayFormErrors(errors);
                Toast.error('Failed to copy trader');
            }
        });
    }
    
    // Table sorting
    const sortableHeaders = document.querySelectorAll('[data-sortable]');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', () => {
            const column = header.dataset.sortable;
            const currentDirection = header.dataset.direction || 'asc';
            const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
            
            const url = new URL(window.location);
            url.searchParams.set('sort', column);
            url.searchParams.set('direction', newDirection);
            
            window.location = url.toString();
        });
    });
    
    // Form validation error removal on input
    document.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('input', () => {
            const errorEl = input.parentElement.querySelector('.error-message');
            if (errorEl && input.value.trim()) {
                errorEl.remove();
            }
        });
    });
});

// Display form errors helper
function displayFormErrors(errors) {
    // Clear existing errors
    document.querySelectorAll('.error-message').forEach(el => el.remove());
    
    // Display new errors
    for (const [field, message] of Object.entries(errors)) {
        const input = document.querySelector(`[name="${field}"]`);
        if (input) {
            const error = document.createElement('div');
            error.className = 'error-message';
            error.textContent = message;
            input.parentElement.appendChild(error);
        }
    }
}
