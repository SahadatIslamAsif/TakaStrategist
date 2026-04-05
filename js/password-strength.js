// Shared password strength validator used across all forms.
window.validatePasswordStrength = function (password) {
    const checks = {
        length:    password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number:    /[0-9]/.test(password),
        special:   /[!@#$%^&*()\-_=+\[\]{};:'",.<>?\/\\|]/.test(password),
    };

    const isStrong = Object.values(checks).every(Boolean);
    const missing  = [];

    if (!checks.length)    missing.push('at least 8 characters');
    if (!checks.uppercase) missing.push('an uppercase letter (A-Z)');
    if (!checks.lowercase) missing.push('a lowercase letter (a-z)');
    if (!checks.number)    missing.push('a number (0-9)');
    if (!checks.special)   missing.push('a special character (!@#$ etc.)');

    const score   = Object.values(checks).filter(Boolean).length;
    const message = missing.length
        ? 'Password must include: ' + missing.join(', ')
        : 'Password is strong';

    return { ...checks, isStrong, score, message };
};

window.attachStrengthIndicator = function (inputId, containerId) {
    const input     = document.getElementById(inputId);
    const container = document.getElementById(containerId);
    if (!input || !container) return;

    container.innerHTML = `
        <div style="margin-top: 8px;">
            <div style="display:flex; gap:4px; margin-bottom:5px;">
                <div class="str-seg" style="flex:1;height:4px;border-radius:2px;background:#334155;transition:background 0.3s;"></div>
                <div class="str-seg" style="flex:1;height:4px;border-radius:2px;background:#334155;transition:background 0.3s;"></div>
                <div class="str-seg" style="flex:1;height:4px;border-radius:2px;background:#334155;transition:background 0.3s;"></div>
                <div class="str-seg" style="flex:1;height:4px;border-radius:2px;background:#334155;transition:background 0.3s;"></div>
                <div class="str-seg" style="flex:1;height:4px;border-radius:2px;background:#334155;transition:background 0.3s;"></div>
            </div>
            <div class="str-label" style="font-size:0.8rem;color:#64748b;min-height:16px;"></div>
        </div>`;

    const segs   = container.querySelectorAll('.str-seg');
    const label  = container.querySelector('.str-label');
    const colors = ['#ef4444', '#f59e0b', '#eab308', '#84cc16', '#10b981'];
    const labels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];

    input.addEventListener('input', function () {
        const result = validatePasswordStrength(input.value);
        const score  = input.value.length === 0 ? 0 : result.score;

        segs.forEach((seg, i) => {
            seg.style.background = i < score ? colors[score - 1] : '#334155';
        });

        label.textContent = input.value.length ? labels[score - 1] : '';
        label.style.color = score > 0 ? colors[score - 1] : '#64748b';
    });
};
