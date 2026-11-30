<?php
use SmartPOS\Services\LoyaltyService;
/** @var array $tiers */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Configurez les paliers VIP avec leurs seuils de points, dépenses, achats et remises.</p>

  <a class="btn btn-primary mb-3" href="<?= url('/loyalty/tiers/new') ?>"><?= ui_icon('plus') ?> NOUVEAU PALIER</a>

  <table class="table">
    <thead>
      <tr>
        <th>Nom</th><th>Nom FR</th><th>Pts min.</th><th>Dépôt min.</th><th>Achats min.</th><th>Remise</th><th>Couleur</th><th>Actif</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($tiers as $t): ?>
      <tr>
        <td><?= e($t['name']) ?></td>
        <td><?= e($t['name_fr']) ?></td>
        <td><?= (int)$t['min_points'] ?></td>
        <td><?= number_format((float)$t['min_spent'], 0, ',', ' ') ?> FCFA</td>
        <td><?= (int)$t['min_purchases'] ?></td>
        <td><?= (float)$t['discount_percent'] ?>%</td>
        <td><span class="badge" style="background-color:<?= e($t['color_code'] ?? '#CCCCCC') ?>"><?= e($t['color_code'] ?? '#CCCCCC') ?></span></td>
        <td><?= (int)$t['is_active'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-danger">Non</span>' ?></td>
        <td>
          <a class="btn btn-sm btn-secondary" href="<?= url('/loyalty/tiers/edit/'.(int)$t['id']) ?>"><?= ui_icon('pencil') ?></a>
          <form method="post" action="<?= url('/loyalty/tiers/delete/'.(int)$t['id']) ?>" style="display:inline" onsubmit="return confirm('Supprimer ce palier VIP ?')"><?= csrf_field() ?><button class="btn btn-sm btn-danger"><?= ui_icon('trash') ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>