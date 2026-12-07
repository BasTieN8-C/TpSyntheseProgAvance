<?php /* [v2] corps de mail extrait de Auth::doForgotPassword / Profil::store_teacher */ ?>
<p>Bonjour <?= esc($user['prenom']) ?> <?= esc($user['nom']) ?>,</p>
<p>Pour définir votre mot de passe MySGRDS, cliquez sur le lien ci-dessous (valable <?= esc($validity) ?>) :</p>
<p><a href="<?= esc($link) ?>">Définir mon mot de passe</a></p>
<p>Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.</p>
<?= view('emails/_footer') ?>
