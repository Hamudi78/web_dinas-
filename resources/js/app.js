import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const formatRupiahInput = (value) => {
    const digits = String(value).replace(/\D/g, '');

    return digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
};

document.querySelectorAll('[data-rupiah]').forEach((input) => {
    if (input.value) {
        input.value = formatRupiahInput(input.value);
    }

    input.addEventListener('input', () => {
        input.value = formatRupiahInput(input.value);
    });
});
