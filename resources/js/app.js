import './bootstrap';

const menuToggle = document.querySelector('[data-menu-toggle]');
const navigation = document.querySelector('[data-nav]');

menuToggle?.addEventListener('click', () => {
    const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!expanded));
    navigation?.classList.toggle('is-open', !expanded);
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        button.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyikan';
    });
});

const loanForm = document.querySelector('[data-loan-form]');
if (loanForm) {
    const equipment = loanForm.querySelector('[data-equipment-select]');
    const quantity = loanForm.querySelector('[data-availability-input]');
    const startDate = loanForm.querySelector('[data-start-date]');
    const endDate = loanForm.querySelector('[data-end-date]');
    const message = loanForm.querySelector('[data-availability-message]');
    let activeRequest;
    let debounceTimer;

    const checkAvailability = async () => {
        if (startDate.value) {
            endDate.min = startDate.value;
            if (endDate.value && endDate.value < startDate.value) endDate.value = startDate.value;
        }

        if (!equipment.value || !startDate.value || !endDate.value || !quantity.value) {
            message.textContent = 'Pilih alat dan tanggal untuk melihat ketersediaan stok.';
            message.style.background = '#f1f7ff';
            message.style.color = '#315b88';
            return;
        }

        activeRequest?.abort();
        activeRequest = new AbortController();
        message.textContent = 'Memeriksa ketersediaan stok...';
        const params = new URLSearchParams({
            start_date: startDate.value,
            end_date: endDate.value,
            quantity: quantity.value,
        });

        try {
            const response = await fetch(
                `${loanForm.dataset.equipmentBase}/${encodeURIComponent(equipment.value)}/availability?${params}`,
                { headers: { Accept: 'application/json' }, signal: activeRequest.signal },
            );
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Ketersediaan belum dapat diperiksa.');
            }

            const available = result.data.availability;
            message.textContent = available.is_available
                ? `Tersedia ${available.available_stock} dari ${available.total_stock} unit pada tanggal tersebut.`
                : `Stok tidak mencukupi. Tersedia ${available.available_stock} dari ${available.total_stock} unit pada tanggal tersebut.`;
            message.style.background = available.is_available ? '#e9f8f0' : '#fff0ee';
            message.style.color = available.is_available ? '#17764d' : '#a53832';
        } catch (error) {
            if (error.name === 'AbortError') return;
            message.textContent = error.message || 'Ketersediaan tidak dapat diperiksa. Coba lagi.';
            message.style.background = '#fff0ee';
            message.style.color = '#a53832';
        }
    };

    const scheduleAvailabilityCheck = (delay = 0) => {
        clearTimeout(debounceTimer);
        if (delay > 0) {
            debounceTimer = setTimeout(checkAvailability, delay);
            return;
        }
        checkAvailability();
    };

    [equipment, quantity, startDate, endDate].forEach((field) => {
        field.addEventListener('change', () => scheduleAvailabilityCheck(0));
        if (field === quantity) {
            field.addEventListener('input', () => scheduleAvailabilityCheck(180));
        }
    });
    checkAvailability();
}
