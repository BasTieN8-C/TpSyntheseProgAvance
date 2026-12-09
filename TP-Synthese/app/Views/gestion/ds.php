<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Affecter des enseignants aux DS
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | DS &amp; Enseignants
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
        <h2 class="gestion-title">Affecter un enseignant à un DS</h2>
    </div>

    <div class="filters-section">
        <?= form_open('gestion/ds', ['method' => 'get', 'class' => 'filters-form']) ?>
            <div class="filters-row">
                <div class="search-box">
                    <input type="text" name="keyword" placeholder="Rechercher (ressource, enseignant)..." value="<?= esc($filters['keyword'] ?? '') ?>">
                </div>
                <div class="date-filters">
                    <label>Début :</label>
                    <input type="date" name="date_debut" value="<?= esc($filters['date_debut'] ?? '') ?>">
                </div>
            </div>
            <div class="filters-row">
                <div class="dropdown-filters">
                    <select name="resource" class="filter-select">
                        <option value="">Ressource</option>
                        <?php foreach ($resources as $code => $nom): ?>
                            <option value="<?= esc($code) ?>" <?= ($filters['resource'] ?? '') === $code ? 'selected' : '' ?>><?= esc($nom) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="semester" class="filter-select">
                        <option value="">Semestre</option>
                        <?php foreach ($semesters as $code => $label): ?>
                            <option value="<?= esc($code) ?>" <?= ($filters['semester'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="teacher" class="filter-select">
                        <option value="">Enseignant</option>
                        <?php foreach ($teachersFilter as $nom => $fullname): ?>
                            <option value="<?= esc($nom) ?>" <?= ($filters['teacher'] ?? '') === $nom ? 'selected' : '' ?>><?= esc($fullname) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="date-filters">
                    <label>Fin :</label>
                    <input type="date" name="date_fin" value="<?= esc($filters['date_fin'] ?? '') ?>">
                </div>
                <div class="filter-buttons">
                    <a href="<?= site_url('gestion/ds') ?>" class="btn-filter btn-reset">Réinitialiser</a>
                    <button type="submit" class="btn-filter btn-search">Rechercher</button>
                </div>
            </div>
        <?= form_close() ?>
    </div>

    <div class="table-section">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Semestre</th>
                    <th>Ressource</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Enseignant responsable</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($dsList)): ?>
                    <?php foreach ($dsList as $ds): ?>
                        <tr>
                            <td><?= esc($ds['semestre_code']) ?></td>
                            <td><?= esc($ds['coderessource'] . ' - ' . $ds['nomressource']) ?></td>
                            <td><?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?></td>
                            <td><?= esc(ucfirst(strtolower($ds['type_exam']))) ?></td>
                            <td>
                                <?= form_open('gestion/ds/affecter/' . (int) $ds['id_ds'], ['class' => 'ds-assign-form']) ?>
                                    <?= form_dropdown('codeenseignant', $teachersByCode, $ds['codeenseignant'] ?? '', 'class="filter-select"') ?>
                                    <button type="submit" class="btn-sm-custom btn-sm-green">Affecter</button>
                                <?= form_close() ?>
                            </td>
                            <td>
                                <a href="<?= site_url('ds/modifier/' . (int) $ds['id_ds']) ?>" class="btn-sm-custom btn-sm-blue">
                                    Modifier le DS
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="no-data">Aucun DS trouvé</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pagination-container">
            <?= $pager->links('default', 'default_full') ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
