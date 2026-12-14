/**
 * JavaScript Vanilla — Mejoras de UX compatibles con SSR y CSP estricta.
 *
 * Toda validación crítica y autorización se ejecuta en el servidor PHP.
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Autocompletado visual de monto al seleccionar tipo de membresía
    var membershipTypeSelect = document.getElementById('membership_type_id');
    var amountInput = document.getElementById('amount');

    if (membershipTypeSelect && amountInput) {
        membershipTypeSelect.addEventListener('change', function () {
            var selectedOption = membershipTypeSelect.options[membershipTypeSelect.selectedIndex];
            var price = selectedOption ? selectedOption.getAttribute('data-price') : null;

            if (price && !amountInput.value) {
                amountInput.value = parseFloat(price).toFixed(2);
            }
        });
    }

    // 2. Confirmación no intrusiva (sin onclick inline, compatible con CSP)
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || '¿Confirmas esta operación?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 3. Mostrar / ocultar contraseña accesible (aria-pressed)
    var toggleButtons = document.querySelectorAll('[data-toggle-password]');
    toggleButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var targetId = button.getAttribute('data-toggle-password');
            if (!targetId) {
                return;
            }
            var input = document.getElementById(targetId);
            if (!input) {
                return;
            }
            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            button.textContent = isPassword ? 'Ocultar' : 'Mostrar';
        });
    });

    // 4. Auto-ocultar alertas de éxito/info tras 6 segundos (conserva alertas de error/warning)
    var transientAlerts = document.querySelectorAll('.alert-success, .alert-info');
    transientAlerts.forEach(function (alertEl) {
        window.setTimeout(function () {
            alertEl.style.transition = 'opacity 0.5s';
            alertEl.style.opacity = '0';
            window.setTimeout(function () {
                alertEl.remove();
            }, 500);
        }, 6000);
    });
});
