/* ===== Bolivia Tours · JS público ===== */

// Navbar con scroll
const nav = document.getElementById('nav');
window.addEventListener('scroll', () => {
  nav.classList.toggle('scrolled', window.scrollY > 60);
});

// Menú móvil (desplegable compacto)
const navToggle = document.getElementById('navToggle');
const navLinks  = document.getElementById('navLinks');

function cerrarMenu() { navLinks?.classList.remove('abierto'); }
navToggle?.addEventListener('click', (e) => {
  e.stopPropagation();
  navLinks.classList.toggle('abierto');
});
// Cerrar al tocar fuera o al hacer scroll
document.addEventListener('click', (e) => {
  if (navLinks?.classList.contains('abierto') && !navLinks.contains(e.target) && e.target !== navToggle) cerrarMenu();
});
window.addEventListener('scroll', cerrarMenu);

// Animaciones reveal al hacer scroll
const observer = new IntersectionObserver((entries) => {
  entries.forEach(en => {
    if (en.isIntersecting) { en.target.classList.add('visible'); observer.unobserve(en.target); }
  });
}, { threshold: 0.12 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// ===== Filtro por departamento =====
const paqVacio = document.getElementById('paqVacio');
function filtrarDepto(depto) {
  const cards = document.querySelectorAll('.paquete-card');
  let visibles = 0;
  cards.forEach(card => {
    const ok = card.dataset.departamento === depto;
    card.style.display = ok ? '' : 'none';
    if (ok) visibles++;
  });
  if (paqVacio) paqVacio.style.display = visibles === 0 ? 'block' : 'none';
}
const deptoChips = document.querySelectorAll('.depto-chip:not(.bloqueado)');
deptoChips.forEach(chip => {
  chip.addEventListener('click', () => {
    deptoChips.forEach(c => c.classList.remove('activo'));
    chip.classList.add('activo');
    filtrarDepto(chip.dataset.depto);
  });
});
// Filtrado inicial según el departamento activo
const deptoActivo = document.querySelector('.depto-chip.activo');
if (deptoActivo) filtrarDepto(deptoActivo.dataset.depto);

// La reserva ahora se realiza en la página de detalle del paquete (paquete.php).
