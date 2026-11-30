<div class="page-head">
  <div>
    <div class="eyebrow">Catalogue</div>
    <h1>Attributs &amp; Nuancier</h1>
    <p class="subtle">Définissez les attributs cheveux (Qualité, Taille, Lace, Couleur, Texture, Origine, Densité) et leurs valeurs avec pastilles couleur.</p>
  </div>
  <a class="btn btn-primary" href="<?=e(url('/attributes/new'))?>"><?=ui_icon('plus')?> NOUVEL ATTRIBUT</a>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3><?=ui_icon('sliders')?> Liste des Attributs</h3>
    <?php if(empty($attributes)): ?>
      <div class="empty"><p>Aucun attribut défini.</p></div>
    <?php else: ?>
      <table class="table">
        <thead><tr><th>Nom</th><th>Nom FR</th><th>Type</th><th>Ordre</th><th>Actif</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($attributes as $a): ?>
          <tr>
            <td><?=e($a['name'])?></td>
            <td><?=e($a['name_fr'])?></td>
            <td><?=e($a['attribute_type'])?></td>
            <td><?=e($a['sort_order'])?></td>
            <td><?= (int)$a['is_active'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-danger">Non</span>' ?></td>
            <td>
              <a class="btn btn-sm btn-secondary" href="<?=e(url('/attributes/edit/'.(int)$a['id']))?>"><?=ui_icon('pencil')?></a>
              <a class="btn btn-sm btn-danger" href="<?=e(url('/attributes/'.(int)$a['id'].'/values'))?>"><?=ui_icon('palette')?> Valeurs</a>
              <form method="post" action="<?=e(url('/attributes/delete/'.(int)$a['id']))?>" style="display:inline" onsubmit="return confirm('Supprimer cet attribut et toutes ses valeurs ?')"><?=csrf_field()?><button class="btn btn-sm btn-danger"><?=ui_icon('trash')?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3><?=ui_icon('layout')?> Arborescence des Catégories</h3>
    <p class="subtle">Navigation structurée par Qualité → Taille → Lace → Couleur pour le stock de cheveux.</p>
    <a class="btn btn-primary btn-block" href="<?=e(url('/category-hierarchy'))?>">VOIR L'ARBORESCENCE</a>
  </div>
</div>