<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Modifier un enseignant
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion/enseignants') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Modifier un enseignant
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/ds-detail.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <div class="gestion-form-card">
        <h2 class="section-title">Modifier l'enseignant</h2>

        <?= form_open('gestion/enseignants/modifier/' . rawurlencode($teacher['code'])) ?>
            <div class="form-group">
                <label>Identifiant</label>
                <div class="info-value"><?= esc($teacher['code']) ?></div>
            </div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" name="nom" id="nom" class="form-input" value="<?= set_value('nom', $teacher['nom']) ?>" required>
                <?= validation_show_error('nom') ?>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" name="prenom" id="prenom" class="form-input" value="<?= set_value('prenom', $teacher['prenom']) ?>" required>
                <?= validation_show_error('prenom') ?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-input" value="<?= set_value('email', $teacher['email']) ?>" required>
                <?= validation_show_error('email') ?>
            </div>

            <div class="form-group">
                <label for="fonction">Rôle</label>
                <?= form_dropdown('fonction', ['ENS' => 'Enseignant (ENS)', 'DE' => 'Directeur des Études (DE)'], set_value('fonction', $teacher['fonction']), 'id="fonction" class="form-select"') ?>
                <?= validation_show_error('fonction') ?>
            </div>

            <div class="form-group">
                <label for="new_password">Nouveau mot de passe (laisser vide pour ne pas modifier)</label>
                <input type="password" name="new_password" id="new_password" class="form-input" placeholder="Minimum 8 caractères">
                <?= validation_show_error('new_password') ?>
            </div>

            <div class="gestion-form-actions">
                <a href="<?= site_url('gestion/enseignants') ?>" class="btn-action btn-secondary">Annuler</a>
                <button type="submit" class="btn-action btn-validate">Enregistrer</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->endSection() ?>
