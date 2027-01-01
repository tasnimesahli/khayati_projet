import 'preline';
// Dark mode: persisted in localStorage for guests; user preference arrives with accounts (Stage 2).
const applyTheme = () => {
    const stored = localStorage.getItem('khayati-theme');
    const dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.classList.toggle('dark', dark);
};
applyTheme();
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('khayati-theme', dark ? 'dark' : 'light');
        });
    });
});
