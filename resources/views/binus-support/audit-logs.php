<?php
/** @var array $logs */
use App\Helpers\Response;
?>
<div class="panel">
  <div class="panel-header">
    <h2>Log Aktivitas &amp; Audit Sistem</h2>
  </div>
  <?php if (empty($logs)): ?>
    <div class="empty-state">Belum ada log aktivitas.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Aksi</th>
            <th>Entitas</th>
            <th>Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="tabular small"><?= Response::e(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
              <td>
                <strong><?= Response::e($log['actor_name'] ?: 'Sistem') ?></strong>
                <div class="small muted tabular"><?= Response::e($log['actor_nim'] ?: '-') ?></div>
              </td>
              <td class="mono small"><?= Response::e($log['action']) ?></td>
              <td class="small muted"><?= Response::e($log['entity_type'] . ($log['entity_id'] ? ' #' . $log['entity_id'] : '')) ?></td>
              <td class="small"><?= Response::e($log['details'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
