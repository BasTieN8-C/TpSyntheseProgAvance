<?php

namespace App\Services;

/**
 * Service de notification par e-mail.
 *
 * Centralise la construction et l'envoi de tous les e-mails de l'application :
 * les contrôleurs demandent une notification avec service('notification')
 * sans connaître le détail de l'envoi.
 * Les messages sont en HTML (mailType = html) : les données sont échappées avec esc().
 */
class NotificationService
{
    // -------------------------------------------------------------------
    //  AUTHENTIFICATION
    // -------------------------------------------------------------------

    /**
     * Envoie le lien de réinitialisation du mot de passe à un enseignant.
     */
    public function envoyerLienReinitialisation(array $enseignant, string $lien): bool
    {
        $message = '<p>Bonjour ' . esc($enseignant['prenom']) . ' ' . esc($enseignant['nom']) . ',</p>'
            . '<p>Vous avez demandé la réinitialisation de votre mot de passe.<br>'
            . 'Cliquez sur le lien ci-dessous (valable 1 heure) :</p>'
            . '<p><a href="' . esc($lien, 'attr') . '">Réinitialiser mon mot de passe</a></p>'
            . "<p>Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.</p>";

        return $this->envoyer($enseignant['email'], 'Réinitialisation de votre mot de passe', $message);
    }

    /**
     * Envoie à un nouvel enseignant le lien pour définir son mot de passe.
     */
    public function envoyerLienCreationCompte(array $enseignant, string $lien): bool
    {
        $message = '<p>Bonjour ' . esc($enseignant['prenom']) . ' ' . esc($enseignant['nom']) . ',</p>'
            . '<p>Un compte MySGRDS a été créé pour vous (identifiant : ' . esc($enseignant['code']) . ').<br>'
            . 'Cliquez sur le lien ci-dessous pour choisir votre mot de passe (valable 48 heures) :</p>'
            . '<p><a href="' . esc($lien, 'attr') . '">Définir mon mot de passe</a></p>'
            . "<p>Passé ce délai, utilisez « Mot de passe oublié » sur la page de connexion.</p>";

        return $this->envoyer($enseignant['email'], 'Création de votre compte MySGRDS', $message);
    }

    // -------------------------------------------------------------------
    //  DS
    // -------------------------------------------------------------------

    /**
     * Prévient l'enseignant qu'un DS a été créé.
     *
     * @param array    $ds      clés : id, date, ressource, type, duree_minutes
     * @param string[] $absents noms des étudiants absents
     */
    public function notifierNouveauDs(string $email, string $prenom, array $ds, array $absents): bool
    {
        $message = '<p>Bonjour ' . esc($prenom) . ',</p>'
            . '<p>Un nouveau DS a été ajouté avec succès.</p>'
            . "<p><b>Détails de l'examen :</b><br>"
            . $this->detailsDs($ds)
            . $this->listeAbsents($absents)
            . "<p>Cordialement,<br>L'équipe MySGRDS.</p>";

        return $this->envoyer($email, 'Nouveau DS ajouté', $message);
    }

    /**
     * Prévient l'enseignant qu'un DS a été modifié.
     *
     * @param array    $ds      clés : id, date, ressource, type, duree_minutes
     * @param string[] $absents noms des étudiants absents
     */
    public function notifierModificationDs(string $email, string $nom, string $ancienneDate, array $ds, array $absents): bool
    {
        $message = '<p>Bonjour ' . esc($nom) . ',</p>'
            . '<p>Le DS prévu le ' . esc($ancienneDate) . ' a été modifié.</p>'
            . "<p><b>Nouveaux détails de l'examen :</b><br>"
            . $this->detailsDs($ds)
            . $this->listeAbsents($absents)
            . "<p>Cordialement,<br>L'équipe MySGRDS.</p>";

        return $this->envoyer($email, 'DS modifié', $message);
    }

    /**
     * Informe les étudiants d'un semestre de la création ou de la modification d'un DS.
     * Retourne false si au moins un envoi a échoué.
     *
     * @param array $etudiants lignes contenant code, prenom, email
     * @param array $ds        clés : id, date, ressource, type, duree_minutes
     */
    public function notifierEtudiantsDs(array $etudiants, string $sujet, string $introduction, array $ds): bool
    {
        if ($etudiants === []) {
            log_message('warning', 'Aucun étudiant à notifier pour le DS ' . $ds['id'] . '.');

            return false;
        }

        $contenu = '<p>' . esc($introduction) . '</p>'
            . '<p><b>Date :</b> ' . esc($ds['date']) . '<br>'
            . '<b>Ressource :</b> ' . esc($ds['ressource']) . '<br>'
            . '<b>Type :</b> ' . esc($ds['type']) . '<br>'
            . '<b>Durée :</b> ' . esc((string) $ds['duree_minutes']) . ' minutes</p>'
            . '<p><a href="' . esc(base_url('ds/detail/' . $ds['id']), 'attr') . '">Consulter le DS</a></p>';

        $tousEnvoyes = true;

        foreach ($etudiants as $etudiant) {
            $email = trim((string) ($etudiant['email'] ?? ''));

            if ($email === '') {
                log_message('warning', 'Adresse e-mail manquante pour l’étudiant ' . $etudiant['code'] . '.');
                $tousEnvoyes = false;

                continue;
            }

            $message = '<p>Bonjour ' . esc($etudiant['prenom']) . ',</p>' . $contenu
                . '<p>Cordialement,<br>L’équipe MySGRDS.</p>';

            if (! $this->envoyer($email, $sujet, $message)) {
                $tousEnvoyes = false;
            }
        }

        return $tousEnvoyes;
    }

