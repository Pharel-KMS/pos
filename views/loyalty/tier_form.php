<?php
/** @var array|null $tier */
?>
<div class="page-head">
  <div>
    <div class="eyebrow">Fidélité / Paliers VIP</div>
    <h1><?= e($title ?: 'Palier VIP') ?></h1>
    <p class="subtle">Définissez un palier de fidélité avec ses seuils et avantages.</p>
  </div>
  <a class="btn btn-secondary" href="<?= url('/loyalty/tiers') ?>"><?= ui_icon('arrow-left') ?> RETOUR</a>
</div>

<form class="card form-card" method="post" action="<?= url('/loyalty/tiers/save') ?>">
  <?= csrf_field() ?>
  <input name="id" value="<?= e($tier['id'] ?? 0) ?>">

  <div class="form-grid">
    <div class="field">
      <label>Nom (interne)</label>
      <input name="name" required value="<?= e($tier['name'] ?? '') ?>" placeholder="Ex: Bronze">
    </div>
    <div class="field">
      <label>Nom (affichage français)</label>
      <input name="name_fr" required value="<?= e($tier['name_fr'] ?? '') ?>" placeholder="Ex: Bronze">
    </div>
    <div class="field">
      <label>Points minimum</label>
      <input type="number" name="min_points" value="<?= e($tier['min_points'] ?? 0) ?>" min="0">
      <small class="field-help">Seuil de points pour atteindre ce palier.</small>
    </div>
    <div class="field">
      <label>Dépôt minimum (FCFA)</label>
      <input type="number" name="min_spent" value="<?= e($tier['min_spent'] ?? 0) ?>" min="0" step="0.01">
      <small class="field-help">Montant total dépensé minimum sur 12 mois.</small>
    </div>
    <div class="field">
      <label>Achats minimum</label>
      <input type="number" name="min_purchases" value="<?= e($tier['min_purchases'] ?? 0) ?>" min="0">
      <small class="field-help">Nombre d'achats minimum sur 12 mois.</small>
    </div>
    <div class="field">
      <label>Remise (%)</label>
      <input type="number" name="discount_percent" value="<?= e($tier['discount_percent'] ?? 0) ?>" min="0" max="100" step="0.01">
      <small class="field-help">Remise automatique appliquée aux clients de ce palier.</small>
    </div>
    <div class="field">
      <label>Avantages</label>
      <textarea name="benefits" rows="3" placeholder="Ex: Accès prioritaire, stock réservé, cadeau d'anniversaire"><?= e($tier['benefits'] ?? '') ?></textarea>
      <small class="field-help">Description des avantages de ce palier.</small>
    </div>
    <div class="field">
      <label>Code couleur</label>
      <input type="color" name="color_code" value="<?= e($tier['color_code'] ?? '#CCCCCC') ?>">
      <small class="field-help">Couleur du badge affiché sur la fiche client.</small>
    </div>
    <div class="field">
      <label>Ordre d'affichage</label>
      <input type="number" name="sort_order" value="<?= e($tier['sort_order'] ?? 0) ?>" min="0">
    </div>
    <div class="field">
      <label>Actif</label>
      <label class="check-row"><span>Activer ce palier</span><input type="checkbox" name="is_active" <?= (!isset($tier['is_active']) || (int)$tier['is_active']===1) ? 'checked' : '' ?>></label>
    </div>
  </div>

  <button class="btn btn-primary btn-block" style="margin-top:16px"><?= ui_icon('check-circle') ?> <?= !empty($tier) ? 'METTRE À JOUR' : 'CRÉER' ?></button>
</form>