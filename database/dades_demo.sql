-- =====================================================================
-- TripPlanner · Dades de demostració
-- Usuari de prova: marc@tripplanner.cat / Viatges2027
-- (La contrasenya del compte d''administració es lliura a part.)
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO usuaris (id_usuari, nom, email, contrasenya, rol, data_registre) VALUES
  (1, 'Administració TripPlanner', 'admin@tripplanner.cat', '$2y$10$D489uHCUFqW6e1uLa.L8rONlEJ6OlxxJVe/l5KsusLX9CYzC/4o5G', 'admin', '2026-11-20 10:00:00'),
  (2, 'Marc Soler', 'marc@tripplanner.cat', '$2y$10$Qysxp6pyEm/FPA/dyHGuKOK0.1U7rGrfUhXP/nDir4P80EmqF0rDe', 'usuari', '2026-11-22 18:30:00');

INSERT INTO viatges (id_viatge, id_usuari, titol, desti, data_inici, data_fi, pressupost, descripcio) VALUES
  (1, 2, 'Escapada a Roma', 'Roma, Itàlia', '2027-03-12', '2027-03-15', 450.00, 'Quatre dies per veure la Roma clàssica amb pressupost ajustat.'),
  (2, 2, 'Cap de setmana a Lisboa', 'Lisboa, Portugal', '2027-04-02', '2027-04-05', 380.00, 'Miradors, tramvia 28 i pastéis de nata.'),
  (3, 2, 'Interrail per Praga', 'Praga, Txèquia', '2027-07-10', '2027-07-17', 700.00, NULL);

INSERT INTO llocs (id_viatge, id_categoria, nom_lloc, adreca, ordre_visita, data_visita, cost_estimat, notes) VALUES
  (1, 1, 'Colosseu', 'Piazza del Colosseo, Roma', 1, '2027-03-12', 18.00, 'Comprar l''entrada per avançat.'),
  (1, 1, 'Fontana di Trevi', 'Piazza di Trevi, Roma', 2, '2027-03-13', 0.00, 'Anar-hi a primera hora.'),
  (1, 1, 'Panteó', 'Piazza della Rotonda, Roma', 3, '2027-03-13', 5.00, NULL),
  (2, 6, 'Tramvia 28', 'Martim Moniz, Lisboa', 1, '2027-04-02', 3.10, 'Agafar-lo al principi de la línia per seure.'),
  (2, 4, 'Pastéis de Belém', 'Rua de Belém 84, Lisboa', 2, '2027-04-03', 8.00, NULL);
