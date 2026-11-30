<?php
/** @var array|null $reward */
/** @var array $products */
?>
<div class="page-head">
  <div>
    <div class="eyebrow">Fidélité / Récompenses</div>
    <h1><?= e($title ?: 'Récompense') ?></h1>
    <p class="subtle">Définissez une récompense échangeable contre des points de fidélité.</p>
  </div>
  <a class="btn btn-secondary" href="<?= url('/loyalty/rewards') ?>"><?= ui_icon('arrow-left') ?> RETOUR</a>
</div>

<form class="card form-card" method="post" action="<?= url('/loyalty/rewards/save') ?>">
  <?= csrf_field() ?>
  <input name="id" value="<?= e($reward['id'] ?? 0) ?>">

  <div class="form-grid">
    <div class="field">
      <label>Nom (interne)</label>
      <input name="name" required value="<?= e($reward['name'] ?? '') ?>" placeholder="Ex: 10% de remise">
    </div>
    <div class="field">
      <label>Nom (affichage français)</label>
      <input name="name_fr" required value="<?= e($reward['name_fr'] ?? '') ?>" placeholder="Ex: 10% de remise">
    </div>
    <div class="field">
      <label>Coût en points</label>
      <input type="number" name="points_cost" value="<?= e($reward['points_cost'] ?? 0) ?>" min="0">
      <small class="field-help">Nombre de points que le client doit dépenser.</small>
    </div>
    <div class="field">
      <label>Type de récompense</label>
      <select name="reward_type">
        <option value="discount" <?= (!empty($reward) && $reward['reward_type']==='discount')?'selected':'' ?>>Remise en pourcentage</option>
        <option value="free_product" <?= (!empty($reward) && $reward['reward_type']==='free_product')?'selected':'' ?>>Produit gratuit</option>
        <option value="voucher" <?= (!empty($reward) && $reward['reward_type']==='voucher')?'selected':'' ?>>Bon d'achat</option>
        <option value="service" <?= (!empty($reward) && $reward['reward_type']==='service')?'selected':'' ?>>Service</option>
      </select>
    </div>
    <div class="field">
      <label>Valeur (FCFA)</label>
      <input type="number" name="value" value="<?= e($reward['value'] ?? 0) ?>" min="0" step="0.01">
      <small class="field-help">Valeur monétaire de la récompense (pour les bons d'achat).</small>
    </div>
    <div class="field">
      <label>Produit lié (si produit gratuit)</label>
      <select name="product_id">
        <option value="">Aucun</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= e($p['id']) ?>" <?= (!empty($reward) && (int)$reward['product_id']===(int)$p['id'])?'selected':'' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Actif</label>
      <label class="check-row"><span>Activer cette récompense</span><input type="checkbox" name="is_active" <?= (!isset($reward['is_active']) || (int)$reward['is_active']===1) ? 'checked' : '' ?>></label>
    </div>
  </div>

  <button class="btn btn-primary btn-block" style="margin-top:16px"><?= ui_icon('check-circle') ?> <?= !empty($reward) ? 'METTRE À JOUR' : 'CRÉER' ?></button>
</form>