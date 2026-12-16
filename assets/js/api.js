/**
 * Client de l'API REST. La capa de presentació només accedeix a la
 * capa de negoci a través d'aquestes crides (fetch + JSON).
 */
import { estat } from './estat.js';

export class ErrorApi extends Error {
  constructor(missatge, codi, errors = {}) {
    super(missatge);
    this.codi = codi;
    this.errors = errors;
  }
}

const BASE = new URL('api/', document.baseURI).pathname;

async function peticio(metode, ruta, cos, reintent = true) {
  const opcions = {
    method: metode,
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  };
  if (metode !== 'GET') {
    opcions.headers['Content-Type'] = 'application/json';
    opcions.headers['X-CSRF-Token'] = estat.csrf ?? '';
    if (cos !== undefined) opcions.body = JSON.stringify(cos);
  }

  let resposta;
  try {
    resposta = await fetch(BASE + ruta.replace(/^\//, ''), opcions);
  } catch {
    throw new ErrorApi('No hi ha connexió amb el servidor. Comprova la xarxa i torna-ho a provar.', 0);
  }

  let json = null;
  const copia = resposta.clone();
  try {
    json = await resposta.json();
  } catch {
    // InfinityFree a vegades respon amb la seva comprovació antibots (JavaScript) en lloc de JSON.
    // Una recàrrega completa de la pàgina la supera i desa la galeta; es fa una sola vegada.
    const text = await copia.text().catch(() => '');
    if (/aes\.js|slowAES|__test/.test(text) && !sessionStorage.getItem('tp-recarrega')) {
      sessionStorage.setItem('tp-recarrega', '1');
      location.reload();
      return new Promise(() => {});
    }
    throw new ErrorApi('El servidor ha donat una resposta inesperada. Torna-ho a provar.', resposta.status);
  }
  sessionStorage.removeItem('tp-recarrega');

  // Testimoni CSRF caducat: se'n demana un de nou i es repeteix una vegada
  if (resposta.status === 419 && reintent) {
    await carregaSessio();
    return peticio(metode, ruta, cos, false);
  }
  if (resposta.status === 401 && estat.usuari && ruta !== 'auth/login') {
    estat.usuari = null;
    window.dispatchEvent(new CustomEvent('tp:sessio-caducada'));
  }
  if (!resposta.ok || !json.ok) {
    throw new ErrorApi(json?.error ?? 'No s\'ha pogut completar l\'operació.', resposta.status, json?.errors ?? {});
  }
  if (json.dades && typeof json.dades === 'object' && 'csrf' in json.dades) {
    estat.csrf = json.dades.csrf;
  }
  return json;
}

export async function carregaSessio() {
  const r = await peticio('GET', 'sessio');
  estat.usuari = r.dades.usuari;
  estat.csrf = r.dades.csrf;
  estat.oauthGithub = r.dades.oauth_github;
  return r.dades;
}

export const api = {
  get: (ruta) => peticio('GET', ruta),
  post: (ruta, cos) => peticio('POST', ruta, cos ?? {}),
  put: (ruta, cos) => peticio('PUT', ruta, cos ?? {}),
  patch: (ruta, cos) => peticio('PATCH', ruta, cos ?? {}),
  delete: (ruta, cos) => peticio('DELETE', ruta, cos),
};
