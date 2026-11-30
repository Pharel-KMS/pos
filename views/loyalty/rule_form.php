<?php
/** @var array|null $rule */
?>
<div class="page-head">
  <div>
    <div class="eyebrow">Fidélité / Règles de points</div>
    <h1><?= e($title ?: 'Règle de points') ?></h1>
    <p class="subtle">Définissez combien de points sont attribués pour chaque type d'action client.</p>
  </div>
  <a class="btn btn-secondary" href="<?= url('/loyalty/rules') ?>"><?= ui_icon('arrow-left') ?> RETOUR</a>
</div>

<form class="card form-card" method="post" action="<?= url('/loyalty/rules/save') ?>">
  <?= csrf_field() ?>
  <input name="id" value="<?= e($rule['id'] ?? 0) ?>">

  <div class="form-grid">
    <div class="field">
      <label>Nom (interne)</label>
      <input name="name" required value="<?= e($rule['name'] ?? '') ?>" placeholder="Ex: Achat en boutique">
    </div>
    <div class="field">
      <label>Nom (affichage français)</label>
      <input name="name_fr" required value="<?= e($rule['name_fr'] ?? '') ?>" placeholder="Ex: Achat en boutique">
    </div>
    <div class="field">
      <label>Type d'action</label>
      <select name="action_type">
        <option value="purchase" <?= (!empty($rule) && $rule['action_type']==='purchase')?'selected':'' ?>>Achat</option>
        <option value="referral" <?= (!empty($rule) && $rule['action_type']==='referral')?'selected':'' ?>>Parrainage</option>
        <option value="birthday" <?= (!empty($rule) && $rule['action_type']==='birthday')?'selected':'' ?>>Anniversaire</option>
        <option value="review" <?= (!empty($rule) && $rule['action_type']==='review')?'selected':'' ?>>Avis</option>
        <option value="signup" <?= (!empty($rule) && $rule['action_type']==='signup')?'selected':'' ?>>Inscription</option>
      </select>
    </div>
    <div class="field">
      <label>Points attribués</label>
      <input type="number" name="points_amount" value="<?= e($rule['points_amount'] ?? 0) ?>" min="0">
      <small class="field-help">Nombre de points gagnés par le client.</small>
    </div>
    <div class="field full">
      <label>Conditions (JSON)</label>
      <textarea name="conditions" rows="3" placeholder='{"min_amount": 10000}'><?= e($rule['conditions'] ?? '') ?></textarea>
      <small class="field-help">Conditions optionnelles au format JSON (ex: montant minimum d'achat).</small>
    </div>
    <div class="field">
      <label>Actif</label>
      <label class="check-row"><span>Activer cette règle</span><input type="checkbox" name="is_active" <?= (!isset($rule['is_active']) || (int)$rule['is_active']===1) ? 'checked' : '' ?>></label>
    </div>
  </div>

  <button class="btn btn-primary btn-block" style="margin-top:16px"><?= ui_icon('check-circle') ?> <?= !empty($rule) ? 'METTRE À JOUR' : 'CRÉER' ?></button>
</form>