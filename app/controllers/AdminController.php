<?php
declare(strict_types=1);

class AdminController extends BaseController
{
    private User      $userModel;
    private Medecin   $medecinModel;
    private RendezVous $rdvModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel    = new User();
        $this->medecinModel = new Medecin();
        $this->rdvModel     = new RendezVous();
    }

    // ---- Tableau de bord ---------------------------------------------------

    public function dashboard(): void
    {
        $kpis = [
            'nb_patients'    => $this->userModel->countByRole('patient'),
            'nb_medecins'    => $this->userModel->countByRole('medecin'),
            'nb_rdv_mois'    => $this->rdvModel->countThisMonth(),
            'taux_annulation'=> $this->rdvModel->cancellationRate(),
        ];

        $rdvParSpec    = $this->rdvModel->countBySpecialite();
        $rdvMensuel    = $this->rdvModel->monthlyCounts(6);
        $lastPatients  = $this->userModel->recent('patient', 5);
        $lastMedecins  = $this->userModel->recent('medecin', 5);

        $this->render('admin/dashboard', [
            'title'        => 'Administration — MediRDV',
            'kpis'         => $kpis,
            'rdvParSpec'   => $rdvParSpec,
            'rdvMensuel'   => $rdvMensuel,
            'lastPatients' => $lastPatients,
            'lastMedecins' => $lastMedecins,
        ]);
    }

    // ---- Gestion médecins --------------------------------------------------

    public function medecins(): void
    {
        $q       = $this->get('q');
        $medecins = $this->medecinModel->listAll($q);

        $this->render('admin/medecins', [
            'title'    => 'Gestion des médecins',
            'medecins' => $medecins,
            'q'        => $q,
        ]);
    }

    public function toggleMedecin(string $id): void
    {
        $user = $this->userModel->find((int)$id);
        if (!$user || $user['role'] !== 'medecin') {
            flash('error', 'Médecin introuvable.');
            $this->redirect('/admin/medecins');
        }

        $newActif = $user['actif'] ? 0 : 1;
        $this->userModel->setActif((int)$id, $newActif);

        if ($newActif && $user['actif'] === 0) {
            // Notifier le médecin que son compte est activé
            try {
                (new EmailService())->sendAccountActivated($user);
            } catch (Throwable) {}
        }

        flash('success', 'Compte ' . ($newActif ? 'activé' : 'désactivé') . '.');
        $this->redirect('/admin/medecins');
    }

    // ---- Gestion patients --------------------------------------------------

    public function patients(): void
    {
        $q        = $this->get('q');
        $patients = $this->userModel->listByRole('patient', $q);

        $this->render('admin/patients', [
            'title'    => 'Gestion des patients',
            'patients' => $patients,
            'q'        => $q,
        ]);
    }

    public function togglePatient(string $id): void
    {
        $user = $this->userModel->find((int)$id);
        if (!$user || $user['role'] !== 'patient') {
            flash('error', 'Patient introuvable.');
            $this->redirect('/admin/patients');
        }
        $newActif = $user['actif'] ? 0 : 1;
        $this->userModel->setActif((int)$id, $newActif);
        flash('success', 'Compte ' . ($newActif ? 'réactivé' : 'désactivé') . '.');
        $this->redirect('/admin/patients');
    }

    // ---- Statistiques & exports -------------------------------------------

    public function statistiques(): void
    {
        $mois      = (int)$this->get('mois', (string)date('n'));
        $annee     = (int)$this->get('annee', (string)date('Y'));
        $rapportMedecins = $this->rdvModel->reportByMedecin($mois, $annee);
        $rapportSpecs    = $this->rdvModel->reportBySpecialite($mois, $annee);

        $this->render('admin/statistiques', [
            'title'           => 'Statistiques',
            'mois'            => $mois,
            'annee'           => $annee,
            'rapportMedecins' => $rapportMedecins,
            'rapportSpecs'    => $rapportSpecs,
        ]);
    }

    public function exportCsv(): void
    {
        $mois  = (int)($_POST['mois']  ?? date('n'));
        $annee = (int)($_POST['annee'] ?? date('Y'));
        $data  = $this->rdvModel->reportByMedecin($mois, $annee);

        $filename = 'rapport_rdv_' . $annee . '_' . str_pad((string)$mois, 2, '0', STR_PAD_LEFT) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        fputcsv($out, ['Médecin', 'Spécialité', 'Consultations', 'Annulations', 'Absences'], ';');
        foreach ($data as $row) {
            fputcsv($out, [
                $row['prenom'] . ' ' . $row['nom'],
                $row['specialite'],
                $row['nb_consulte'],
                $row['nb_annule'],
                $row['nb_absent'],
            ], ';');
        }
        fclose($out);
        exit;
    }

    public function exportPdf(): void
    {
        $mois  = (int)($_POST['mois']  ?? date('n'));
        $annee = (int)($_POST['annee'] ?? date('Y'));
        $data  = $this->rdvModel->reportByMedecin($mois, $annee);

        (new PdfService())->generateRapport($data, $mois, $annee);
        exit;
    }
}
