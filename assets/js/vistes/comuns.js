/** Peces de presentació compartides entre vistes */
import { avui, html, icona, plural, segur } from '../ui.js';

/** Estat temporal d'un viatge respecte d'avui */
export function estatViatge(v) {
  const hui = avui();
  if (v.data_fi < hui) return { classe: 'fet', text: 'Fet' };
  if (v.data_inici <= hui) return { classe: 'ara', text: 'En curs' };
  const dies = Math.round((new Date(v.data_inici) - new Date(hui)) / 86400000);
  return { classe: 'proper', text: dies === 1 ? 'Demà' : `D'aquí a ${dies} dies` };
}

/** Banda de color amb la ruta discontínua (element identitari de TripPlanner) */
export function bandaRuta(v, variant) {
  const camins = [
    'M-4 52 C 40 20, 70 60, 110 34 S 180 18, 220 40 S 290 62, 330 28',
    'M-4 30 C 50 58, 90 12, 140 36 S 210 64, 250 30 S 300 14, 330 44',
    'M-4 44 C 30 10, 100 50, 150 26 S 220 52, 260 22 S 310 40, 330 20',
  ];
  return html`
    <div class="tp-banda tp-banda-${variant}">
      <svg viewBox="0 0 320 72" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="${camins[variant]}" />
      </svg>
      <span class="tp-banda-xip">${plural(v.num_llocs, 'lloc', 'llocs')}</span>
    </div>`;
}

/** Barra d'ús del pressupost (cost previst dels llocs / pressupost) */
export function barraPressupost(v, euros) {
  if (!(v.pressupost > 0)) {
    return html`<p class="tp-pressupost-text">${icona('cartera')} Sense límit de pressupost${v.cost_previst > 0 ? html`, ${euros(v.cost_previst)} previstos` : ''}</p>`;
  }
  const percent = Math.min(100, Math.round((v.cost_previst / v.pressupost) * 100));
  const nivell = percent >= 90 ? 'alt' : percent >= 60 ? 'mig' : 'baix';
  return html`
    <div class="tp-pressupost">
      <p class="tp-pressupost-text">${icona('cartera')} ${euros(v.cost_previst)} de ${euros(v.pressupost)}</p>
      <div class="tp-barra tp-barra-${nivell}" role="progressbar" aria-label="Pressupost utilitzat" aria-valuenow="${percent}" aria-valuemin="0" aria-valuemax="100" aria-valuetext="${percent}% del pressupost previst">
        <span data-percent="${percent}"></span>
      </div>
    </div>`;
}

/** Aplica l'amplada de les barres sense estils en línia (compatible amb la CSP) */
export function activaBarres(arrel) {
  arrel.querySelectorAll('.tp-barra > span[data-percent]').forEach((s) => {
    s.style.width = `${s.dataset.percent}%`;
  });
}

export function carregant(text = 'Carregant…') {
  return html`<div class="tp-carregant" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> ${text}</div>`;
}

export function errorVista(missatge, tornar = '#/viatges') {
  return html`
    <section class="container-xl tp-pagina">
      <div class="tp-buit" role="alert">
        <h1 class="h3">No s'ha pogut carregar</h1>
        <p>${missatge}</p>
        <a class="btn btn-tp" href="${tornar}">Torna als meus viatges</a>
      </div>
    </section>`;
}

export { segur };
