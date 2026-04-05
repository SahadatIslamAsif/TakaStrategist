// Toast notification system. Replaces alert() calls with smooth inline toasts.
// showToast('message', 'success' | 'error' | 'info' | 'warning')

(function () {
    const style = document.createElement('style');
    style.textContent = `
        #toast-container {
            position: fixed; top: 24px; right: 24px; z-index: 99999;
            display: flex; flex-direction: column; gap: 10px; pointer-events: none;
        }
        .toast {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 18px; border-radius: 10px;
            font-family: 'Poppins', sans-serif; font-size: 0.92rem; font-weight: 500;
            color: #f1f5f9; min-width: 280px; max-width: 380px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.4); pointer-events: all;
            animation: toastIn 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            border-left: 4px solid transparent; backdrop-filter: blur(8px);
        }
        .toast.hiding { animation: toastOut 0.3s ease forwards; }
        .toast-success { background: rgba(16,185,129,0.15); border-left-color: #10b981; border: 1px solid rgba(16,185,129,0.3); border-left-width: 4px; }
        .toast-error   { background: rgba(239,68,68,0.15);  border-left-color: #ef4444; border: 1px solid rgba(239,68,68,0.3);  border-left-width: 4px; }
        .toast-warning { background: rgba(245,158,11,0.15); border-left-color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); border-left-width: 4px; }
        .toast-info    { background: rgba(99,102,241,0.15); border-left-color: #6366f1; border: 1px solid rgba(99,102,241,0.3); border-left-width: 4px; }
        .toast-icon    { font-size: 1.2rem; flex-shrink: 0; }
        .toast-message { flex: 1; line-height: 1.4; }
        .toast-close   { background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 1rem; padding: 0; flex-shrink: 0; transition: color 0.2s; line-height: 1; }
        .toast-close:hover { color: #f1f5f9; }
        @keyframes toastIn  { from { opacity: 0; transform: translateX(60px) scale(0.9); } to { opacity: 1; transform: translateX(0) scale(1); } }
        @keyframes toastOut { from { opacity: 1; transform: translateX(0) scale(1); } to { opacity: 0; transform: translateX(60px) scale(0.9); } }
        @media (max-width: 480px) {
            #toast-container { top: 12px; right: 12px; left: 12px; }
            .toast { min-width: unset; max-width: 100%; }
        }
    `;
    document.head.appendChild(style);

    function getContainer() {
        let container = document.getElementById('toast-container');
        if (!container) {
            container    = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };

    window.showToast = function (message, type = 'info', duration = 3500) {
        const container = getContainer();
        const toast     = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type] || 'ℹ️'}</span>
            <span class="toast-message">${message}</span>
            <button class="toast-close" aria-label="Close">✕</button>`;

        container.appendChild(toast);

        toast.querySelector('.toast-close').addEventListener('click', () => dismissToast(toast));

        const timer = setTimeout(() => dismissToast(toast), duration);
        toast.addEventListener('mouseenter', () => clearTimeout(timer));
        toast.addEventListener('mouseleave', () => setTimeout(() => dismissToast(toast), 1500));
    };

    function dismissToast(toast) {
        if (toast.classList.contains('hiding')) return;
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    }

    window.showError   = function (message) { showToast(message, 'error'); };
    window.showSuccess = function (message) { showToast(message, 'success'); };
})();
