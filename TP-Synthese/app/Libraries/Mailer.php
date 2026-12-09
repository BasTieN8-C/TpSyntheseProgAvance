<?php

namespace App\Libraries;

/**
 * Librairie d'envoi de mails
 */
class Mailer
{
    public function sendMail(string $to, string $subject, string $message): bool
    {
        $email  = \Config\Services::email();
        $config = config('Email');

        $email->clear(); // l'instance est partagée : on repart d'un mail vide
        $email->setFrom($config->fromEmail, $config->fromName);
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($message);

        if ($email->send()) {
            return true;
        }

        // L'erreur détaillée va dans le log, jamais à l'écran
        log_message('error', 'Échec envoi mail à {to} : {debug}', [
            'to'    => $to,
            'debug' => $email->printDebugger(['headers']),
        ]);

        return false;
    }
}