<?php
/** @var array $rewards */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Catalogue des récompenses échangeables contre des points de fidélité.</p>

  <a class="btn btn-primary mb-3" href="<?= url('/loyalty/rewards/new') ?>"><?= ui_icon('plus') ?> NOUVELLE RÉCOMPENSE</a>

  <table class="table">
    <thead>
      <tr>
        <th>Nom</th><th>Nom FR</th><th>Coût en points</th><th>Type</th><th>Valeur</th><th>Produit lié</th><th>Actif</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rewards as $r): ?>
      <tr>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['name_fr']) ?></td>
        <td><?= (int)$r['points_cost'] ?> pts</td>
        <td><?= e($r['reward_type']) ?></td>
        <td><?= (float)$r['value'] > 0 ? number_format((float)$r['value'], 0, ',', ' ').' FCFA' : '-' ?></td>
        <td><?= e($r['product_name'] ?? '-') ?></td>
        <td><?= (int)$r['is_active'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-danger">Non</span>' ?></td>
        <td>
          <a class="btn btn-sm btn-secondary" href="<?= url('/loyalty/rewards/edit/'.(int)$r['id']) ?>"><?= ui_icon('pencil') ?></a>
          <form method="post" action="<?= url('/loyalty/rewards/delete/'.(int)$r['id']) ?>" style="display:inline" onsubmit="return confirm('Supprimer cette récompense ?')"><?= csrf_field() ?><button class="btn btn-sm btn-danger"><?= ui_icon('trash') ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>