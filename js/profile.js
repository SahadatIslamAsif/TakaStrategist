document.addEventListener('DOMContentLoaded', async function () {
    const isAuth = await requireAuth();
    if (!isAuth) return;

    await loadUserProfile();
    initEventListeners();

    attachStrengthIndicator('newPassword', 'newPasswordStrength');
});

function initEventListeners() {
    const updateNameForm     = document.getElementById('updateNameForm');
    const changePasswordForm = document.getElementById('changePasswordForm');

    if (updateNameForm)     updateNameForm.addEventListener('submit',     handleUpdateName);
    if (changePasswordForm) changePasswordForm.addEventListener('submit', handleChangePassword);
}

async function loadUserProfile() {
    showLoading(true);
    const result = await getUserProfile();
    showLoading(false);

    if (result.success && result.user) {
        const user = result.user;

        const profileName  = document.getElementById('profileName');
        const profileEmail = document.getElementById('profileEmail');
        if (profileName)  profileName.textContent  = user.full_name || user.username;
        if (profileEmail) profileEmail.textContent = user.email;

        const detailName        = document.getElementById('detailName');
        const detailEmail       = document.getElementById('detailEmail');
        const detailMemberSince = document.getElementById('detailMemberSince');

        if (detailName)  detailName.textContent  = user.full_name || user.username;
        if (detailEmail) detailEmail.textContent = user.email;

        if (detailMemberSince && user.created_at) {
            detailMemberSince.textContent = new Date(user.created_at).toLocaleDateString('en-US', {
                year: 'numeric', month: 'long', day: 'numeric',
            });
        }
    } else {
        showError('Failed to load profile');
    }
}

async function handleUpdateName(e) {
    e.preventDefault();
    const newNameInput = document.getElementById('newName');
    if (!newNameInput) return;

    const newName = newNameInput.value.trim();

    if (!newName || newName.length < 2) {
        showError('Name must be at least 2 characters long');
        return;
    }

    showLoading(true);
    const result = await updateProfile({ full_name: newName });
    showLoading(false);

    if (result.success) {
        showSuccess('Name updated successfully!');
        await loadUserProfile();
        newNameInput.value = '';
    } else {
        showError(result.message || 'Failed to update name');
    }
}

async function handleChangePassword(e) {
    e.preventDefault();

    const currentPasswordInput    = document.getElementById('currentPassword');
    const newPasswordInput        = document.getElementById('newPassword');
    const confirmNewPasswordInput = document.getElementById('confirmNewPassword');

    if (!currentPasswordInput || !newPasswordInput || !confirmNewPasswordInput) return;

    const currentPassword = currentPasswordInput.value;
    const newPassword     = newPasswordInput.value;
    const confirmPassword = confirmNewPasswordInput.value;

    if (!currentPassword || !newPassword || !confirmPassword) {
        showError('Please fill in all password fields');
        return;
    }

    const strengthResult = validatePasswordStrength(newPassword);
    if (!strengthResult.isStrong) {
        showError(strengthResult.message);
        newPasswordInput.focus();
        return;
    }

    if (newPassword !== confirmPassword) {
        showError('New passwords do not match');
        confirmNewPasswordInput.focus();
        return;
    }

    if (newPassword === currentPassword) {
        showError('New password must be different from current password');
        newPasswordInput.focus();
        return;
    }

    showLoading(true);
    const result = await changePassword({
        current_password: currentPassword,
        new_password:     newPassword,
        confirm_password: confirmPassword,
    });
    showLoading(false);

    if (result.success) {
        showSuccess('Password changed successfully!');
        currentPasswordInput.value    = '';
        newPasswordInput.value        = '';
        confirmNewPasswordInput.value = '';
    } else {
        showError(result.message || 'Failed to change password');
    }
}
