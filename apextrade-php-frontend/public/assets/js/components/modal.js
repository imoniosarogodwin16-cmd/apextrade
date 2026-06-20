// Modal Component
class Modal {
    constructor(modalId) {
        this.modal = document.getElementById(modalId);
        this.overlay = this.modal?.querySelector('.modal-overlay');
        this.closeBtn = this.modal?.querySelector('.modal-close');
        
        this.bindEvents();
    }
    
    bindEvents() {
        if (!this.modal) return;
        
        this.closeBtn?.addEventListener('click', () => this.close());
        this.overlay?.addEventListener('click', () => this.close());
        
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen()) {
                this.close();
            }
        });
    }
    
    open() {
        this.modal?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    close() {
        this.modal?.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    isOpen() {
        return this.modal?.classList.contains('active');
    }
}
