<?php
declare(strict_types=1);

class RendezVous
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    private function baseSelect(): string
    {
        return '
            SELECT rv.*,
                   up.nom AS patient_nom, up.prenom AS patient_prenom, up.email AS patient_email, up.photo AS patient_photo,
                   um.nom AS medecin_nom, um.prenom AS medecin_prenom,
                   m.id AS medecin_id, m.tarif, m.duree_rdv,
                   s.nom AS specialite_nom
            FROM rendez_vous rv
            JOIN users up ON up.id = rv.patient_id
            JOIN medecins m ON m.id = rv.medecin_id
            JOIN users um ON um.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
        ';
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare($this->baseSelect() . ' WHERE rv.id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForPatient(int $id, int $patientId): ?array
    {
        $s = $this->db->prepare($this->baseSelect() . ' WHERE rv.id = ? AND rv.patient_id = ?');
        $s->execute([$id, $patientId]);
        return $s->fetch() ?: null;
    }

    public function findForMedecin(int $id, int $medecinId): ?array
    {
        $s = $this->db->prepare($this->baseSelect() . ' WHERE rv.id = ? AND rv.medecin_id = ?');
        $s->execute([$id, $medecinId]);
        return $s->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $s = $this->db->prepare('
            INSERT INTO rendez_vous (patient_id, medecin_id, date_heure, duree, statut, motif)
            VALUES (:patient_id, :medecin_id, :date_heure, :duree, :statut, :motif)
        ');
        $s->execute([
            'patient_id' => $data['patient_id'],
            'medecin_id' => $data['medecin_id'],
            'date_heure' => $data['date_heure'],
            'duree'      => $data['duree'],
            'statut'     => $data['statut']  ?? 'en_attente',
            'motif'      => $data['motif']   ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatut(int $id, string $statut, int $modifiedBy): void
    {
        $this->db->prepare(
            'UPDATE rendez_vous SET statut = ? WHERE id = ?'
        )->execute([$statut, $id]);
    }

    public function updateConsultation(int $id, ?string $encryptedNotes, string $statut, int $userId): void
    {
        $this->db->prepare(
            'UPDATE rendez_vous SET notes_medecin = ?, statut = ? WHERE id = ?'
        )->execute([$encryptedNotes, $statut, $id]);
        $this->logStatutChange($id, null, $statut, $userId, 'Mise à jour consultation');
    }

    public function logStatutChange(int $rdvId, ?string $ancien, string $nouveau, int $userId, string $comment = ''): void
    {
        $this->db->prepare('
            INSERT INTO rdv_historique (rdv_id, ancien_statut, nouveau_statut, modifie_par, commentaire)
            VALUES (?, ?, ?, ?, ?)
        ')->execute([$rdvId, $ancien, $nouveau, $userId, $comment]);
    }

    // ---- Queries patient --------------------------------------------------

    public function upcomingForPatient(int $patientId, int $limit = 100): array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.patient_id = ? AND rv.date_heure >= NOW() AND rv.statut NOT IN ("annule")
            ORDER BY rv.date_heure ASC
            LIMIT ?
        ');
        $s->execute([$patientId, $limit]);
        return $s->fetchAll();
    }

    public function historyForPatient(int $patientId, int $limit = 100): array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.patient_id = ? AND (rv.date_heure < NOW() OR rv.statut IN ("annule","absent","termine"))
            ORDER BY rv.date_heure DESC
            LIMIT ?
        ');
        $s->execute([$patientId, $limit]);
        return $s->fetchAll();
    }

    public function statsForPatient(int $patientId): array
    {
        $s = $this->db->prepare('
            SELECT
                SUM(CASE WHEN date_heure >= NOW() AND statut NOT IN ("annule") THEN 1 ELSE 0 END) AS a_venir,
                SUM(CASE WHEN date_heure < NOW() THEN 1 ELSE 0 END) AS passes,
                SUM(CASE WHEN statut = "annule" THEN 1 ELSE 0 END) AS annules
            FROM rendez_vous WHERE patient_id = ?
        ');
        $s->execute([$patientId]);
        return $s->fetch();
    }

    public function countUpcomingForPatient(int $patientId): int
    {
        $s = $this->db->prepare(
            'SELECT COUNT(*) FROM rendez_vous WHERE patient_id = ? AND date_heure >= NOW() AND statut NOT IN ("annule")'
        );
        $s->execute([$patientId]);
        return (int)$s->fetchColumn();
    }

    public function patientHasRdvOnDay(int $patientId, int $medecinId, string $date): bool
    {
        $s = $this->db->prepare('
            SELECT COUNT(*) FROM rendez_vous
            WHERE patient_id = ? AND medecin_id = ? AND DATE(date_heure) = ? AND statut NOT IN ("annule")
        ');
        $s->execute([$patientId, $medecinId, $date]);
        return (bool)$s->fetchColumn();
    }

    public function slotTaken(int $medecinId, string $dateHeure): bool
    {
        $s = $this->db->prepare(
            'SELECT COUNT(*) FROM rendez_vous WHERE medecin_id = ? AND date_heure = ? AND statut NOT IN ("annule")'
        );
        $s->execute([$medecinId, $dateHeure]);
        return (bool)$s->fetchColumn();
    }

    // ---- Queries médecin -------------------------------------------------

    public function forMedecinOnDate(int $medecinId, string $date): array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.medecin_id = ? AND DATE(rv.date_heure) = ?
            ORDER BY rv.date_heure ASC
        ');
        $s->execute([$medecinId, $date]);
        return $s->fetchAll();
    }

    public function nextForMedecin(int $medecinId): ?array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.medecin_id = ? AND rv.date_heure >= NOW() AND rv.statut NOT IN ("annule")
            ORDER BY rv.date_heure ASC LIMIT 1
        ');
        $s->execute([$medecinId]);
        return $s->fetch() ?: null;
    }

    public function statsForMedecin(int $medecinId, string $period = 'week'): array
    {
        $condition = match ($period) {
            'week'  => 'YEARWEEK(rv.date_heure) = YEARWEEK(NOW())',
            'month' => 'MONTH(rv.date_heure) = MONTH(NOW()) AND YEAR(rv.date_heure) = YEAR(NOW())',
            default => '1=1',
        };
        $s = $this->db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) AS termines,
                SUM(CASE WHEN statut = 'absent'  THEN 1 ELSE 0 END) AS absents
            FROM rendez_vous rv
            WHERE rv.medecin_id = ? AND $condition
        ");
        $s->execute([$medecinId]);
        return $s->fetch();
    }

    public function recentCancellations(int $medecinId, int $limit = 3): array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.medecin_id = ? AND rv.statut = "annule"
            ORDER BY rv.created_at DESC
            LIMIT ' . $limit
        );
        $s->execute([$medecinId]);
        return $s->fetchAll();
    }

    public function forCalendar(int $medecinId, string $start, string $end): array
    {
        $s = $this->db->prepare($this->baseSelect() . '
            WHERE rv.medecin_id = ? AND rv.date_heure BETWEEN ? AND ?
            ORDER BY rv.date_heure
        ');
        $s->execute([$medecinId, $start, $end]);
        return $s->fetchAll();
    }

    // ---- Admin -----------------------------------------------------------

    public function countThisMonth(): int
    {
        $s = $this->db->query(
            'SELECT COUNT(*) FROM rendez_vous WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())'
        );
        return (int)$s->fetchColumn();
    }

    public function cancellationRate(): string
    {
        $s = $this->db->query('
            SELECT ROUND(
                100.0 * SUM(CASE WHEN statut = "annule" THEN 1 ELSE 0 END) / NULLIF(COUNT(*),0)
            , 1) AS rate FROM rendez_vous
        ');
        return ($s->fetchColumn() ?? '0') . '%';
    }

    public function countBySpecialite(): array
    {
        $s = $this->db->query('
            SELECT s.nom AS specialite, COUNT(*) AS nb
            FROM rendez_vous rv
            JOIN medecins m ON m.id = rv.medecin_id
            JOIN specialites s ON s.id = m.specialite_id
            GROUP BY s.id, s.nom ORDER BY nb DESC
        ');
        return $s->fetchAll();
    }

    public function monthlyCounts(int $months = 6): array
    {
        $s = $this->db->prepare('
            SELECT DATE_FORMAT(date_heure, "%Y-%m") AS mois, COUNT(*) AS nb
            FROM rendez_vous
            WHERE date_heure >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY mois ORDER BY mois
        ');
        $s->execute([$months]);
        return $s->fetchAll();
    }

    public function reportByMedecin(int $mois, int $annee): array
    {
        $s = $this->db->prepare('
            SELECT u.nom, u.prenom, s.nom AS specialite,
                   SUM(CASE WHEN rv.statut = "termine" THEN 1 ELSE 0 END) AS nb_consulte,
                   SUM(CASE WHEN rv.statut = "annule"  THEN 1 ELSE 0 END) AS nb_annule,
                   SUM(CASE WHEN rv.statut = "absent"  THEN 1 ELSE 0 END) AS nb_absent
            FROM rendez_vous rv
            JOIN medecins m ON m.id = rv.medecin_id
            JOIN users u    ON u.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
            WHERE MONTH(rv.date_heure) = ? AND YEAR(rv.date_heure) = ?
            GROUP BY m.id, u.nom, u.prenom, s.nom
            ORDER BY nb_consulte DESC
        ');
        $s->execute([$mois, $annee]);
        return $s->fetchAll();
    }

    public function reportBySpecialite(int $mois, int $annee): array
    {
        $s = $this->db->prepare('
            SELECT s.nom AS specialite, COUNT(*) AS nb
            FROM rendez_vous rv
            JOIN medecins m ON m.id = rv.medecin_id
            JOIN specialites s ON s.id = m.specialite_id
            WHERE MONTH(rv.date_heure) = ? AND YEAR(rv.date_heure) = ?
            GROUP BY s.id ORDER BY nb DESC
        ');
        $s->execute([$mois, $annee]);
        return $s->fetchAll();
    }

    // ---- Cron job --------------------------------------------------------

    public function pendingReminders(): array
    {
        $s = $this->db->query($this->baseSelect() . '
            WHERE rv.statut = "confirme"
              AND rv.rappel_envoye = 0
              AND rv.date_heure BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 25 HOUR)
        ');
        return $s->fetchAll();
    }

    public function markReminderSent(int $id): void
    {
        $this->db->prepare('UPDATE rendez_vous SET rappel_envoye = 1 WHERE id = ?')->execute([$id]);
    }
}
