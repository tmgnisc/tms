// Preloader System
class Preloader {
  static overlay = null;

  static init() {
    if (!this.overlay) {
      this.overlay = document.createElement('div');
      this.overlay.id = 'preloader-overlay';
      this.overlay.className = 'preloader-overlay';
      this.overlay.innerHTML = `
        <div class="preloader-content">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-3">Loading...</p>
        </div>
      `;
      document.body.appendChild(this.overlay);
    }
  }

  static show(message = 'Loading...') {
    this.init();
    if (this.overlay) {
      // Set display first
      this.overlay.style.display = 'flex';
      
      // Update message
      if (this.overlay.querySelector('p')) {
        this.overlay.querySelector('p').textContent = message;
      }
      
      // Force reflow to ensure display change is applied before adding show class
      void this.overlay.offsetHeight;
      
      // Add show class for animation
      this.overlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }
  }

  static hide() {
    if (this.overlay) {
      this.overlay.classList.remove('show');
      document.body.style.overflow = '';
      setTimeout(() => {
        if (this.overlay && !this.overlay.classList.contains('show')) {
          this.overlay.style.display = 'none';
        }
      }, 300);
    }
  }
  
  static updateMessage(message) {
    if (this.overlay && this.overlay.querySelector('p')) {
      this.overlay.querySelector('p').textContent = message;
    }
  }
}

// Initialize on DOM load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => Preloader.init());
} else {
  Preloader.init();
}
