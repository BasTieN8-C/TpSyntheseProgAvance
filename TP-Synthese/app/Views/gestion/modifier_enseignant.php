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

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (isset($validation)): ?>
            <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?= form_open('gestion/enseignants/modifier/' . rawurlencode($teacher['code'])) ?>
            <div class="form-group">
                <label>Identifiant</label>
                <div class="info-value"><?= esc($teacher['code']) ?></div>
            </div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" name="nom" id="nom" class="form-input" value="<?= esc(set_value('nom', $teacher['nom'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" name="prenom" id="prenom" class="form-input" value="<?= esc(set_value('prenom', $teacher['prenom'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-input" value="<?= esc(set_value('email', $teacher['email'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="fonction">Rôle</label>
                <?= form_dropdown('fonction', ['ENS' => 'Enseignant (ENS)', 'DE' => 'Directeur des Études (DE)'], set_value('fonction', $teacher['fonction']), 'id="fonction" class="form-select"') ?>
            </div>

            <div class="form-group">
                <label for="new_password">Nouveau mot de passe (laisser vide pour ne pas modifier)</label>
                <input type="password" name="new_password" id="new_password" class="form-input" placeholder="Minimum 6 caractères">
            </div>

            <div class="gestion-form-actions">
                <a href="<?= site_url('gestion/enseignants') ?>" class="btn-action btn-secondary">Annuler</a>
                <button type="submit" class="btn-action btn-validate">Enregistrer</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->endSection() ?>
