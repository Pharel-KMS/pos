<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Controller;
use SmartPOS\Services\LoyaltyService;

/**
 * Contrôleur de fidélisation client : points, parrainage, paliers VIP.
 */
final class LoyaltyController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','accountant','cashier','customer_care'); }

    public function index(): void
    {
        $this->guard();
        $svc = new LoyaltyService();
        $customers = $this->db->rows(
            'SELECT id,name,phone,whatsapp_phone,referral_code,vip_tier,loyalty_points_balance,total_spent,last_visit_at 
             FROM customers WHERE is_active=1 ORDER BY loyalty_points_balance DESC, name LIMIT 200'
        );
        render('loyalty/index', ['title'=>'Fidélisation Client','customers'=>$customers, 'svc'=>$svc]);
    }

    public function show(string $id): void
    {
        $this->guard();
        $svc = new LoyaltyService();
        $cid = (int)$id;
        $customer = $this->db->row('SELECT * FROM customers WHERE id=?', [$cid]);
        if (!$customer) throw new \RuntimeException('Client introuvable.');
        $svc->ensureReferralCode($cid);
        $transactions = $svc->transactions($cid, 100);
        $rewards = $svc->availableRewards((int)$svc->pointsBalance($cid));
        render('loyalty/show', [
            'title'=>'Fidélité — '.$customer['name'],
            'customer'=>$customer,
            'transactions'=>$transactions,
            'rewards'=>$rewards,
            'svc'=>$svc,
        ]);
    }

    public function earn(string $id): void
    {
        $this->guard(); $this->csrf();
        $cid = (int)$id;
        $points = (int)($_POST['points'] ?? 0);
        $note = trim((string)($_POST['note'] ?? 'Crédit manuel'));
        if ($points <= 0) throw new \RuntimeException('Nombre de points invalide.');
        (new LoyaltyService())->earnPoints($cid, $points, 'manual', 0, $note);
        flash('success', $points.' points crédités.');
        redirect(url('/loyalty/'.$cid));
    }

    public function redeem(string $id): void
    {
        $this->guard(); $this->csrf();
        $cid = (int)$id;
        $points = (int)($_POST['points'] ?? 0);
        $note = trim((string)($_POST['note'] ?? 'Récompense échangée'));
        if ($points <= 0) throw new \RuntimeException('Nombre de points invalide.');
        (new LoyaltyService())->redeemPoints($cid, $points, 'manual', 0, $note);
        flash('success', $points.' points échangés.');
        redirect(url('/loyalty/'.$cid));
    }

    public function referral(string $id): void
    {
        $this->guard();
        $cid = (int)$id;
        $svc = new LoyaltyService();
        $code = $svc->ensureReferralCode($cid);
        json_response(['ok'=>true, 'referral_code'=>$code]);
    }

    public function vip(string $id): void
    {
        $this->guard(); $this->csrf();
        $cid = (int)$id;
        $tier = in_array($_POST['vip_tier'] ?? '', ['bronze','silver','gold'], true) ? $_POST['vip_tier'] : 'bronze';
        $this->db->query('UPDATE customers SET vip_tier=? WHERE id=?', [$tier, $cid]);
        flash('success', 'Palier VIP mis à jour : '.ucfirst($tier).'.');
        redirect(url('/loyalty/'.$cid));
    }
}
