<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>gestion<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Gérer les enseignants
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= base_url('gestion') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Enseignants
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
        <h2 class="gestion-title">Gestion des enseignants</h2>
        <a href="<?= site_url('gestion/enseignants/ajouter') ?>" class="btn-action btn-validate">
            + Ajouter un enseignant
        </a>
    </div>

    <div class="filters-section">
        <?= form_open('gestion/enseignants', ['method' => 'get', 'class' => 'filters-form']) ?>
            <div class="filters-row">
                <div class="search-box">
                    <input type="text" name="keyword" placeholder="Rechercher (code, nom, prénom, email)..." value="<?= esc($keyword ?? '') ?>">
                </div>

                <div class="dropdown-filters">
                    <select name="fonction" class="filter-select">
                        <option value="">Tous les rôles</option>
                        <option value="ENS" <?= ($fonction ?? '') === 'ENS' ? 'selected' : '' ?>>Enseignant (ENS)</option>
                        <option value="DE" <?= ($fonction ?? '') === 'DE' ? 'selected' : '' ?>>Directeur des Études (DE)</option>
                    </select>
                </div>

                <div class="filter-buttons">
                    <a href="<?= site_url('gestion/enseignants') ?>" class="btn-filter btn-reset">Réinitialiser</a>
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
                    <th>Rôle</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($teachers)): ?>
                    <?php foreach ($teachers as $teacher): ?>
                        <tr>
                            <td><?= esc($teacher['code']) ?></td>
                            <td><?= esc(strtoupper($teacher['nom'])) ?></td>
                            <td><?= esc(ucfirst($teacher['prenom'])) ?></td>
                            <td><?= esc($teacher['email']) ?></td>
                            <td>
                                <span class="role-badge <?= $teacher['fonction'] === 'DE' ? 'role-de' : 'role-ens' ?>">
                                    <?= esc($teacher['fonction']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="gestion-table-actions">
                                    <a href="<?= site_url('gestion/enseignants/modifier/' . rawurlencode($teacher['code'])) ?>" class="btn-sm-custom btn-sm-blue">
                                        Modifier
                                    </a>
                                    <a href="<?= site_url('gestion/enseignants/ressources/' . rawurlencode($teacher['code'])) ?>" class="btn-sm-custom btn-sm-green">
                                        Ressources
                                    </a>
                                    <?php if ($teacher['code'] !== session()->get('code')): ?>
                                        <?= form_open('gestion/enseignants/supprimer/' . rawurlencode($teacher['code']), ['style' => 'display:inline;', 'onsubmit' => "return confirm('Supprimer cet enseignant ?');"]) ?>
                                            <button type="submit" class="btn-sm-custom btn-sm-red">Supprimer</button>
                                        <?= form_close() ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="no-data">Aucun enseignant trouvé</td>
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
