<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Gestion DE
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Gestion
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <div class="gestion-header">
        <h2 class="gestion-title">Espace de gestion (Directeur des Études)</h2>
    </div>

    <div class="gestion-grid">
        <div class="gestion-card">
            <div>
                <h3>Enseignants</h3>
                <p>Lister, créer, modifier ou supprimer des comptes enseignants et gérer leur rôle.</p>
            </div>
            <a href="<?= site_url('gestion/enseignants') ?>" class="btn-action btn-validate">
                Gérer les enseignants
            </a>
        </div>

        <div class="gestion-card">
            <div>
                <h3>Enseignants &amp; Ressources</h3>
                <p>Associer ou retirer des enseignants sur les ressources de chaque semestre.</p>
            </div>
            <a href="<?= site_url('gestion/ressources') ?>" class="btn-action btn-validate">
                Affecter aux ressources
            </a>
        </div>

        <div class="gestion-card">
            <div>
                <h3>Enseignants &amp; DS</h3>
                <p>Assigner ou réaffecter un enseignant responsable sur les devoirs surveillés.</p>
            </div>
            <a href="<?= site_url('gestion/ds') ?>" class="btn-action btn-validate">
                Affecter aux DS
            </a>
        </div>

        <div class="gestion-card">
            <div>
                <h3>Étudiants</h3>
                <p>Rechercher des étudiants et modifier leurs informations (nom, email, classe, semestre).</p>
            </div>
            <a href="<?= site_url('gestion/etudiants') ?>" class="btn-action btn-validate">
                Modifier les étudiants
            </a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
