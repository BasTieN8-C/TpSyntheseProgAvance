<?php /* [v2] corps de mail extrait de DS::save / DS::update. $modifie : bool */ ?>
<p>Bonjour <?= esc($teacher['prenom']) ?> <?= esc($teacher['nom']) ?>,</p>
<p><?= $modifie ? 'Un DS dont vous êtes responsable a été modifié.' : 'Un nouveau DS dont vous êtes responsable a été ajouté.' ?></p>
<p><b>Détails de l'examen :</b><br>
    Date : <?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?><br>
    Ressource : <?= esc($ds['coderessource']) ?><br>
    Type : <?= esc($ds['type_exam']) ?><br>
    Durée : <?= esc($ds['duree_minutes']) ?> minutes</p>
<p>Lien vers le DS : <a href="<?= esc(site_url('ds/detail/' . $ds['id_ds'])) ?>">Cliquez ici</a></p>
<p>Étudiants absents :</p>
<ul>
    <?php foreach ($absents as $nom): ?>
        <li><?= esc($nom) ?></li>
    <?php endforeach; ?>
</ul>
<?= view('emails/_footer') ?>
