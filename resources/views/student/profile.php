<?php
/** @var array $user */
use App\Helpers\Csrf;
use App\Helpers\Response;
?>
<div class="panel" style="max-width: 640px;">
  <div class="panel-header">
    <h2>Profil Mahasiswa</h2>
    <?php if ($user['verification_status'] === 'verified'): ?>
      <span class="badge badge-success">Terverifikasi</span>
    <?php else: ?>
      <span class="badge badge-warning">Belum Terverifikasi</span>
    <?php endif; ?>
  </div>
  <form method="POST" action="<?= Response::e(Response::url('student/profile')) ?>" data-loading="Menyimpan...">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label for="nim">NIM</label>
      <input type="text" id="nim" class="form-control tabular" value="<?= Response::e($user['nim']) ?>" disabled>
      <div class="form-help">NIM tidak dapat diubah.</div>
    </div>
    <div class="form-group">
      <label for="full_name">Nama Lengkap</label>
      <input type="text" id="full_name" name="full_name" class="form-control" required maxlength="150" value="<?= Response::e($user['full_name']) ?>">
    </div>
    <div class="form-group">
      <label for="phone">Nomor Telepon / WhatsApp</label>
      <input type="text" id="phone" name="phone" class="form-control tabular" maxlength="30" value="<?= Response::e($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
    </div>
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= Response::e($user['email'] ?? '') ?>">
    </div>
    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
  </form>
</div>
