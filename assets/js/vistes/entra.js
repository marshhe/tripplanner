/** Vista d'inici de sessió i registre */
import { api, ErrorApi } from '../api.js';
import { estat } from '../estat.js';
import { navega } from '../router.js';
import { ambBotoOcupat, avisa, camp, dadesFormulari, html, mostraErrors, netejaErrors, pinta } from '../ui.js';

const ESTATS_OAUTH = {
  oauth_ok: ['Sessió iniciada amb GitHub.', 'exit'],
  oauth_error: ['No s\'ha pogut iniciar sessió amb GitHub. Torna-ho a provar.', 'error'],
  oauth_no_configurat: ['L\'accés amb GitHub no està disponible ara mateix.', 'error'],
  oauth_sense_correu: ['GitHub no ens ha donat cap correu verificat. Registra\'t amb correu i contrasenya.', 'error'],
};

export async function vistaEntra({ contingut, query, mode = 'entra' }) {
  const esRegistre = mode === 'registre';

  if (query?.estat && ESTATS_OAUTH[query.estat]) {
    const [text, tipus] = ESTATS_OAUTH[query.estat];
    avisa(text, tipus);
  }

  pinta(contingut, html`
    <div class="tp-acces">
      <section class="tp-acces-portada" aria-labelledby="portada-titol">
        <a class="tp-marca tp-marca-clara" href="#/entra">
          <svg class="tp-marca-icona" viewBox="0 0 32 32" aria-hidden="true"><path d="M6 24c5-1 6-7 10-8s7-4 9-10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="2.6 3.2"/><circle cx="6" cy="24" r="3" fill="var(--tp-or)"/><circle cx="25" cy="6" r="3" fill="currentColor"/></svg>
          <span>TripPlanner</span>
        </a>
        <div class="tp-acces-missatge">
          <p class="tp-acces-titol" id="portada-titol">Tot el teu viatge, en un sol lloc.</p>
          <p class="tp-acces-text">Organitza destinacions, dates, pressupost i els llocs que vols visitar, sense dependre de notes soltes ni de mil pestanyes obertes.</p>
        </div>
        <figure class="tp-mostra" aria-label="Exemple d'itinerari: Escapada a Roma, amb tres parades">
          <figcaption>Escapada a Roma</figcaption>
          <ol class="tp-mostra-ruta">
            <li><span class="tp-parada">1</span><span>Colosseu</span><small>dv. 12 març</small></li>
            <li><span class="tp-parada">2</span><span>Fontana di Trevi</span><small>ds. 13 març</small></li>
            <li><span class="tp-parada">3</span><span>Panteó</span><small>ds. 13 març</small></li>
          </ol>
        </figure>
      </section>

      <section class="tp-acces-formulari">
        <div class="tp-acces-caixa">
          <h1 class="h3 mb-1">${esRegistre ? 'Crea el teu compte' : 'Et donem la benvinguda'}</h1>
          <p class="tp-suau mb-4">${esRegistre ? 'Només et caldrà un minut.' : 'Entra per continuar amb els teus viatges.'}</p>

          <nav class="tp-segment mb-4" aria-label="Tipus d'accés">
            <a href="#/entra" ${esRegistre ? '' : html`aria-current="page"`}>Inicia sessió</a>
            <a href="#/registre" ${esRegistre ? html`aria-current="page"` : ''}>Registra't</a>
          </nav>

          <form id="form-acces" novalidate>
            <p class="alert alert-danger tp-error-form" role="alert" hidden></p>
            ${esRegistre ? camp({ nom: 'nom', etiqueta: 'Nom', requerit: true, atributs: 'autocomplete="name" maxlength="60"' }) : ''}
            ${camp({ nom: 'email', etiqueta: 'Correu electrònic', tipus: 'email', requerit: true, atributs: 'autocomplete="email" maxlength="120" inputmode="email"' })}
            ${camp({
              nom: 'contrasenya', etiqueta: 'Contrasenya', tipus: 'password', requerit: true,
              ajuda: esRegistre ? 'Almenys 8 caràcters, amb lletres i números.' : '',
              atributs: esRegistre ? 'autocomplete="new-password" minlength="8" maxlength="72"' : 'autocomplete="current-password" maxlength="72"',
            })}
            ${esRegistre ? camp({ nom: 'confirmacio', etiqueta: 'Repeteix la contrasenya', tipus: 'password', requerit: true, atributs: 'autocomplete="new-password" maxlength="72"' }) : ''}
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="mostra-contrasenya">
              <label class="form-check-label" for="mostra-contrasenya">Mostra la contrasenya</label>
            </div>
            <button class="btn btn-tp w-100" type="submit" data-ocupat="${esRegistre ? 'Creant el compte…' : 'Entrant…'}">${esRegistre ? 'Crea el compte' : 'Entra'}</button>
          </form>

          ${estat.oauthGithub ? html`
            <div class="tp-separador"><span>o bé</span></div>
            <a class="btn btn-tp-secundari w-100" href="api/oauth/github">
              <svg class="tp-icona me-2" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.3-3.4-1.3-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.5 2.3 1.1 2.9.8.1-.6.4-1.1.6-1.3-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.8 1a9.6 9.6 0 0 1 5 0c1.9-1.3 2.8-1 2.8-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9V21c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/></svg>
              Continua amb GitHub
            </a>` : ''}

          ${esRegistre ? '' : html`
            <div class="tp-prova mt-4">
              <p class="mb-2">Vols veure com funciona abans de registrar-te?</p>
              <button class="btn btn-link p-0" type="button" id="boto-prova">Omple amb el compte de prova</button>
            </div>`}
        </div>
      </section>
    </div>`);

  const form = contingut.querySelector('#form-acces');
  contingut.querySelector('#mostra-contrasenya').addEventListener('change', (e) => {
    form.querySelectorAll('input[name="contrasenya"], input[name="confirmacio"]').forEach((i) => {
      i.type = e.target.checked ? 'text' : 'password';
    });
  });
  contingut.querySelector('#boto-prova')?.addEventListener('click', () => {
    form.elements.email.value = 'marc@tripplanner.cat';
    form.elements.contrasenya.value = 'Viatges2027';
    form.querySelector('button[type="submit"]').focus();
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    netejaErrors(form);
    const dades = dadesFormulari(form);

    // Validació al client (el servidor torna a validar-ho tot)
    const errors = {};
    if (esRegistre && dades.nom.trim().length < 2) errors.nom = 'Escriu el teu nom (mínim 2 lletres).';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(dades.email.trim())) errors.email = 'Escriu un correu vàlid, com ara nom@exemple.cat.';
    if (!dades.contrasenya) errors.contrasenya = 'Escriu la contrasenya.';
    else if (esRegistre && !/^(?=.*\p{L})(?=.*\d).{8,72}$/u.test(dades.contrasenya)) errors.contrasenya = 'Ha de tenir almenys 8 caràcters, amb lletres i números.';
    if (esRegistre && dades.contrasenya !== dades.confirmacio) errors.confirmacio = 'Les contrasenyes no coincideixen.';
    if (Object.keys(errors).length) return mostraErrors(form, errors);

    const boto = form.querySelector('button[type="submit"]');
    await ambBotoOcupat(boto, async () => {
      try {
        const r = await api.post(esRegistre ? 'auth/registre' : 'auth/login', dades);
        estat.usuari = r.dades.usuari;
        avisa(r.missatge);
        const desti = sessionStorage.getItem('tp-desti');
        sessionStorage.removeItem('tp-desti');
        navega(desti && desti !== '#/entra' ? desti : '#/viatges');
      } catch (err) {
        if (err instanceof ErrorApi) {
          mostraErrors(form, err.errors, err.message);
          if (!Object.keys(err.errors).length) form.querySelector('.tp-error-form')?.focus?.();
        } else {
          throw err;
        }
      }
    });
  });
}
