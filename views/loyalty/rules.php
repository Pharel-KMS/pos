<?php
/** @var array $rules */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Paramétrez les règles d'attribution de points par type d'action.</p>

  <a class="btn btn-primary mb-3" href="<?= url('/loyalty/rules/new') ?>"><?= ui_icon('plus') ?> NOUVELLE RÈGLE</a>

  <table class="table">
    <thead>
      <tr>
        <th>Nom</th><th>Nom FR</th><th>Type d'action</th><th>Points</th><th>Conditions</th><th>Actif</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rules as $r): ?>
      <tr>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['name_fr']) ?></td>
        <td><?= e($r['action_type']) ?></td>
        <td><?= (int)$r['points_amount'] ?></td>
        <td><?= e($r['conditions'] ?? '-') ?></td>
        <td><?= (int)$r['is_active'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-danger">Non</span>' ?></td>
        <td>
          <a class="btn btn-sm btn-secondary" href="<?= url('/loyalty/rules/edit/'.(int)$r['id']) ?>"><?= ui_icon('pencil') ?></a>
          <form method="post" action="<?= url('/loyalty/rules/delete/'.(int)$r['id']) ?>" style="display:inline" onsubmit="return confirm('Supprimer cette règle ?')"><?= csrf_field() ?><button class="btn btn-sm btn-danger"><?= ui_icon('trash') ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>