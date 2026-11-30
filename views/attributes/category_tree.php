<div class="page-head">
  <div>
    <div class="eyebrow">Catalogue / Attributs</div>
    <h1>Arborescence des Catégories</h1>
    <p class="subtle">Navigation structurée par Qualité → Taille → Lace → Couleur pour le stock de cheveux.</p>
  </div>
  <a class="btn btn-secondary" href="<?=e(url('/attributes'))?>"><?=ui_icon('arrow-left')?> RETOUR AUX ATTRIBUTS</a>
</div>

<div class="card">
  <h3><?=ui_icon('sitemap')?> Arbre de Catégorisation (4 niveaux)</h3>
  <p class="subtle">Niveau 1 = Qualité (Raw Hair, Virgin Hair…) • Niveau 2 = Taille (06″–40″) • Niveau 3 = Type de Lace • Niveau 4 = Couleur</p>

  <?php if(empty($tree)): ?>
    <div class="empty"><p>Aucune catégorie définie. Commencez par créer des catégories de niveau 1 (Qualité).</p></div>
  <?php else: ?>
    <ul class="category-tree">
      <?php foreach($tree as $node): ?>
        <?=renderCategoryNode($node)?>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <div class="mt-3">
    <a class="btn btn-primary" href="<?=e(url('/category-hierarchy/new'))?>"><?=ui_icon('plus')> AJOUTER UNE CATÉGORIE</a>
    <a class="btn btn-secondary" href="<?=e(url('/attributes'))?>"><?=ui_icon('arrow-left')> RETOUR</a>
  </div>
</div>

<style>
.category-tree { list-style: none; padding-left: 0; margin: 0; }
.category-tree > li { margin-bottom: 8px; }
.category-tree ul { list-style: none; padding-left: 24px; border-left: 2px solid #e2e8f0; margin-top: 8px; }
.category-tree .node { display: flex; align-items: center; gap: 8px; padding: 6px 10px; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 6px; }
.category-tree .node.level-1 { border-left: 4px solid #2563eb; }
.category-tree .node.level-2 { border-left: 4px solid #059669; }
.category-tree .node.level-3 { border-left: 4px solid #d97706; }
.category-tree .node.level-4 { border-left: 4px solid #7c3aed; }
.category-tree .node-name { font-weight: 600; flex: 1; min-width: 140px; }
.category-tree .node-meta { font-size: 0.85rem; color: #64748b; white-space: nowrap; }
.category-tree .node-actions { display: flex; gap: 4px; }
.category-tree .btn-sm { padding: 4px 8px; font-size: 0.75rem; }
.empty { padding: 24px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; }
</style>

<script>
function renderCategoryNode(node, depth = 0) {
  // This PHP helper renders recursively; JS fallback not needed.
}
</script>

<?php
function renderCategoryNode(array $node): void {
    $childrenHtml = '';
    if (!empty($node['children'])) {
        $childrenHtml = '<ul>';
        foreach ($node['children'] as $child) {
            $childrenHtml .= '<li>' . renderCategoryNode($child, (int)($node['level'] ?? 1) + 1) . '</li>';
        }
        $childrenHtml .= '</ul>';
    }
    $levelClass = 'level-' . ((int)($node['level'] ?? 1));
    $slug = e($node['slug'] ?? '');
    $nameFr = e($node['name_fr'] ?? $node['name']);
    $name = e($node['name']);
    $badge = (int)($node['is_active'] ?? 1) ? '<span class="badge badge-success" style="font-size:0.75rem;padding:2px 6px;">Actif</span>' : '<span class="badge badge-danger" style="font-size:0.75rem;padding:2px 6px;">Inactif</span>';
    echo <<<HTML
<li>
  <div class="node {$levelClass}">
    <div class="node-name">{$nameFr}</div>
    <div class="node-meta">{$name} • {$badge}</div>
    <div class="node-actions">
      <a class="btn btn-sm btn-secondary" href="<?=e(url('/category-hierarchy/edit/'))?>{$node['id']}"><?=ui_icon('pencil')?></a>
      <a class="btn btn-sm btn-danger" href="<?=e(url('/category-hierarchy/delete/'))?>{$node['id']}" onclick="return confirm('Supprimer cette catégorie et tous ses enfants ?')"><?=ui_icon('trash')?></a>
    </div>
  </div>
  {$childrenHtml}
</li>
HTML;
}
?>