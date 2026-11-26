# Smart POS v1.5.4

## Customer birthday reminders

- Added configurable birthday reminders for Admin, Manager and Customer Care users.
- Default reminder window is 7 days before the customer's birthday; Admin can set 0–60 days under Settings → Customer Birthday Reminders.
- Upcoming birthdays are shown in the application header with a professional cake icon and count.
- Manager/Admin Home includes birthday attention inside “What needs attention?”.
- Customer Care now lists birthdays in chronological order with Today / Tomorrow / In N days labels, the birthday date, phone/email and age the customer is turning.
- A reminder toast/confirmation sound is shown once per browser session/day when birthday reminders exist.
- Customer profile now includes editable customer details including Birthday, so existing customer birthdays can be added or corrected.
- Walk-in Customer is excluded from birthday reminders.
- Fresh installs enable birthday reminders by default.
- Existing v1.5.3 installations can run `upgrade_v1_5_4.php`; no table/schema migration is required.
- PWA cache key bumped to `smartpos-shell-v1.5.4`.
