# 16 · Financial aid: sponsors, programmes, awards

Scholarships, bursaries, discounts, waivers and sponsorships: who funds them, who qualifies, and how they reduce what a student owes.

Main code: `FinancialAidController`, `FinancialAidService`, `AidEligibilityService`, models `FinancialAidProgram`, `StudentFinancialAid`, `FinancialAidDisbursement`, `FinancialAidSponsor`, `SponsorContribution`. Views in `resources/views/content/financial-aid/`. Menu: **Finance → Financial Aid** and **Settings → Fees setup → Aid Programs**.

---

## 1. Purpose

- Record **sponsors** (NGOs, churches, government, companies, individuals), what they promised and what they actually paid.
- Define **programmes**: reusable templates such as "Bright Girls bursary, 50% of fees, S1–S4 girls, 20 places, UGX 10M budget".
- **Award** aid to a student, take it through approval, and apply it to the student's fees each term as a credit on their statement.
- Report how sponsors' money is used.

## 2. Data

| Table | Key columns |
|---|---|
| `financial_aid_sponsors` | `name`, `code`, `type` (individual, organization, government, ngo, corporate, religious, other), contact details, stored totals (`total_committed`, `total_received`, `total_allocated`, `total_disbursed`), agreement dates and reference, `is_active` |
| `sponsor_contributions` | `sponsor_id`, `contribution_type` (**commitment** = a promise, **payment** = money received), `amount`, `contribution_date`, `payment_method` (bank_transfer, cheque, cash, mobile_money, other), reference, bank, term, receipt number, attachment |
| `financial_aid_programs` | `name`, `code`, `type` (scholarship, bursary, discount, waiver, sponsorship), `source_type` (school, external, individual, corporate, ngo), `sponsor_id`, `coverage_type` (percentage, fixed_amount, full, specific_components), `coverage_value`, `covered_components`, `eligibility_criteria` (JSON), `max_recipients`, `budget_amount`, `academic_year`, `applicable_terms`, `auto_apply`, `requires_approval`, `renewable`, `auto_renew` |
| `student_financial_aid` | An award: student, programme (or none for a one-off), its own copy of type and coverage, `awarded_amount`, `applied_amount`, start/end term, `status` (pending, approved, active, suspended, completed, revoked, expired), dates, approval, conditions, review and renewal dates |
| `financial_aid_disbursements` | One row per time aid was applied: award, student, term, the ledger row, amount, optional component; reversal fields |

## 3. Rules

### Programmes

1. Coverage must make sense for its type (e.g. a percentage between 0 and 100).
2. **Discounts and waivers are funded by the school** (`source = school`). A **sponsorship needs a sponsor**.
3. Auto-renew needs renewable. Scope is one of: ongoing, one academic year, or chosen terms.
4. Code and name are unique.
5. A programme can be deleted only if it has no awards. Once money has been paid out under it, its type and sponsor can't change.
6. Over budget: a warning when saving; awards beyond the budget are blocked, and an aid amount is capped at what's left ("Program 'X' has used up its budget.").
7. Each programme card shows "≈ UGX per student per term".

### Eligibility (who qualifies)