    // -------------------------------------------------------------------
    //  RATTRAPAGES
    // -------------------------------------------------------------------

    /**
     * Convoque un étudiant à un rattrapage.
     *
     * @param array $rattrapage clés : date, heure, duree, salle, type
     */
    public function notifierRattrapageProgramme(array $etudiant, string $dateDs, array $rattrapage): bool
    {
        $message = $this->salutation($etudiant)
            . '<p>Un rattrapage a été programmé pour le DS initialement prévu le ' . esc($dateDs) . '.</p>'
            . '<p><b>Détails du rattrapage :</b><br>'
            . $this->detailsRattrapage($rattrapage)
            . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
            . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

        return $this->envoyer($etudiant['email'], 'Nouveau rattrapage le ' . $rattrapage['date'], $message);
    }

    /**
     * Informe un étudiant de la modification d'un rattrapage.
     *
     * @param array $rattrapage clés : ressource, date, heure, duree, salle, type
     */
    public function notifierModificationRattrapage(array $etudiant, array $rattrapage): bool
    {
        $message = $this->salutation($etudiant)
            . '<p>Le rattrapage initialement prévu a été modifié. Voici les nouveaux détails :</p>'
            . '<p><b>Détails du rattrapage :</b><br>'
            . 'Ressource : ' . esc($rattrapage['ressource']) . '<br>'
            . $this->detailsRattrapage($rattrapage)
            . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
            . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

        return $this->envoyer($etudiant['email'], 'Modification du rattrapage le ' . $rattrapage['date'], $message);
    }

    /**
     * Informe un étudiant de l'annulation d'un rattrapage.
     */
    public function notifierAnnulationRattrapage(array $etudiant, string $dateRattrapage, string $dateDs): bool
    {
        $message = $this->salutation($etudiant)
            . '<p>Le rattrapage initialement prévu le ' . esc($dateRattrapage)
            . ' pour le DS du ' . esc($dateDs) . ' a été annulé.</p>'
            . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

        return $this->envoyer($etudiant['email'], 'Rattrapage ANNULÉ pour le DS du ' . $dateDs, $message);
    }

    // -------------------------------------------------------------------
    //  OUTILS INTERNES
    // -------------------------------------------------------------------

    /**
     * Envoie un e-mail avec le service e-mail de CodeIgniter.
     * En cas d'échec, le détail va dans le journal, jamais à l'écran.
     */
    private function envoyer(string $destinataire, string $sujet, string $message): bool
    {
        $emailService = service('email');
        $config       = config('Email');

        $emailService->clear(); // instance partagée : on repart d'un e-mail vide
        $emailService->setFrom($config->fromEmail, $config->fromName);
        $emailService->setTo($destinataire);
        $emailService->setSubject($sujet);
        $emailService->setMessage($message);

        if ($emailService->send()) {
            return true;
        }

        log_message('error', 'Échec envoi mail à {to} : {debug}', [
            'to'    => $destinataire,
            'debug' => $emailService->printDebugger(['headers']),
        ]);

        return false;
    }

    private function salutation(array $etudiant): string
    {
        return '<p>Bonjour ' . esc($etudiant['prenom']) . ' ' . esc($etudiant['nom']) . ',</p>';
    }

    private function detailsDs(array $ds): string
    {
        return 'Date : ' . esc($ds['date']) . '<br>'
            . 'Ressource : ' . esc($ds['ressource']) . '<br>'
            . 'Type : ' . esc($ds['type']) . '<br>'
            . 'Durée : ' . esc((string) $ds['duree_minutes']) . ' minutes<br><br>'
            . 'Lien vers le DS : <a href="' . esc(base_url('ds/detail/' . $ds['id']), 'attr') . '">Cliquez ici</a></p>';
    }

    private function detailsRattrapage(array $rattrapage): string
    {
        return 'Date : ' . esc($rattrapage['date']) . '<br>'
            . 'Heure : ' . esc($rattrapage['heure']) . '<br>'
            . 'Durée : ' . esc($rattrapage['duree']) . '<br>'
            . 'Salle : ' . esc($rattrapage['salle']) . '<br>'
            . 'Type : ' . esc($rattrapage['type']) . '</p>';
    }

    /**
     * @param string[] $absents
     */
    private function listeAbsents(array $absents): string
    {
        $html = '<p>Les participants aux rattrapages sont :</p><ul>';

        foreach ($absents as $nom) {
            $html .= '<li>' . esc((string) $nom) . '</li>';
        }

        return $html . '</ul>';
    }
}
