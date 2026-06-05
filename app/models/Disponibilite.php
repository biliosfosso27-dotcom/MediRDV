<?php
declare(strict_types=1);

class Disponibilite
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function forMedecin(int $medecinId): array
    {
        $s = $this->db->prepare(
            'SELECT * FROM disponibilites WHERE medecin_id = ? ORDER BY jour_semaine, heure_debut'
        );
        $s->execute([$medecinId]);
        return $s->fetchAll();
    }

    public function create(array $data): int
    {
        $s = $this->db->prepare('
            INSERT INTO disponibilites (medecin_id, jour_semaine, heure_debut, heure_fin)
            VALUES (:medecin_id, :jour_semaine, :heure_debut, :heure_fin)
        ');
        $s->execute($data);
        return (int)$this->db->lastInsertId();
    }

    public function deleteForMedecin(int $medecinId): void
    {
        $this->db->prepare('DELETE FROM disponibilites WHERE medecin_id = ?')->execute([$medecinId]);
    }

    /**
     * Calcule les créneaux libres pour un médecin à une date donnée.
     * Prend en compte : disponibilités hebdo, indisponibilités ponctuelles, RDV existants.
     *
     * @return list<array{datetime: string, label: string}>
     */
    public function availableSlots(int $medecinId, string $date, int $duree, int $minTimestamp): array
    {
        $dow = (int)date('N', strtotime($date)) - 1; // 0=Lundi … 6=Dimanche

        // Plages de travail ce jour
        $ranges = $this->db->prepare(
            'SELECT heure_debut, heure_fin FROM disponibilites WHERE medecin_id = ? AND jour_semaine = ?'
        );
        $ranges->execute([$medecinId, $dow]);
        $plages = $ranges->fetchAll();

        if (!$plages) return [];

        // RDV déjà pris ce jour
        $taken = $this->db->prepare(
            'SELECT date_heure FROM rendez_vous
             WHERE medecin_id = ? AND DATE(date_heure) = ? AND statut NOT IN ("annule")'
        );
        $taken->execute([$medecinId, $date]);
        $prisTimes = array_column($taken->fetchAll(), 'date_heure');
        $prisSet   = [];
        foreach ($prisTimes as $dt) {
            $prisSet[date('H:i', strtotime($dt))] = true;
        }

        // Indisponibilités ponctuelles
        $indisp = $this->db->prepare('
            SELECT date_debut, date_fin FROM indisponibilites
            WHERE medecin_id = ? AND date_debut <= ? AND date_fin >= ?
        ');
        $indisp->execute([$medecinId, $date . ' 23:59:59', $date . ' 00:00:00']);
        $bloquees = $indisp->fetchAll();

        $slots = [];
        foreach ($plages as ['heure_debut' => $debut, 'heure_fin' => $fin]) {
            $cursor = strtotime("$date $debut");
            $endTs  = strtotime("$date $fin");

            while ($cursor + $duree * 60 <= $endTs) {
                $hm       = date('H:i', $cursor);
                $datetime = "$date $hm:00";

                // Filtres
                if ($cursor >= $minTimestamp
                    && !isset($prisSet[$hm])
                    && !$this->isInBloquees($cursor, $duree, $bloquees)
                ) {
                    $slots[] = ['datetime' => $datetime, 'label' => $hm];
                }
                $cursor += $duree * 60;
            }
        }
        return $slots;
    }

    private function isInBloquees(int $ts, int $durée, array $bloquees): bool
    {
        $tsEnd = $ts + $durée * 60;
        foreach ($bloquees as ['date_debut' => $d, 'date_fin' => $f]) {
            if ($ts < strtotime($f) && $tsEnd > strtotime($d)) return true;
        }
        return false;
    }
}

// ---- Indisponibilite (modèle simple, même fichier pour garder la structure légère) ----

class Indisponibilite
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function create(array $data): int
    {
        $s = $this->db->prepare('
            INSERT INTO indisponibilites (medecin_id, date_debut, date_fin, motif)
            VALUES (:medecin_id, :date_debut, :date_fin, :motif)
        ');
        $s->execute($data);
        return (int)$this->db->lastInsertId();
    }

    public function forMedecin(int $medecinId): array
    {
        $s = $this->db->prepare(
            'SELECT * FROM indisponibilites
             WHERE medecin_id = ? AND date_fin >= NOW()
             ORDER BY date_debut ASC'
        );
        $s->execute([$medecinId]);
        return $s->fetchAll();
    }

    public function delete(int $id, int $medecinId): void
    {
        $this->db->prepare(
            'DELETE FROM indisponibilites WHERE id = ? AND medecin_id = ?'
        )->execute([$id, $medecinId]);
    }
}

// ---- Specialite ----

class Specialite
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM specialites ORDER BY nom')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM specialites WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }
}

// ---- Notification ----

class Notification
{
    private PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function create(array $data): void
    {
        $this->db->prepare('
            INSERT INTO notifications (user_id, type, contenu)
            VALUES (:user_id, :type, :contenu)
        ')->execute(['user_id' => $data['user_id'], 'type' => $data['type'], 'contenu' => $data['contenu']]);
    }

    public function unreadForUser(int $userId, int $limit = 10): array
    {
        $s = $this->db->prepare(
            'SELECT * FROM notifications WHERE user_id = ? AND lu = 0 ORDER BY created_at DESC LIMIT ?'
        );
        $s->execute([$userId, $limit]);
        return $s->fetchAll();
    }

    public function markRead(int $userId): void
    {
        $this->db->prepare('UPDATE notifications SET lu = 1 WHERE user_id = ?')->execute([$userId]);
    }
}
