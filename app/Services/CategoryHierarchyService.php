<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;

final class CategoryHierarchyService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    /** Récupère toute la hiérarchie (arbre) */
    public function tree(): array
    {
        $rows = $this->db->rows('SELECT * FROM category_hierarchy WHERE is_active=1 ORDER BY level ASC, sort_order ASC, name ASC');
        $byId = [];
        $roots = [];
        foreach ($rows as $r) {
            $r['children'] = [];
            $byId[(int)$r['id']] = $r;
        }
        foreach ($byId as $id => $node) {
            if ($node['parent_id'] && isset($byId[(int)$node['parent_id']])) {
                $byId[(int)$node['parent_id']]['children'][] = &$byId[$id];
            } else {
                $roots[] = &$byId[$id];
            }
        }
        return $roots;
    }

    /** Récupère une catégorie par ID */
    public function category(int $id): ?array
    {
        return $this->db->row('SELECT * FROM category_hierarchy WHERE id=?', [$id]);
    }

    /** Sauvegarde une catégorie */
    public function saveCategory(array $data): int
    {
        if (!empty($data['id'])) {
            $this->db->execute('UPDATE category_hierarchy SET parent_id=?, name=?, name_fr=?, slug=?, level=?, business_scope=?, sort_order=?, is_active=? WHERE id=?',
                [$data['parent_id'] ?? null, $data['name'], $data['name_fr'], $data['slug'], (int)($data['level'] ?? 1), $data['business_scope'] ?? 'retail', (int)($data['sort_order'] ?? 0), (int)($data['is_active'] ?? 1), (int)$data['id']]);
            return (int)$data['id'];
        }
        $this->db->execute('INSERT INTO category_hierarchy (parent_id, name, name_fr, slug, level, business_scope, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?)',
            [$data['parent_id'] ?? null, $data['name'], $data['name_fr'], $data['slug'], (int)($data['level'] ?? 1), $data['business_scope'] ?? 'retail', (int)($data['sort_order'] ?? 0), (int)($data['is_active'] ?? 1)]);
        return (int)$this->db->lastInsertId();
    }

    /** Supprime une catégorie et ses enfants */
    public function deleteCategory(int $id): void
    {
        $this->deleteCategoryRecursive($id);
    }

    private function deleteCategoryRecursive(int $id): void
    {
        $children = $this->db->rows('SELECT id FROM category_hierarchy WHERE parent_id=?', [$id]);
        foreach ($children as $c) {
            $this->deleteCategoryRecursive((int)$c['id']);
        }
        $this->db->execute('DELETE FROM category_hierarchy WHERE id=?', [$id]);
    }

    /** Récupère le chemin complet d'une catégorie (breadcrumbs) */
    public function breadcrumb(int $id): array
    {
        $path = [];
        $current = $this->category($id);
        while ($current) {
            array_unshift($path, $current);
            if ($current['parent_id']) {
                $current = $this->category((int)$current['parent_id']);
            } else {
                break;
            }
        }
        return $path;
    }

    /** Récupère les catégories par niveau */
    public function byLevel(int $level): array
    {
        return $this->db->rows('SELECT * FROM category_hierarchy WHERE level=? AND is_active=1 ORDER BY sort_order ASC, name ASC', [$level]);
    }
}