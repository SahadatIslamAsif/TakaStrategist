document.addEventListener('DOMContentLoaded', function () {
    const sendBtn = document.getElementById('sendBtn');
    if (sendBtn) sendBtn.addEventListener('click', handleContactSubmit);
});

async function handleContactSubmit() {
    const nameInput    = document.getElementById('contactName');
    const emailInput   = document.getElementById('contactEmail');
    const messageInput = document.getElementById('contactMessage');
    const resultDiv    = document.getElementById('contactResult');

    if (!nameInput || !emailInput || !messageInput || !resultDiv) {
        alert('Form elements not found');
        return;
    }

    const name    = nameInput.value.trim();
    const email   = emailInput.value.trim();
    const message = messageInput.value.trim();

    if (!name || !email || !message) {
        resultDiv.style.color = '#f97316';
        resultDiv.textContent = 'Please fill all fields before sending.';
        return;
    }

    if (name.length < 2) {
        resultDiv.style.color = '#f97316';
        resultDiv.textContent = 'Name must be at least 2 characters long.';
        return;
    }

    if (!isValidEmail(email)) {
        resultDiv.style.color = '#f97316';
        resultDiv.textContent = 'Please enter a valid email address.';
        return;
    }

    if (message.length < 10) {
        resultDiv.style.color = '#f97316';
        resultDiv.textContent = 'Message must be at least 10 characters long.';
        return;
    }

    resultDiv.style.color = '#3b82f6';
    resultDiv.textContent = 'Sending message...';

    const result = await submitContactMessage({ name, email, message });

    if (result.success) {
        resultDiv.style.color = '#10b981';
        resultDiv.textContent = result.message;
        document.getElementById('contactForm').reset();
    } else {
        resultDiv.style.color = '#ef4444';
        resultDiv.textContent = result.message || 'Failed to send message. Please try again.';
    }
}
