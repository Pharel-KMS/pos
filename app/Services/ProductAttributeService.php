<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;

final class ProductAttributeService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    /** Récupère tous les attributs actifs */
    public function attributes(): array
    {
        return $this->db->rows('SELECT * FROM product_attributes WHERE is_active=1 ORDER BY sort_order ASC, name ASC');
    }

    /** Récupère un attribut par ID */
    public function attribute(int $id): ?array
    {
        return $this->db->row('SELECT * FROM product_attributes WHERE id=?', [$id]);
    }

    /** Crée ou met à jour un attribut */
    public function saveAttribute(array $data): int
    {
        if (!empty($data['id'])) {
            $this->db->execute('UPDATE product_attributes SET name=?, name_fr=?, attribute_type=?, is_active=?, sort_order=? WHERE id=?',
                [$data['name'], $data['name_fr'], $data['attribute_type'] ?? 'select', (int)($data['is_active'] ?? 1), (int)($data['sort_order'] ?? 0), (int)$data['id']]);
            return (int)$data['id'];
        }
        $this->db->execute('INSERT INTO product_attributes (name, name_fr, attribute_type, is_active, sort_order) VALUES (?,?,?,?,?)',
            [$data['name'], $data['name_fr'], $data['attribute_type'] ?? 'select', (int)($data['is_active'] ?? 1), (int)($data['sort_order'] ?? 0)]);
        return (int)$this->db->lastInsertId();
    }

    /** Supprime un attribut et ses valeurs/assignations */
    public function deleteAttribute(int $id): void
    {
        $this->db->execute('DELETE FROM product_attribute_assignments WHERE attribute_id=?', [$id]);
        $this->db->execute('DELETE FROM product_attribute_values WHERE attribute_id=?', [$id]);
        $this->db->execute('DELETE FROM product_attributes WHERE id=?', [$id]);
    }

    /** Récupère les valeurs d'un attribut */
    public function attributeValues(int $attributeId): array
    {
        return $this->db->rows('SELECT * FROM product_attribute_values WHERE attribute_id=? AND is_active=1 ORDER BY sort_order ASC, value ASC', [$attributeId]);
    }

    /** Sauvegarde une valeur d'attribut */
    public function saveAttributeValue(array $data): int
    {
        if (!empty($data['id'])) {
            $this->db->execute('UPDATE product_attribute_values SET value=?, value_fr=?, color_code=?, css_swatch=?, sort_order=?, is_active=? WHERE id=?',
                [$data['value'], $data['value_fr'], $data['color_code'] ?? null, $data['css_swatch'] ?? null, (int)($data['sort_order'] ?? 0), (int)($data['is_active'] ?? 1), (int)$data['id']]);
            return (int)$data['id'];
        }
        $this->db->execute('INSERT INTO product_attribute_values (attribute_id, value, value_fr, color_code, css_swatch, sort_order, is_active) VALUES (?,?,?,?,?,?,?)',
            [(int)$data['attribute_id'], $data['value'], $data['value_fr'], $data['color_code'] ?? null, $data['css_swatch'] ?? null, (int)($data['sort_order'] ?? 0), (int)($data['is_active'] ?? 1)]);
        return (int)$this->db->lastInsertId();
    }

    /** Supprime une valeur d'attribut */
    public function deleteAttributeValue(int $id): void
    {
        $this->db->execute('DELETE FROM product_attribute_assignments WHERE attribute_value_id=?', [$id]);
        $this->db->execute('DELETE FROM product_attribute_values WHERE id=?', [$id]);
    }

    /** Récupère les assignations d'un produit */
    public function productAssignments(int $productId): array
    {
        return $this->db->rows('
            SELECT paa.*, pa.name as attribute_name, pa.name_fr as attribute_name_fr, pa.attribute_type,
                   pav.value, pav.value_fr, pav.color_code, pav.css_swatch
            FROM product_attribute_assignments paa
            JOIN product_attributes pa ON pa.id = paa.attribute_id
            JOIN product_attribute_values pav ON pav.id = paa.attribute_value_id
            WHERE paa.product_id=?', [$productId]);
    }

    /** Assigne une valeur d'attribut à un produit (upsert) */
    public function assignAttributeToProduct(int $productId, int $attributeId, int $attributeValueId): void
    {
        $this->db->execute('INSERT INTO product_attribute_assignments (product_id, attribute_id, attribute_value_id) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE attribute_value_id=VALUES(attribute_value_id)',
            [$productId, $attributeId, $attributeValueId]);
    }

    /** Supprime une assignation produit-attribut */
    public function unassignAttributeFromProduct(int $productId, int $attributeId): void
    {
        $this->db->execute('DELETE FROM product_attribute_assignments WHERE product_id=? AND attribute_id=?', [$productId, $attributeId]);
    }

    /** Récupère les produits ayant un attribut-valeur donné */
    public function productsByAttributeValue(int $attributeValueId): array
    {
        return $this->db->rows('
            SELECT p.id, p.name, p.sku, p.barcode
            FROM product_attribute_assignments paa
            JOIN products p ON p.id = paa.product_id
            WHERE paa.attribute_value_id=?', [$attributeValueId]);
    }
}