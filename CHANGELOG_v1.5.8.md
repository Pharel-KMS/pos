# Smart POS v1.5.8 — Layaway Payment

## Added
- **Layaway Payment** / **Pay Small Small & Collect Later**.
- French user-facing wording: **Payer petit à petit, retirer après paiement complet**.
- Registered-customer requirement; Walk-in Customer is not allowed.
- Deposit payment at reservation time with Cash, MTN MoMo, Orange Money, Card, Bank, or a mix of methods.
- Continuing installment payments with payment history and remaining-balance tracking.
- Printable receipt after the deposit and every installment.
- Planned installment amount, frequency, next payment date and target completion date.
- Reserved-stock protection: layaway products remain physically in the shop but cannot be sold or transferred as available stock.
- READY FOR COLLECTION state after full payment.
- Stock is deducted only after authorized collection confirmation.
- Layaway workspace, customer-profile history and printable layaway agreement/payment record.
- Accounting reporting for deposits held and balances outstanding.
- Stock reporting for quantities/value reserved by layaway.
- Admin toggles in Settings and an installer option for Shop / Supermarket.
- `upgrade_v1_5_8.php` for existing v1.5.7 installations.

## Accounting / shift behavior
Every deposit and installment is recorded through the existing Smart POS payment engine, so the cashier's shift reconciliation receives the exact amount in the exact payment method used. Layaway deposits are reported separately from completed retail sales until product collection is confirmed.

## Example
A refrigerator costs **300,000 XAF**. The registered customer pays **50,000 XAF** now and plans **50,000 XAF monthly**. Smart POS reserves the refrigerator, records each installment, blocks the reserved quantity from normal sale, and allows collection only when the remaining balance is **0 XAF**.
