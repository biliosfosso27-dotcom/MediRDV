-- ============================================================
--  MediRDV — Données de test (seeds)
--  Exécuter APRÈS schema.sql
-- ============================================================

USE rdv_medical;

-- ============================================================
-- Spécialités
-- ============================================================
INSERT INTO specialites (id, nom, icone) VALUES
  (1, 'Médecine générale', 'stethoscope'),
  (2, 'Cardiologie',       'heart'),
  (3, 'Pédiatrie',         'smile'),
  (4, 'Ophtalmologie',     'eye'),
  (5, 'Dermatologie',      'droplet'),
  (6, 'Gynécologie',       'activity'),
  (7, 'Dentaire',          'tooth');

-- ============================================================
-- Utilisateurs
-- password_hash('Admin@1234',   PASSWORD_BCRYPT) → $2y$12$...
-- password_hash('Medecin@1234', PASSWORD_BCRYPT)
-- password_hash('Patient@1234', PASSWORD_BCRYPT)
-- Les hashes ci-dessous sont calculés avec cost=12
-- ============================================================

-- Admin
INSERT INTO users (id, email, password, role, nom, prenom, telephone, actif) VALUES
(1, 'admin@rdvmedical.cm',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- Admin@1234 (placeholder bcrypt)
 'admin', 'Admin', 'Super', NULL, 1);

