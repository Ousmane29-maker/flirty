document.getElementById('save-btn').addEventListener('click', async function () {
    const payload = {
        notifMatch:   document.getElementById('notifMatch').checked,
        notifMessage: document.getElementById('notifMessage').checked,
        notifLike:    document.getElementById('notifLike').checked,
    };

    try {
        const res = await fetch('/api/notifications/settings', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        if (res.ok) {
            const toast = document.getElementById('save-toast');
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2500);
        }
    } catch (_) {}
});
