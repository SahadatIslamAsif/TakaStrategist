// Real-time transaction search. Injects a search bar on the right side of the Recent Transactions heading.

(function () {

    function injectSearchBar() {
        const card = document.getElementById('transactionsCard');
        if (!card) return;

        const heading = card.querySelector('h3');
        if (!heading || document.getElementById('txSearchInput')) return;

        const wrapper = document.createElement('div');
        wrapper.id    = 'txSearchWrapper';
        wrapper.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px;';

        heading.parentNode.insertBefore(wrapper, heading);
        wrapper.appendChild(heading);
        heading.style.margin = '0';

        const searchBox = document.createElement('div');
        searchBox.style.cssText = 'position:relative;width:260px;flex-shrink:0;';
        searchBox.innerHTML = `
            <input type="text" id="txSearchInput" placeholder="Search transactions..." autocomplete="off"
                style="width:100%;padding:8px 36px 8px 14px;border:1px solid var(--bg-tertiary,#334155);border-radius:8px;
                background:var(--bg-input,#1e293b);color:var(--text-secondary,#cbd5e1);font-family:inherit;
                font-size:0.88rem;outline:none;transition:border-color 0.2s,box-shadow 0.2s;box-sizing:border-box;"/>
            <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:var(--text-muted,#64748b);font-size:0.85rem;pointer-events:none;">🔍</span>`;

        const countLabel = document.createElement('div');
        countLabel.id    = 'txSearchCount';
        countLabel.style.cssText = 'font-size:0.78rem;color:var(--text-muted,#64748b);text-align:right;margin-top:4px;min-height:14px;';

        const searchWrap = document.createElement('div');
        searchWrap.style.cssText = 'display:flex;flex-direction:column;flex-shrink:0;';
        searchWrap.appendChild(searchBox);
        searchWrap.appendChild(countLabel);
        wrapper.appendChild(searchWrap);

        const input = searchBox.querySelector('#txSearchInput');

        input.addEventListener('focus', () => {
            input.style.borderColor = 'var(--accent-primary,#6366f1)';
            input.style.boxShadow   = '0 0 0 3px rgba(99,102,241,0.15)';
        });
        input.addEventListener('blur', () => {
            input.style.borderColor = 'var(--bg-tertiary,#334155)';
            input.style.boxShadow   = 'none';
        });

        input.addEventListener('input', debounce(handleSearch, 300));
    }

    function debounce(fn, delay) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    function handleSearch() {
        const input      = document.getElementById('txSearchInput');
        const countLabel = document.getElementById('txSearchCount');
        const container  = document.getElementById('transactionsContainer');
        if (!input || !container) return;

        const query = input.value.toLowerCase().trim();
        const rows  = container.querySelectorAll('tbody tr:not(.tx-no-results)');
        if (!rows.length) return;

        let visible = 0;
        rows.forEach(row => {
            const match = !query || row.textContent.toLowerCase().includes(query);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (countLabel) {
            countLabel.textContent = query ? `${visible} result${visible !== 1 ? 's' : ''} found` : '';
            countLabel.style.color = (query && visible === 0) ? '#ef4444' : 'var(--text-muted,#64748b)';
        }

        let noRow = container.querySelector('.tx-no-results');
        if (visible === 0 && query) {
            if (!noRow) {
                const tbody = container.querySelector('tbody');
                if (tbody) {
                    noRow           = document.createElement('tr');
                    noRow.className = 'tx-no-results';
                    noRow.innerHTML = `<td colspan="5" style="text-align:center;padding:28px;color:var(--text-muted,#64748b);">
                        No transactions match "<strong style="color:var(--text-secondary,#cbd5e1)">${escapeHtml(query)}</strong>"
                    </td>`;
                    tbody.appendChild(noRow);
                }
            } else {
                noRow.style.display = '';
                const s = noRow.querySelector('strong');
                if (s) s.textContent = query;
            }
        } else if (noRow) {
            noRow.style.display = 'none';
        }
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    window.initTransactionSearch = function () {
        if (!document.getElementById('txSearchInput')) injectSearchBar();
        const input = document.getElementById('txSearchInput');
        const count = document.getElementById('txSearchCount');
        if (input) input.value   = '';
        if (count) count.textContent = '';
    };

    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(injectSearchBar, 800);
    });

})();
