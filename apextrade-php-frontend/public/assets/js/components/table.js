// Table Component - Sortable table utilities
class Table {
    constructor(tableElement) {
        this.table = tableElement;
        this.bindSortableHeaders();
    }
    
    bindSortableHeaders() {
        const headers = this.table.querySelectorAll('[data-sortable]');
        
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            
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
    }
    
    static highlightRow(row) {
        row.classList.add('highlight');
        setTimeout(() => row.classList.remove('highlight'), 1000);
    }
}

// Auto-initialize sortable tables
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-sortable]').forEach(table => {
        new Table(table);
    });
});
