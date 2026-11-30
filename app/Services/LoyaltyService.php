<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;
use SmartPOS\Core\Auth;

/**
 * Service de fidélisation client : points, parrainage, paliers VIP.
 * Spécifications "Systèmes de Fidélisation Client POS".
 */
final class LoyaltyService
{
    private Database $db;

    public function __construct() { $this->db = Database::instance(); }

    /** Règle de conversion : montant dépensé -> points. Paramétrable via settings. */
    public function pointsRule(): array
    {
        $spend = (float)setting('loyalty_points_per_spend', 1000);
        $points = (int)setting('loyalty_points_per_unit', 1);
        return ['spend' => $spend, 'points' => $points];
    }

    /** Calcule les points gagnés sur un montant donné. */
    public function computePoints(float $amount): int
    {
        $rule = $this->pointsRule();
        if ($rule['spend'] <= 0) return 0;
        return (int)floor(($amount / $rule['spend']) * $rule['points']);
    }

    /** Crédite des points à un client et enregistre la transaction. */
    public function earnPoints(int $customerId, int $points, string $referenceType, int $referenceId, ?string $note = null): void
    {
        if ($points <= 0) return;
        $this->db->begin();
        try {
            $this->db->query(
                'UPDATE customers SET loyalty_points_balance = loyalty_points_balance + ? WHERE id=?',
                [$points, $customerId]
            );
            $this->db->insert('loyalty_transactions', [
                'customer_id' => $customerId,
                'type' => 'earn',
                'points' => $points,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => Auth::id(),
            ]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->recomputeVipTier($customerId);
    }

    /** Débite des points (récompense) et enregistre la transaction. */
    public function redeemPoints(int $customerId, int $points, string $referenceType, int $referenceId, ?string $note = null): void
    {
        $current = (int)$this->db->value('SELECT loyalty_points_balance FROM customers WHERE id=?', [$customerId]);
        if ($points <= 0 || $current < $points) throw new \RuntimeException('Points insuffisants.');
        $this->db->begin();
        try {
            $this->db->query(
                'UPDATE customers SET loyalty_points_balance = loyalty_points_balance - ? WHERE id=?',
                [$points, $customerId]
            );
            $this->db->insert('loyalty_transactions', [
                'customer_id' => $customerId,
                'type' => 'redeem',
                'points' => -$points,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => Auth::id(),
            ]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** Recalcule le palier VIP selon les achats des 12 derniers mois. */
    public function recomputeVipTier(int $customerId): void
    {
        $row = $this->db->row(
            "SELECT COUNT(*) cnt, SUM(total) total FROM sales WHERE customer_id=? AND status='paid' 
             AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)",
            [$customerId]
        );
        $count = (int)($row['cnt'] ?? 0);
        $total = (float)($row['total'] ?? 0);

        $tier = 'bronze';
        if ($count >= 5 || $total >= 500000) $tier = 'gold';
        elseif ($count >= 3) $tier = 'silver';

        $this->db->query('UPDATE customers SET vip_tier=? WHERE id=?', [$tier, $customerId]);
    }

    /** Retourne le palier VIP d'un client. */
    public function vipTier(int $customerId): ?string
    {
        return (string)$this->db->value('SELECT vip_tier FROM customers WHERE id=?', [$customerId]);
    }

    /** Retourne les avantages du palier VIP. */
    public function vipBenefits(string $tier): array
    {
        return [
            'bronze' => ['discount' => 0, 'label' => 'Bronze', 'parrainage' => true],
            'silver' => ['discount' => 5, 'label' => 'Silver (Argent)', 'parrainage' => true],
            'gold' => ['discount' => 10, 'label' => 'Gold (Or)', 'parrainage' => true, 'priority_stock' => true],
        ][$tier] ?? ['discount' => 0, 'label' => 'Bronze', 'parrainage' => true];
    }

    /** Génère un code parrain unique basé sur le téléphone du client. */
    public function generateReferralCode(?string $phone, int $customerId): string
    {
        $base = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$phone ?? ''));
        if ($base === '') $base = 'CUST' . $customerId;
        $code = $base . substr(strtoupper(bin2hex(random_bytes(2))), 0, 4);
        // Vérifier unicité
        $exists = (int)$this->db->value('SELECT COUNT(*) FROM customers WHERE referral_code=?', [$code]);
        if ($exists > 0) $code = $base . substr(strtoupper(bin2hex(random_bytes(2))), 0, 4);
        return $code;
    }

    /** Assigne un code parrain à un client s'il n'en a pas. */
    public function ensureReferralCode(int $customerId): string
    {
        $existing = (string)$this->db->value('SELECT referral_code FROM customers WHERE id=?', [$customerId]);
        if ($existing !== '') return $existing;
        $phone = (string)$this->db->value('SELECT phone FROM customers WHERE id=?', [$customerId]);
        $code = $this->generateReferralCode($phone, $customerId);
        $this->db->query('UPDATE customers SET referral_code=? WHERE id=?', [$code, $customerId]);
        return $code;
    }

    /** Retourne le solde de points d'un client. */
    public function recordReferral(int $customerId, string $referralCode): ?int
    {
        $referrer = $this->db->row('SELECT id FROM customers WHERE referral_code=? AND is_active=1 LIMIT 1', [$referralCode]);
        if (!$referrer) return null;
        $referrerId = (int)$referrer['id'];
        if ($referrerId === $customerId) return null;
        $already = (int)$this->db->value('SELECT referred_by FROM customers WHERE id=?', [$customerId]);
        if ($already !== 0 && $already !== null) return $referrerId;
        $this->db->query('UPDATE customers SET referred_by=? WHERE id=?', [$referrerId, $customerId]);
        return $referrerId;
    }

    public function applyReferralRewards(int $customerId, float $saleTotal): array
    {
        $referredBy = (int)$this->db->value('SELECT referred_by FROM customers WHERE id=?', [$customerId]);
        if ($referredBy <= 0) return ['applied' => false];

        $firstSale = (int)$this->db->value(
            "SELECT COUNT(*) FROM sales WHERE customer_id=? AND status='paid'",
            [$customerId]
        );
        if ($firstSale > 1) return ['applied' => false, 'reason' => 'not_first_sale'];

        $result = ['applied' => true, 'referrer_id' => $referredBy, 'welcome_discount' => 0, 'marraine_bonus' => 0];

        $welcomeDiscount = min(5000, $saleTotal);
        if ($welcomeDiscount > 0) {
            $result['welcome_discount'] = $welcomeDiscount;
            $this->db->insert('loyalty_transactions', [
                'customer_id' => $customerId,
                'type' => 'earn',
                'points' => 0,
                'reference_type' => 'referral_welcome',
                'reference_id' => $referredBy,
                'note' => 'Remise bienvenue filleule -'.money($welcomeDiscount).' (parrainage)',
                'created_by' => null,
            ]);
        }

        $marraineBonus = round($saleTotal * 0.15, 2);
        if ($marraineBonus > 0) {
            $result['marraine_bonus'] = $marraineBonus;
            $this->db->insert('loyalty_transactions', [
                'customer_id' => $referredBy,
                'type' => 'earn',
                'points' => 0,
                'reference_type' => 'referral_marraine_bonus',
                'reference_id' => $customerId,
                'note' => 'Bonus parrainage marraine -15% ('.money($marraineBonus).') sur prochain achat',
                'created_by' => null,
            ]);
            $points = (int)floor($marraineBonus / 1000);
            if ($points > 0) {
                $this->earnPoints($referredBy, $points, 'referral', $customerId, 'Bonus parrainage filleule');
            }
        }

        return $result;
    }

    public function pointsBalance(int $customerId): int
    {
        return (int)$this->db->value('SELECT loyalty_points_balance FROM customers WHERE id=?', [$customerId]);
    }

    /** Retourne l'historique des transactions de fidélité. */
    public function transactions(int $customerId, int $limit = 50): array
    {
        return $this->db->rows(
            'SELECT * FROM loyalty_transactions WHERE customer_id=? ORDER BY created_at DESC LIMIT ?',
            [$customerId, $limit]
        );
    }

    /** Récompenses disponibles selon les points. */
    public function availableRewards(int $points): array
    {
        $rewards = [];
        if ($points >= 100) $rewards[] = ['points' => 100, 'label' => '10% de remise sur le prochain achat'];
        if ($points >= 250) $rewards[] = ['points' => 250, 'label' => 'Closure 2x6 ou soin capillaire offert'];
        return $rewards;
    }
}
