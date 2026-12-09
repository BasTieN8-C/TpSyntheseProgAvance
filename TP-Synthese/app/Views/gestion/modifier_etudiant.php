<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Modifier un étudiant
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion/etudiants') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Modifier un étudiant
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/ds-detail.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <div class="gestion-form-card">
        <h2 class="section-title">Modifier l'étudiant</h2>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (isset($validation)): ?>
            <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?= form_open('gestion/etudiants/modifier/' . rawurlencode($student['code'])) ?>
            <div class="form-group">
                <label>Identifiant (Code étudiant)</label>
                <div class="info-value"><?= esc($student['code']) ?></div>
            </div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" name="nom" id="nom" class="form-input" value="<?= esc(set_value('nom', $student['nom'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" name="prenom" id="prenom" class="form-input" value="<?= esc(set_value('prenom', $student['prenom'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-input" value="<?= esc(set_value('email', $student['email'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="classe">Classe</label>
                <input type="text" name="classe" id="classe" class="form-input" value="<?= esc(set_value('classe', $student['classe'])) ?>" required>
            </div>

            <div class="form-group">
                <label for="id_semestre">Semestre</label>
                <?= form_dropdown('id_semestre', $semesters, set_value('id_semestre', (string) $student['id_semestre']), 'id="id_semestre" class="form-select"') ?>
            </div>

            <div class="gestion-form-actions">
                <a href="<?= site_url('gestion/etudiants') ?>" class="btn-action btn-secondary">Annuler</a>
                <button type="submit" class="btn-action btn-validate">Enregistrer</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->endSection() ?>
