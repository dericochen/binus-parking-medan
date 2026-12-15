<?php
use App\Helpers\Csrf;
use App\Helpers\Response;
?>
<form method="POST" action="<?= Response::e(Response::url('login')) ?>" data-loading="Memeriksa akun...">
  <?= Csrf::field() ?>
  <div class="form-group">
    <label for="nim">NIM / ID Pengguna</label>
    <input type="text" id="nim" name="nim" class="form-control tabular" required autocomplete="username" placeholder="Contoh: 2702000001">
  </div>
  <div class="form-group">
    <label for="password">Kata Sandi</label>
    <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
  </div>
  <button type="submit" class="btn btn-primary btn-block">Masuk</button>
</form>

<p class="small muted" style="margin: 18px 0 0; text-align: center;">
  Belum memiliki akun mahasiswa? <a href="<?= Response::e(Response::url('register')) ?>">Daftar di sini</a>
</p>
