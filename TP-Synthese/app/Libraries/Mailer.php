<?php

namespace App\Libraries;

/**
 * [v2] Remplace App\Controllers\MailController.
 * Un contrôleur n'est pas fait pour être instancié par d'autres contrôleurs, et sendMail() faisait des
 * "echo" qui polluaient la réponse HTTP (et exposait printDebugger en cas d'échec).
 * Les corps de mails sont désormais des vues (app/Views/emails/), les données y sont échappées.
 * Accès : service('mailer') (déclaré dans Config/Services.php, même principe que le TP8).
 */
class Mailer
{
    /**
     * Envoie un mail dont le corps est la vue emails/$view. Renvoie false (et journalise) en cas d'échec,
     * sans interrompre le traitement en cours.
     */
    public function sendView(?string $to, string $subject, string $view, array $data = []): bool
    {
        if (empty($to)) {
            log_message('warning', 'Mail "{subject}" non envoyé : destinataire vide.', ['subject' => $subject]);

            return false;
        }

        $email = service('email');
        $email->clear(true);
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage(view('emails/' . $view, $data));

        if (! $email->send(false)) {
            log_message('error', 'Échec envoi mail "{subject}" à {to} : {debug}', [
                'subject' => $subject,
                'to'      => $to,
                'debug'   => $email->printDebugger(['headers']),
            ]);

            return false;
        }

        return true;
    }

    public function sendPasswordReset(array $user, string $link, string $validity): bool
    {
        return $this->sendView($user['email'], 'Réinitialisation de votre mot de passe', 'reset_password', [
            'user'     => $user,
            'link'     => $link,
            'validity' => $validity,
        ]);
    }
}
