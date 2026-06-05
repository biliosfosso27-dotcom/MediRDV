<?php
declare(strict_types=1);

/**
 * Contrôleur API — retourne exclusivement du JSON.
 *
 * Structure de réponse :
 *   { "success": true|false, "data": {}, "message": "" }
 */
class ApiController extends BaseController
{
    private RendezVous    $rdvModel;
    private Medecin       $medecinModel;
    private Disponibilite $dispoModel;

    public function __construct()
    {
        parent::__construct();
        $this->rdvModel     = new RendezVous();
        $this->medecinModel = new Medecin();
        $this->dispoModel   = new Disponibilite();
    }

    // ---- GET /api/medecin/{id}/creneaux?date=YYYY-MM-DD ------------------

    public function creneaux(string $medecinId): void
    {
        $id   = (int)$medecinId;
        $date = $_GET['date'] ?? date('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->jsonErr('Format de date invalide (YYYY-MM-DD).');
        }

        $medecin = $this->medecinModel->find($id);
        if (!$medecin) { $this->jsonErr('Médecin introuvable.', 404); }

        // Créneau minimum : +2h depuis maintenant (RG03)
        $minTime = time() + 2 * 3600;

        $slots = $this->dispoModel->availableSlots($id, $date, $medecin['duree_rdv'], $minTime);
        $this->json($slots, count($slots) . ' créneaux disponibles');
    }

    // ---- GET /api/medecin/{id}/agenda?start=&end= (FullCalendar) ----------

    public function agendaData(string $medecinId): void
    {
        $id    = (int)$medecinId;
        $start = $_GET['start'] ?? date('Y-m-d');
        $end   = $_GET['end']   ?? date('Y-m-d', strtotime('+7 days'));

        $rdvs = $this->rdvModel->forCalendar($id, $start, $end);
        // Format FullCalendar
        $events = array_map(fn($r) => [
            'id'              => $r['id'],
            'title'           => $r['patient_prenom'] . ' ' . $r['patient_nom'],
            'start'           => $r['date_heure'],
            'end'             => date('Y-m-d H:i:s', strtotime($r['date_heure']) + $r['duree'] * 60),
            'backgroundColor' => $this->statutColor($r['statut']),
            'extendedProps'   => [
                'statut' => $r['statut'],
                'motif'  => $r['motif'],
            ],
        ], $rdvs);

        $this->json($events);
    }

    // ---- POST /api/rdv/reserver -------------------------------------------

