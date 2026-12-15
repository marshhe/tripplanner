/** Vista: administració d'usuaris (només rol admin) */
import { api } from '../api.js';
import { estat } from '../estat.js';
import { avisa, confirma, data, html, pinta, plural } from '../ui.js';
import { carregant, errorVista } from './comuns.js';

export async function vistaAdmin({ contingut }) {
  pinta(contingut, html`<section class="container-xl tp-pagina"><h1>Administració</h1>${carregant()}</section>`);
  let usuaris;
  try {
    usuaris = (await api.get('admin/usuaris')).dades;
  } catch (e) {
    pinta(contingut, errorVista(e.message));
    return;
  }

  pinta(contingut, html`
    <section class="container-xl tp-pagina">
      <header class="tp-cap-pagina">
        <div>
          <h1>Administració</h1>
          <p class="tp-suau mb-0">${plural(usuaris.length, 'usuari registrat', 'usuaris registrats')}</p>
        </div>
      </header>
      <div class="table-responsive tp-taula-caixa">
        <table class="table align-middle tp-taula">
          <caption class="visually-hidden">Usuaris amb el nombre de viatges i de llocs de cadascun</caption>
          <thead>
            <tr><th scope="col">Nom</th><th scope="col">Correu</th><th scope="col">Rol</th><th scope="col">Alta</th><th scope="col" class="text-end">Viatges</th><th scope="col" class="text-end">Llocs</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr>
          </thead>
          <tbody>
            ${usuaris.map((u) => html`
              <tr>
                <th scope="row">${u.nom}</th>
                <td>${u.email}</td>
                <td><span class="tp-etiqueta">${u.rol === 'admin' ? 'Administració' : 'Usuari'}</span></td>
                <td>${data(u.data_registre.slice(0, 10))}</td>
                <td class="text-end">${u.num_viatges}</td>
                <td class="text-end">${u.num_llocs}</td>
                <td class="text-end">${u.rol === 'admin' || u.id === estat.usuari.id ? '' : html`<button class="btn btn-tp-perill btn-sm" type="button" data-elimina="${u.id}" data-nom="${u.nom}" aria-label="Elimina ${u.nom}">Elimina</button>`}</td>
              </tr>`)}
          </tbody>
        </table>
      </div>
    </section>`);

  contingut.querySelectorAll('[data-elimina]').forEach((b) => b.addEventListener('click', async () => {
    const ok = await confirma({ titol: 'Vols eliminar aquest usuari?', text: `S'eliminaran ${b.dataset.nom} i tots els seus viatges. No es pot desfer.`, boto: 'Elimina l\'usuari' });
    if (!ok) return b.focus();
    try {
      const r = await api.delete(`admin/usuaris/${b.dataset.elimina}`);
      avisa(r.missatge);
      await vistaAdmin({ contingut });
    } catch (e) {
      avisa(e.message, 'error');
    }
  }));
}
