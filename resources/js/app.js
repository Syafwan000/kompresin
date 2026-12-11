const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

const applyTheme = () => {
    const theme = localStorage.theme;

    document.documentElement.classList.toggle(
        'dark',
        theme === 'dark' || (theme !== 'light' && prefersDark.matches),
    );
};

applyTheme();
document.addEventListener('livewire:navigated', applyTheme);
prefersDark.addEventListener('change', applyTheme);

window.setTheme = (theme) => {
    if (theme === 'system') {
        localStorage.removeItem('theme');
    } else {
        localStorage.theme = theme;
    }

    applyTheme();
};
