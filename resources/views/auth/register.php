<?php
use App\Helpers\Csrf;
use App\Helpers\Response;
?>
<form method="POST" action="<?= Response::e(Response::url('register')) ?>" data-loading="Mendaftarkan akun...">
  <?= Csrf::field() ?>
  <div class="form-group">
    <label for="full_name">Nama Lengkap (sesuai KTP/KTM)</label>
    <input type="text" id="full_name" name="full_name" class="form-control" required maxlength="150">
  </div>
  <div class="form-group">
    <label for="nim">NIM</label>
    <input type="text" id="nim" name="nim" class="form-control tabular" required maxlength="25" placeholder="Contoh: 2702000001">
    <div class="form-help">Akun publik baru otomatis berstatus belum terverifikasi hingga dikonfirmasi oleh BINUS Support.</div>
  </div>
  <div class="form-group">
    <label for="password">Kata Sandi</label>
    <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
    <div class="form-help">Minimal 8 karakter.</div>
  </div>
  <div class="form-group">
    <label for="password_confirm">Konfirmasi Kata Sandi</label>
    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="8" autocomplete="new-password">
  </div>
  <button type="submit" class="btn btn-primary btn-block">Daftar Akun Mahasiswa</button>
</form>

<p class="small muted" style="margin: 18px 0 0; text-align: center;">
  Sudah memiliki akun? <a href="<?= Response::e(Response::url('login')) ?>">Masuk</a>
</p>
