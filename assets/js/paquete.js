/* ===== BoliviaXplore · Detalle de paquete y reserva ===== */

// Menú móvil del nav
document.getElementById('navToggle')?.addEventListener('click', () => {
  document.getElementById('navLinks')?.classList.toggle('abierto');
});

// ===== Galería / Lightbox =====
const lightbox = document.getElementById('lightbox');
let fotoActual = 0;

function mostrarFoto(i) {
  if (typeof FOTOS === 'undefined' || !FOTOS.length) return;
  fotoActual = (i + FOTOS.length) % FOTOS.length;
  document.getElementById('lbImg').src = FOTOS[fotoActual];
  document.getElementById('lbContador').textContent = (fotoActual + 1) + ' / ' + FOTOS.length;
}
function abrirGaleria(i) {
  if (!lightbox) return;
  mostrarFoto(i);
  lightbox.classList.add('activo');
  document.body.style.overflow = 'hidden';
}
function cerrarGaleria() {
  lightbox?.classList.remove('activo');
  document.body.style.overflow = '';
}
function navGaleria(d) { mostrarFoto(fotoActual + d); }

if (lightbox) {
  lightbox.addEventListener('click', (e) => { if (e.target === lightbox) cerrarGaleria(); });
  document.addEventListener('keydown', (e) => {
    if (!lightbox.classList.contains('activo')) return;
    if (e.key === 'Escape') cerrarGaleria();
    if (e.key === 'ArrowRight') navGaleria(1);
    if (e.key === 'ArrowLeft') navGaleria(-1);
  });
  // Deslizar en móvil
  let x0 = null;
  lightbox.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  lightbox.addEventListener('touchend', (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) navGaleria(dx < 0 ? 1 : -1);
    x0 = null;
  });
}

// ===== Carrusel de galería =====
const track = document.getElementById('carruselTrack');
if (track) {
  const slides = [...track.children];
  const dotsCont = document.getElementById('carruselDots');

  if (dotsCont) {
    slides.forEach((_, i) => {
      const b = document.createElement('button');
      if (i === 0) b.classList.add('activo');
      b.setAttribute('aria-label', 'Ir a la foto ' + (i + 1));
      b.addEventListener('click', () => track.scrollTo({ left: i * track.clientWidth, behavior: 'smooth' }));
      dotsCont.appendChild(b);
    });
  }
  const dots = dotsCont ? [...dotsCont.children] : [];

  function actualizar() {
    const idx = Math.round(track.scrollLeft / track.clientWidth);
    dots.forEach((d, i) => d.classList.toggle('activo', i === idx));
  }
  track.addEventListener('scroll', () => requestAnimationFrame(actualizar), { passive: true });

  document.getElementById('carrIzq')?.addEventListener('click', () =>
    track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' }));
  document.getElementById('carrDer')?.addEventListener('click', () =>
    track.scrollBy({ left: track.clientWidth, behavior: 'smooth' }));
}

const form = document.getElementById('formReserva');
if (form) {
  const precioAdulto = parseFloat(form.dataset.precioAdulto) || 0;
  const precioNino   = parseFloat(form.dataset.precioNino) || 0;
  const moneda       = form.dataset.moneda || 'BOB';

  const numAdultos = document.getElementById('numAdultos');
  const numNinos   = document.getElementById('numNinos');
  const bloqueAcomp = document.getElementById('bloqueAcomp');
  const cont = document.getElementById('acompContenedor');
  const tpl = document.getElementById('tplAlmuerzo');

  const fmt = (n) => moneda + ' ' + Math.round(n).toLocaleString('de-DE');

  // Construye una fila de acompañante
  function crearFila(etiqueta, tipo, valorNombre = '', valorAlmuerzo = '') {
    const fila = document.createElement('div');
    fila.className = 'acomp-fila';

    const lbl = document.createElement('span');
    lbl.className = 'acomp-lbl';
    lbl.textContent = etiqueta;

    const inpNombre = document.createElement('input');
    inpNombre.type = 'text';
    inpNombre.name = 'acomp_nombre[]';
    inpNombre.placeholder = 'Nombre completo';
    inpNombre.required = true;
    inpNombre.value = valorNombre;

    const inpTipo = document.createElement('input');
    inpTipo.type = 'hidden';
    inpTipo.name = 'acomp_tipo[]';
    inpTipo.value = tipo;

    fila.appendChild(lbl);
    fila.appendChild(inpNombre);
    fila.appendChild(inpTipo);

    // Almuerzo (si el paquete tiene menú)
    if (tpl) {
      const sel = tpl.content.firstElementChild.cloneNode(true);
      sel.name = 'acomp_almuerzo[]';
      if (valorAlmuerzo) sel.value = valorAlmuerzo;
      fila.appendChild(sel);
    }
    return fila;
  }

  function regenerarAcompanantes() {
    const ad = Math.max(1, parseInt(numAdultos.value) || 1);
    const ni = Math.max(0, parseInt(numNinos.value) || 0);

    // Preservar lo ya escrito
    const prevNombres = [...cont.querySelectorAll('input[name="acomp_nombre[]"]')].map(i => i.value);
    const prevAlmuerzos = [...cont.querySelectorAll('.acomp-almuerzo')].map(s => s.value);

    cont.innerHTML = '';
    let idx = 0;
    // Adultos acompañantes (el titular es el adulto #1)
    for (let i = 2; i <= ad; i++) {
      cont.appendChild(crearFila('Adulto ' + i, 'adulto', prevNombres[idx] || '', prevAlmuerzos[idx] || ''));
      idx++;
    }
    // Niños
    for (let i = 1; i <= ni; i++) {
      cont.appendChild(crearFila('Niño ' + i, 'nino', prevNombres[idx] || '', prevAlmuerzos[idx] || ''));
      idx++;
    }
    bloqueAcomp.style.display = (ad - 1 + ni) > 0 ? '' : 'none';
  }

  function actualizarCotizacion() {
    const ad = Math.max(1, parseInt(numAdultos.value) || 1);
    const ni = Math.max(0, parseInt(numNinos.value) || 0);
    const totalAd = ad * precioAdulto;
    const totalNi = ni * precioNino;
    const total = totalAd + totalNi;
    const reserva = total * 0.35;

    document.getElementById('cotNumAd').textContent = ad;
    document.getElementById('cotAdultos').textContent = fmt(totalAd);
    document.getElementById('cotNumNi').textContent = ni;
    document.getElementById('cotNinos').textContent = fmt(totalNi);
    document.getElementById('cotFilaNinos').style.display = ni > 0 ? '' : 'none';
    document.getElementById('cotTotal').textContent = fmt(total);
    document.getElementById('cotReserva').textContent = fmt(reserva);
  }

  function actualizarTodo() {
    regenerarAcompanantes();
    actualizarCotizacion();
  }

  numAdultos.addEventListener('input', actualizarTodo);
  numNinos.addEventListener('input', actualizarTodo);
  actualizarTodo();
}
