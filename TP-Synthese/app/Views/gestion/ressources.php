<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Affecter des enseignants aux ressources
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Ressources &amp; Enseignants
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-index.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="gestion-container">
    <?php if (session()->getFlashdata('message')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="gestion-header">
        <h2 class="gestion-title">Ajouter des enseignants à une ressource</h2>
    </div>

    <div class="filters-section">
        <?= form_open('gestion/ressources', ['method' => 'get', 'class' => 'filters-form']) ?>
            <div class="filters-row">
                <div class="dropdown-filters">
                    <select name="semester" class="filter-select" onchange="this.form.submit()">
                        <option value="">Tous les semestres</option>
                        <?php foreach ($semesters as $code => $label): ?>
                            <option value="<?= esc($code) ?>" <?= ($selectedSemester ?? '') === $code ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="resource" class="filter-select" onchange="this.form.submit()">
                        <?php if (! empty($resources)): ?>
                            <?php foreach ($resources as $code => $nom): ?>
                                <option value="<?= esc($code) ?>" <?= ($selectedResource ?? '') === $code ? 'selected' : '' ?>>
                                    <?= esc($code . ' - ' . $nom) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">Aucune ressource disponible</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="filter-buttons">
                    <a href="<?= site_url('gestion/ressources') ?>" class="btn-filter btn-reset">Réinitialiser</a>
                    <button type="submit" class="btn-filter btn-search">Afficher</button>
                </div>
            </div>
        <?= form_close() ?>
    </div>

    <?php if (! empty($selectedResource)): ?>
        <div class="gestion-panel">
            <h3 class="mb-3">
                Enseignants affectés à <strong><?= esc($selectedResource) ?></strong>
                (<?= esc($resources[$selectedResource] ?? '') ?>)
            </h3>

            <?= form_open('gestion/ressources/sauvegarder') ?>
                <?= form_hidden('resource', $selectedResource) ?>
                <?= form_hidden('semester', $selectedSemester ?? '') ?>

                <?php if (! empty($allTeachers)): ?>
                    <div class="checkbox-grid">
                        <?php foreach ($allTeachers as $teacher): ?>
                            <label class="checkbox-item">
                                <input
                                    type="checkbox"
                                    name="teachers[]"
                                    value="<?= esc($teacher['code']) ?>"
                                    <?= in_array($teacher['code'], $assignedTeachers, true) ? 'checked' : '' ?>
                                >
                                <span>
                                    <?= esc(strtoupper($teacher['nom']) . ' ' . ucfirst($teacher['prenom'])) ?>
                                    (<?= esc($teacher['code']) ?>)
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center">Aucun enseignant disponible.</p>
                <?php endif; ?>

                <div class="gestion-form-actions">
                    <a href="<?= site_url('gestion') ?>" class="btn-action btn-secondary">Retour</a>
                    <button type="submit" class="btn-action btn-validate">Enregistrer les affectations</button>
                </div>
            <?= form_close() ?>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
