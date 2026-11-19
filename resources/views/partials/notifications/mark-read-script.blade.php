{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/partials/notifications/mark-read-script.blade.php
Blade view name in PHP: view('partials.notifications.mark-read-script')
Opened or included by:
  resources/views/admin/notifications.blade.php
  resources/views/guard/notifications.blade.php
  resources/views/user/notifications.blade.php
  resources/views/vpaf/notifications.blade.php


How to follow this screen
This is the HTML for view('partials.notifications.mark-read-script'). It is not a PHP class.
Opened by resources/views/admin/notifications.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
<script>
(() => {
    const badge = document.getElementById('notification-badge');

    const updateBadge = (count) => {
        if (!badge) return;
        const n = Math.max(0, Number(count) || 0);
        badge.dataset.notificationCount = String(n);
        if (n < 1) {
            badge.classList.add('hidden');
            badge.textContent = '0';
            return;
        }
        badge.classList.remove('hidden');
        badge.textContent = n > 9 ? '9+' : String(n);
    };

    const updateSummary = (count) => {
        const summary = document.getElementById('notification-unread-summary');
        if (!summary) return;
        const n = Math.max(0, Number(count) || 0);
        summary.innerHTML = n > 0
            ? `<span class="font-medium text-blue-700">${n} unread</span>`
            : "You're all caught up.";
    };

    const markRowRead = (form) => {
        const row = form.closest('[data-notification-row]');
        if (!row) return;
        row.classList.remove('border-l-4', 'border-l-blue-600', 'bg-blue-50/50');
        form.remove();
    };

    document.querySelectorAll('form[data-notification-action]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')?.value || '',
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Request failed');
                }

                const data = await response.json();
                updateBadge(data.unread_count);
                updateSummary(data.unread_count);

                if (form.action.includes('mark_all_read')) {
                    window.location.reload();
                    return;
                } else if (form.action.includes('mark_read')) {
                    markRowRead(form);
                } else {
                    window.location.reload();
                    return;
                }
            } catch (error) {
                form.submit();
            } finally {
                if (submitBtn && !form.action.includes('mark_all_read')) {
                    submitBtn.disabled = false;
                }
            }
        });
    });
})();
</script>
