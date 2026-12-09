<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Modifier les étudiants
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Étudiants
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
        <h2 class="gestion-title">Gestion des étudiants</h2>
    </div>

    <div class="filters-section">
        <?= form_open('gestion/etudiants', ['method' => 'get', 'class' => 'filters-form']) ?>
            <div class="filters-row">
                <div class="search-box">
                    <input type="text" name="keyword" placeholder="Rechercher (code, nom, prénom, email, classe)..." value="<?= esc($keyword ?? '') ?>">
                </div>

                <div class="dropdown-filters">
                    <select name="semester" class="filter-select">
                        <option value="">Tous les semestres</option>
                        <?php foreach ($semesters as $code => $label): ?>
                            <option value="<?= esc($code) ?>" <?= ($semester ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-buttons">
                    <a href="<?= site_url('gestion/etudiants') ?>" class="btn-filter btn-reset">Réinitialiser</a>
                    <button type="submit" class="btn-filter btn-search">Rechercher</button>
                </div>
            </div>
        <?= form_close() ?>
    </div>

    <div class="table-section">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Classe</th>
                    <th>Semestre</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($students)): ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= esc($student['code']) ?></td>
                            <td><?= esc(strtoupper($student['nom'])) ?></td>
                            <td><?= esc(ucfirst($student['prenom'])) ?></td>
                            <td><?= esc($student['email']) ?></td>
                            <td><?= esc($student['classe']) ?></td>
                            <td><?= esc($student['semestre_code'] ?? '-') ?></td>
                            <td>
                                <a href="<?= site_url('gestion/etudiants/modifier/' . rawurlencode($student['code'])) ?>" class="btn-sm-custom btn-sm-blue">
                                    Modifier
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="no-data">Aucun étudiant trouvé</td>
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
