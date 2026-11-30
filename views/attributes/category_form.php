<div class="page-head">
  <div>
    <div class="eyebrow">Catalogue / Hiérarchie</div>
    <h1><?=e($title ?: 'Catégorie')?></h1>
    <p class="subtle">Créez une entrée dans l'arborescence 4 niveaux (Qualité → Taille → Lace → Couleur).</p>
  </div>
  <a class="btn btn-secondary" href="<?=e(url('/category-hierarchy'))?>"><?=ui_icon('arrow-left')?> RETOUR</a>
</div>

<form class="card form-card" method="post" action="<?=e(url('/category-hierarchy/save'))?>">
  <?=csrf_field()?>
  <input name="id" value="<?=e($cat['id'] ?? 0)?>">

  <div class="form-grid">
    <div class="field">
      <label>Niveau</label>
      <select name="level" required>
        <?php foreach($levels as $lvl => $label): ?>
          <option value="<?=e($lvl)?>" <?=(!empty($cat) && (int)$cat['level']===$lvl)?'selected':''?>><?=e($label) . ' (Niveau ' . $lvl . ')'?></option>
        <?php endforeach; ?>
      </select>
      <small class="field-help">1 = Qualité, 2 = Taille, 3 = Type de Lace, 4 = Couleur</small>
    </div>
    <div class="field">
      <label>Catégorie parente</label>
      <select name="parent_id">
        <option value="">Aucune (niveau racine)</option>
        <?php if(!empty($cat) && (int)$cat['level'] > 1): ?>
          <?php
          // Build parent options from levels service would be ideal; here we show a simple text hint
          ?>
        <?php endif; ?>
      </select>
      <small class="field-help">Sélectionnez une catégorie de niveau inférieur pour créer un enfant.</small>
    </div>
    <div class="field">
      <label>Nom (interne)</label>
      <input name="name" required value="<?=e($cat['name'] ?? '')?>" placeholder="Ex: Raw Hair">
    </div>
    <div class="field">
      <label>Nom (affichage français)</label>
      <input name="name_fr" required value="<?=e($cat['name_fr'] ?? '')?>" placeholder="Ex: Cheveux Bruts">
    </div>
    <div class="field">
      <label>Slug (URL)</label>
      <input name="slug" required value="<?=e($cat['slug'] ?? '')?>" placeholder="Ex: raw-hair">
      <small class="field-help">Identifiant unique utilisé dans l'URL et l'arborescence.</small>
    </div>
    <div class="field">
      <label>Portée métier</label>
      <select name="business_scope">
        <option value="retail" <?=(!empty($cat) && $cat['business_scope']==='retail')?'selected':''?>>
          Retail (Vente)
        </option>
        <option value="hospitality" <?=(!empty($cat) && $cat['business_scope']==='hospitality')?'selected':''?>>
          Hospitality
        </option>
        <option value="both" <?=(!empty($cat) && $cat['business_scope']==='both')?'selected':''?>>
          Les deux
        </option>
      </select>
    </div>
    <div class="field">
      <label>Ordre d'affichage</label>
      <input type="number" name="sort_order" value="<?=e($cat['sort_order'] ?? 0)?>" min="0">
    </div>
    <div class="field">
      <label>Actif</label>
      <label class="check-row"><span>Activer cette catégorie</span><input type="checkbox" name="is_active" <?=(!isset($cat['is_active']) || (int)$cat['is_active']===1)?'checked':''?>></label>
    </div>
  </div>

  <button class="btn btn-primary btn-block" style="margin-top:16px"><?=ui_icon('check-circle')?> <?=!empty($cat) ? 'METTRE À JOUR' : 'CRÉER'?></button>
</form>

<script>
// Dynamic parent selection based on level
document.addEventListener('DOMContentLoaded', function() {
  const levelSelect = document.querySelector('select[name="level"]');
  const parentSelect = document.querySelector('select[name="parent_id"]');
  if(!levelSelect || !parentSelect) return;
  // Fetch parents of level-1 dynamically could be added; for now manual entry via slug is sufficient
});
</script>