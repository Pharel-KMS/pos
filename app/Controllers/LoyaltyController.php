<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Controller;
use SmartPOS\Services\LoyaltyService;

/**
 * Contrôleur de fidélisation client : points, parrainage, paliers VIP,
 * paliers, règles et récompenses.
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

    // ==================== PALIERS VIP (loyalty_tiers) ====================

    public function tiers(): void
    {
        $this->guard();
        $tiers = $this->db->rows('SELECT * FROM loyalty_tiers ORDER BY sort_order ASC, min_points ASC');
        render('loyalty/tiers', ['title'=>'Paliers VIP','tiers'=>$tiers]);
    }

    public function tierNew(): void
    {
        $this->guard();
        render('loyalty/tier_form', ['title'=>'Nouveau Palier VIP','tier'=>null]);
    }

    public function tierEdit(string $id): void
    {
        $this->guard();
        $tier = $this->db->row('SELECT * FROM loyalty_tiers WHERE id=?', [(int)$id]);
        if(!$tier) { flash('error','Palier introuvable.'); redirect('/loyalty/tiers'); }
        render('loyalty/tier_form', ['title'=>'Modifier le Palier','tier'=>$tier]);
    }

    public function tierSave(): void
    {
        $this->guard(); $this->csrf();
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'name' => trim((string)($_POST['name'] ?? '')),
            'name_fr' => trim((string)($_POST['name_fr'] ?? '')),
            'min_points' => (int)($_POST['min_points'] ?? 0),
            'min_spent' => (float)($_POST['min_spent'] ?? 0),
            'min_purchases' => (int)($_POST['min_purchases'] ?? 0),
            'discount_percent' => (float)($_POST['discount_percent'] ?? 0),
            'benefits' => trim((string)($_POST['benefits'] ?? '')) ?: null,
            'color_code' => trim((string)($_POST['color_code'] ?? '#CCCCCC')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
        ];
        if($data['name']==='' || $data['name_fr']==='') {
            flash('error','Nom et nom français requis.');
            redirect('/loyalty/tiers/new');
        }
        if(empty($data['id'])) {
            $this->db->insert('loyalty_tiers', $data);
        } else {
            $this->db->update('loyalty_tiers', $data, 'id=:id', ['id'=>$data['id']]);
        }
        flash('success','Palier VIP enregistré.');
        redirect('/loyalty/tiers');
    }

    public function tierDelete(string $id): void
    {
        $this->guard(); $this->csrf();
        $this->db->query('DELETE FROM loyalty_tiers WHERE id=?', [(int)$id]);
        flash('success','Palier VIP supprimé.');
        redirect('/loyalty/tiers');
    }

    // ==================== RÈGLES DE POINTS (loyalty_rules) ====================

    public function rules(): void
    {
        $this->guard();
        $rules = $this->db->rows('SELECT * FROM loyalty_rules ORDER BY action_type ASC, name ASC');
        render('loyalty/rules', ['title'=>'Règles de Points','rules'=>$rules]);
    }

    public function ruleNew(): void
    {
        $this->guard();
        render('loyalty/rule_form', ['title'=>'Nouvelle Règle de Points','rule'=>null]);
    }

    public function ruleEdit(string $id): void
    {
        $this->guard();
        $rule = $this->db->row('SELECT * FROM loyalty_rules WHERE id=?', [(int)$id]);
        if(!$rule) { flash('error','Règle introuvable.'); redirect('/loyalty/rules'); }
        render('loyalty/rule_form', ['title'=>'Modifier la Règle','rule'=>$rule]);
    }

    public function ruleSave(): void
    {
        $this->guard(); $this->csrf();
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'name' => trim((string)($_POST['name'] ?? '')),
            'name_fr' => trim((string)($_POST['name_fr'] ?? '')),
            'action_type' => $_POST['action_type'] ?? 'purchase',
            'points_amount' => (int)($_POST['points_amount'] ?? 0),
            'conditions' => trim((string)($_POST['conditions'] ?? '')) ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if($data['name']==='' || $data['name_fr']==='') {
            flash('error','Nom et nom français requis.');
            redirect('/loyalty/rules/new');
        }
        if(empty($data['id'])) {
            $this->db->insert('loyalty_rules', $data);
        } else {
            $this->db->update('loyalty_rules', $data, 'id=:id', ['id'=>$data['id']]);
        }
        flash('success','Règle de points enregistrée.');
        redirect('/loyalty/rules');
    }

    public function ruleDelete(string $id): void
    {
        $this->guard(); $this->csrf();
        $this->db->query('DELETE FROM loyalty_rules WHERE id=?', [(int)$id]);
        flash('success','Règle de points supprimée.');
        redirect('/loyalty/rules');
    }

    // ==================== RÉCOMPENSES (loyalty_rewards) ====================

    public function rewards(): void
    {
        $this->guard();
        $rewards = $this->db->rows('SELECT r.*, p.name product_name FROM loyalty_rewards r LEFT JOIN products p ON p.id=r.product_id ORDER BY r.points_cost ASC');
        render('loyalty/rewards', ['title'=>'Récompenses','rewards'=>$rewards]);
    }

    public function rewardNew(): void
    {
        $this->guard();
        $products = $this->db->rows('SELECT id,name FROM products WHERE is_active=1 ORDER BY name LIMIT 200');
        render('loyalty/reward_form', ['title'=>'Nouvelle Récompense','reward'=>null,'products'=>$products]);
    }

    public function rewardEdit(string $id): void
    {
        $this->guard();
        $reward = $this->db->row('SELECT * FROM loyalty_rewards WHERE id=?', [(int)$id]);
        if(!$reward) { flash('error','Récompense introuvable.'); redirect('/loyalty/rewards'); }
        $products = $this->db->rows('SELECT id,name FROM products WHERE is_active=1 ORDER BY name LIMIT 200');
        render('loyalty/reward_form', ['title'=>'Modifier la Récompense','reward'=>$reward,'products'=>$products]);
    }

    public function rewardSave(): void
    {
        $this->guard(); $this->csrf();
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'name' => trim((string)($_POST['name'] ?? '')),
            'name_fr' => trim((string)($_POST['name_fr'] ?? '')),
            'points_cost' => (int)($_POST['points_cost'] ?? 0),
            'reward_type' => $_POST['reward_type'] ?? 'discount',
            'value' => (float)($_POST['value'] ?? 0),
            'product_id' => (int)($_POST['product_id'] ?? 0) ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if($data['name']==='' || $data['name_fr']==='') {
            flash('error','Nom et nom français requis.');
            redirect('/loyalty/rewards/new');
        }
        if(empty($data['id'])) {
            $this->db->insert('loyalty_rewards', $data);
        } else {
            $this->db->update('loyalty_rewards', $data, 'id=:id', ['id'=>$data['id']]);
        }
        flash('success','Récompense enregistrée.');
        redirect('/loyalty/rewards');
    }

    public function rewardDelete(string $id): void
    {
        $this->guard(); $this->csrf();
        $this->db->query('DELETE FROM loyalty_rewards WHERE id=?', [(int)$id]);
        flash('success','Récompense supprimée.');
        redirect('/loyalty/rewards');
    }
}