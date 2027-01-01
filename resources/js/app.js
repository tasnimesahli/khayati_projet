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
            const meta = document.querySelector('meta[name="theme-url"]');
            const token = document.querySelector('meta[name="csrf-token"]');
            if (meta && token) fetch(meta.content, {method:'POST', headers:{'X-CSRF-TOKEN':token.content,'Content-Type':'application/x-www-form-urlencoded'}, body:'theme='+(dark?'dark':'light')});
        });
    });
});

// Register role toggle: show tailor/client fields
document.addEventListener('DOMContentLoaded', () => {
  const radios = document.querySelectorAll('input[name="role"]');
  const sync = () => { const v = document.querySelector('input[name="role"]:checked')?.value;
    document.querySelectorAll('[data-role-fields]').forEach(el => el.classList.toggle('hidden', el.dataset.roleFields !== v)); };
  radios.forEach(r => r.addEventListener('change', sync)); sync();
});
