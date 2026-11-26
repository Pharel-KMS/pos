<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Database;

final class AccountService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function recordForMethod(string $method, string $direction, float $amount, ?string $referenceType = null, ?int $referenceId = null, ?string $note = null): ?int
    {
        if ($amount <= 0 || !in_array($direction,['in','out'],true)) return null;
        $method = in_array($method,['cash','momo','orange','card','bank'],true) ? $method : 'other';
        $account = $this->db->row("SELECT id FROM accounts WHERE payment_method=? AND is_active=1 ORDER BY is_default DESC,id LIMIT 1",[$method]);
        if (!$account) return null;
        return $this->db->insert('account_transactions',[
            'account_id'=>(int)$account['id'],'direction'=>$direction,'amount'=>$amount,
            'reference_type'=>$referenceType,'reference_id'=>$referenceId,'note'=>$note,'user_id'=>Auth::id()
        ]);
    }
}