8. Rules in `eligibility_criteria`: class levels, gender, day/boarding, minimum balance owed (uses the student's headline balance).
9. A student who doesn't meet the rules **can't** be given the award (no override).
10. When `max_recipients` is reached, new awards are blocked.
11. **No stacking:** a student can have only one pending, approved or active award at a time, across all programmes.
12. **"Who qualifies"** on each programme lists qualifying students and allows a bulk award; each student is re-checked, skips are listed with reasons, and it stops when the programme is full.
13. Rules are checked again at renewal; a student who no longer qualifies isn't renewed, and a dated note says why. (Caution: aid lowers the balance, so a minimum-balance rule can fail at renewal because the aid worked.)

### Awards

14. Life cycle: **Pending → Approved → Active**, and from active: suspended, completed, revoked, expired. Programmes with `requires_approval = false` can skip approval.
15. Dates: the expiry date must be on or after the effective date.
16. **Amount for a term** = from the student's fee structure for that term (same match as billing: level, day/boarding, and student type for secondary):
    - percentage: fees × %;
    - fixed amount: that amount;
    - full: all the fees;
    - specific components: the sum of the chosen components.
17. **Applying aid** writes a credit row `AID-<awardId>-<timestamp>` on the student's statement and a disbursement row, and updates the sponsor's disbursed total. It counts as money received in the fee calculation. Aid can only be applied if the award is active and covers that term.
18. **Automatically** after a new term is billed, active `auto_apply` awards are applied ([10-fees-engine.md](10-fees-engine.md), rule 40).
19. **Mid-term awards:** because automatic application only happens at billing, an award made during a term needs **Apply to 1st Term 2027** (a button with a preview of the amount, or an "apply now" tick when approving or activating). The preview states: no current term, not applicable, already applied, fees not charged yet, zero, not active, or ready.
20. **Reversing a disbursement** writes a `REV-AID-…` debit, marks the disbursement reversed with a reason, and reduces the sponsor's total.

### Sponsors

21. A **commitment** is a promise; a **payment** is money received. Payments post to the books as Dr cash/bank, Cr 2150 Sponsor funds held ([guide 15](15-accounting.md)).
22. Sponsor totals shown on screen are worked out live from contributions and disbursements. Available balance = received − disbursed.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Sponsors | `/financial-aid/sponsors` | Title "Financial Aid Sponsors", lede "Manage external funders, NGOs, and corporate sponsors". Tiles: Total Committed, Total Received, Total Allocated, Total Disbursed, Available Balance. Table: Sponsor, Type, Committed, Received… Add/edit in a modal. Empty: "No Sponsors Yet". |
| Sponsor | `/financial-aid/sponsors/{id}` | Contributions (Date, Type, Amount, Reference, Recorded By); **Beneficiaries** (Student, Class, Program, Coverage, Status, Disbursed); record a commitment ("Record this commitment?") or a payment. |
| Programmes | `/financial-aid/programs` | Title "Financial Aid Programs", lede "Manage scholarship, bursary, and discount templates". Cards per programme with coverage, budget use, places, "≈ per student per term", **Who qualifies**. One modal for create and edit; delete with a confirm. Empty: "No Programs Yet". |
| Awards | `/financial-aid/awards` | Title "Financial Aid Awards", lede "Manage student scholarships, bursaries, and discounts". Tiles: Total Awards, Active Awards, Pending Approval, Total Disbursed. Table: Student, Award / Program, Type, Coverage, Applied, Status. Filters. Empty: "No Awards Found". |
| New award | `/financial-aid/awards/create` | Title "Create Financial Aid Award". Numbered steps: pick the student (search), pick a programme or make a one-off, coverage, dates, notes, "apply now". A live preview box shows what it would take off this term. A Pending → Approved → Active explainer. |
| Award | `/financial-aid/awards/{id}` | Status, coverage, the term preview ("Apply to …" button), approve / activate / suspend / revoke, disbursements (Date, Term, Amount, Status, Reverse). |
| Sponsor utilization | `/financial-aid/reports/sponsor-utilization` | Title "Sponsor Utilization Report". Tiles: Committed, Received, Disbursed, Available Balance. Table: Sponsor, Type, Committed, Received, Disbursed, Utilization. |

Aid also shows on the student profile's Fees tab (a "Financial aid" card and "Includes UGX X financial aid this term" or "UGX X aid not applied yet") and on the statement (rows tagged "Financial aid").

## 5. Automatic work

- Auto-apply after billing a new term.
- Renewals (`processRenewals`) re-check eligibility.

## 6. Known gaps

- The stored sponsor `total_allocated` stays 0 for percentage awards (they have no fixed amount); the screens use live sums instead.
- Eligibility was never clicked through in a browser.

## 7. Compare with the desktop app

- [ ] Is aid a credit row on the statement (so it shows and can be reversed), or a reduced price?
- [ ] Are programmes reusable templates with budgets and places?
- [ ] Are eligibility rules checked, with "who qualifies" and bulk award?
- [ ] Is stacking of awards prevented?
- [ ] Is aid applied automatically each term, and can a mid-term award be applied straight away?
- [ ] Are sponsors' promises and payments tracked separately, with money held until given out?
