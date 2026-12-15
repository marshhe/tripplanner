<?php
/**
 * TripPlanner · Configuració
 *
 * Copia aquest fitxer com a config.php i omple els valors.
 * config.php NO es puja mai a GitHub (és al .gitignore).
 */
return [
    // Entorn: 'produccio' amaga els detalls dels errors; 'desenvolupament' els registra amb més detall
    'entorn' => 'produccio',

    // URL pública de l'aplicació, sense barra final (s'usa per a l'OAuth)
    'url_base' => 'https://el-teu-domini.free.nf',

    // Capa de persistència: 'mysql' (DAO + PDO) o 'supabase' (DAO + API REST de Supabase)
    'persistencia' => 'mysql',

    // MySQL (InfinityFree: panell > MySQL Databases)
    'db' => [
        'host'     => 'sqlXXX.infinityfree.com',
        'port'     => 3306,
        'nom'      => 'if0_XXXXXXXX_tripplanner',
        'usuari'   => 'if0_XXXXXXXX',
        'contrasenya' => 'POSA_AQUI_LA_CONTRASENYA',
    ],

    // Supabase (només si 'persistencia' => 'supabase')
    'supabase' => [
        'url' => 'https://XXXXXXXX.supabase.co',
        // Clau secreta (service_role / secret key). Només al servidor, mai al navegador.
        'clau_servei' => 'POSA_AQUI_LA_CLAU',
    ],

    // OAuth amb GitHub (opcional). Si queda buit, el botó no apareix.
    'github_oauth' => [
        'client_id'     => '',
        'client_secret' => '',
    ],
];
