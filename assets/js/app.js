/**
 * TripPlanner · Punt d'entrada de la capa de presentació (SPA + CSR)
 */
import { api, carregaSessio } from './api.js';
import { estat } from './estat.js';
import { inicia, navega, ruta, enCanviDeVista } from './router.js';
import { avisa, html, pinta, segur } from './ui.js';
import { vistaEntra } from './vistes/entra.js';
import { vistaViatges } from './vistes/viatges.js';
import { vistaFormViatge } from './vistes/viatge-form.js';
import { vistaDetall } from './vistes/viatge-detall.js';
import { vistaPerfil } from './vistes/perfil.js';
import { vistaAdmin } from './vistes/admin.js';

// Rutes de la SPA
ruta('/entra', vistaEntra, { acces: 'convidat', titol: 'Inicia sessió' });
ruta('/registre', (c) => vistaEntra({ ...c, mode: 'registre' }), { acces: 'convidat', titol: 'Crea un compte' });
ruta('/viatges', vistaViatges, { titol: 'Els meus viatges' });
ruta('/viatges/nou', vistaFormViatge, { titol: 'Nou viatge' });
ruta('/viatges/:id', vistaDetall, { titol: 'Detall del viatge' });
ruta('/viatges/:id/edita', vistaFormViatge, { titol: 'Edita el viatge' });
ruta('/perfil', vistaPerfil, { titol: 'El meu perfil' });
ruta('/admin', vistaAdmin, { acces: 'admin', titol: 'Administració' });

// Capçalera de l'aplicació
function pintaCapcalera(rutaActual) {
  const capcalera = document.getElementById('capcalera');
  const u = estat.usuari;
  if (!u || rutaActual.acces === 'convidat') {
    capcalera.hidden = true;
    document.body.classList.add('mode-convidat');
    return;
  }
  document.body.classList.remove('mode-convidat');
  capcalera.hidden = false;
  const actiu = (h) => location.hash.startsWith(h) ? 'aria-current="page"' : '';
  const inicials = u.nom.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase();
  pinta(capcalera, html`
    <nav class="tp-nav container-xl" aria-label="Navegació principal">
      <a class="tp-marca" href="#/viatges">
        <svg class="tp-marca-icona" viewBox="0 0 32 32" aria-hidden="true"><path d="M6 24c5-1 6-7 10-8s7-4 9-10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="2.6 3.2"/><circle cx="6" cy="24" r="3" fill="var(--tp-or)"/><circle cx="25" cy="6" r="3" fill="currentColor"/></svg>
        <span>TripPlanner</span>
      </a>
      <ul class="tp-nav-enllacos">
        <li><a href="#/viatges" ${segur(actiu('#/viatges'))}>Els meus viatges</a></li>
        ${u.rol === 'admin' ? html`<li><a href="#/admin" ${segur(actiu('#/admin'))}>Administració</a></li>` : ''}
      </ul>
      <div class="dropdown ms-auto">
        <button class="tp-usuari" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="tp-avatar" aria-hidden="true">${inicials}</span>
          <span class="tp-usuari-nom">${u.nom}</span>
          <span class="visually-hidden">: menú del compte</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="d-md-none"><a class="dropdown-item" href="#/viatges">Els meus viatges</a></li>
          ${u.rol === 'admin' ? html`<li class="d-md-none"><a class="dropdown-item" href="#/admin">Administració</a></li>` : ''}
          <li><a class="dropdown-item" href="#/perfil">El meu perfil</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><button class="dropdown-item" type="button" id="boto-surt">Tanca la sessió</button></li>
        </ul>
      </div>
    </nav>`);
  capcalera.querySelector('#boto-surt').addEventListener('click', tancaSessio);
}

async function tancaSessio() {
  try {
    await api.post('auth/logout');
  } catch { /* la sessió es tanca igualment al client */ }
  estat.usuari = null;
  await carregaSessio().catch(() => {});
  avisa('Has tancat la sessió.');
  navega('#/entra');
}

window.addEventListener('tp:sessio-caducada', () => {
  avisa('La sessió ha caducat. Torna a iniciar sessió.', 'error');
  navega('#/entra');
});

enCanviDeVista(pintaCapcalera);

(async function arrenca() {
  try {
    await carregaSessio();
  } catch (e) {
    pinta(document.getElementById('contingut'), html`
      <section class="container py-5 tp-error-global" role="alert">
        <h1>No podem connectar amb TripPlanner</h1>
        <p>${e.message}</p>
        <button class="btn btn-tp" type="button" id="boto-recarrega">Torna-ho a provar</button>
      </section>`);
    document.getElementById('boto-recarrega').addEventListener('click', () => location.reload());
    return;
  }
  await inicia();
})();
