<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Mot de passe oublié<?= $this->endSection() ?>

<?= $this->section('content') ?>
    <h1 class="welcome-text">Mot de passe oublié</h1>

    <?php if (!empty($error)) : ?>
        <p class="alert-error"><?= esc($error) ?></p>
    <?php endif; ?>

    <?php if (!empty($message)) : ?>
        <p class="alert-success"><?= esc($message) ?></p>
    <?php endif; ?>

    <?= form_open('mot-de-passe-oublie'); ?>
        <table>
            <tr>
                <th><?= form_label('Identifiant universitaire ou email', 'login'); ?></th>
                <td><?= form_input('login', set_value('login'), 'id="login" required'); ?><?= validation_show_error('login') ?></td>
            </tr>
            <tr>
                <td colspan="2"><?= form_submit('envoyer', 'Envoyer le lien de réinitialisation'); ?></td>
            </tr>
        </table>
    <?= form_close(); ?>

    <p><a href="<?= site_url('connecter'); ?>">Retour au login</a></p>
<?= $this->endSection() ?>