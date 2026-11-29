/* BookManager · interacciones de la interfaz */
(() => {
    'use strict';

    const confirmModalElement = document.getElementById('confirmModal');
    const confirmButton = document.getElementById('confirmModalOk');
    const confirmMessage = document.getElementById('confirmModalMessage');
    let pendingForm = null;

    if (confirmModalElement && confirmButton) {
        const confirmModal = new bootstrap.Modal(confirmModalElement);

        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                if (confirmMessage) {
                    confirmMessage.textContent = form.dataset.confirm || '¿Deseas eliminar este registro? Esta acción no se puede deshacer.';
                }

                confirmModal.show();
            });
        });

        confirmButton.addEventListener('click', () => {
            if (!pendingForm) {
                return;
            }

            pendingForm.dataset.confirmed = 'true';
            confirmModal.hide();
            pendingForm.requestSubmit();
        });

        confirmModalElement.addEventListener('hidden.bs.modal', () => {
            if (pendingForm) {
                delete pendingForm.dataset.confirmed;
            }
            pendingForm = null;
        });
    }

    document.querySelectorAll('[data-auto-submit]').forEach((field) => {
        field.addEventListener('change', () => {
            if (field.form) {
                field.form.requestSubmit();
            }
        });
    });

    document.querySelectorAll('.alert-dismissible').forEach((alert) => {
        window.setTimeout(() => {
            if (document.body.contains(alert)) {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 7000);
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new bootstrap.Tooltip(element);
    });

    const sidebar = document.getElementById('appSidebar');
    if (sidebar) {
        sidebar.querySelectorAll('a.sidebar-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    const instance = bootstrap.Offcanvas.getInstance(sidebar);
                    if (instance) {
                        instance.hide();
                    }
                }
            });
        });
    }

    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                window.setTimeout(() => {
                    submitButton.disabled = true;
                    submitButton.classList.add('disabled');
                }, 10);
            }
        });
    });
})();
