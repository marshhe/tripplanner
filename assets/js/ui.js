/**
 * Utilitats de la capa de presentació: plantilles segures, avisos,
 * diàlegs de confirmació, formularis i formats.
 */

// ---------------------------------------------------------------------
// Plantilles HTML segures (prevenció d'XSS)
// Tot valor interpolat s'escapa, excepte el que es marca amb segur().
// ---------------------------------------------------------------------
const MARCA_SEGUR = Symbol('segur');

export function escapa(valor) {
  return String(valor ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

export function segur(html) {
  return { [MARCA_SEGUR]: true, html: String(html) };
}

function aText(valor) {
  if (valor === null || valor === undefined || valor === false) return '';
  if (Array.isArray(valor)) return valor.map(aText).join('');
  if (typeof valor === 'object' && valor[MARCA_SEGUR]) return valor.html;
  return escapa(valor);
}

export function html(trossos, ...valors) {
  let sortida = trossos[0];
  valors.forEach((v, i) => { sortida += aText(v) + trossos[i + 1]; });
  return segur(sortida);
}

export function pinta(element, plantilla) {
  element.innerHTML = plantilla.html;
}

// ---------------------------------------------------------------------
// Formats (català)
// ---------------------------------------------------------------------
const fmtData = new Intl.DateTimeFormat('ca-ES', { day: 'numeric', month: 'short', year: 'numeric' });
const fmtDataCurta = new Intl.DateTimeFormat('ca-ES', { day: 'numeric', month: 'short' });
const fmtDiaSetmana = new Intl.DateTimeFormat('ca-ES', { weekday: 'short', day: 'numeric', month: 'short' });
const fmtEuros = new Intl.NumberFormat('ca-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 });

export function data(iso) {
  return iso ? fmtData.format(new Date(iso + 'T12:00:00')) : '';
}

export function dataCurta(iso) {
  return iso ? fmtDataCurta.format(new Date(iso + 'T12:00:00')) : '';
}

export function diaSetmana(iso) {
  return iso ? fmtDiaSetmana.format(new Date(iso + 'T12:00:00')) : '';
}

export function interval(inici, fi) {
  if (inici === fi) return data(inici);
  const mateixAny = inici.slice(0, 4) === fi.slice(0, 4);
  return `${mateixAny ? dataCurta(inici) : data(inici)} – ${data(fi)}`;
}

export function euros(valor) {
  return fmtEuros.format(Number(valor) || 0);
}

export function plural(n, singular, plural) {
  return `${n} ${n === 1 ? singular : plural}`;
}

export function avui() {
  const d = new Date();
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

// ---------------------------------------------------------------------
// Avisos (toasts) accessibles
// ---------------------------------------------------------------------
export function avisa(missatge, tipus = 'exit') {
  const contenidor = document.getElementById('avisos');
  const el = document.createElement('div');
  el.className = `toast tp-toast tp-toast-${tipus}`;
  el.setAttribute('role', tipus === 'error' ? 'alert' : 'status');
  el.innerHTML = html`
    <div class="d-flex align-items-start gap-2">
      <span class="tp-toast-icona" aria-hidden="true">${tipus === 'error' ? '!' : '✓'}</span>
      <div class="toast-body flex-grow-1">${missatge}</div>
      <button type="button" class="btn-close me-2 mt-2" data-bs-dismiss="toast" aria-label="Tanca l'avís"></button>
    </div>`.html;
  contenidor.appendChild(el);
  const toast = window.bootstrap.Toast.getOrCreateInstance(el, { delay: tipus === 'error' ? 7000 : 4000 });
  el.addEventListener('hidden.bs.toast', () => el.remove());
  toast.show();
}

// ---------------------------------------------------------------------
// Diàleg de confirmació (abans d'eliminar)
// ---------------------------------------------------------------------
export function confirma({ titol, text, boto = 'Elimina' }) {
  return new Promise((resol) => {
    const modalEl = document.getElementById('dialeg-confirmacio');
    const accepta = document.getElementById('dialeg-accepta');
    document.getElementById('dialeg-titol').textContent = titol;
    document.getElementById('dialeg-text').textContent = text;
    accepta.textContent = boto;
    const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    let acceptat = false;
    const enAcceptar = () => { acceptat = true; modal.hide(); };
    accepta.addEventListener('click', enAcceptar, { once: true });
    modalEl.addEventListener('hidden.bs.modal', () => {
      accepta.removeEventListener('click', enAcceptar);
      resol(acceptat);
    }, { once: true });
    modalEl.addEventListener('shown.bs.modal', () => {
      modalEl.querySelector('[data-bs-dismiss="modal"].btn').focus();
    }, { once: true });
    modal.show();
  });
}

// ---------------------------------------------------------------------
// Formularis
// ---------------------------------------------------------------------
export function dadesFormulari(form) {
  return Object.fromEntries(new FormData(form).entries());
}

export function netejaErrors(form) {
  form.querySelectorAll('.is-invalid').forEach((el) => {
    el.classList.remove('is-invalid');
    el.removeAttribute('aria-invalid');
  });
  form.querySelectorAll('.invalid-feedback[data-camp]').forEach((el) => { el.textContent = ''; });
  form.querySelector('.tp-error-form')?.setAttribute('hidden', '');
}

/** Mostra els errors per camp que retorna l'API i porta el focus al primer */
export function mostraErrors(form, errors = {}, missatgeGeneral = '') {
  netejaErrors(form);
  let primer = null;
  for (const [camp, missatge] of Object.entries(errors)) {
    const input = form.elements.namedItem(camp);
    const feedback = form.querySelector(`.invalid-feedback[data-camp="${CSS.escape(camp)}"]`);
    if (input instanceof HTMLElement) {
      input.classList.add('is-invalid');
      input.setAttribute('aria-invalid', 'true');
      primer ??= input;
    }
    if (feedback) feedback.textContent = missatge;
  }
  const general = form.querySelector('.tp-error-form');
  if (general && missatgeGeneral && !Object.keys(errors).length) {
    general.textContent = missatgeGeneral;
    general.removeAttribute('hidden');
  }
  primer?.focus();
}

/** Desactiva el botó d'enviament mentre dura la petició */
export async function ambBotoOcupat(boto, feina) {
  const textOriginal = boto.innerHTML;
  boto.disabled = true;
  boto.setAttribute('aria-busy', 'true');
  boto.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + escapa(boto.dataset.ocupat || 'Desant…');
  try {
    return await feina();
  } finally {
    boto.disabled = false;
    boto.removeAttribute('aria-busy');
    boto.innerHTML = textOriginal;
  }
}

/** Camp de formulari amb etiqueta, ajuda i espai per a l'error */
export function camp({ nom, etiqueta, tipus = 'text', valor = '', requerit = false, ajuda = '', atributs = '', sufix = '' }) {
  const idCamp = `camp-${nom}`;
  const idAjuda = ajuda ? `${idCamp}-ajuda` : '';
  const idError = `${idCamp}-error`;
  const descrit = [idAjuda, idError].filter(Boolean).join(' ');
  const control = tipus === 'textarea'
    ? html`<textarea class="form-control" id="${idCamp}" name="${nom}" rows="3" aria-describedby="${descrit}" ${segur(atributs)}>${valor}</textarea>`
    : html`<input class="form-control" type="${tipus}" id="${idCamp}" name="${nom}" value="${valor}" ${requerit ? segur('required') : ''} aria-describedby="${descrit}" ${segur(atributs)}>`;
  return html`
    <div class="tp-camp">
      <label class="form-label" for="${idCamp}">${etiqueta}${requerit ? html` <span class="tp-obligatori" aria-hidden="true">*</span>` : ''}</label>
      ${sufix ? html`<div class="input-group has-validation">${control}<span class="input-group-text">${sufix}</span><div class="invalid-feedback" id="${idError}" data-camp="${nom}"></div></div>` : html`${control}<div class="invalid-feedback" id="${idError}" data-camp="${nom}"></div>`}
      ${ajuda ? html`<div class="form-text" id="${idAjuda}">${ajuda}</div>` : ''}
    </div>`;
}

// ---------------------------------------------------------------------
// Icones (SVG en línia, decoratives)
// ---------------------------------------------------------------------
const ICONES = {
  landmark: '<path d="M4 20h16M6 17V10M10 17V10M14 17V10M18 17V10M3 10l9-6 9 6z"/>',
  museum: '<path d="M4 20h16M5 9h14M7 9v8M12 9v8M17 9v8M12 3l8 4H4z"/>',
  leaf: '<path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15M5 19l7-7"/>',
  food: '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M16 3c-2 1-3 4-3 7h3v11"/>',
  bed: '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5M7 12a1.5 1.5 0 1 0 0-.01"/>',
  train: '<rect x="6" y="3" width="12" height="13" rx="3"/><path d="M6 10h12M9 19l-2 2M15 19l2 2M9 13h.01M15 13h.01"/>',
  star: '<path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.5 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/>',
  pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
  amunt: '<path d="M6 15l6-6 6 6"/>',
  avall: '<path d="M6 9l6 6 6-6"/>',
  edita: '<path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/>',
  elimina: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
  calendari: '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
  cartera: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M16 12.5h2M3 9h18"/>',
  enrere: '<path d="M15 6l-6 6 6 6"/>',
  mes: '<path d="M12 5v14M5 12h14"/>',
  cerca: '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>',
};

export function icona(nom, classe = '') {
  return segur(`<svg class="tp-icona ${escapa(classe)}" viewBox="0 0 24 24" aria-hidden="true" focusable="false">${ICONES[nom] ?? ICONES.pin}</svg>`);
}
