<?php
/** @var array $customer */
/** @var array $transactions */
/** @var array $rewards */
/** @var SmartPOS\Services\LoyaltyService $svc */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <div class="row">
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <h5><?= e($customer['name']) ?></h5>
          <p class="text-muted"><?= e($customer['phone'] ?? '-') ?></p>
          <p><strong>Code parrain:</strong> <?= e($customer['referral_code'] ?? '-') ?></p>
          <p><strong>Palier VIP:</strong> <span class="badge badge-<?= $customer['vip_tier'] ?? 'bronze' ?>"><?= e(ucfirst($customer['vip_tier'] ?? 'bronze')) ?></span></p>
          <p><strong>Points disponibles:</strong> <?= (int)$svc->pointsBalance((int)$customer['id']) ?></p>
          <p><strong>Total dépensé:</strong> <?= number_format((float)($customer['total_spent'] ?? 0), 0, ',', ' ') ?> FCFA</p>
          <hr>
          <form method="post" action="<?= url('/loyalty/'.(int)$customer['id'].'/earn') ?>">
            <?= csrf_field() ?>
            <label class="form-label">Créditer des points</label>
            <input type="number" name="points" min="1" class="form-control" required>
            <input type="text" name="note" class="form-control mt-2" placeholder="Note (ex: achat boutique)">
            <button class="btn btn-success mt-2">Créditer</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <h5>Récompenses disponibles</h5>
          <?php if (empty($rewards)): ?>
            <p class="text-muted">Aucune récompense disponible pour le moment.</p>
          <?php else: ?>
            <ul class="list-group">
            <?php foreach ($rewards as $r): ?>
              <li class="list-group-item">
                <?= e($r['label']) ?> <span class="float-end"><?= (int)$r['points'] ?> pts</span>
              </li>
            <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <h5>Historique des transactions</h5>
          <?php if (empty($transactions)): ?>
            <p class="text-muted">Aucune transaction.</p>
          <?php else: ?>
            <table class="table table-sm">
              <thead><tr><th>Date</th><th>Type</th><th>Points</th><th>Note</th></tr></thead>
              <tbody>
              <?php foreach ($transactions as $t): ?>
                <tr>
                  <td><?= e($t['created_at']) ?></td>
                  <td><?= e($t['type']) ?></td>
                  <td><?= (int)$t['points'] ?></td>
                  <td><?= e($t['note'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
