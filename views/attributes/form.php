<div class="page-head">
  <div>
    <div class="eyebrow">Catalogue / Attributs</div>
    <h1><?= $attr ? 'Modifier l\'Attribut' : 'Nouvel Attribut' ?></h1>
    <p class="subtle">Créez un attribut capillaire (ex: Couleur, Texture, Longueur, Origine, Densité).</p>
  </div>
  <a class="btn btn-secondary" href="<?=e(url('/attributes'))?>"><?=ui_icon('arrow-left')?> RETOUR</a>
</div>

<div class="grid grid-2">
  <form class="card" method="post" action="<?=e(url('/attributes/save'))?>">
    <?=csrf_field()?>
    <?php if($attr): ?><input name="id" value="<?=e((int)$attr['id'])?>"><?php endif; ?>
    <div class="field">
      <label>Nom de l'attribut</label>
      <input name="name" required value="<?=e($attr['name'] ?? '')?>" placeholder="Ex: Couleur">
    </div>
    <div class="field">
      <label>Nom en français</label>
      <input name="name_fr" required value="<?=e($attr['name_fr'] ?? '')?>" placeholder="Ex: Couleur">
    </div>
    <div class="field">
      <label>Type de saisie</label>
      <select name="attribute_type">
        <option value="select" <?= (!isset($attr['attribute_type']) || $attr['attribute_type']==='select') ? 'selected' : '' ?>>Sélection simple</option>
        <option value="color_swatch" <?= (isset($attr['attribute_type']) && $attr['attribute_type']==='color_swatch') ? 'selected' : '' ?>>Nuancier couleur (pastille)</option>
        <option value="text" <?= (isset($attr['attribute_type']) && $attr['attribute_type']==='text') ? 'selected' : '' ?>>Texte libre</option>
        <option value="number" <?= (isset($attr['attribute_type']) && $attr['attribute_type']==='number') ? 'selected' : '' ?>>Nombre</option>
      </select>
      <small class="field-help">Utilisez "Nuancier couleur" pour les couleurs de cheveux avec pastille visuelle.</small>
    </div>
    <div class="field">
      <label>Ordre d'affichage</label>
      <input type="number" name="sort_order" value="<?=e($attr['sort_order'] ?? 0)>" min="0">
    </div>
    <div class="field">
      <label>Actif</label>
      <input type="checkbox" name="is_active" <?= (!isset($attr['is_active']) || (int)$attr['is_active']===1) ? 'checked' : '' ?>>
      <small class="field-help">Désactiver pour masquer cet attribut sans le supprimer.</small>
    </div>
    <button class="btn btn-primary btn-block" style="margin-top:12px"><?= $attr ? 'METTRE À JOUR' : 'CRÉER L\'ATTRIBUT' ?></button>
  </form>

  <?php if($attr): ?>
  <div class="card">
    <h3><?=ui_icon('palette')?> Valeurs de « <?=e($attr['name_fr'])?> »</h3>
    <p class="subtle">Ajoutez les valeurs possibles pour cet attribut (ex: Noir, Blond, Brown Orange pour Couleur).</p>
    <a class="btn btn-primary btn-block" href="<?=e(url('/attributes/'.(int)$attr['id'].'/values'))?>">GÉRER LES VALEURS</a>
  </div>
  <?php endif; ?>
</div>