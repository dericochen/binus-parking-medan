<?php use App\Helpers\Response; ?>
<div class="panel">
  <h2>403 — Akses Ditolak</h2>
  <p class="muted">Anda tidak memiliki izin untuk mengakses halaman atau dokumen ini.</p>
  <a class="btn btn-secondary" href="<?= Response::e(Response::url('')) ?>">Kembali ke Beranda</a>
</div>
