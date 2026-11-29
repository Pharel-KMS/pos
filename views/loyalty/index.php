<?php
use SmartPOS\Services\LoyaltyService;
/** @var array $customers */
/** @var LoyaltyService $svc */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Gestion des points de fidélité, parrainage et paliers VIP.</p>

  <table class="table">
    <thead>
      <tr>
        <th>Client</th><th>Téléphone</th><th>Code Parrain</th><th>Palier VIP</th><th>Points</th><th>Total dépensé</th><th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td><?= e($c['name']) ?></td>
        <td><?= e($c['phone']) ?></td>
        <td><?= e($c['referral_code'] ?? '-') ?></td>
        <td><span class="badge badge-<?= $c['vip_tier'] ?? 'bronze' ?>"><?= e(ucfirst($c['vip_tier'] ?? 'bronze')) ?></span></td>
        <td><?= (int)($c['loyalty_points_balance'] ?? 0) ?></td>
        <td><?= number_format((float)($c['total_spent'] ?? 0), 0, ',', ' ') ?> FCFA</td>
        <td><a class="btn btn-sm btn-primary" href="<?= url('/loyalty/'.(int)$c['id']) ?>">Détails</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