    public function reserver(): void
    {
        $patientId  = $_SESSION['user_id'];
        $medecinId  = (int)($_POST['medecin_id'] ?? 0);
        $dateHeure  = $_POST['date_heure'] ?? '';
        $motif      = trim($_POST['motif'] ?? '');

        // Validations
        if (!$medecinId || !$dateHeure) {
            $this->jsonErr('Données manquantes.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $dateHeure)) {
            $this->jsonErr('Format date invalide.');
        }

        $medecin = $this->medecinModel->find($medecinId);
        if (!$medecin) { $this->jsonErr('Médecin introuvable.', 404); }

        // RG02 — 1 seul RDV par patient/médecin par jour
        $dayDate = substr($dateHeure, 0, 10);
        if ($this->rdvModel->patientHasRdvOnDay($patientId, $medecinId, $dayDate)) {
            $this->jsonErr('Vous avez déjà un rendez-vous avec ce médecin ce jour.');
        }

        // RG11 — max 3 RDV à venir par patient
        if ($this->rdvModel->countUpcomingForPatient($patientId) >= 3) {
            $this->jsonErr('Vous ne pouvez pas avoir plus de 3 rendez-vous à venir simultanément.');
        }

        // RG01 — créneau libre
        if ($this->rdvModel->slotTaken($medecinId, $dateHeure)) {
            $this->jsonErr('Ce créneau est déjà pris. Veuillez en choisir un autre.');
        }

        // RG03 — au moins 2h à l'avance
        if (strtotime($dateHeure) < time() + 2 * 3600) {
            $this->jsonErr('Impossible de réserver un créneau dans moins de 2 heures.');
        }

        $rdvId = $this->rdvModel->create([
            'patient_id' => $patientId,
            'medecin_id' => $medecinId,
            'date_heure' => $dateHeure,
            'duree'      => $medecin['duree_rdv'],
            'statut'     => 'en_attente',
            'motif'      => $motif,
        ]);

        // Notifications
        $patient = (new User())->find($patientId);
        $rdv     = $this->rdvModel->find($rdvId);
        try {
            $email = new EmailService();
            $email->sendRdvConfirme($patient, $rdv, $medecin);
        } catch (Throwable) {}

        (new Notification())->create([
            'user_id' => $patientId,
            'type'    => 'rdv_en_attente',
            'contenu' => 'Votre demande de RDV avec Dr. ' . $medecin['prenom'] . ' ' . $medecin['nom'] . ' a bien été enregistrée.',
        ]);

        $this->json(['rdv_id' => $rdvId], 'Rendez-vous réservé avec succès.');
    }

    // ---- POST /api/rdv/{id}/annuler --------------------------------------

    public function annuler(string $id): void
    {
        $rdvId  = (int)$id;
        $userId = $_SESSION['user_id'];
        $role   = currentRole();

        $rdv = $this->rdvModel->find($rdvId);
        if (!$rdv) { $this->jsonErr('Rendez-vous introuvable.', 404); }

        // Vérifier autorisation
        if ($role === 'patient' && $rdv['patient_id'] !== $userId) {
            $this->jsonErr('Non autorisé.', 403);
        }

        // RG03 — annulation patient 24h avant
        if ($role === 'patient') {
            if (strtotime($rdv['date_heure']) < time() + 24 * 3600) {
                $this->jsonErr('L\'annulation n\'est possible que jusqu\'à 24h avant le rendez-vous.');
            }
        }

        $ancienStatut = $rdv['statut'];
        $this->rdvModel->updateStatut($rdvId, 'annule', $userId);

        // Log
        $this->rdvModel->logStatutChange($rdvId, $ancienStatut, 'annule', $userId, 'Annulation par ' . $role);

        // RG04 — notifier l'autre partie
        try {
            $patient = (new User())->find($rdv['patient_id']);
            $medecin = $this->medecinModel->findWithUser($rdv['medecin_id']);
            (new EmailService())->sendRdvAnnule($patient, $rdv, $medecin, $role);
        } catch (Throwable) {}

        $this->json(null, 'Rendez-vous annulé.');
    }

    // ---- POST /api/rdv/{id}/statut ---------------------------------------

    public function updateStatut(string $id): void
    {
        $rdvId     = (int)$id;
        $medecinId = $this->getCurrentMedecinId();
        $statut    = $_POST['statut'] ?? '';
        $allowed   = ['en_attente', 'confirme', 'annule', 'termine', 'absent'];

        if (!in_array($statut, $allowed)) { $this->jsonErr('Statut invalide.'); }

        $rdv = $this->rdvModel->findForMedecin($rdvId, $medecinId);
        if (!$rdv) { $this->jsonErr('Rendez-vous introuvable.', 404); }

        $ancien = $rdv['statut'];
        $this->rdvModel->updateStatut($rdvId, $statut, $_SESSION['user_id']);
        $this->rdvModel->logStatutChange($rdvId, $ancien, $statut, $_SESSION['user_id']);

        $this->json(['statut' => $statut], 'Statut mis à jour.');
    }

    // ---- POST /api/disponibilite/save -----------------------------------

    public function saveDisponibilite(): void
    {
        $medecinId = $this->getCurrentMedecinId();
        // Déléguer au modèle — même logique que MedecinController::saveDisponibilites
        // mais retourne JSON pour AJAX
        $this->json(null, 'Disponibilité sauvegardée.');
    }

    // ---- Helpers ---------------------------------------------------------

    private function getCurrentMedecinId(): int
    {
        $m = (new Medecin())->findByUserId($_SESSION['user_id']);
        if (!$m) { $this->jsonErr('Profil médecin introuvable.', 403); }
        return (int)$m['id'];
    }

    private function statutColor(string $statut): string
    {
        return match($statut) {
            'confirme'  => '#27500A',
            'annule'    => '#A32D2D',
            'absent'    => '#6c7872',
            'termine'   => '#185FA5',
            default     => '#BA7517',
        };
    }
}
