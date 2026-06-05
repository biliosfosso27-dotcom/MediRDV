<?php
declare(strict_types=1);

class MedecinController extends BaseController
{
    private Medecin    $medecinModel;
    private RendezVous $rdvModel;
    private User       $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->medecinModel = new Medecin();
        $this->rdvModel     = new RendezVous();
        $this->userModel    = new User();
    }

    // ---- Tableau de bord ---------------------------------------------------

    public function dashboard(): void
    {
        $medecinId = $this->getMedecinId();
        $today     = date('Y-m-d');
        $medecin   = $this->medecinModel->findByUserId($_SESSION['user_id']);

        $this->render('medecin/dashboard', [
            'title'       => 'Mon tableau de bord',
            'medecin'     => $medecin,
            'rdvDuJour'   => $this->rdvModel->forMedecinOnDate($medecinId, $today),
            'statsWeek'   => $this->rdvModel->statsForMedecin($medecinId, 'week'),
            'statsMonth'  => $this->rdvModel->statsForMedecin($medecinId, 'month'),
            'prochainRdv' => $this->rdvModel->nextForMedecin($medecinId),
            'annulationsRecentes' => $this->rdvModel->recentCancellations($medecinId, 3),
        ]);
    }

    // ---- Agenda (FullCalendar) --------------------------------------------

    public function agenda(): void
    {
        $medecinId = $this->getMedecinId();
        $this->render('medecin/agenda', [
            'title'     => 'Mon agenda',
            'medecinId' => $medecinId,
        ]);
    }

    // ---- Disponibilités ---------------------------------------------------

    public function disponibilites(): void
    {
        $medecinId   = $this->getMedecinId();
        $medecin     = $this->medecinModel->findByUserId($_SESSION['user_id']);
        $dispos      = (new Disponibilite())->forMedecin($medecinId);
        $indisponibilites = (new Indisponibilite())->forMedecin($medecinId);

        $this->render('medecin/disponibilites', [
            'title'           => 'Mes disponibilités',
            'dispos'          => $dispos,
            'indisponibilites'=> $indisponibilites,
            'medecin'         => $medecin,
        ]);
    }

    public function saveDisponibilites(): void
    {
        $medecinId = $this->getMedecinId();
        $dispoModel = new Disponibilite();

        // Supprimer toutes les disponibilités actuelles et re-créer
        $dispoModel->deleteForMedecin($medecinId);

        $jours      = $_POST['jours']       ?? [];
        $debuts     = $_POST['heure_debut'] ?? [];
        $fins       = $_POST['heure_fin']   ?? [];

        foreach ($jours as $i => $jour) {
            $jour  = (int)$jour;
            $debut = $debuts[$i] ?? '';
            $fin   = $fins[$i]   ?? '';

            if ($jour < 0 || $jour > 6) continue;
            if (!preg_match('/^\d{2}:\d{2}$/', $debut) || !preg_match('/^\d{2}:\d{2}$/', $fin)) continue;
            if ($debut >= $fin) continue;

            $dispoModel->create([
                'medecin_id'   => $medecinId,
                'jour_semaine' => $jour,
                'heure_debut'  => $debut,
                'heure_fin'    => $fin,
            ]);
        }

        // Durée de consultation
        $duree = (int)($_POST['duree_rdv'] ?? 30);
        if (in_array($duree, [15, 20, 30, 45, 60])) {
            $this->medecinModel->updateDureeRdv($medecinId, $duree);
        }

        flash('success', 'Disponibilités enregistrées.');
        $this->redirect('/medecin/disponibilites');
    }

    public function addIndisponibilite(): void
    {
        $medecinId = $this->getMedecinId();
        $debut = filter_input(INPUT_POST, 'date_debut', FILTER_DEFAULT) ?? '';
        $fin   = filter_input(INPUT_POST, 'date_fin',   FILTER_DEFAULT) ?? '';
        $motif = $this->post('motif');

        if (!$debut || !$fin || $debut >= $fin) {
            flash('error', 'Dates invalides.');
            $this->redirect('/medecin/disponibilites');
        }

        (new Indisponibilite())->create([
            'medecin_id' => $medecinId,
            'date_debut' => $debut,
            'date_fin'   => $fin,
            'motif'      => $motif,
        ]);

        flash('success', 'Indisponibilité ajoutée.');
        $this->redirect('/medecin/disponibilites');
    }

    // ---- Consultation -------------------------------------------------------

    public function consultation(string $id): void
    {
        $medecinId = $this->getMedecinId();
        $rdv = $this->rdvModel->findForMedecin((int)$id, $medecinId);
        if (!$rdv) {
            renderError(404, 'Rendez-vous introuvable');
        }
        // Déchiffrer les notes si présentes
        if ($rdv['notes_medecin']) {
            $rdv['notes_medecin'] = (new CryptoService())->decrypt($rdv['notes_medecin']);
        }
        $historique = $this->rdvModel->historyForPatient($rdv['patient_id'], 10);

        $this->render('medecin/consultation', [
            'title'      => 'Consultation — ' . $rdv['patient_prenom'] . ' ' . $rdv['patient_nom'],
            'rdv'        => $rdv,
            'historique' => $historique,
        ]);
    }

    public function saveNotes(string $id): void
    {
        $medecinId = $this->getMedecinId();
        $rdv = $this->rdvModel->findForMedecin((int)$id, $medecinId);
        if (!$rdv) { $this->jsonErr('Rendez-vous introuvable', 404); }

        $notes   = $_POST['notes'] ?? '';
        $statut  = $_POST['statut'] ?? $rdv['statut'];
        $allowed = ['en_attente', 'confirme', 'annule', 'termine', 'absent'];

        if (!in_array($statut, $allowed)) { $this->jsonErr('Statut invalide.'); }

        $encrypted = $notes ? (new CryptoService())->encrypt($notes) : null;
        $this->rdvModel->updateConsultation((int)$id, $encrypted, $statut, $_SESSION['user_id']);

        flash('success', 'Notes enregistrées.');
        $this->redirect('/medecin/rdv/' . $id);
    }

    // ---- Profil médecin -------------------------------------------------------

    public function profil(): void
    {
        $user    = $this->userModel->find($_SESSION['user_id']);
        $medecin = $this->medecinModel->findByUserId($_SESSION['user_id']);
        $specs   = (new Specialite())->all();

        $this->render('medecin/profil', [
            'title'   => 'Mon profil',
            'user'    => $user,
            'medecin' => $medecin,
            'specs'   => $specs,
        ]);
    }

    public function updateProfil(): void
    {
        $userId    = $_SESSION['user_id'];
        $medecinId = $this->getMedecinId();

        $this->userModel->update($userId, [
            'nom'    => $this->post('nom'),
            'prenom' => $this->post('prenom'),
        ]);
        $this->medecinModel->update($medecinId, [
            'bio'             => $_POST['bio']             ?? '',
            'adresse_cabinet' => $this->post('adresse_cabinet'),
            'ville'           => $this->post('ville'),
            'tarif'           => (float)($_POST['tarif'] ?? 0),
        ]);

        $_SESSION['auth_user'] = $this->userModel->find($userId);
        flash('success', 'Profil mis à jour.');
        $this->redirect('/medecin/profil');
    }

    public function deleteIndisponibilite(string $id): void
    {
        $medecinId = $this->getMedecinId();
        (new Indisponibilite())->delete((int)$id, $medecinId);
        flash('success', 'Indisponibilité supprimée.');
        $this->redirect('/medecin/disponibilites');
    }

    // ---- Helper ------------------------------------------------------------

    private function getMedecinId(): int
    {
        $m = $this->medecinModel->findByUserId($_SESSION['user_id']);
        if (!$m) {
            renderError(403, 'Profil médecin introuvable.');
        }
        return (int)$m['id'];
    }
}
