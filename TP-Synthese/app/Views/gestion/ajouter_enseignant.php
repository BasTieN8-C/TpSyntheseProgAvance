<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Ajouter un enseignant
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion/enseignants') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Ajouter un enseignant
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <div class="gestion-form-card">
        <h2 class="section-title">Ajouter un enseignant</h2>
        <p class="text-center mb-3">Un e-mail sera envoyé à l'enseignant pour qu'il définisse son mot de passe.</p>

        <?= form_open('gestion/enseignants/sauvegarder') ?>
            <div class="form-group">
                <label for="code">Identifiant (Code enseignant)</label>
                <input type="text" name="code" id="code" class="form-input" value="<?= set_value('code') ?>" required placeholder="Ex: en000001">
                <?= validation_show_error('code') ?>
            </div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" name="nom" id="nom" class="form-input" value="<?= set_value('nom') ?>" required>
                <?= validation_show_error('nom') ?>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" name="prenom" id="prenom" class="form-input" value="<?= set_value('prenom') ?>" required>
                <?= validation_show_error('prenom') ?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-input" value="<?= set_value('email') ?>" required>
                <?= validation_show_error('email') ?>
            </div>

            <div class="form-group">
                <label for="fonction">Rôle</label>
                <?= form_dropdown('fonction', ['ENS' => 'Enseignant (ENS)', 'DE' => 'Directeur des Études (DE)'], set_value('fonction', 'ENS'), 'id="fonction" class="form-select"') ?>
                <?= validation_show_error('fonction') ?>
            </div>

            <div class="gestion-form-actions">
                <a href="<?= site_url('gestion/enseignants') ?>" class="btn-action btn-secondary">Annuler</a>
                <button type="submit" class="btn-action btn-validate">Créer l'enseignant</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->endSection() ?>
