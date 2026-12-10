(() => {
    const protectedPage = document.body.dataset.adminProtected === 'true';
    if (protectedPage) {
        document.body.classList.add('admin-auth-pending');
    }

    fetch('adminStatus.php', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Admin status request failed (${response.status}).`);
            }
            return response.json();
        })
        .then(({ isAdmin }) => {
            if (protectedPage && isAdmin !== true) {
                window.location.replace('access.html');
                return;
            }

            document.querySelectorAll('header.site-header nav a[href="admin.html"]').forEach((link) => {
                if (isAdmin !== true) {
                    link.remove();
                }
            });

            if (isAdmin === true) {
                document.querySelectorAll('header.site-header nav').forEach((nav) => {
                    if (!nav.querySelector('a[href="admin.html"]')) {
                        const link = document.createElement('a');
                        link.href = 'admin.html';
                        link.textContent = 'Admin Dashboard';
                        nav.append(link);
                    }
                });
            }

            if (protectedPage) {
                document.body.classList.remove('admin-auth-pending');
            }
        })
        .catch((error) => {
            console.error('Unable to verify administrator access.', error);
            if (protectedPage) {
                window.location.replace('access.html');
            }
        });
})();
