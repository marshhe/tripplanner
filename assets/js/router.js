/**
 * Encaminador de la SPA basat en el hash (#/ruta).
 * Model de navegació SPA i renderització al client (CSR).
 */
import { estat } from './estat.js';

const rutes = [];
let enRenderitzar = null;

export function ruta(patro, vista, { acces = 'usuari', titol = '' } = {}) {
  const claus = [];
  const regex = new RegExp('^' + patro.replace(/:(\w+)/g, (_, c) => { claus.push(c); return '([^/]+)'; }) + '$');
  rutes.push({ regex, claus, vista, acces, titol });
}

export function navega(desti) {
  if (location.hash === desti) {
    resol();
  } else {
    location.hash = desti;
  }
}

export function enCanviDeVista(fn) {
  enRenderitzar = fn;
}

function analitza() {
  const cru = location.hash.replace(/^#/, '') || '/';
  const [cami, cadena = ''] = cru.split('?');
  const query = Object.fromEntries(new URLSearchParams(cadena));
  for (const r of rutes) {
    const m = cami.match(r.regex);
    if (m) {
      const params = Object.fromEntries(r.claus.map((c, i) => [c, decodeURIComponent(m[i + 1])]));
      return { r, params, query, cami };
    }
  }
  return null;
}

export async function resol() {
  const contingut = document.getElementById('contingut');
  const trobat = analitza();

  if (!trobat) {
    return navega(estat.usuari ? '#/viatges' : '#/entra');
  }
  const { r, params, query } = trobat;

  // Control d'accés a la capa de presentació (el servidor també ho comprova)
  if (r.acces === 'convidat' && estat.usuari) return navega('#/viatges');
  if (r.acces !== 'convidat' && r.acces !== 'public' && !estat.usuari) {
    sessionStorage.setItem('tp-desti', location.hash);
    return navega('#/entra');
  }
  if (r.acces === 'admin' && estat.usuari?.rol !== 'admin') return navega('#/viatges');

  enRenderitzar?.(r);
  document.title = r.titol ? `${r.titol} · TripPlanner` : 'TripPlanner';
  await r.vista({ contingut, params, query });

  // Accessibilitat: en canviar de vista, el focus va al títol principal
  const h1 = contingut.querySelector('h1');
  if (h1) {
    h1.setAttribute('tabindex', '-1');
    h1.focus({ preventScroll: true });
  }
  window.scrollTo(0, 0);
}

export function inicia() {
  window.addEventListener('hashchange', resol);
  return resol();
}
