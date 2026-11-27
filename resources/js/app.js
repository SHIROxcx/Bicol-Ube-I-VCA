// Small page behaviour. Livewire brings its own Alpine, so none is loaded here.

// Mobile menu
const toggle = document.querySelector('[data-menu-toggle]');
const sidebar = document.getElementById('sidebar');
const backdrop = document.querySelector('[data-menu-backdrop]');
function setMenu(open) {
    sidebar.classList.toggle('-translate-x-full', !open);
    backdrop.classList.toggle('hidden', !open);
    toggle.setAttribute('aria-expanded', String(open));
}
toggle?.addEventListener('click', () => setMenu(sidebar.classList.contains('-translate-x-full')));
backdrop?.addEventListener('click', () => setMenu(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && toggle && setMenu(false));

// Ask before an action that is hard to undo
document.addEventListener('submit', (e) => {
    const question = e.target.dataset.confirm;
    if (question && !window.confirm(question)) e.preventDefault();
});

// Sign-in page: show the user ID of the chosen office
const office = document.querySelector('[data-user-id-source]');
office?.addEventListener('change', () => (document.getElementById('user-id').value = office.value));
document.querySelectorAll('[data-pick-office]').forEach((chip) => {
    chip.addEventListener('click', () => {
        office.value = chip.dataset.pickOffice;
        office.dispatchEvent(new Event('change'));
        document.getElementById('password').focus();
    });
});

// Copy buttons
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const source = document.getElementById(button.dataset.copy);
        try {
            await navigator.clipboard.writeText(source.value);
        } catch {
            // The clipboard API needs HTTPS or localhost; fall back on plain HTTP.
            source.select();
            if (!document.execCommand('copy')) return;
        }
        const label = button.textContent;
        button.textContent = 'Copied ✓';
        setTimeout(() => (button.textContent = label), 2000);
    });
});