-- Médecins (5)
INSERT INTO users (id, email, password, role, nom, prenom, telephone, actif) VALUES
(2,  'marie.djiofack@rdvmedical.cm',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medecin', 'Djiofack', 'Marie',   NULL, 1),
(3,  'eric.ngono@rdvmedical.cm',       '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medecin', 'Ngono',    'Eric',    NULL, 1),
(4,  'sophie.fotso@rdvmedical.cm',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medecin', 'Fotso',    'Sophie',  NULL, 1),
(5,  'achille.mbarga@rdvmedical.cm',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medecin', 'Mbarga',   'Achille', NULL, 1),
(6,  'grace.tchoumi@rdvmedical.cm',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medecin', 'Tchoumi',  'Grâce',   NULL, 1);

-- Patients (10)
INSERT INTO users (id, email, password, role, nom, prenom, telephone, actif) VALUES
(7,  'paul.biya@patient.cm',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Biya',     'Paul',     NULL, 1),
(8,  'alice.mbele@patient.cm',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Mbele',    'Alice',    NULL, 1),
(9,  'jean.foka@patient.cm',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Foka',     'Jean',     NULL, 1),
(10, 'celine.ngo@patient.cm',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Ngo',      'Céline',   NULL, 1),
(11, 'marc.essomba@patient.cm',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Essomba',  'Marc',     NULL, 1),
(12, 'rita.abena@patient.cm',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Abena',    'Rita',     NULL, 1),
(13, 'felix.atangana@patient.cm', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Atangana', 'Félix',    NULL, 1),
(14, 'diane.owona@patient.cm',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Owona',    'Diane',    NULL, 1),
(15, 'simon.noah@patient.cm',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Noah',     'Simon',    NULL, 1),
(16, 'helene.mvondo@patient.cm',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'Mvondo',   'Hélène',   NULL, 1);

-- ============================================================
-- Profils médecins
-- ============================================================
INSERT INTO medecins (id, user_id, specialite_id, numero_ordre, bio, adresse_cabinet, ville, duree_rdv, tarif) VALUES
(1, 2, 1, 'CM-GEN-001', 'Médecin généraliste avec 15 ans d\'expérience, spécialisée dans le suivi des maladies chroniques.', 'Rue des Hibiscus, Bastos', 'Yaoundé', 30, 2500.00),
(2, 3, 2, 'CM-CAR-042', 'Cardiologue interventionnel, ancien interne des Hôpitaux de Paris.', 'Avenue de la Liberté, Akwa', 'Douala',  45, 15000.00),
(3, 4, 3, 'CM-PED-017', 'Pédiatre passionnée, spécialisée en néonatologie et suivi de croissance.', 'Quartier Centre Ville', 'Yaoundé', 30, 8000.00),
(4, 5, 4, 'CM-OPH-009', 'Ophtalmologiste expert en chirurgie réfractive et rétinopathie.', 'Boulevard de la Réunification, Bonapriso', 'Douala', 30, 12000.00),
(5, 6, 5, 'CM-DER-031', 'Dermatologue clinique et esthétique, traitements des affections cutanées tropicales.', 'Avenue Kennedy, Bastos', 'Yaoundé', 30, 10000.00);

-- ============================================================
-- Disponibilités hebdomadaires (Lundi=0 … Vendredi=4)
-- ============================================================
INSERT INTO disponibilites (medecin_id, jour_semaine, heure_debut, heure_fin) VALUES
-- Dr Djiofack (Générale) : Lun-Ven 08:00-13:00 et 15:00-18:00
(1, 0, '08:00', '13:00'), (1, 0, '15:00', '18:00'),
(1, 1, '08:00', '13:00'), (1, 1, '15:00', '18:00'),
(1, 2, '08:00', '13:00'), (1, 2, '15:00', '18:00'),
(1, 3, '08:00', '13:00'), (1, 3, '15:00', '18:00'),
(1, 4, '08:00', '12:00'),
-- Dr Ngono (Cardio) : Mar-Jeu 09:00-17:00
(2, 1, '09:00', '17:00'),
(2, 2, '09:00', '17:00'),
(2, 3, '09:00', '17:00'),
-- Dr Fotso (Pédiatrie) : Lun-Ven 08:30-12:30 et 14:00-17:00
(3, 0, '08:30', '12:30'), (3, 0, '14:00', '17:00'),
(3, 1, '08:30', '12:30'), (3, 1, '14:00', '17:00'),
(3, 2, '08:30', '12:30'), (3, 2, '14:00', '17:00'),
(3, 3, '08:30', '12:30'), (3, 3, '14:00', '17:00'),
(3, 4, '08:30', '12:30'),
-- Dr Mbarga (Ophtalmo) : Lun/Mer/Ven 08:00-16:00
(4, 0, '08:00', '16:00'),
(4, 2, '08:00', '16:00'),
(4, 4, '08:00', '16:00'),
-- Dr Tchoumi (Dermato) : Lun-Ven 10:00-18:00
(5, 0, '10:00', '18:00'),
(5, 1, '10:00', '18:00'),
(5, 2, '10:00', '18:00'),
(5, 3, '10:00', '18:00'),
(5, 4, '10:00', '16:00');

-- ============================================================
-- Rendez-vous de test (statuts variés)
-- Les dates sont relatives pour rester valides dans le temps
-- ============================================================
INSERT INTO rendez_vous (patient_id, medecin_id, date_heure, duree, statut, motif, rappel_envoye) VALUES
-- RDV à venir (confirme)
(7,  1, DATE_ADD(NOW(), INTERVAL 2 DAY)  + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_ADD(NOW(), INTERVAL 2 DAY))  MINUTE - INTERVAL SECOND(DATE_ADD(NOW(), INTERVAL 2 DAY)) SECOND + INTERVAL 9 HOUR, 30, 'confirme', 'Renouvellement d\'ordonnance', 0),
(8,  2, DATE_ADD(NOW(), INTERVAL 3 DAY)  + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_ADD(NOW(), INTERVAL 3 DAY))  MINUTE - INTERVAL SECOND(DATE_ADD(NOW(), INTERVAL 3 DAY)) SECOND + INTERVAL 10 HOUR, 45, 'confirme', 'Douleurs thoraciques intermittentes', 0),
(9,  3, DATE_ADD(NOW(), INTERVAL 1 DAY)  + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_ADD(NOW(), INTERVAL 1 DAY))  MINUTE - INTERVAL SECOND(DATE_ADD(NOW(), INTERVAL 1 DAY)) SECOND + INTERVAL 9 HOUR, 30, 'en_attente','Suivi vaccins enfant de 2 ans', 0),
(10, 4, DATE_ADD(NOW(), INTERVAL 5 DAY)  + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_ADD(NOW(), INTERVAL 5 DAY))  MINUTE - INTERVAL SECOND(DATE_ADD(NOW(), INTERVAL 5 DAY)) SECOND + INTERVAL 14 HOUR, 30, 'confirme', 'Baisse de vision œil gauche', 0),
(11, 5, DATE_ADD(NOW(), INTERVAL 4 DAY)  + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_ADD(NOW(), INTERVAL 4 DAY))  MINUTE - INTERVAL SECOND(DATE_ADD(NOW(), INTERVAL 4 DAY)) SECOND + INTERVAL 11 HOUR, 30, 'confirme', 'Éruption cutanée persistante', 0),
-- RDV passés (termine / annule / absent)
(7,  1, DATE_SUB(NOW(), INTERVAL 7  DAY) + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_SUB(NOW(), INTERVAL 7  DAY)) MINUTE - INTERVAL SECOND(DATE_SUB(NOW(), INTERVAL 7  DAY)) SECOND + INTERVAL 9 HOUR, 30, 'termine',  'Grippe saisonnière', 1),
(8,  1, DATE_SUB(NOW(), INTERVAL 14 DAY) + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_SUB(NOW(), INTERVAL 14 DAY)) MINUTE - INTERVAL SECOND(DATE_SUB(NOW(), INTERVAL 14 DAY)) SECOND + INTERVAL 10 HOUR, 30, 'annule',   'Douleurs abdominales', 1),
(9,  2, DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_SUB(NOW(), INTERVAL 10 DAY)) MINUTE - INTERVAL SECOND(DATE_SUB(NOW(), INTERVAL 10 DAY)) SECOND + INTERVAL 9 HOUR, 45, 'absent',   'Palpitations cardiaques', 1),
(12, 3, DATE_SUB(NOW(), INTERVAL 3  DAY) + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_SUB(NOW(), INTERVAL 3  DAY)) MINUTE - INTERVAL SECOND(DATE_SUB(NOW(), INTERVAL 3  DAY)) SECOND + INTERVAL 8 HOUR + INTERVAL 30 MINUTE, 30, 'termine', 'Fièvre enfant', 1),
(13, 4, DATE_SUB(NOW(), INTERVAL 5  DAY) + INTERVAL 0  SECOND - INTERVAL MINUTE(DATE_SUB(NOW(), INTERVAL 5  DAY)) MINUTE - INTERVAL SECOND(DATE_SUB(NOW(), INTERVAL 5  DAY)) SECOND + INTERVAL 14 HOUR, 30, 'termine', 'Contrôle annuel vision', 1);

-- ============================================================
-- Historique des statuts
-- ============================================================
INSERT INTO rdv_historique (rdv_id, ancien_statut, nouveau_statut, modifie_par, commentaire) VALUES
(6,  'en_attente', 'confirme',  2, 'Confirmation automatique'),
(6,  'confirme',   'termine',   2, 'Consultation terminée'),
(7,  'en_attente', 'confirme',  2, 'Confirmation automatique'),
(7,  'confirme',   'annule',    8, 'Patient indisponible'),
(8,  'en_attente', 'confirme',  3, 'Confirmation automatique'),
(8,  'confirme',   'absent',    3, 'Patient ne s\'est pas présenté');

-- ============================================================
-- Notifications exemple
-- ============================================================
INSERT INTO notifications (user_id, type, contenu, lu) VALUES
(7,  'rdv_confirme',  'Votre RDV avec Dr. Marie Djiofack a été confirmé.', 0),
(8,  'rdv_confirme',  'Votre RDV avec Dr. Eric Ngono a été confirmé.', 0),
(9,  'rdv_en_attente','Votre demande de RDV est en attente de confirmation.', 0),
(7,  'rappel_rdv',    'Rappel : vous avez un RDV demain à 09h00.', 1);

-- ============================================================
-- Régénérer les mots de passe bcrypt corrects via PHP
-- (les hashes ci-dessus sont des placeholders — exécuter fix_passwords.php)
-- ============================================================
