# Smart POS v1.5.9

## Changed
- Constrained uploaded business logos to small fixed display areas in app header, mobile, login and receipts.
- Reworked Product setup into three simple steps with field explanations and an Advanced section.
- Reworked Products and Stock pages into task-driven workspaces.
- Simplified Receive Stock and auto-fills the last known unit cost.

## Added
- Customer Town and Quarter fields.
- Installer/Settings toggle for customer Tax/VAT field.
- WhatsApp Broadcast queue without WhatsApp API credentials. It opens personalized prefilled chats; staff taps Send in WhatsApp.
- Working Categories page and quick category creation inside Product setup.
- Automatic unique CODE128 barcode after product save when no manufacturer barcode is supplied.
- Printable product label with locally generated QR code + CODE128 barcode.
- `upgrade_v1_5_9.php` for existing v1.5.8 databases.

## Safeguards
- Duplicate SKU and duplicate custom barcode checks return clear user messages.
- QR generation is local; no internet QR service is required.
- Existing sales, stock, accounting and historical customer data are preserved by the v1.5.9 upgrade.
