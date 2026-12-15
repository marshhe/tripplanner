/** Vista: perfil de l'usuari (nom, contrasenya i baixa del compte) */
import { api, carregaSessio, ErrorApi } from '../api.js';
import { estat } from '../estat.js';
import { navega } from '../router.js';
import { ambBotoOcupat, avisa, camp, confirma, dadesFormulari, data, html, mostraErrors, netejaErrors, pinta } from '../ui.js';

export async function vistaPerfil({ contingut }) {
  const u = estat.usuari;
  pinta(contingut, html`
    <section class="container-xl tp-pagina tp-pagina-estreta">
      <h1>El meu perfil</h1>
      <p class="tp-suau">${u.email}. Compte creat el ${data(u.data_registre.slice(0, 10))}${u.github ? ', vinculat amb GitHub' : ''}.</p>

      <form id="form-nom" class="tp-formulari tp-bloc" novalidate aria-labelledby="titol-nom">
        <h2 class="h5" id="titol-nom">Dades personals</h2>
        ${camp({ nom: 'nom', etiqueta: 'Nom', valor: u.nom, requerit: true, atributs: 'autocomplete="name" maxlength="60"' })}
        <div class="tp-form-accions"><button class="btn btn-tp" type="submit">Desa el nom</button></div>
      </form>

      <form id="form-contrasenya" class="tp-formulari tp-bloc" novalidate aria-labelledby="titol-contrasenya">
        <h2 class="h5" id="titol-contrasenya">${u.te_contrasenya ? 'Canvia la contrasenya' : 'Crea una contrasenya'}</h2>
        ${u.te_contrasenya ? '' : html`<p class="tp-suau">Ara entres amb GitHub. Si crees una contrasenya, també podràs entrar amb el correu.</p>`}
        ${u.te_contrasenya ? camp({ nom: 'actual', etiqueta: 'Contrasenya actual', tipus: 'password', requerit: true, atributs: 'autocomplete="current-password"' }) : ''}
        ${camp({ nom: 'nova', etiqueta: 'Contrasenya nova', tipus: 'password', requerit: true, ajuda: 'Almenys 8 caràcters, amb lletres i números.', atributs: 'autocomplete="new-password" minlength="8" maxlength="72"' })}
        ${camp({ nom: 'confirmacio', etiqueta: 'Repeteix la contrasenya nova', tipus: 'password', requerit: true, atributs: 'autocomplete="new-password" maxlength="72"' })}
        <div class="tp-form-accions"><button class="btn btn-tp" type="submit">Canvia la contrasenya</button></div>
      </form>

      ${u.rol === 'admin' ? '' : html`
      <form id="form-baixa" class="tp-formulari tp-bloc tp-bloc-perill" novalidate aria-labelledby="titol-baixa">
        <h2 class="h5" id="titol-baixa">Elimina el compte</h2>
        <p>S'eliminaran el teu compte, tots els teus viatges i tots els llocs. No es pot desfer.</p>
        ${camp({ nom: 'confirmacio', etiqueta: 'Escriu el teu correu per confirmar-ho', tipus: 'email', atributs: 'autocomplete="off"' })}
        <div class="tp-form-accions"><button class="btn btn-danger" type="submit">Elimina el compte</button></div>
      </form>`}
    </section>`);

  const envia = (id, metode, ruta, abans) => {
    const form = contingut.querySelector(id);
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      netejaErrors(form);
      const dades = dadesFormulari(form);
      if (abans && !(await abans(dades, form))) return;
      await ambBotoOcupat(form.querySelector('button[type="submit"]'), async () => {
        try {
          const r = await api[metode](ruta, dades);
          avisa(r.missatge);
          if (ruta === 'perfil' && metode === 'put') {
            estat.usuari = r.dades.usuari;
            navega('#/perfil');
          } else if (metode === 'delete') {
            estat.usuari = null;
            await carregaSessio().catch(() => {});
            navega('#/entra');
          } else {
            form.reset();
          }
        } catch (err) {
          if (!(err instanceof ErrorApi)) throw err;
          mostraErrors(form, err.errors, err.message);
          if (!Object.keys(err.errors).length) avisa(err.message, 'error');
        }
      });
    });
  };

  envia('#form-nom', 'put', 'perfil');
  envia('#form-contrasenya', 'put', 'perfil/contrasenya', (d, form) => {
    if (d.nova !== d.confirmacio) {
      mostraErrors(form, { confirmacio: 'Les contrasenyes no coincideixen.' });
      return false;
    }
    return true;
  });
  envia('#form-baixa', 'delete', 'perfil', (d, form) => {
    if (d.confirmacio.trim().toLowerCase() !== u.email) {
      mostraErrors(form, { confirmacio: 'Escriu el teu correu exactament per confirmar-ho.' });
      return false;
    }
    return confirma({ titol: 'Eliminar el compte?', text: 'Perdràs tots els teus viatges i llocs. Aquesta acció no es pot desfer.', boto: 'Elimina el compte' });
  });
}
