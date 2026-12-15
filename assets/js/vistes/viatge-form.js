/** Vista: formulari per crear o editar un viatge */
import { api, ErrorApi } from '../api.js';
import { navega } from '../router.js';
import { ambBotoOcupat, avisa, camp, dadesFormulari, html, icona, mostraErrors, netejaErrors, pinta } from '../ui.js';
import { carregant, errorVista } from './comuns.js';

export async function vistaFormViatge({ contingut, params }) {
  const esEdicio = Boolean(params.id);
  let v = { titol: '', desti: '', data_inici: '', data_fi: '', pressupost: '', descripcio: '' };

  if (esEdicio) {
    pinta(contingut, carregant());
    try {
      v = (await api.get(`viatges/${encodeURIComponent(params.id)}`)).dades.viatge;
    } catch (e) {
      pinta(contingut, errorVista(e.message));
      return;
    }
  }
  const tornar = esEdicio ? `#/viatges/${v.id}` : '#/viatges';

  pinta(contingut, html`
    <section class="container-xl tp-pagina tp-pagina-estreta">
      <a class="tp-enrere" href="${tornar}">${icona('enrere')} ${esEdicio ? 'Torna al viatge' : 'Torna als meus viatges'}</a>
      <h1>${esEdicio ? `Edita "${v.titol}"` : 'Nou viatge'}</h1>
      <p class="tp-suau">Els camps amb <span class="tp-obligatori" aria-hidden="true">*</span><span class="visually-hidden">asterisc</span> són obligatoris.</p>

      <form id="form-viatge" class="tp-formulari" novalidate>
        <p class="alert alert-danger tp-error-form" role="alert" hidden></p>
        ${camp({ nom: 'titol', etiqueta: 'Nom del viatge', valor: v.titol, requerit: true, ajuda: 'Per exemple: Escapada a Roma.', atributs: 'maxlength="80"' })}
        ${camp({ nom: 'desti', etiqueta: 'Destí', valor: v.desti, requerit: true, ajuda: 'Ciutat, regió o país.', atributs: 'maxlength="80" autocomplete="off"' })}
        <div class="row g-3">
          <div class="col-sm-6">${camp({ nom: 'data_inici', etiqueta: 'Data d\'inici', tipus: 'date', valor: v.data_inici, requerit: true, atributs: 'min="2000-01-01" max="2100-12-31"' })}</div>
          <div class="col-sm-6">${camp({ nom: 'data_fi', etiqueta: 'Data de fi', tipus: 'date', valor: v.data_fi, requerit: true, atributs: 'min="2000-01-01" max="2100-12-31"' })}</div>
        </div>
        ${camp({
          nom: 'pressupost', etiqueta: 'Pressupost', valor: v.pressupost === '' ? '' : String(v.pressupost).replace('.', ','),
          ajuda: 'Deixa-ho en blanc o posa-hi 0 si no vols cap límit. Els costos dels llocs no el podran superar.',
          atributs: 'inputmode="decimal" placeholder="0" maxlength="10"', sufix: '€',
        })}
        ${camp({ nom: 'descripcio', etiqueta: 'Descripció', tipus: 'textarea', valor: v.descripcio ?? '', ajuda: 'Opcional. Màxim 500 caràcters.', atributs: 'maxlength="500"' })}

        <div class="tp-form-accions">
          <button class="btn btn-tp" type="submit" data-ocupat="Desant…">${esEdicio ? 'Desa els canvis' : 'Crea el viatge'}</button>
          <a class="btn btn-tp-secundari" href="${tornar}">Cancel·la</a>
        </div>
      </form>
    </section>`);

  const form = contingut.querySelector('#form-viatge');
  // La data de fi no pot ser anterior a la d'inici
  form.elements.data_inici.addEventListener('change', () => {
    form.elements.data_fi.min = form.elements.data_inici.value || '2000-01-01';
    if (!form.elements.data_fi.value) form.elements.data_fi.value = form.elements.data_inici.value;
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    netejaErrors(form);
    const dades = dadesFormulari(form);

    const errors = {};
    if (dades.titol.trim().length < 2) errors.titol = 'Escriu un nom de mínim 2 caràcters.';
    if (dades.desti.trim().length < 2) errors.desti = 'Escriu el destí.';
    if (!dades.data_inici) errors.data_inici = 'Tria la data d\'inici.';
    if (!dades.data_fi) errors.data_fi = 'Tria la data de fi.';
    else if (dades.data_inici && dades.data_fi < dades.data_inici) errors.data_fi = 'La data de fi ha de ser igual o posterior a la d\'inici.';
    if (dades.pressupost && !/^\s*\d{1,7}([.,]\d{1,2})?\s*$/.test(dades.pressupost)) errors.pressupost = 'Escriu un import en euros, com ara 450 o 450,50.';
    if (Object.keys(errors).length) return mostraErrors(form, errors);

    await ambBotoOcupat(form.querySelector('button[type="submit"]'), async () => {
      try {
        const r = esEdicio ? await api.put(`viatges/${v.id}`, dades) : await api.post('viatges', dades);
        avisa(r.missatge);
        navega(`#/viatges/${r.dades.id}`);
      } catch (err) {
        if (!(err instanceof ErrorApi)) throw err;
        mostraErrors(form, err.errors, err.message);
        if (!Object.keys(err.errors).length) avisa(err.message, 'error');
      }
    });
  });
}
