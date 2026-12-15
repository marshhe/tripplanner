# TripPlanner

[![CI](https://github.com/marshhe/tripplanner/actions/workflows/ci.yml/badge.svg)](https://github.com/marshhe/tripplanner/actions/workflows/ci.yml)

Aplicació web per planificar viatges: cada persona crea els seus viatges (destí, dates i pressupost) i hi afegeix els llocs que vol visitar en l'ordre de la ruta, amb categoria, dia de visita, cost i notes.

Projecte 2 (Fase II) de l'assignatura **104740 Programació d'Aplicacions en Tecnologia Web** (Grau en Comunicació Interactiva, UAB).
Grup 18: Alexandra Salvador, Aixa Riera i Marcel Morcillo.

- **Aplicació publicada:** https://taller3.free.nf/tripplanner/
- **Compte de prova:** `marc@tripplanner.cat` / `Viatges2027`

![Detall d'un viatge amb l'itinerari](docs/captures/03-detall-viatge.png)

## Funcionalitats

- Registre, inici i tancament de sessió (correu i contrasenya). Opcionalment, accés amb **GitHub (OAuth 2.0)**.
- Llistat de viatges amb cerca, ordenació, estat (proper, en curs o fet) i ús del pressupost.
- Crear, editar i eliminar viatges (amb confirmació abans d'eliminar).
- Detall del viatge amb l'**itinerari**: afegir, editar, eliminar i reordenar llocs.
- Resum de llocs per categoria (consulta de 3 taules).
- Perfil: canviar el nom i la contrasenya, i eliminar el compte.
- Administració (rol `admin`): llistat d'usuaris amb el nombre de viatges i llocs, i baixa d'usuaris.
- Missatges d'èxit i d'error en totes les operacions, i errors per camp als formularis.

## Arquitectura

Aplicació **dèbilment acoblada en 3 capes**. La capa de presentació és una **SPA** que es renderitza al client (**CSR**) i parla amb la capa de negoci per una **API REST** (JSON).

```
Navegador (capa de presentació)          Servidor PHP                                  SGBD
┌──────────────────────────────┐  HTTP   ┌────────────────────────────────────────┐   ┌─────────────┐
│ index.html + assets/js       │  JSON   │ api/index.php  (API REST, controladors)│   │ MySQL       │
│ SPA · encaminador per hash   │ ──────► │ app/negoci     (serveis i regles)       │──►│ (PDO)       │
│ vistes renderitzades amb JS  │ ◄────── │ app/persistencia (DAO + DAOFactory)     │   │   o         │
│ Bootstrap 5 + CSS propi      │         │ app/model      (entitats)               │   │ Supabase    │
└──────────────────────────────┘         └────────────────────────────────────────┘   │ (API REST)  │
                                                                                         └─────────────┘
```

| Capa | Carpeta | Responsabilitat |
| --- | --- | --- |
| Presentació | `index.html`, `assets/` | Vistes, navegació SPA, validació prèvia al client, missatges |
| Negoci | `api/`, `app/api/`, `app/negoci/` | API REST, autenticació, autorització, validació, sanejament i regles de negoci |
| Persistència | `app/persistencia/` | Patró **DAO** amb interfícies i dues implementacions: MySQL (PDO) i Supabase (API REST) |

La capa de negoci només coneix les interfícies `UsuariDAO`, `ViatgeDAO`, `LlocDAO` i `CategoriaDAO`. La `DAOFactory` tria la implementació segons la configuració (`'persistencia' => 'mysql'` o `'supabase'`).

## Base de dades

```
usuaris 1 ──< viatges 1 ──< llocs >── 1 categories
intents_login (seguretat)
```

- Claus primàries i foranes amb `ON DELETE CASCADE` (usuari → viatges → llocs) i `ON DELETE RESTRICT` (categoria).
- Restriccions: correu únic, `CHECK (data_fi >= data_inici)`, pressupost entre 0 i 1.000.000, cost ≥ 0, ordre de visita únic dins de cada viatge.
- Esquema MySQL: `database/schema.sql` · Dades de prova: `database/dades_demo.sql` · Esquema Supabase/PostgreSQL: `database/supabase.sql`.

## Regles de negoci

| Codi | Regla | On s'aplica |
| --- | --- | --- |
| R1 | La data de fi no pot ser anterior a la d'inici. Un viatge dura com a màxim 365 dies. | `ViatgeServei` i `CHECK` a la BBDD |
| R2 | Pressupost entre 0 i 1.000.000 €. 0 vol dir sense límit. | `ViatgeServei` i `CHECK` |
| R3 | No es pot rebaixar el pressupost per sota del cost dels llocs ja afegits. | `ViatgeServei` |
| R4 | No es poden canviar les dates si deixen fora algun lloc amb data de visita. | `ViatgeServei` |
| R5 | Cada usuari només veu i modifica els seus viatges i llocs. | `ViatgeServei`, `LlocServei` (consultes filtrades per usuari) |
| L2 | La data de visita d'un lloc ha d'estar dins de les dates del viatge. | `LlocServei` |
| L3 | La suma dels costos dels llocs no pot superar el pressupost del viatge. | `LlocServei` |
| L4 | L'ordre de visita és correlatiu i es compacta en eliminar un lloc. | `LlocServei` + transacció al DAO |
| A1 | Un administrador no es pot eliminar a si mateix ni eliminar altres administradors. | `AdminServei` |

## Seguretat

- Contrasenyes xifrades amb `password_hash()` (bcrypt) i rehash automàtic.
- Consultes SQL preparades amb PDO (`ATTR_EMULATE_PREPARES = false`) per evitar injeccions SQL.
- Validació amb expressions regulars al servidor (i també al client) i sanejament de totes les entrades.
- Prevenció d'XSS: les plantilles del client escapen tots els valors i la pàgina té una **Content Security Policy** estricta (sense scripts ni estils en línia).
- Protecció **CSRF** amb testimoni per sessió a la capçalera `X-CSRF-Token`.
- Sessió segura: cookie `HttpOnly` i `SameSite`, regeneració de l'identificador en iniciar sessió i caducitat per inactivitat.
- Limitació d'intents d'inici de sessió (5 intents fallits en 15 minuts).
- Els errors tècnics es registren al servidor però mai es mostren a l'usuari. Les credencials de la BBDD són a `app/config/config.php`, que no es puja al repositori i que el `.htaccess` fa inaccessible.
- Autorització per codi: rol `usuari` o `admin` comprovat a cada petició de l'API.

## API REST

| Mètode | Ruta | Descripció |
| --- | --- | --- |
| GET | `/api/sessio` | Usuari actual i testimoni CSRF |
| POST | `/api/auth/registre` · `/api/auth/login` · `/api/auth/logout` | Autenticació |
| GET | `/api/oauth/github` | Inici de sessió amb GitHub |
| PUT / DELETE | `/api/perfil` · PUT `/api/perfil/contrasenya` | Perfil |
| GET / POST | `/api/viatges` | Llistat (amb `?q=` i `?ordre=`) i alta |
| GET / PUT / DELETE | `/api/viatges/{id}` | Detall amb llocs, modificació i baixa |
| POST | `/api/viatges/{id}/llocs` | Afegir un lloc |
| PUT / DELETE | `/api/llocs/{id}` | Modificar o eliminar un lloc |
| PATCH | `/api/llocs/{id}/ordre` | Moure un lloc amunt o avall |
| GET | `/api/categories` · `/api/resum` | Catàleg i estadístiques |
| GET | `/api/salut` | Estat del servei i de la connexió amb la base de dades |
| GET / DELETE | `/api/admin/usuaris[/{id}]` | Administració |

Les respostes tenen sempre la forma `{ "ok": true, "dades": …, "missatge": … }` o `{ "ok": false, "error": …, "errors": { camp: missatge } }` amb el codi HTTP adequat (200, 201, 401, 403, 404, 409, 419, 422, 429, 500).

## Tecnologies

HTML5, CSS3, Bootstrap 5.3, JavaScript (mòduls ES), PHP 8 (POO), MySQL 8 / MariaDB (o PostgreSQL a Supabase), Git i GitHub. Allotjament a InfinityFree.

## Instal·lació en local

```bash
# 1. Base de dades
mysql -u root -e "CREATE DATABASE tripplanner CHARACTER SET utf8mb4"
mysql -u root tripplanner < database/schema.sql
mysql -u root tripplanner < database/dades_demo.sql

# 2. Configuració
cp app/config/config.example.php app/config/config.php   # i omple les dades

# 3. Servidor de desenvolupament
php -S 127.0.0.1:8080 tests/router-local.php

# 4. Proves de l'API
bash tests/proves-api.sh
```

## Desplegament a InfinityFree

1. Crea una base de dades MySQL des del panell i importa `database/schema.sql` i `database/dades_demo.sql` amb phpMyAdmin.
2. Puja tot el contingut del repositori a `htdocs/`.
3. Crea `app/config/config.php` a partir de l'exemple amb les dades de la base de dades.

## Estructura

```
├── index.html               SPA (punt d'entrada de la capa de presentació)
├── assets/
│   ├── css/app.css          Estils propis
│   ├── js/                  app.js, router.js, api.js, ui.js, estat.js
│   │   └── vistes/          entra, viatges, viatge-form, viatge-detall, perfil, admin
│   ├── fonts/  img/  vendor/bootstrap/
├── api/index.php            Controlador frontal de l'API REST
├── app/
│   ├── bootstrap.php        Configuració, autocàrrega, sessió i capçaleres
│   ├── api/                 Encaminador, petició, resposta i controladors
│   ├── negoci/              Serveis, validador, sanejador i errors
│   ├── persistencia/        Interfícies DAO, DAOFactory, Database (PDO)
│   │   ├── mysql/           Implementació MySQL
│   │   └── supabase/        Implementació Supabase (API REST)
│   ├── model/               Usuari, Viatge, Lloc
│   ├── seguretat/           Csrf
│   └── config/              config.example.php (config.php no es versiona)
├── database/                schema.sql, dades_demo.sql, supabase.sql
├── docs/                    Documentació i captures
└── tests/                   proves-api.sh, router-local.php
```
