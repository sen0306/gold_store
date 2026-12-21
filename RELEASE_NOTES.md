# Gold Store - Release Notes

## How versions are numbered

| Change | Example | Meaning |
|---|---|---|
| First number goes up | 2.0 -> 3.0 | New feature (a new page, module or ability) |
| Second number goes up | 3.0 -> 3.1 | Bug fixes and small improvements to what already exists |

Each version names the git commit it comes from. "On `main`" means the version
is merged; "branch only" means it is pushed to a feature branch and still
waiting to be merged.

Newest version first.

---

## 4.1 - Audit fixes (2026-12-10)

Commit `efe936e` (shipped in the same commit as 4.0) - branch only
(`feature/resend-activation`). Full detail of every fix: `AUDIT_FIXES.txt`.

### Prices
- The shop no longer shows expired prices. The shop, TVs and the Products page
  all use one 24-hour limit (`VALID_HOURS`); with nothing published in 24 hours
  the shop shows "Prices are being updated by HQ".
- A member discount can no longer push the price below HQ's buyback price.
- A product weight below 0.01 g is refused (0.004 g used to save as 0 g, RM0.00).
- Renaming a purity now updates the SKUs of its products.
- Two TV screens refreshing at the same moment no longer save the prices twice.

### Logins and accounts
- One shared login check, `require_role()`, replaces 24 separate copies.
- A deleted staff member is logged out on their next request; a moved staff
  member sees their new branch without logging in again.
- A not-yet-activated account is told to activate, instead of "wrong password".
- "Delete permanently" only works on a customer who was already deleted.
- One phone rule (10 or 11 digits) for sign-up, profile and staff.
- A wrong password answers 422 (stays on the page) instead of 403.
- `logout.php` answers `{"message": ...}` instead of `{"error": ...}` on success.

### Pages
- New shared `frontend/api.js` replaces 7 copies of `post()` and 8 of the
  log-out code. A "wrong role" answer sends the user to their own page.
- The calculator works offline (jQuery and DataTables removed).
- Karat labels come from the database, so 583 now shows as "583/14K".

### Removed
- `api/prices.php`, `api/update_spot.php` (unused).
- `buy_discount.sql`, `spot_price.sql`, `subscribe.sql` (merged into `schema.sql`).

### Added
- `schema.sql` - creates all 13 tables; contains no `DROP TABLE`.
- `tests/pricing_test.php` - 12 checks of the money rules
  (`C:\xampp\php\php.exe tests/pricing_test.php`).

---

## 4.0 - Jewellery catalogue, purity on/off, staff calculator (2026-12-10)

Commit `efe936e` - branch only (`feature/resend-activation`).

### New
- **Jewellery catalogue**: products have design names and jewellery types
  (necklace, pendant, bracelet, bangle, ring, earrings, anklet). `seed.sql`
  adds 57 products across purities 999, 916, 750 and 583.
- **Shop filters**: type filters built from the data, with a picture per type.
- **Purity on/off**: purities are switched on or off instead of deleted.
  Switched-off purities disappear from the calculator, publishing, shop and TV.
  The limit of 8 counts only purities that are on.
- **Staff calculator**: staff can open the calculator again for their own
  branch, read-only. Publishing stays admin-only.

### Changed
- "Send it again" (from 3.1) moved to the register form and only shows after
  Register.
- The login form box grows with its message instead of letting it spill out.

### Removed
- Deleting a purity (replaced by switching it off).

---

## 3.1 - Resend activation email (2026-12-10)

Commit `db18234` - branch only (`feature/resend-activation`).

- New "Send it again" link on the login page sends the activation email again
  to the address typed in the form (`api/resend_activation.php`).
- It gives the same answer whether or not the account exists, so it cannot be
  used to find out who is registered.

---

## 3.0 - Manage products (2026-12-10)

Commit `876f4e0` - branch only (`feature/manage-products`).

- New admin page **Manage Products** to add, edit and delete bars and coins.
- The SKU is built on the server from type, weight and purity, with a live
  preview while typing.
- The list shows whether each product currently appears in the shop.

---

## 2.0 - Manage purities (2026-12-08)

Commit `f29cb17` - on `main`.

- New admin page **Manage Purities** to add, edit and delete gold purities.
- At most 8 purities, checked under a database row lock so two admins saving
  at once cannot go over the limit.
- Purity % is calculated from the karat (karat / 24 x 100), not typed.
- A purity still used by products or rates cannot be deleted.

---

## 1.0 - First release (2026-12-07)

Commit `940d70a` - on `main`.

- **Accounts**: three roles (Admin, Staff, Customer); customer sign-up with
  email activation (PHPMailer); log in / log out.
- **Rate calculator** (admin): preview buy and sell rates per branch from the
  spot price, markups and discounts; **Publish** saves them and moves the old
  rates into history.
- **History**: list of past published rates.
- **Branch TV screen**: shows the branch's published rates, refreshes every
  30 seconds, and shows "Pending HQ update" after 24 hours without a publish.
- **Customer shop**: gold rate ticker, product grid, member tier discount,
  cart saved in the browser. Guests can browse; check-out needs a log-in.
- **Customer profile**: edit name, phone and password; delete own account.
- **Admin management**: staff accounts and customer accounts.
