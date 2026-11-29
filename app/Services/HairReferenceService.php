<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;

/**
 * Service de référentiel des attributs cheveux (Qualité, Taille, Lace, Couleur).
 * Pré-rempli selon les spécifications "Vente de Cheveux".
 */
final class HairReferenceService
{
    private Database $db;

    public function __construct() { $this->db = Database::instance(); }

    /** Retourne toutes les qualités actives triées. */
    public function qualities(): array
    {
        return $this->db->rows('SELECT * FROM qualities WHERE is_active=1 ORDER BY sort_order, name');
    }

    /** Retourne toutes les tailles actives triées. */
    public function lengths(): array
    {
        return $this->db->rows('SELECT * FROM lengths WHERE is_active=1 ORDER BY value_inches');
    }

    /** Retourne tous les types de lace actifs triés. */
    public function laceTypes(): array
    {
        return $this->db->rows('SELECT * FROM lace_types WHERE is_active=1 ORDER BY sort_order, name');
    }

    /** Retourne toutes les couleurs actives triées par catégorie. */
    public function colors(?string $category = null): array
    {
        if ($category !== null) {
            return $this->db->rows(
                'SELECT * FROM colors WHERE is_active=1 AND category=? ORDER BY sort_order, name_pos',
                [$category]
            );
        }
        return $this->db->rows('SELECT * FROM colors WHERE is_active=1 ORDER BY category, sort_order, name_pos');
    }

    /** Retourne une qualité par ID. */
    public function quality(int $id): ?array
    {
        return $this->db->row('SELECT * FROM qualities WHERE id=?', [$id]);
    }

    /** Retourne une taille par ID. */
    public function length(int $id): ?array
    {
        return $this->db->row('SELECT * FROM lengths WHERE id=?', [$id]);
    }

    /** Retourne un type de lace par ID. */
    public function laceType(int $id): ?array
    {
        return $this->db->row('SELECT * FROM lace_types WHERE id=?', [$id]);
    }

    /** Retourne une couleur par ID. */
    public function color(int $id): ?array
    {
        return $this->db->row('SELECT * FROM colors WHERE id=?', [$id]);
    }

    /**
     * Génère un SKU normalisé à partir des attributs sélectionnés.
     * Format : QUALITY_CODE-TLE-LACE_CODE-COLOR_USINIER
     * Ex: RAW-T12-2X6-BRNORG
     */
    public function generateSku(array $attrs): string
    {
        $parts = [];

        // Qualité
        if (!empty($attrs['quality_id'])) {
            $q = $this->quality((int)$attrs['quality_id']);
            $parts[] = $q['code'] ?? 'UNK';
        } else {
            $parts[] = 'UNK';
        }

        // Taille
        if (!empty($attrs['length_id'])) {
            $l = $this->length((int)$attrs['length_id']);
            $parts[] = 'T' . (int)($l['value_inches'] ?? 0);
        } else {
            $parts[] = 'T0';
        }

        // Lace
        if (!empty($attrs['lace_type_id'])) {
            $lt = $this->laceType((int)$attrs['lace_type_id']);
            $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', $lt['name'] ?? ''));
            $parts[] = $code ?: 'LACE';
        } else {
            $parts[] = 'NOLACE';
        }

        // Couleur
        if (!empty($attrs['color_id'])) {
            $c = $this->color((int)$attrs['color_id']);
            $colorCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', $c['usinier_code'] ?? ''));
            $parts[] = $colorCode ?: 'COL';
        } else {
            $parts[] = 'NC';
        }

        return implode('-', $parts);
    }

    /**
     * Vérifie si un produit avec la même combinaison d'attributs existe déjà.
     * Retourne le produit trouvé ou null.
     */
    public function findExistingByAttributes(array $attrs, ?int $excludeId = null): ?array
    {
        $where = [];
        $params = [];
        foreach (['quality_id', 'length_id', 'lace_type_id', 'color_id'] as $col) {
            if (!empty($attrs[$col] ?? null)) {
                $where[] = "`$col` = ?";
                $params[] = (int)$attrs[$col];
            } else {
                $where[] = "`$col` IS NULL";
            }
        }
        if ($excludeId !== null) {
            $where[] = 'id <> ?';
            $params[] = $excludeId;
        }
        $sql = 'SELECT * FROM products WHERE ' . implode(' AND ', $where) . ' LIMIT 1';
        return $this->db->row($sql, $params);
    }
}
