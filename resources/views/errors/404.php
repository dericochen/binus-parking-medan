<?php use App\Helpers\Response; ?>
<div class="panel">
  <h2>404 — Halaman Tidak Ditemukan</h2>
  <p class="muted">Halaman yang Anda cari tidak tersedia.</p>
  <a class="btn btn-secondary" href="<?= Response::e(Response::url('')) ?>">Kembali ke Beranda</a>
</div>
