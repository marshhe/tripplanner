/** Vista: detall d'un viatge amb el seu itinerari de llocs (consulta de 3 taules) */
import { api, ErrorApi } from '../api.js';
import { estat } from '../estat.js';
import { navega } from '../router.js';
import {
  ambBotoOcupat, avisa, camp, confirma, dadesFormulari, diaSetmana, euros, html, icona,
  interval, mostraErrors, netejaErrors, pinta, plural,
} from '../ui.js';
import { activaBarres, barraPressupost, carregant, errorVista, estatViatge } from './comuns.js';

export async function vistaDetall({ contingut, params }) {
  pinta(contingut, carregant('Carregant el viatge…'));
  let dades;
  try {
    const [detall, cats] = await Promise.all([
      api.get(`viatges/${encodeURIComponent(params.id)}`),
      estat.categories ? Promise.resolve({ dades: estat.categories }) : api.get('categories'),
    ]);
    dades = detall.dades;
    estat.categories = cats.dades;
  } catch (e) {
    pinta(contingut, errorVista(e.message));
    return;
  }

  let editant = null; // lloc que s'està editant
  const v = () => dades.viatge;

  pinta(contingut, html`
    <article class="tp-detall">
      <header class="tp-heroi" id="heroi"></header>
      <div class="container-xl tp-detall-cos">
        <section class="tp-itinerari-bloc" aria-labelledby="titol-itinerari">
          <div class="tp-itinerari-cap">
            <h2 id="titol-itinerari">Itinerari</h2>
            <a class="btn btn-tp-secundari btn-sm d-lg-none" href="#form-lloc" id="salta-form">${icona('mes')} Afegeix un lloc</a>
          </div>
          <div id="itinerari" aria-live="polite"></div>
        </section>
        <aside class="tp-form-lloc" aria-labelledby="titol-form-lloc">
          <div class="tp-form-lloc-caixa" id="caixa-form"></div>
        </aside>
      </div>
    </article>`);

  const heroi = contingut.querySelector('#heroi');
  const itinerari = contingut.querySelector('#itinerari');
  const caixaForm = contingut.querySelector('#caixa-form');

  contingut.querySelector('#salta-form').addEventListener('click', (e) => {
    e.preventDefault();
    caixaForm.querySelector('input[name="nom"]').focus();
  });

  function pintaHeroi() {
    const st = estatViatge(v());
    pinta(heroi, html`
      <div class="container-xl">
        <a class="tp-enrere tp-enrere-clar" href="#/viatges">${icona('enrere')} Els meus viatges</a>
        <div class="tp-heroi-graella">
          <div>
            <span class="tp-estat tp-estat-${st.classe} tp-estat-clar">${st.text}</span>
            <h1 class="tp-heroi-titol">${v().titol}</h1>
            <p class="tp-heroi-meta">${icona('pin')} ${v().desti}</p>
            <p class="tp-heroi-meta">${icona('calendari')} ${interval(v().data_inici, v().data_fi)}, ${plural(v().dies, 'dia', 'dies')}</p>
            ${v().descripcio ? html`<p class="tp-heroi-descripcio">${v().descripcio}</p>` : ''}
          </div>
          <div class="tp-heroi-xifres">
            <dl>
              <div><dt>Pressupost</dt><dd>${v().pressupost > 0 ? euros(v().pressupost) : 'Sense límit'}</dd></div>
              <div><dt>Previst als llocs</dt><dd>${euros(v().cost_previst)}</dd></div>
              <div><dt>Llocs</dt><dd>${v().num_llocs}</dd></div>
            </dl>
            ${v().pressupost > 0 ? barraPressupost(v(), euros) : ''}
            <div class="tp-heroi-accions">
              <a class="btn btn-tp-clar btn-sm" href="#/viatges/${v().id}/edita">${icona('edita')} Edita el viatge</a>
              <button class="btn btn-tp-clar-perill btn-sm" type="button" id="elimina-viatge">${icona('elimina')} Elimina</button>
            </div>
          </div>
        </div>
      </div>`);
    activaBarres(heroi);
    heroi.querySelector('#elimina-viatge').addEventListener('click', eliminaViatge);
  }

  function pintaItinerari() {
    const llocs = dades.llocs;
    if (!llocs.length) {
      pinta(itinerari, html`
        <div class="tp-buit tp-buit-petit">
          <h3 class="h6">Encara no hi ha cap lloc</h3>
          <p class="mb-0">Afegeix el primer lloc que vols visitar amb el formulari. L'ordre de la llista serà l'ordre de la ruta.</p>
        </div>`);
      return;
    }
    let diaAnterior = null;
    pinta(itinerari, html`
      <ol class="tp-itinerari" aria-label="Llocs a visitar, en ordre de visita">
        ${llocs.map((l, i) => {
          const canviDia = l.data_visita && l.data_visita !== diaAnterior;
          if (l.data_visita) diaAnterior = l.data_visita;
          return html`
            <li class="tp-parada-item ${editant?.id === l.id ? 'tp-editant' : ''}" data-id="${l.id}">
              <span class="tp-parada" aria-hidden="true">${l.ordre}</span>
              <div class="tp-parada-cos">
                ${canviDia ? html`<p class="tp-parada-dia">${diaSetmana(l.data_visita)}</p>` : ''}
                <h3 class="tp-parada-nom">
                  <span class="visually-hidden">Parada ${l.ordre}: </span>${l.nom}
                  <span class="tp-etiqueta">${icona(l.icona)} ${l.categoria}</span>
                </h3>
                ${l.adreca ? html`<p class="tp-parada-meta">${l.adreca}</p>` : ''}
                <p class="tp-parada-meta">
                  ${l.data_visita && !canviDia ? html`<span>${diaSetmana(l.data_visita)}</span>` : ''}
                  ${l.cost_estimat > 0 ? html`<span>${euros(l.cost_estimat)}</span>` : html`<span>Gratuït</span>`}
                </p>
                ${l.notes ? html`<p class="tp-parada-notes">${l.notes}</p>` : ''}
              </div>
              <div class="tp-parada-accions">
                <button class="btn btn-icona" type="button" data-mou="amunt" data-id="${l.id}" ${i === 0 ? html`disabled` : ''} aria-label="Mou ${l.nom} amunt" title="Mou amunt">${icona('amunt')}</button>
                <button class="btn btn-icona" type="button" data-mou="avall" data-id="${l.id}" ${i === llocs.length - 1 ? html`disabled` : ''} aria-label="Mou ${l.nom} avall" title="Mou avall">${icona('avall')}</button>
                <button class="btn btn-icona" type="button" data-edita="${l.id}" aria-label="Edita ${l.nom}" title="Edita">${icona('edita')}</button>
                <button class="btn btn-icona btn-icona-perill" type="button" data-elimina="${l.id}" aria-label="Elimina ${l.nom}" title="Elimina">${icona('elimina')}</button>
              </div>
            </li>`;
        })}
      </ol>`);

    itinerari.querySelectorAll('[data-mou]').forEach((b) => b.addEventListener('click', () => mou(b)));
    itinerari.querySelectorAll('[data-edita]').forEach((b) => b.addEventListener('click', () => {
      editant = dades.llocs.find((l) => l.id === Number(b.dataset.edita));
      pintaItinerari();
      pintaFormulari();
      caixaForm.querySelector('input[name="nom"]').focus();
    }));
    itinerari.querySelectorAll('[data-elimina]').forEach((b) => b.addEventListener('click', () => eliminaLloc(b)));
  }

  function pintaFormulari() {
    const l = editant ?? { nom: '', adreca: '', id_categoria: '', data_visita: '', cost_estimat: '', notes: '' };
    pinta(caixaForm, html`
      <h2 class="h5" id="titol-form-lloc">${editant ? 'Edita el lloc' : 'Afegeix un lloc'}</h2>
      <form id="form-lloc" novalidate>
        <p class="alert alert-danger tp-error-form" role="alert" hidden></p>
        ${camp({ nom: 'nom', etiqueta: 'Nom del lloc', valor: l.nom, requerit: true, atributs: 'maxlength="80" placeholder="Colosseu"' })}
        <div class="tp-camp">
          <label class="form-label" for="camp-id_categoria">Categoria <span class="tp-obligatori" aria-hidden="true">*</span></label>
          <select class="form-select" id="camp-id_categoria" name="id_categoria" required aria-describedby="camp-id_categoria-error">
            <option value="">Tria una categoria</option>
            ${estat.categories.map((c) => html`<option value="${c.id}" ${String(c.id) === String(l.id_categoria) ? html`selected` : ''}>${c.nom}</option>`)}
          </select>
          <div class="invalid-feedback" id="camp-id_categoria-error" data-camp="id_categoria"></div>
        </div>
        ${camp({ nom: 'adreca', etiqueta: 'Adreça o ubicació', valor: l.adreca ?? '', atributs: 'maxlength="160" placeholder="Piazza del Colosseo, Roma"' })}
        <div class="row g-2">
          <div class="col-6">${camp({ nom: 'data_visita', etiqueta: 'Dia de visita', tipus: 'date', valor: l.data_visita ?? '', atributs: `min="${v().data_inici}" max="${v().data_fi}"` })}</div>
          <div class="col-6">${camp({ nom: 'cost_estimat', etiqueta: 'Cost', valor: l.cost_estimat ? String(l.cost_estimat).replace('.', ',') : '', sufix: '€', atributs: 'inputmode="decimal" placeholder="0" maxlength="9"' })}</div>
        </div>
        ${camp({ nom: 'notes', etiqueta: 'Notes', tipus: 'textarea', valor: l.notes ?? '', atributs: 'maxlength="300" placeholder="Opcional"' })}
        <div class="tp-form-accions">
          <button class="btn btn-tp" type="submit" data-ocupat="Desant…">${editant ? 'Desa el lloc' : 'Afegeix el lloc'}</button>
          ${editant ? html`<button class="btn btn-tp-secundari" type="button" id="cancela-edicio">Cancel·la</button>` : ''}
        </div>
      </form>`);

    const form = caixaForm.querySelector('#form-lloc');
    form.querySelector('#cancela-edicio')?.addEventListener('click', () => {
      const id = editant.id;
      editant = null;
      pintaItinerari();
      pintaFormulari();
      itinerari.querySelector(`[data-edita="${id}"]`)?.focus();
    });
    form.addEventListener('submit', (e) => desaLloc(e, form));
  }

  async function recarrega() {
    dades = (await api.get(`viatges/${v().id}`)).dades;
    pintaHeroi();
    pintaItinerari();
  }

  async function desaLloc(e, form) {
    e.preventDefault();
    netejaErrors(form);
    const d = dadesFormulari(form);
    const errors = {};
    if (d.nom.trim().length < 2) errors.nom = 'Escriu el nom del lloc (mínim 2 caràcters).';
    if (!d.id_categoria) errors.id_categoria = 'Tria una categoria de la llista.';
    if (d.data_visita && (d.data_visita < v().data_inici || d.data_visita > v().data_fi)) errors.data_visita = 'Ha d\'estar dins de les dates del viatge.';
    if (d.cost_estimat && !/^\s*\d{1,6}([.,]\d{1,2})?\s*$/.test(d.cost_estimat)) errors.cost_estimat = 'Escriu un import, com ara 18 o 18,50.';
    if (Object.keys(errors).length) return mostraErrors(form, errors);

    await ambBotoOcupat(form.querySelector('button[type="submit"]'), async () => {
      try {
        const r = editant ? await api.put(`llocs/${editant.id}`, d) : await api.post(`viatges/${v().id}/llocs`, d);
        avisa(r.missatge);
        const idDesat = r.dades.id;
        editant = null;
        await recarrega();
        pintaFormulari();
        itinerari.querySelector(`[data-id="${idDesat}"]`)?.classList.add('tp-nou');
        caixaForm.querySelector('input[name="nom"]').focus();
      } catch (err) {
        if (!(err instanceof ErrorApi)) throw err;
        mostraErrors(form, err.errors, err.message);
        if (!Object.keys(err.errors).length) avisa(err.message, 'error');
      }
    });
  }

  async function mou(boto) {
    const id = boto.dataset.id;
    const dir = boto.dataset.mou;
    try {
      const r = await api.patch(`llocs/${id}/ordre`, { direccio: dir });
      dades.llocs = r.dades;
      pintaItinerari();
      const desti = itinerari.querySelector(`[data-mou="${dir}"][data-id="${id}"]`);
      (desti && !desti.disabled ? desti : itinerari.querySelector(`[data-edita="${id}"]`))?.focus();
      avisa(r.missatge);
    } catch (e) {
      avisa(e.message, 'error');
    }
  }

  async function eliminaLloc(boto) {
    const l = dades.llocs.find((x) => x.id === Number(boto.dataset.elimina));
    const ok = await confirma({
      titol: 'Vols eliminar aquest lloc?',
      text: `"${l.nom}" desapareixerà de l'itinerari i la resta de parades es renumeraran.`,
      boto: 'Elimina el lloc',
    });
    if (!ok) return boto.focus();
    try {
      const r = await api.delete(`llocs/${l.id}`);
      avisa(r.missatge);
      if (editant?.id === l.id) { editant = null; pintaFormulari(); }
      await recarrega();
      contingut.querySelector('#titol-itinerari').focus();
    } catch (e) {
      avisa(e.message, 'error');
    }
  }

  async function eliminaViatge() {
    const ok = await confirma({
      titol: 'Vols eliminar aquest viatge?',
      text: `S'eliminarà "${v().titol}" i ${plural(v().num_llocs, 'lloc', 'llocs')}. Aquesta acció no es pot desfer.`,
      boto: 'Elimina el viatge',
    });
    if (!ok) return;
    try {
      const r = await api.delete(`viatges/${v().id}`);
      avisa(r.missatge);
      navega('#/viatges');
    } catch (e) {
      avisa(e.message, 'error');
    }
  }

  contingut.querySelector('#titol-itinerari').setAttribute('tabindex', '-1');
  pintaHeroi();
  pintaItinerari();
  pintaFormulari();
  itinerari.querySelector('.tp-itinerari')?.classList.add('tp-dibuixa');
}
