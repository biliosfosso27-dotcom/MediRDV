#!/usr/bin/env php
<?php
/**
 * Cron job — envoi des rappels 24h avant les RDV.
 * Exécution quotidienne à 08h00 :
 *   0 8 * * * php /var/www/rdv-medical/cli/send_reminders.php >> /var/log/rdv-reminders.log 2>&1
 */
declare(strict_types=1);

define('ROOT',   dirname(__DIR__));
define('APP',    ROOT . '/app');
define('CONFIG', ROOT . '/config');

require CONFIG . '/config.php';
require CONFIG . '/database.php';
require CONFIG . '/auth.php';

$classMap = ['Specialite' => 'models/Disponibilite.php', 'Notification' => 'models/Disponibilite.php', 'Indisponibilite' => 'models/Disponibilite.php'];
spl_autoload_register(function (string $class) use ($classMap): void {
    if (isset($classMap[$class])) { require_once APP . '/' . $classMap[$class]; return; }
    foreach ([APP . '/models/' . $class . '.php', ROOT . '/services/' . $class . '.php'] as $f) {
        if (file_exists($f)) { require_once $f; return; }
    }
});

$rdvModel   = new RendezVous();
$email      = new EmailService();
$pending    = $rdvModel->pendingReminders();

$sent = 0; $errors = 0;
foreach ($pending as $rdv) {
    try {
        $patient = (new User())->find($rdv['patient_id']);
        $medecin = (new Medecin())->findWithUser($rdv['medecin_id']);
        $email->sendRappel($patient, $rdv, $medecin);
        $rdvModel->markReminderSent($rdv['id']);
        $sent++;
        echo '[' . date('Y-m-d H:i:s') . "] OK rdv#{$rdv['id']} → {$patient['email']}\n";
    } catch (Throwable $e) {
        $errors++;
        echo '[' . date('Y-m-d H:i:s') . "] ERR rdv#{$rdv['id']}: {$e->getMessage()}\n";
    }
}

echo '[' . date('Y-m-d H:i:s') . "] Terminé : {$sent} envoi(s), {$errors} erreur(s).\n";
