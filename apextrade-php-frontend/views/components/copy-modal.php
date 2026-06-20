<?php
// Usage: View::component('copy-modal', ['trader' => $traderData]);
?>

<div id="copy-trader-modal" class="modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2>Copy Trader: <?= e($trader['username'] ?? '') ?></h2>
            <button class="modal-close" aria-label="Close modal">&times;</button>
        </div>
        
        <form id="copy-trader-form" class="modal-body">
            <input type="hidden" name="trader_id" value="<?= e($trader['id'] ?? '') ?>">
            
            <div class="form-group">
                <label for="allocation">Allocation Amount ($)</label>
                <input 
                    type="number" 
                    id="allocation" 
                    name="allocation" 
                    min="10" 
                    step="0.01"
                    placeholder="Minimum $10"
                    required
                    aria-describedby="allocation-error"
                >
                <div class="error-message" id="allocation-error"></div>
                <p class="form-help">Minimum allocation: $10</p>
            </div>
            
            <div class="form-group">
                <label for="stop_loss_percent">Stop Loss (%)</label>
                <input 
                    type="range" 
                    id="stop_loss_percent" 
                    name="stop_loss_percent" 
                    min="1" 
                    max="50" 
                    value="20"
                    aria-describedby="stop-loss-error"
                >
                <output for="stop_loss_percent" id="stop-loss-output">20%</output>
                <div class="error-message" id="stop-loss-error"></div>
                <p class="form-help">Set stop loss between 1% and 50%</p>
            </div>
            
            <div class="modal-info">
                <p><strong>Profit Share:</strong> 10% (fixed)</p>
                <p class="text-muted">You will be charged a 10% profit share on realized gains</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Copy</button>
            </div>
        </form>
    </div>
</div>

<script>
// Update stop loss output display
document.getElementById('stop_loss_percent')?.addEventListener('input', function() {
    document.getElementById('stop-loss-output').textContent = this.value + '%';
});

// Modal close handlers
document.querySelectorAll('.modal-close, .modal-cancel').forEach(el => {
    el.addEventListener('click', () => {
        document.getElementById('copy-trader-modal')?.classList.remove('active');
    });
});
</script>
