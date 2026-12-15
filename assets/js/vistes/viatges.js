/** Vista: llistat dels viatges de l'usuari */
import { api } from '../api.js';
import { avisa, confirma, euros, html, icona, interval, pinta, plural } from '../ui.js';
import { activaBarres, bandaRuta, barraPressupost, carregant, errorVista, estatViatge } from './comuns.js';

let filtres = { q: '', ordre: 'data' };

export async function vistaViatges({ contingut }) {
  pinta(contingut, html`
    <section class="container-xl tp-pagina">
      <header class="tp-cap-pagina">
        <div>
          <h1>Els meus viatges</h1>
          <p class="tp-suau mb-0" id="resum-viatges" aria-live="polite"></p>
        </div>
        <a class="btn btn-tp" href="#/viatges/nou">${icona('mes')} Nou viatge</a>
      </header>

      <form class="tp-filtres" id="form-filtres" role="search" aria-label="Filtra els viatges">
        <div class="tp-cerca">
          <label class="visually-hidden" for="cerca-viatges">Cerca per nom o destí</label>
          ${icona('cerca')}
          <input class="form-control" type="search" id="cerca-viatges" name="q" placeholder="Cerca per nom o destí" value="${filtres.q}" maxlength="60" autocomplete="off">
        </div>
        <div class="tp-ordre">
          <label class="form-label mb-0" for="ordre-viatges">Ordena per</label>
          <select class="form-select" id="ordre-viatges" name="ordre">
            <option value="data">Data (més propers)</option>
            <option value="data_desc">Data (més llunyans)</option>
            <option value="titol">Nom (A-Z)</option>
            <option value="pressupost">Pressupost (més alt)</option>
          </select>
        </div>
      </form>

      <div class="tp-llistat-amb-resum">
        <div id="llista-viatges">${carregant('Carregant els teus viatges…')}</div>
        <aside class="tp-resum-categories" id="resum-categories" aria-labelledby="titol-categories" hidden></aside>
      </div>
    </section>`);

  const form = contingut.querySelector('#form-filtres');
  form.elements.ordre.value = filtres.ordre;
  let temporitzador;
  form.elements.q.addEventListener('input', () => {
    clearTimeout(temporitzador);
    temporitzador = setTimeout(() => { filtres.q = form.elements.q.value.trim(); carrega(contingut); }, 250);
  });
  form.elements.ordre.addEventListener('change', () => { filtres.ordre = form.elements.ordre.value; carrega(contingut); });
  form.addEventListener('submit', (e) => { e.preventDefault(); filtres.q = form.elements.q.value.trim(); carrega(contingut); });

  await Promise.all([carrega(contingut), carregaResum(contingut)]);
}

