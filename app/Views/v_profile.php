<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Profile Information</h5>
                    <table class="table">
                        <tbody>
                            <tr>
                                <td style="color: #4154f1;"><strong>Username</strong></td>
                                <td><?= esc($username) ?></td>
                            </tr>
                            <tr>
                                <td style="color: #4154f1;"><strong>Role</strong></td>
                                <td><span class="badge bg-danger"><?= esc($role) ?></span></td>
                            </tr>
                            <tr>
                                <td style="color: #4154f1;"><strong>Email</strong></td>
                                <td><?= esc($email) ?></td>
                            </tr>
                            <tr>
                                <td style="color: #4154f1;"><strong>Login Time</strong></td>
                                <td><?= esc($login_time) ?></td>
                            </tr>
                            <tr>
                                <td style="color: #4154f1;"><strong>Status</strong></td>
                                <td>
                                    <?php if ($isLoggedIn) { ?>
                                        <span class="badge bg-success">✓ Sudah Login</span>
                                    <?php } else { ?>
                                        <span class="badge bg-secondary">Belum Login</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>