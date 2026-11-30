<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Controller;
use SmartPOS\Services\ProductAttributeService;
use SmartPOS\Services\CategoryHierarchyService;
use SmartPOS\Services\HairReferenceService;

final class AttributesController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','storekeeper'); }

    public function index(): void
    {
        $this->guard();
        $svc = new ProductAttributeService();
        $attributes = $svc->attributes();
        render('attributes/index', ['title'=>'Attributs & Nuancier','attributes'=>$attributes]);
    }

    public function new(): void
    {
        $this->guard();
        render('attributes/form', ['title'=>'Nouvel Attribut','attr'=>null]);
    }

    public function edit(string $id): void
    {
        $this->guard();
        $svc = new ProductAttributeService();
        $attr = $svc->attribute((int)$id);
        if(!$attr) { flash('error','Attribut introuvable.'); redirect('/attributes'); }
        render('attributes/form', ['title'=>'Modifier l\'Attribut','attr'=>$attr]);
    }

    public function save(): void
    {
        $this->guard(); $this->csrf();
        $svc = new ProductAttributeService();
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'name' => trim((string)($_POST['name'] ?? '')),
            'name_fr' => trim((string)($_POST['name_fr'] ?? '')),
            'attribute_type' => $_POST['attribute_type'] ?? 'select',
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
        ];
        if($data['name']==='' || $data['name_fr']==='') { flash('error','Nom et nom français requis.'); redirect('/attributes/new'); }
        $svc->saveAttribute($data);
        flash('success','Attribut enregistré.');
        redirect('/attributes');
    }

    public function delete(string $id): void
    {
        $this->guard(); $this->csrf();
        $svc = new ProductAttributeService();
        $svc->deleteAttribute((int)$id);
        flash('success','Attribut supprimé.');
        redirect('/attributes');
    }

    public function values(string $id): void
    {
        $this->guard();
        $svc = new ProductAttributeService();
        $attribute = $svc->attribute((int)$id);
        if(!$attribute) { flash('error','Attribut introuvable.'); redirect('/attributes'); }
        $vals = $svc->attributeValues((int)$id);
        render('attributes/values', ['title'=>'Valeurs — '.$attribute['name_fr'],'attribute'=>$attribute,'values'=>$vals]);
    }

    public function saveValue(string $id): void
    {
        $this->guard(); $this->csrf();
        $svc = new ProductAttributeService();
        $data = [
            'id' => (int)($_POST['value_id'] ?? 0),
            'attribute_id' => (int)$id,
            'value' => trim((string)($_POST['value'] ?? '')),
            'value_fr' => trim((string)($_POST['value_fr'] ?? '')),
            'color_code' => trim((string)($_POST['color_code'] ?? '')),
            'css_swatch' => trim((string)($_POST['css_swatch'] ?? '')),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if($data['value']==='' || $data['value_fr']==='') { flash('error','Valeur et valeur française requises.'); redirect("/attributes/{$id}/values"); }
        $svc->saveAttributeValue($data);
        flash('success','Valeur enregistrée.');
        redirect("/attributes/{$id}/values");
    }

    public function deleteValue(string $id, string $valueId): void
    {
        $this->guard(); $this->csrf();
        $svc = new ProductAttributeService();
        $svc->deleteAttributeValue((int)$valueId);
        flash('success','Valeur supprimée.');
        redirect("/attributes/{$id}/values");
    }

    public function categoryTree(): void
    {
        $this->guard();
        $svc = new CategoryHierarchyService();
        $tree = $svc->tree();
        render('attributes/category_tree', ['title'=>'Arborescence des Catégories','tree'=>$tree]);
    }

    public function categoryNew(): void
    {
        $this->guard();
        $levels = [1=>'Qualité', 2=>'Taille', 3=>'Type de Lace', 4=>'Couleur'];
        render('attributes/category_form', ['title'=>'Nouvelle Catégorie','cat'=>null,'levels'=>$levels]);
    }

    public function categoryEdit(string $id): void
    {
        $this->guard();
        $svc = new CategoryHierarchyService();
        $cat = $svc->category((int)$id);
        if(!$cat) { flash('error','Catégorie introuvable.'); redirect('/category-hierarchy'); }
        $levels = [1=>'Qualité', 2=>'Taille', 3=>'Type de Lace', 4=>'Couleur'];
        render('attributes/category_form', ['title'=>'Modifier la Catégorie','cat'=>$cat,'levels'=>$levels]);
    }

    public function categorySave(): void
    {
        $this->guard(); $this->csrf();
        $svc = new CategoryHierarchyService();
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'parent_id' => (int)($_POST['parent_id'] ?? 0) ?: null,
            'name' => trim((string)($_POST['name'] ?? '')),
            'name_fr' => trim((string)($_POST['name_fr'] ?? '')),
            'slug' => trim((string)($_POST['slug'] ?? '')),
            'level' => (int)($_POST['level'] ?? 1),
            'business_scope' => $_POST['business_scope'] ?? 'retail',
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if($data['name']==='' || $data['name_fr']==='' || $data['slug']==='') {
            flash('error','Nom, nom français et slug requis.');
            redirect('/category-hierarchy/new');
        }
        $svc->saveCategory($data);
        flash('success','Catégorie enregistrée.');
        redirect('/category-hierarchy');
    }

    public function categoryDelete(string $id): void
    {
        $this->guard(); $this->csrf();
        $svc = new CategoryHierarchyService();
        $svc->deleteCategory((int)$id);
        flash('success','Catégorie et ses sous-catégories supprimées.');
        redirect('/category-hierarchy');
    }
}