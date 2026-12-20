import Alpine from 'alpinejs';
import { attendancePage } from './attendance.js';

window.Alpine = Alpine;
window.attendancePage = attendancePage;

import { navShell } from './nav-shell.js';
window.navShell = navShell;

Alpine.start();

document.documentElement.classList.add('js');

const items = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('is-visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.12 });
    items.forEach((el) => io.observe(el));
} else {
    items.forEach((el) => el.classList.add('is-visible'));
}