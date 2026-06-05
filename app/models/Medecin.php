<?php
declare(strict_types=1);

class Medecin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM medecins WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByUserId(int $userId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM medecins WHERE user_id = ?');
        $s->execute([$userId]);
        return $s->fetch() ?: null;
    }

    public function findWithUser(int $id): ?array
    {
        $s = $this->db->prepare('
            SELECT m.*, u.nom, u.prenom, u.email, u.photo, u.actif, u.telephone,
                   s.nom AS specialite_nom, s.icone AS specialite_icone
            FROM medecins m
            JOIN users u ON u.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
            WHERE m.id = ?
        ');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $s = $this->db->prepare('
            INSERT INTO medecins (user_id, specialite_id, numero_ordre, bio, adresse_cabinet, ville, duree_rdv, tarif)
            VALUES (:user_id, :specialite_id, :numero_ordre, :bio, :adresse_cabinet, :ville, :duree_rdv, :tarif)
        ');
        $s->execute([
            'user_id'        => $data['user_id'],
            'specialite_id'  => $data['specialite_id'],
            'numero_ordre'   => $data['numero_ordre']   ?? null,
            'bio'            => $data['bio']            ?? null,
            'adresse_cabinet'=> $data['adresse_cabinet'] ?? null,
            'ville'          => $data['ville']          ?? null,
            'duree_rdv'      => $data['duree_rdv']      ?? 30,
            'tarif'          => $data['tarif']          ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $allowed = ['bio', 'adresse_cabinet', 'ville', 'tarif', 'duree_rdv', 'numero_ordre', 'specialite_id'];
        $set = []; $params = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $set[]        = "$col = :$col";
                $params[$col] = $data[$col];
            }
        }
        if (!$set) return;
        $params['id'] = $id;
        $this->db->prepare('UPDATE medecins SET ' . implode(', ', $set) . ' WHERE id = :id')
                 ->execute($params);
    }

    public function updateDureeRdv(int $id, int $duree): void
    {
        $this->db->prepare('UPDATE medecins SET duree_rdv = ? WHERE id = ?')->execute([$duree, $id]);
    }

    public function search(array $filters): array
    {
        $where  = ['u.actif = 1', 'u.role = "medecin"'];
        $params = [];
        $page   = max(1, $filters['page'] ?? 1);
        $limit  = 10;
        $offset = ($page - 1) * $limit;

        if (!empty($filters['specialite_id'])) {
            $where[]                   = 'm.specialite_id = :spec';
            $params['spec']            = $filters['specialite_id'];
        }
        if (!empty($filters['ville'])) {
            $where[]                   = 'm.ville LIKE :ville';
            $params['ville']           = '%' . $filters['ville'] . '%';
        }
        if (!empty($filters['q'])) {
            // Nommer chaque occurrence différemment : PDO emulate=false interdit les doublons
            $where[]    = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR s.nom LIKE :q3)';
            $qVal       = '%' . $filters['q'] . '%';
            $params['q1'] = $qVal;
            $params['q2'] = $qVal;
            $params['q3'] = $qVal;
        }

        $whereStr = implode(' AND ', $where);

        $base = '
            FROM medecins m
            JOIN users u ON u.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
            WHERE ' . $whereStr;

        $countStmt = $this->db->prepare('SELECT COUNT(*) ' . $base);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $params['limit']  = $limit;
        $params['offset'] = $offset;
        $listStmt = $this->db->prepare('
            SELECT m.*, u.nom, u.prenom, u.email, u.photo, s.nom AS specialite_nom ' . $base . '
            ORDER BY u.nom LIMIT :limit OFFSET :offset
        ');
        // PDO bindValue needed for int params with LIMIT/OFFSET
        foreach ($params as $k => $v) {
            $type = in_array($k, ['limit', 'offset', 'spec']) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $listStmt->bindValue($k, $v, $type);
        }
        $listStmt->execute();

        return ['results' => $listStmt->fetchAll(), 'total' => $total];
    }

    public function available(int $limit = 6): array
    {
        $s = $this->db->prepare('
            SELECT m.*, u.nom, u.prenom, u.photo, s.nom AS specialite_nom, m.ville, m.tarif
            FROM medecins m
            JOIN users u ON u.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
            WHERE u.actif = 1
            ORDER BY RAND()
            LIMIT ?
        ');
        $s->execute([$limit]);
        return $s->fetchAll();
    }

    public function listAll(string $q = ''): array
    {
        $sql = '
            SELECT m.*, u.nom, u.prenom, u.email, u.actif, u.created_at,
                   s.nom AS specialite_nom,
                   (SELECT COUNT(*) FROM rendez_vous r WHERE r.medecin_id = m.id AND r.statut = "termine") AS nb_rdv
            FROM medecins m
            JOIN users u ON u.id = m.user_id
            JOIN specialites s ON s.id = m.specialite_id
        ';
        $params = [];
        if ($q) {
            $sql .= ' WHERE u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q';
            $params['q'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY u.nom';
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }
}