async function carrega(contingut) {
  const llista = contingut.querySelector('#llista-viatges');
  const resum = contingut.querySelector('#resum-viatges');
  let viatges;
  try {
    const params = new URLSearchParams({ ordre: filtres.ordre });
    if (filtres.q) params.set('q', filtres.q);
    viatges = (await api.get('viatges?' + params)).dades;
  } catch (e) {
    pinta(contingut, errorVista(e.message));
    return;
  }

  resum.textContent = filtres.q
    ? `${plural(viatges.length, 'resultat', 'resultats')} per a "${filtres.q}"`
    : `${plural(viatges.length, 'viatge', 'viatges')}, ${plural(viatges.filter((v) => estatViatge(v).classe !== 'fet').length, 'pendent', 'pendents')}`;

  if (!viatges.length) {
    pinta(llista, filtres.q
      ? html`<div class="tp-buit"><h2 class="h5">Cap viatge coincideix amb la cerca</h2><p>Prova amb un altre nom o destí.</p><button class="btn btn-tp-secundari" type="button" id="neteja-cerca">Esborra la cerca</button></div>`
      : html`<div class="tp-buit">
          <svg class="tp-buit-ruta" viewBox="0 0 220 80" aria-hidden="true"><path d="M10 64 C 60 10, 110 80, 160 30 S 205 20, 210 16"/><circle cx="10" cy="64" r="6"/><circle cx="210" cy="16" r="6"/></svg>
          <h2 class="h5">Encara no tens cap viatge</h2>
          <p>Crea el primer, posa-hi les dates i el pressupost, i després afegeix-hi els llocs que vols visitar.</p>
          <a class="btn btn-tp" href="#/viatges/nou">${icona('mes')} Crea el primer viatge</a>
        </div>`);
    contingut.querySelector('#neteja-cerca')?.addEventListener('click', () => {
      filtres.q = '';
      contingut.querySelector('#cerca-viatges').value = '';
      carrega(contingut);
    });
    return;
  }

  pinta(llista, html`
    <ul class="tp-graella" aria-label="Llista de viatges">
      ${viatges.map((v) => {
        const st = estatViatge(v);
        return html`
          <li class="tp-targeta">
            ${bandaRuta(v, v.id % 3)}
            <div class="tp-targeta-cos">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <h2 class="tp-targeta-titol"><a href="#/viatges/${v.id}">${v.titol}</a></h2>
                <span class="tp-estat tp-estat-${st.classe}">${st.text}</span>
              </div>
              <p class="tp-targeta-meta">${icona('pin')} ${v.desti}</p>
              <p class="tp-targeta-meta">${icona('calendari')} ${interval(v.data_inici, v.data_fi)} <span class="tp-suau">(${plural(v.dies, 'dia', 'dies')})</span></p>
              ${barraPressupost(v, euros)}
            </div>
            <div class="tp-targeta-accions">
              <a class="btn btn-tp btn-sm" href="#/viatges/${v.id}" aria-label="Veure el detall de ${v.titol}">Veure el detall</a>
              <a class="btn btn-tp-secundari btn-sm" href="#/viatges/${v.id}/edita" aria-label="Edita ${v.titol}">Edita</a>
              <button class="btn btn-icona btn-icona-perill ms-auto" type="button" data-elimina="${v.id}" data-titol="${v.titol}" aria-label="Elimina ${v.titol}" title="Elimina">${icona('elimina')}</button>
            </div>
          </li>`;
      })}
    </ul>`);
  activaBarres(llista);

  llista.querySelectorAll('[data-elimina]').forEach((b) => b.addEventListener('click', async () => {
    const ok = await confirma({
      titol: 'Vols eliminar aquest viatge?',
      text: `S'eliminarà "${b.dataset.titol}" i tots els seus llocs. Aquesta acció no es pot desfer.`,
      boto: 'Elimina el viatge',
    });
    if (!ok) return b.focus();
    try {
      const r = await api.delete(`viatges/${b.dataset.elimina}`);
      avisa(r.missatge);
      await Promise.all([carrega(contingut), carregaResum(contingut)]);
      contingut.querySelector('h1')?.focus();
    } catch (e) {
      avisa(e.message, 'error');
    }
  }));
}

async function carregaResum(contingut) {
  const aside = contingut.querySelector('#resum-categories');
  try {
    const r = (await api.get('resum')).dades;
    if (!r.per_categoria.length) { aside.hidden = true; return; }
    const max = Math.max(...r.per_categoria.map((c) => c.total));
    pinta(aside, html`
      <h2 class="h6" id="titol-categories">Què vols visitar</h2>
      <p class="tp-suau small">${plural(r.llocs, 'lloc', 'llocs')} en ${plural(r.viatges, 'viatge', 'viatges')}</p>
      <ul class="tp-categories">
        ${r.per_categoria.map((c) => html`
          <li>
            <span class="tp-categories-nom">${icona(c.icona)} ${c.categoria}</span>
            <span class="tp-categories-barra" aria-hidden="true"><span data-percent="${Math.round((c.total / max) * 100)}"></span></span>
            <span class="tp-categories-total">${c.total}</span>
          </li>`)}
      </ul>`);
    aside.querySelectorAll('[data-percent]').forEach((s) => { s.style.width = `${s.dataset.percent}%`; });
    aside.hidden = false;
  } catch {
    aside.hidden = true;
  }
}
