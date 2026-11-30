<div class="page-head">
  <div>
    <div class="eyebrow">Catalogue / Attributs / <?=e($attribute['name_fr'])?></div>
    <h1>Valeurs — <?=e($attribute['name_fr'])?></h1>
    <p class="subtle">Définissez chaque valeur avec sa pastille couleur (code HEX ou dégradé CSS pour ombrés/pianos).</p>
  </div>
  <a class="btn btn-secondary" href="<?=e(url('/attributes'))?>"><?=ui_icon('arrow-left')?> RETOUR AUX ATTRIBUTS</a>
</div>

<div class="grid grid-2">
  <form class="card" method="post" action="<?=e(url('/attributes/'.(int)$attribute['id'].'/values/save'))?>">
    <?=csrf_field()?>
    <input name="value_id" value="<?=e((int)($_GET['edit_id'] ?? 0))?>">
    <div class="field">
      <label>Valeur (code interne)</label>
      <input name="value" required value="<?=e($editValue['value'] ?? '')?>" placeholder="Ex: 1B">
    </div>
    <div class="field">
      <label>Valeur (affichage français)</label>
      <input name="value_fr" required value="<?=e($editValue['value_fr'] ?? '')?>" placeholder="Ex: Noir Naturel">
    </div>
    <div class="field">
      <label>Code couleur HEX</label>
      <input type="color" name="color_code" value="<?=e($editValue['color_code'] ?? '#000000')?>">
      <small class="field-help">Utilisé pour la pastille de couleur dans la vue stock et les fiches produits.</small>
    </div>
    <div class="field">
      <label>Dégradé CSS (ombré / piano)</label>
      <input name="css_swatch" value="<?=e($editValue['css_swatch'] ?? '')?>" placeholder="linear-gradient(180deg, #1C1917 45%, #D95B26 100%)">
      <small class="field-help">Ex: linear-gradient(180deg, #1C1917 45%, #D95B26 100%) pour un ombré Noir→Orange.</small>
    </div>
    <div class="field">
      <label>Ordre</label>
      <input type="number" name="sort_order" value="<?=e($editValue['sort_order'] ?? 0)>" min="0">
    </div>
    <div class="field">
      <label>Actif</label>
      <input type="checkbox" name="is_active" <?= (!isset($editValue['is_active']) || (int)$editValue['is_active']===1) ? 'checked' : '' ?>>
    </div>
    <button class="btn btn-primary btn-block" style="margin-top:12px"><?= !empty($editValue) ? 'METTRE À JOUR LA VALEUR' : 'AJOUTER LA VALEUR' ?></button>
  </form>

  <div class="card">
    <h3><?=ui_icon('list')?> Valeurs Existantes</h3>
    <?php if(empty($values)): ?>
      <div class="empty"><p>Aucune valeur définie pour cet attribut.</p></div>
    <?php else: ?>
      <table class="table">
        <thead><tr><th>Aperçu</th><th>Valeur</th><th>Nom FR</th><th>Couleur HEX</th><th>CSS Swatch</th><th>Ordre</th><th>Actif</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($values as $v): ?>
          <tr>
            <td>
              <?php if(!empty($v['css_swatch'])): ?>
                <div class="swatch-preview" style="<?=e($v['css_swatch']); ?>height:24px;width:24px;border-radius:4px;border:1px solid #ddd;display:inline-block;"></div>
              <?php elseif(!empty($v['color_code'])): ?>
                <div class="swatch-preview" style="background-color:<?=e($v['color_code']); ?>;height:24px;width:24px;border-radius:4px;border:1px solid #ddd;display:inline-block;"></div>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td><?=e($v['value'])?></td>
            <td><?=e($v['value_fr'])?></td>
            <td><?=e($v['color_code'] ?? '—')?></td>
            <td><?=e($v['css_swatch'] ?? '—')?></td>
            <td><?=e($v['sort_order'])?></td>
            <td><?= (int)$v['is_active'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-danger">Non</span>' ?></td>
            <td>
              <a class="btn btn-sm btn-secondary" href="<?=e(url('/attributes/'.(int)$attribute['id'].'/values?edit_id='.(int)$v['id']))?>"><?=ui_icon('pencil')?></a>
              <form method="post" action="<?=e(url('/attributes/'.(int)$attribute['id'].'/values/delete/'.(int)$v['id']))?>" style="display:inline" onsubmit="return confirm('Supprimer cette valeur ?')"><?=csrf_field()?><button class="btn btn-sm btn-danger"><?=ui_icon('trash')?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php if(!empty($editValue)): ?>
  <p class="subtle"><a href="<?=e(url('/attributes/'.(int)$attribute['id'].'/values'))?>">Annuler l'édition</a></p>
<?php endif; ?>