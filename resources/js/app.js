const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

const applyTheme = (theme = window.__theme ?? 'system') => {
    window.__theme = theme;

    document.documentElement.classList.toggle(
        'dark',
        theme === 'dark' || (theme !== 'light' && prefersDark.matches),
    );
};

// Load, Change Page and Change System Theme
applyTheme();
document.addEventListener('livewire:navigated', () => applyTheme());
prefersDark.addEventListener('change', () => applyTheme());

window.setTheme = (theme) => {
    applyTheme(theme);
};
