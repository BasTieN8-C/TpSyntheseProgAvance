<?php /* [v2] corps de mail extrait de Rattrapage::save / update / refuser. $action : prevu|modifie|annule */ ?>
<p>Bonjour <?= esc($student['prenom']) ?> <?= esc($student['nom']) ?>,</p>
<?php if ($action === 'annule'): ?>
    <p>Le rattrapage prévu le <?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?>
        pour le DS de <?= esc($ds['coderessource']) ?> du <?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?> a été annulé.</p>
<?php else: ?>
    <p><?= $action === 'modifie' ? 'Le rattrapage auquel vous êtes convoqué(e) a été modifié.' : 'Un rattrapage a été programmé' ?>
        pour le DS de <?= esc($ds['coderessource']) ?> <?= esc($ds['nomressource']) ?> du <?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?>.</p>
    <p><b>Détails du rattrapage :</b><br>
        Date : <?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?><br>
        Heure : <?= esc(substr($rattrapage['heure_debut'], 0, 5)) ?><br>
        Durée : <?= esc(intdiv((int) $rattrapage['duree_minutes'], 60) . 'h' . sprintf('%02d', $rattrapage['duree_minutes'] % 60)) ?><br>
        Salle : <?= esc($rattrapage['salle']) ?><br>
        Type : <?= esc($rattrapage['type_exam']) ?></p>
    <p>Veuillez vous présenter à l'heure indiquée.</p>
<?php endif; ?>
<?= view('emails/_footer') ?>
