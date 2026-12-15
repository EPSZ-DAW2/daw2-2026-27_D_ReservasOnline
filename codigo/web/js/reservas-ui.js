(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        // 1. Paginación configurable (10, 25, 50, 75, 100, todos)
        document.querySelectorAll('[data-ro-per-page]').forEach(function (select) {
            select.addEventListener('change', function () {
                var url = new URL(window.location.href);
                url.searchParams.set('perPage', select.value);
                url.searchParams.delete('page');
                window.location.href = url.toString();
            });
        });

        // 2. Auto-generación de slug en altas/ediciones G5
        document.querySelectorAll('[data-slug-source]').forEach(function (sourceInput) {
            var targetInput = document.querySelector(sourceInput.getAttribute('data-slug-source'));
            if (!targetInput) return;

            var manuallyEdited = targetInput.value.trim().length > 0;
            targetInput.addEventListener('input', function () {
                manuallyEdited = targetInput.value.trim().length > 0;
            });

            sourceInput.addEventListener('input', function () {
                if (manuallyEdited) return;
                targetInput.value = sourceInput.value
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .substring(0, 160);
            });
        });

        // 3. Validación interactiva de fechas en eventos
        var inicioInput = document.querySelector('#evento-fecha_inicio');
        var finInput = document.querySelector('#evento-fecha_fin');
        if (inicioInput && finInput) {
            var checkDates = function () {
                if (inicioInput.value && finInput.value && finInput.value < inicioInput.value) {
                    finInput.setCustomValidity('La fecha de fin debe ser posterior o igual a la de inicio.');
                } else {
                    finInput.setCustomValidity('');
                }
            };
            inicioInput.addEventListener('change', checkDates);
            finInput.addEventListener('change', checkDates);
        }
    });
})();
