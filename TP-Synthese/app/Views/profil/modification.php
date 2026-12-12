<?= $this->extend('layouts/default') ?>

<?= $this->section('pageType'); ?>profil<?= $this->endSection(); ?>

<?= $this->section('backUrl') ?><?= base_url('profil') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/profil.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/profil_modification.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Modification Compte
<?= $this->endSection() ?>

<?= $this->section('content'); ?>

<div class="auth-container compte-card">

    <?= form_open_multipart('profil/mettre-a-jour', ['class' => 'form-modification']) ?>

    <div class="compte-layout">

        <div class="compte-left">
            <div class="profile-photo-block">
                <?php $photoPath = !empty($user['photo']) ? $user['photo'] : 'assets/images/default.png'; ?>
                <img src="<?= esc(base_url($photoPath), 'attr') ?>" alt="Profil" class="profile-photo-round">

                <div class="photo-input-group">
                    <?php echo form_upload('photo', '', 'id="photo" accept=".jpg,.jpeg,.png"'); ?>

                    <?php
                    echo form_label('Changer la photo', 'photo', [
                        'class' => 'btn-action btn-primary btn-photo'
                    ]);
                    ?>
                    <?= validation_show_error('photo') ?>
                    <p class="photo-help-text"><small>Taille maximale : 2 Mo (JPG, JPEG, PNG)</small></p>

                    <?php if (!empty($user['photo'])) : ?>
                        <!-- Formulaire imbriqué impossible : le bouton envoie ce formulaire vers une autre action -->
                        <button type="submit" formaction="<?= site_url('profil/supprimer-photo') ?>" formnovalidate
                                class="btn-action btn-secondary btn-photo"
                                onclick="return confirm('Supprimer votre photo de profil ?');">
                            Supprimer la photo
                        </button>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="compte-separator"></div>

        <div class="compte-right">
            <div class="compte-name-block">

                <div class="form-group">
                    <?php echo form_label('Nom :', 'nom', ['class' => 'form-label-bold']); ?>
                    <?php echo form_input('nom', set_value('nom', $user['nom']), 'id="nom" class="form-control" required placeholder="Votre nom"'); ?>
                    <?= validation_show_error('nom') ?>
                </div>

                <div class="form-group mt-15">
                    <?php echo form_label('Prénom :', 'prenom', ['class' => 'form-label-bold']); ?>
                    <?php echo form_input('prenom', set_value('prenom', $user['prenom']), 'id="prenom" class="form-control" required placeholder="Votre prénom"'); ?>
                    <?= validation_show_error('prenom') ?>
                </div>

            </div>

            <div class="compte-info-lines mt-20">

                <div class="form-group">
                    <?php echo form_input('email', set_value('email', $user['email']), 'id="email" class="form-control" type="email" required placeholder="email@exemple.com"'); ?>
                    <?= validation_show_error('email') ?>
                </div>

                <p class="compte-info mt-15">
                    <span>Identifiant : <?= esc($user['code']); ?></span>
                </p>
            </div>
        </div>

    </div>

    <div class="compte-buttons-row">
        <a href="<?= site_url('profil'); ?>" class="btn-action btn-secondary">
            Annuler
        </a>

        <?php echo form_submit('submit', 'Enregistrer', ['class' => 'btn-action btn-primary']); ?>
    </div>

    <?= form_close() ?>
</div>
<?= $this->endSection(); ?>