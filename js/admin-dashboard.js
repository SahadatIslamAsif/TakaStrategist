document.addEventListener('DOMContentLoaded', async function () {
    const isAuth = await requireAdminAuth();
    if (!isAuth) return;

    await loadAdminStats();
    await loadUsers();

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    document.querySelectorAll('.admin-nav-link').forEach(link => {
        link.addEventListener('click', () => switchTab(link.dataset.tab));
    });

    const logoutBtn = document.querySelector('[data-action="logout"]');
    if (logoutBtn) logoutBtn.addEventListener('click', adminLogout);
});

async function requireAdminAuth() {
    try {
        const response = await fetch(`${API_BASE}/check-auth?type=admin`);
        const data     = await response.json();
        if (!data.authenticated || data.type !== 'admin') {
            window.location.href = '/TakaStrategist/admin/login';
            return false;
        }
        return true;
    } catch (error) {
        console.error('Admin auth check error:', error);
        window.location.href = '/TakaStrategist/admin/login';
        return false;
    }
}

function adminLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '/TakaStrategist/api/admin/logout';
    }
}

async function loadAdminStats() {
    const [usersResult, messagesResult] = await Promise.all([
        apiGet('admin/users'),
        apiGet('admin/messages'),
    ]);

    if (usersResult.success) {
        const el = document.getElementById('totalUsers');
        if (el) el.textContent = usersResult.total_users ?? usersResult.users.length;
    }

    if (messagesResult.success) {
        const el = document.getElementById('totalMessages');
        if (el) el.textContent = messagesResult.total_messages ?? messagesResult.messages.length;
    }
}

function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.admin-nav-link').forEach(link => {
        link.classList.toggle('active', link.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.toggle('active', content.id === tabName);
    });

    if (tabName === 'users')    loadUsers();
    if (tabName === 'messages') loadMessages();
}

async function loadUsers() {
    const container = document.getElementById('usersTableBody');
    if (!container) return;

    container.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--text-muted);">Loading...</td></tr>';

    const result = await apiGet('admin/users');

    if (!result.success) {
        container.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--danger);">Failed to load users</td></tr>`;
        return;
    }

    if (!result.users || !result.users.length) {
        container.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">No users found</td></tr>`;
        return;
    }

    container.innerHTML = result.users.map(user => `
        <tr>
            <td>${user.email}</td>
            <td>${user.full_name || '—'}</td>
            <td><span class="badge badge-${user.status === 'active' ? 'income' : 'expense'}">${user.status}</span></td>
            <td>${new Date(user.created_at).toLocaleDateString()}</td>
            <td><button class="delete-btn" onclick="deleteUser(${user.id}, '${user.email}')">Delete</button></td>
        </tr>`
    ).join('');
}

async function loadMessages() {
    const container = document.getElementById('messagesTableBody');
    if (!container) return;

    container.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--text-muted);">Loading...</td></tr>';

    const result = await apiGet('admin/messages');

    if (!result.success) {
        container.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--danger);">Failed to load messages</td></tr>`;
        return;
    }

    if (!result.messages || !result.messages.length) {
        container.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">No messages found</td></tr>`;
        return;
    }

    container.innerHTML = result.messages.map(msg => `
        <tr>
            <td>${msg.name}</td>
            <td>${msg.email}</td>
            <td class="message-preview" title="${msg.message}">${msg.message}</td>
            <td>${new Date(msg.created_at).toLocaleDateString()}</td>
            <td><button class="delete-btn" onclick="deleteMessage(${msg.id})">Delete</button></td>
        </tr>`
    ).join('');
}

async function deleteUser(userId, email) {
    if (!confirm(`Are you sure you want to delete user: ${email}?`)) return;

    const result = await apiDelete('admin/delete-user', { id: userId });

    if (result.success) {
        showSuccess('User deleted successfully');
        await loadAdminStats();
        await loadUsers();
    } else {
        showError(result.message || 'Failed to delete user');
    }
}

async function deleteMessage(messageId) {
    if (!confirm('Are you sure you want to delete this message?')) return;

    const result = await apiDelete('admin/delete-message', { id: messageId });

    if (result.success) {
        showSuccess('Message deleted successfully');
        await loadAdminStats();
        await loadMessages();
    } else {
        showError(result.message || 'Failed to delete message');
    }
}

window.deleteUser    = deleteUser;
window.deleteMessage = deleteMessage;
window.adminLogout   = adminLogout;
window.switchTab     = switchTab;
