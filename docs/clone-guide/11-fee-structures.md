# 11 · Fee structures, adjustment presets and Sync fees

Where the school sets its prices for each term, and how prices are protected once students have been billed.

Main code: `FeesStructureController`, `app/Models/FeesStructure.php`, `app/Models/FeeComponent.php`, `FeeStructureCarryForwardService`, `FeesStructureSyncService`, `FeesStructureSyncController`, `FeesAdjustmentController`. Menu: **Settings → Fees setup**.

---

## 1. Purpose

- Set one price per **term × class level × day/boarding × student type** (student type only matters in secondary schools).
- Optionally break a price into components (tuition, boarding, meals…), so payments can be split across them.
- Copy prices forward to the next term as **drafts**, remind the school to confirm them, and **lock** them once confirmed or billed.
- Keep a list of named **adjustment presets** (e.g. "Lab fee +30,000") for quick use on a student's fees.
- When a price really must change after billing, apply the difference to the affected students as adjustment rows (**Sync fees**).

## 2. Data

| Table | Key columns |
|---|---|
| `fees_structures` | `term_id`, `class_level`, `scholar_type` (day/boarding), `scholar_segment` (Default/USE/Non-USE/UPOLET/Non-UPOLET), `amount`, `year`; draft and lock: `needs_review`, `reviewed_at/by`, `reopened_at/by`, `reopen_reason`; soft-deleted |
| `fee_components` | `fees_structure_id`, `name`, `type` (13 types below), `amount`, `is_mandatory`, `is_refundable`, `description`, `sort_order` |
| `fee_adjustments` | Presets: `fee_name`, `amount`, `adjustment_type` (increment/decrement) |
| `school_fee_settings` | How payments are split across components: `allocation_method` (priority/proportional/oldest_first), `allocation_order`, `allow_partial_component_payment`, `auto_allocate_on_payment` |

Component types: Tuition, Boarding, Transport, Meals, Uniform, Development, Activity, Examination, Material, Medical, ICT, Library, Other.

## 3. Rules

### 3.1 Creating and editing a price

