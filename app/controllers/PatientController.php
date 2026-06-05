<?php
declare(strict_types=1);

class PatientController extends BaseController
{
    private User      $userModel;
    private RendezVous $rdvModel;
    private Medecin   $medecinModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel    = new User();
        $this->rdvModel     = new RendezVous();
        $this->medecinModel = new Medecin();
    }

    // ---- Tableau de bord ---------------------------------------------------

    public function dashboard(): void
    {
        $userId    = $_SESSION['user_id'];
        $prochains = $this->rdvModel->upcomingForPatient($userId, 5);
        $historique= $this->rdvModel->historyForPatient($userId, 5);
        $stats     = $this->rdvModel->statsForPatient($userId);
        $notifs    = (new Notification())->unreadForUser($userId);

        $this->render('patient/dashboard', [
            'title'      => 'Mon tableau de bord',
            'prochains'  => $prochains,
            'historique' => $historique,
            'stats'      => $stats,
            'notifs'     => $notifs,
        ]);
    }

    // ---- Recherche ---------------------------------------------------------

    public function recherche(): void
    {
        $specialites = (new Specialite())->all();
        $filters = [
            'specialite_id' => (int)$this->get('specialite_id'),
            'ville'         => $this->get('ville'),
            'date'          => $this->get('date'),
            'q'             => $this->get('q'),
            'page'          => max(1, (int)$this->get('page', '1')),
        ];

        ['results' => $medecins, 'total' => $total] = $this->medecinModel->search($filters);

        $this->render('patient/recherche', [
            'title'       => 'Rechercher un médecin',
            'medecins'    => $medecins,
            'specialites' => $specialites,
            'filters'     => $filters,
            'total'       => $total,
            'perPage'     => 10,
        ]);
    }

    // ---- Profil médecin + calendrier RDV ----------------------------------

    public function profilMedecin(string $id): void
    {
        $medecin = $this->medecinModel->findWithUser((int)$id);
        if (!$medecin) {
            renderError(404, 'Médecin introuvable');
        }
        $dispos = (new Disponibilite())->forMedecin((int)$id);

        $this->render('patient/profil_medecin', [
            'title'   => 'Dr. ' . $medecin['prenom'] . ' ' . $medecin['nom'],
            'medecin' => $medecin,
            'dispos'  => $dispos,
        ]);
    }

    // ---- Mes rendez-vous ---------------------------------------------------

    public function mesRdv(): void
    {
        $userId = $_SESSION['user_id'];
        $this->render('patient/mes_rdv', [
            'title'    => 'Mes rendez-vous',
            'prochains'=> $this->rdvModel->upcomingForPatient($userId),
            'passes'   => $this->rdvModel->historyForPatient($userId),
        ]);
    }

    public function detailRdv(string $id): void
    {
        $rdv = $this->rdvModel->findForPatient((int)$id, $_SESSION['user_id']);
        if (!$rdv) {
            renderError(404, 'Rendez-vous introuvable');
        }
        $this->render('patient/detail_rdv', [
            'title' => 'Détail du rendez-vous — ' . date('d/m/Y', strtotime($rdv['date_heure'])),
            'rdv'   => $rdv,
        ]);
    }

    public function downloadPdf(string $id): void
    {
        $rdv = $this->rdvModel->findForPatient((int)$id, $_SESSION['user_id']);
        if (!$rdv) {
            renderError(404, 'Rendez-vous introuvable');
        }
        (new PdfService())->generateRdvRecap($rdv);
        exit;
    }

    // ---- Profil patient ----------------------------------------------------

    public function profil(): void
    {
        $user = $this->userModel->find($_SESSION['user_id']);
        $this->render('patient/profil', [
            'title' => 'Mon profil',
            'user'  => $user,
        ]);
    }

    public function updateProfil(): void
    {
        $userId = $_SESSION['user_id'];
        $data = [
            'nom'       => $this->post('nom'),
            'prenom'    => $this->post('prenom'),
            'telephone' => $this->post('telephone'),
        ];

        $errors = [];
        if (strlen($data['nom'])    < 2) $errors[] = 'Nom trop court.';
        if (strlen($data['prenom']) < 2) $errors[] = 'Prénom trop court.';

        if ($errors) {
            flash('error', implode('<br>', $errors));
            $this->redirect('/patient/profil');
        }

        $this->userModel->update($userId, $data);
        // Rafraîchir la session
        $_SESSION['auth_user'] = $this->userModel->find($userId);
        flash('success', 'Profil mis à jour.');
        $this->redirect('/patient/profil');
    }

    public function uploadPhoto(): void
    {
        $userId = $_SESSION['user_id'];
        $file   = $_FILES['photo'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Erreur lors de l\'upload.');
            $this->redirect('/patient/profil');
        }

        try {
            $path = (new UploadService())->saveAvatar($file, $userId);
            $this->userModel->update($userId, ['photo' => $path]);
            flash('success', 'Photo mise à jour.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        $this->redirect('/patient/profil');
    }

    public function changePassword(): void
    {
        $userId  = $_SESSION['user_id'];
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $user = $this->userModel->find($userId);

        if (!password_verify($current, $user['password'])) {
            flash('error', 'Mot de passe actuel incorrect.');
            $this->redirect('/patient/profil');
        }
        if (strlen($new) < 8 || $new !== $confirm) {
            flash('error', 'Nouveau mot de passe invalide (8 caractères min., confirmation identique).');
            $this->redirect('/patient/profil');
        }

        $this->userModel->updatePassword($userId, password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]));
        flash('success', 'Mot de passe modifié.');
        $this->redirect('/patient/profil');
    }
}
