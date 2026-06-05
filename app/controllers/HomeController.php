<?php
declare(strict_types=1);

class HomeController extends BaseController
{
    public function index(): void
    {
        // Si déjà connecté, rediriger vers le tableau de bord du rôle
        if (isLoggedIn()) {
            $this->redirectToDashboard();
        }

        $specialiteModel = new Specialite();
        $medecinModel    = new Medecin();

        $this->render('home/index', [
            'title'      => 'MediRDV — Prise de rendez-vous médicaux en ligne',
            'specialites' => $specialiteModel->all(),
            'medecins'    => $medecinModel->available(6),
        ]);
    }

    private function redirectToDashboard(): void
    {
        $role = currentRole();
        if ($role === 'admin')        $this->redirect('/admin/dashboard');
        elseif ($role === 'medecin')  $this->redirect('/medecin/dashboard');
        else                          $this->redirect('/patient/dashboard');
    }
}