1. You need a current term to create or edit prices. Without one: "No current term found. Please activate a term before creating fee structures."
2. Prices can only be set for terms in the **current academic year or the next one**. Otherwise: "Fee structures can only be created for terms in the current academic year (2026) or the next one."
3. Fields: term, class level, day/boarding (`day` or `boarding`), student type (defaults to `Default`), year (derived from the term's academic year), and either an **amount** (≥ 0) or a list of **components** (each: name ≤ 100, type, amount ≥ 0, mandatory yes/no, description ≤ 255). With components, the amount is their sum.
4. One price per term + level + day/boarding + student type: "Fees structure for this class level, scholar, and segment already exists."
5. A price can't be moved into a term that has already been billed.

### 3.2 Draft → confirmed → billed

6. **Draft**: copied forward automatically (`needs_review = true`) and not yet confirmed. Can be changed as often as needed. Editing a draft does **not** confirm it.
7. **Confirm fees** (`POST /feesStructures/mark-reviewed`) confirms one price or a whole term at once and stamps who and when. Confirmed prices are **locked**.
8. **Billed**: a term counts as billed once it is current, has ended, or has any ledger rows. Billed prices are locked for good.
9. Lock messages (`FeesStructure::lockReason`):
   - Billed: "Students have already been billed for 1st Term 2027. Use a fee adjustment to change what they owe."
   - Confirmed: "The fees for 1st Term 2027 were confirmed by Jane on 3 Jan 2027, so they are locked. Ask an admin to reopen this fee, or use a fee adjustment."
10. **Reopen**: admin only, only for a confirmed price whose term is not yet billed, with a reason of 5–500 characters. The price becomes a draft again. Message: "Reopened. Change the fee, then confirm the term's fees again before it is billed."
11. Deleting is refused while locked, with the same reason.
12. **Billing date** of a term = the previous term's end + the grace period (default 5 days), or the term's own start if it is the first. Students are billed on that date at whatever amounts are set, confirmed or not. If nobody confirmed, the admin is emailed that unconfirmed fees were billed.
13. **Reminders** start `FEES_REVIEW_WINDOW_DAYS` (default 21) before the billing date: a banner on every page for people who can edit terms, and a daily email. The banner can't be dismissed; it clears when the fees are confirmed.

### 3.3 Copying forward

14. While a term is running, its prices are copied into the **next term of the same year** as drafts, unless that term is already billed.
15. In the **last term of the year**, next year's terms are created and this year's prices are copied into next year's **first** term as drafts ([guide 20](20-school-calendar.md)).
16. A copy never inherits the source's "confirmed" stamp.
17. At switch-over, if the new term still has no prices, they are copied from the previous term; if that fails the term can't start ("Fee Structure Duplication Failed").

### 3.4 Sync fees (changing what billed students owe)

`FeesStructureSyncService`. For each student in a term:

```
expected     = today's price for the student's level, section and type
charged      = their TERM_FEES row + any FEES_STRUCTURE_ADJUSTMENT rows already applied
difference   = expected − charged
```

18. Students with a difference are listed, grouped by price. You can preview, then sync one student, a group or everyone.
19. Syncing writes one `FEES_STRUCTURE_ADJUSTMENT_<term>_<year>` row: a debit "Fees structure increase adjustment" or a credit "Fees structure decrease adjustment", with the optional reason appended. Differences under 1 shilling are ignored.
20. Syncing is repeatable: it compares against what was already synced.

**Note:** because billed prices are now locked (rule 8), Sync fees mostly matters for older data and for students whose class or section changed after billing.

### 3.5 Adjustment presets

21. A preset has a name, an amount and a type (increment or decrement). Presets appear in the student's Adjust fees modal ([guide 10](10-fees-engine.md), 3.4) and in Bulk adjustments.
22. They are managed on the **Adjustments** tab of the fee structures page (`POST/PUT/DELETE /fees-adjustments`).

## 4. Pages

### 4.1 Fees structures — `/feesStructures`

Header: eyebrow "Fees", title "Fees structures". If there is no current term, an empty state "No current term yet" with **Go to terms**.

Three tabs (the last one used is remembered):

**Schedule** (default): a grid per term.
- Rows are class levels (S1…S6, or P1…P7); columns are Day and Boarding (and per student type for secondary).
- Each cell shows the price, with a lock icon ("Locked: S2 Day fees") or an edit pencil.
- Per term, a status chip: draft ("Copied from the term before. Change them as often as you need, then confirm them."), confirmed, or billed before confirmation ("Students were billed at these amounts before anyone confirmed them. Use a fee adjustment if any are wrong.").
- The billing date: "The term job bills students for 1st Term 2027 on this date, at whatever amounts are set then."
- Comparison with the previous term: counts of prices raised, lowered and new; per cell "Same as 2nd Term" or the old figure.
- "Boarding costs X more than day" hint per level.
- Warning when students match more than one price: "Students in this class and section match more than one structure. Keep one and delete the rest from All structures."
- **Confirm fees** for the term; **Expand all / Collapse all**.

**All structures** (`list`): a searchable, sortable list of every price, with a component breakdown ("View breakdown (4 items)") and a warning on prices not linked to a term ("Not linked to a term, so it bills no one"). Empty: "No structures match “…”" with **Clear filter**.

**Adjustments**: table of presets (Name, Effect, Amount (UGX)) with add, edit and delete ("Delete Lab fee?"). Empty: "No adjustments yet".

Create and edit open a form with the fields in rule 3 and an optional component editor (add rows, pick a type, amounts add up live).

### 4.2 Sync fees — `/fees/structure-sync`

Title "Fees Structure Sync", lede "Align student fees with current fee structures."
- Pick a term; **Check** lists students whose charges differ from today's prices.
- Table: Student, Code, Current Charged, Expected, Adjustment, Current Balance, Action (sync this student).
- **Sync group** and **Sync all** ("Sync all fee amounts?" confirm), with a preview first.
- Nothing to do: "All Students Are In Sync".

## 5. Automatic work

- Copying drafts forward, creating next year's first-term prices, the reminder banner and emails: all from `school:manage-terms` ([guide 10](10-fees-engine.md), 3.6).

## 6. Known gaps

- The admin **Reopen** button was never clicked through in a browser.
- `fee_components` are only used by 7 prices on the development copy; most schools enter a single amount.

## 7. Compare with the desktop app

- [ ] Is a price keyed by level + day/boarding + student type, or per class?
- [ ] Are next term's prices copied forward automatically, and marked as drafts until someone confirms them?
- [ ] Is there a reminder before billing if prices aren't confirmed?
- [ ] Are prices locked once confirmed or billed? Is there a reopen-with-reason step?
- [ ] If a price must change after billing, is the difference written as an adjustment row (not by changing the original charge)?
- [ ] Are there reusable adjustment presets?
- [ ] Can a price be split into components, and does anything use the split?
