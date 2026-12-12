<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Réinitialiser le mot de passe<?= $this->endSection() ?>

<?= $this->section('content') ?>
    <h1>Réinitialiser le mot de passe</h1>

    <?php if (!empty($error)) : ?>
        <p class="alert-error"><?= esc($error) ?></p>
    <?php endif; ?>

    <?= form_open('reinitialiser/' . esc($token)); ?>
        <table>
            <tr>
                <th><?= form_label('Nouveau mot de passe', 'password'); ?></th>
                <td><?= form_password('password', '', 'id="password" required'); ?><?= validation_show_error('password') ?></td>
            </tr>
            <tr>
                <th><?= form_label('Confirmation du mot de passe', 'password_confirm'); ?></th>
                <td><?= form_password('password_confirm', '', 'id="password_confirm" required'); ?><?= validation_show_error('password_confirm') ?></td>
            </tr>
            <tr>
                <td colspan="2"><?= form_submit('valider', 'Valider'); ?></td>
            </tr>
        </table>
    <?= form_close(); ?>

    <p><a href="<?= site_url('connecter'); ?>">Retour au login</a></p>
<?= $this->endSection() ?>