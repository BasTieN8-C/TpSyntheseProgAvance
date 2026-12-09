<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Ressources de l'enseignant
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion/enseignants') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Ressources enseignant
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <?php if (session()->getFlashdata('message')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
    <?php endif; ?>

    <div class="gestion-panel">
        <h2 class="section-title">
            Ressources de <?= esc(ucfirst($teacher['prenom']) . ' ' . strtoupper($teacher['nom'])) ?> (<?= esc($teacher['code']) ?>)
        </h2>

        <?= form_open('gestion/enseignants/ressources/' . rawurlencode($teacher['code'])) ?>
            <?php if (! empty($allResources)): ?>
                <div class="checkbox-grid">
                    <?php foreach ($allResources as $code => $nom): ?>
                        <label class="checkbox-item">
                            <input
                                type="checkbox"
                                name="resources[]"
                                value="<?= esc($code) ?>"
                                <?= in_array($code, $assignedCodes, true) ? 'checked' : '' ?>
                            >
                            <span><strong><?= esc($code) ?></strong> — <?= esc($nom) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-center">Aucune ressource disponible.</p>
            <?php endif; ?>

            <div class="gestion-form-actions">
                <a href="<?= site_url('gestion/enseignants') ?>" class="btn-action btn-secondary">Retour</a>
                <button type="submit" class="btn-action btn-validate">Enregistrer les ressources</button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->endSection() ?>
