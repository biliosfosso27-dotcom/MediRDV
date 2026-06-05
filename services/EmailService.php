<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Wrapper PHPMailer — tous les emails de la plateforme passent ici.
 */
class EmailService
{
    private function mailer(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        return $mail;
    }

    private function send(string $toEmail, string $toName, string $subject, string $htmlBody): void
    {
        $mail = $this->mailer();
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $this->wrapTemplate($subject, $htmlBody);
        $mail->AltBody = strip_tags($htmlBody);
        $mail->send();
    }

    private function wrapTemplate(string $title, string $body): string
    {
        $appUrl = APP_URL;
        return <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head><meta charset="UTF-8"><title>{$title}</title>
        <style>
          body{font-family:'DM Sans',Arial,sans-serif;background:#f5f7f6;margin:0;padding:24px;}
          .card{max-width:560px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;}
          .header{background:#2E5C4B;color:#fff;padding:28px 32px;}
          .header h1{margin:0;font-size:22px;font-weight:600;}
          .body{padding:32px;}
          .btn{display:inline-block;background:#0F6E56;color:#fff;padding:14px 28px;border-radius:10px;font-weight:600;text-decoration:none;margin-top:16px;}
          .footer{padding:16px 32px;color:#6c7872;font-size:13px;border-top:1px solid #e8edea;}
        </style>
        </head>
        <body>
          <div class="card">
            <div class="header"><h1>MediRDV</h1></div>
            <div class="body">{$body}</div>
            <div class="footer">Plateforme MediRDV · <a href="{$appUrl}">{$appUrl}</a></div>
          </div>
        </body></html>
        HTML;
    }

    // ---- Méthodes publiques -----------------------------------------------

    public function sendPasswordReset(array $user, string $token): void
    {
        $link = APP_URL . '/reinitialiser-mdp?token=' . $token;
        $this->send(
            $user['email'],
            $user['prenom'] . ' ' . $user['nom'],
            'Réinitialisation de votre mot de passe',
            "<p>Bonjour {$user['prenom']},</p>
             <p>Cliquez sur le bouton ci-dessous pour réinitialiser votre mot de passe. Ce lien expire dans 1 heure.</p>
             <a class=\"btn\" href=\"{$link}\">Réinitialiser mon mot de passe</a>
             <p>Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.</p>"
        );
    }

    public function sendRdvConfirme(array $patient, array $rdv, array $medecin): void
    {
        $date = (new DateTime($rdv['date_heure']))->format('d/m/Y à H\hi');
        $this->send(
            $patient['email'],
            $patient['prenom'] . ' ' . $patient['nom'],
            'Votre rendez-vous a été enregistré',
            "<p>Bonjour {$patient['prenom']},</p>
             <p>Votre demande de rendez-vous a bien été enregistrée.</p>
             <ul>
               <li><strong>Médecin :</strong> Dr. {$medecin['prenom']} {$medecin['nom']}</li>
               <li><strong>Date :</strong> {$date}</li>
               <li><strong>Motif :</strong> " . htmlspecialchars($rdv['motif'] ?? 'Non précisé') . "</li>
             </ul>
             <a class=\"btn\" href=\"" . APP_URL . "/patient/rdv\">Voir mes rendez-vous</a>"
        );
    }

    public function sendRdvAnnule(array $patient, array $rdv, array $medecin, string $annulePar): void
    {
        $date = (new DateTime($rdv['date_heure']))->format('d/m/Y à H\hi');
        $who  = $annulePar === 'patient' ? 'votre demande' : 'le médecin';
        $this->send(
            $patient['email'],
            $patient['prenom'] . ' ' . $patient['nom'],
            'Rendez-vous annulé',
            "<p>Bonjour {$patient['prenom']},</p>
             <p>Le rendez-vous du <strong>{$date}</strong> avec Dr. {$medecin['prenom']} {$medecin['nom']} a été annulé ({$who}).</p>
             <a class=\"btn\" href=\"" . APP_URL . "/patient/recherche\">Reprendre un rendez-vous</a>"
        );
    }

    public function sendRappel(array $patient, array $rdv, array $medecin): void
    {
        $date = (new DateTime($rdv['date_heure']))->format('d/m/Y à H\hi');
        $this->send(
            $patient['email'],
            $patient['prenom'] . ' ' . $patient['nom'],
            'Rappel — Votre rendez-vous de demain',
            "<p>Bonjour {$patient['prenom']},</p>
             <p>Rappel : vous avez un rendez-vous demain.</p>
             <ul>
               <li><strong>Médecin :</strong> Dr. {$medecin['prenom']} {$medecin['nom']}</li>
               <li><strong>Date :</strong> {$date}</li>
               <li><strong>Adresse :</strong> " . htmlspecialchars($medecin['adresse_cabinet'] ?? '') . "</li>
             </ul>"
        );
    }

    public function sendAccountActivated(array $medecin): void
    {
        $this->send(
            $medecin['email'],
            $medecin['prenom'] . ' ' . $medecin['nom'],
            'Votre compte MediRDV est activé',
            "<p>Bonjour Dr. {$medecin['prenom']} {$medecin['nom']},</p>
             <p>Votre compte médecin a été validé par l'administrateur. Vous pouvez maintenant vous connecter.</p>
             <a class=\"btn\" href=\"" . APP_URL . "/connexion\">Se connecter</a>"
        );
    }
}
