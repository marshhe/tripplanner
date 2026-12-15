#!/usr/bin/env bash
# Proves de l'API REST de TripPlanner (requereix el servidor local en marxa)
#   php -S 127.0.0.1:8080 tests/router-local.php
# Ús: bash tests/proves-api.sh
set -u
URL="${1:-http://127.0.0.1:8080}"
J=$(mktemp); OK=0; KO=0
prova() { # descripcio codi_esperat codi_obtingut
  if [ "$2" = "$3" ]; then OK=$((OK+1)); echo "  ✔ $1"; else KO=$((KO+1)); echo "  ✘ $1 (esperat $2, obtingut $3)"; fi
}
csrf() { curl -s -c "$J" -b "$J" "$URL/api/sessio" | php -r 'echo json_decode(stream_get_contents(STDIN),true)["dades"]["csrf"];'; }
req() { # metode ruta cos -> codi HTTP
  curl -s -o /tmp/resposta.json -w '%{http_code}' -c "$J" -b "$J" -X "$1" -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' ${3:+-d "$3"} "$URL/api/$2"
}
T=$(csrf)
echo "Servei"
prova "Estat del servei i de la base de dades" 200 "$(req GET salut)"
echo "Autenticació"
prova "Sense sessió no es poden veure viatges" 401 "$(req GET viatges)"
T=x; prova "Sense testimoni CSRF es rebutja" 419 "$(req POST auth/login '{}')"; T=$(csrf)
prova "Contrasenya incorrecta" 401 "$(req POST auth/login '{"email":"marc@tripplanner.cat","contrasenya":"dolenta123"}')"
prova "Registre amb dades no vàlides" 422 "$(req POST auth/registre '{"nom":"A","email":"no","contrasenya":"curta","confirmacio":"x"}')"
prova "Registre amb correu repetit" 409 "$(req POST auth/registre '{"nom":"Marc","email":"marc@tripplanner.cat","contrasenya":"Viatges2027","confirmacio":"Viatges2027"}')"
prova "Inici de sessió correcte" 200 "$(req POST auth/login '{"email":"marc@tripplanner.cat","contrasenya":"Viatges2027"}')"
T=$(csrf)
echo "Viatges"
prova "Llistat de viatges" 200 "$(req GET viatges)"
prova "Viatge d'un altre usuari o inexistent" 404 "$(req GET viatges/999)"
prova "Data de fi anterior a la d'inici" 422 "$(req POST viatges '{"titol":"Prova","desti":"Girona","data_inici":"2027-05-10","data_fi":"2027-05-01"}')"
prova "Crear un viatge" 201 "$(req POST viatges '{"titol":"Prova","desti":"Girona","data_inici":"2027-05-01","data_fi":"2027-05-03","pressupost":"100"}')"
ID=$(php -r 'echo json_decode(file_get_contents("/tmp/resposta.json"),true)["dades"]["id"];')
echo "Llocs"
prova "Lloc amb data fora del viatge" 422 "$(req POST viatges/$ID/llocs '{"nom":"Catedral","id_categoria":1,"data_visita":"2027-06-01"}')"
prova "Lloc que supera el pressupost" 422 "$(req POST viatges/$ID/llocs '{"nom":"Catedral","id_categoria":1,"cost_estimat":"150"}')"
prova "Lloc amb categoria inexistent" 422 "$(req POST viatges/$ID/llocs '{"nom":"Catedral","id_categoria":99}')"
prova "Afegir un lloc" 201 "$(req POST viatges/$ID/llocs '{"nom":"Catedral","id_categoria":1,"cost_estimat":"7"}')"
L=$(php -r 'echo json_decode(file_get_contents("/tmp/resposta.json"),true)["dades"]["id"];')
prova "Rebaixar el pressupost per sota del cost previst" 422 "$(req PUT viatges/$ID '{"titol":"Prova","desti":"Girona","data_inici":"2027-05-01","data_fi":"2027-05-03","pressupost":"5"}')"
prova "Moure el primer lloc amunt no és possible" 409 "$(req PATCH llocs/$L/ordre '{"direccio":"amunt"}')"
prova "Eliminar el lloc" 200 "$(req DELETE llocs/$L)"
prova "Eliminar el viatge (i els llocs en cascada)" 200 "$(req DELETE viatges/$ID)"
echo "Autorització"
prova "Un usuari normal no accedeix a l'administració" 403 "$(req GET admin/usuaris)"
prova "Ruta inexistent" 404 "$(req GET no-existeix)"
prova "Tancar la sessió" 200 "$(req POST auth/logout)"
echo "Seguretat del servidor"
prova "La carpeta app no és accessible" 403 "$(curl -s -o /dev/null -w '%{http_code}' "$URL/app/config/config.php")"
prova "La carpeta database no és accessible" 403 "$(curl -s -o /dev/null -w '%{http_code}' "$URL/database/schema.sql")"
echo; echo "Resultat: $OK correctes, $KO errors"; rm -f "$J"; [ "$KO" = 0 ]
