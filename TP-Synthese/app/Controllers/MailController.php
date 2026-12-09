<?php

namespace App\Controllers;

class MailController extends BaseController
{
    public function sendMail(string $to, string $subject, string $message): bool
    {
        $email = \Config\Services::email();

        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($message);

        if (! $email->send()) {
            log_message('error', 'Échec de l’envoi d’un e-mail.');
            return false;
        }

        return true;
    }
}
