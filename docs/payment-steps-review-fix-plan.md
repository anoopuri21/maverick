# Payment Steps Markdown — Review and Fix Plan

## Review summary

I compared the uploaded `payment-steps.md` with the current payment implementation, including the admin form, payment-plan model and service, checkout controller, Stripe gateway, routes, and student-facing pages.

**Overall:** The basic admin-to-student flow is partly right, but the uploaded file makes several claims that are not supported by the current code. The most important mismatch is that the website currently implements **Stripe-hosted Checkout only**. Flywire is a recommendation in the Markdown, not an integrated gateway. The claims about the payment-method list and automatic emailed invoices/receipts are also not verified by the implementation.

This is a source-code review. PHP and Composer are unavailable in this workspace, so the written feature tests could not be run. No payment account or live checkout was tested.

## Findings and corrections

| Uploaded claim or step | Review against current source | Correction in the refined version |
|---|---|---|
| Open Payment Plans and click New payment plan | Broadly correct. The authenticated admin panel has a Payment Plans list and a New payment plan action. | Kept, with the actual fields the form currently asks for. |
| Create a new student | Imprecise. The form creates a payment-plan record with student contact details; there is no student account/login creation in this flow. | Call it “create a payment plan for the student.” |
| Enter the payment plan and payment date | Incomplete. The form takes name, email, optional phone, programme title, AED total, installment count (1–24), first due date, and optional notes. It generates monthly installment dates. The last amount can include a small rounding adjustment. On edit, the total, installment count, and first due date are not exposed in the current form. | List the current fields, explain that the schedule is generated monthly, and do not imply that schedule values are editable after creation. |
| Link creates a unique student ID | Incorrect. A random private token is created for the payment-plan URL. It is not a student ID. The Link action displays the existing link; it does not generate a new one each time. | Call it a unique private payment link for the plan. Explain that anyone with the link can see the plan and that staff shares it manually. |
| Student can pay the next installment “in one click” | Needs qualification. The button starts a new hosted checkout; the student still completes the provider checkout and any bank verification. Each installment is a separate manual payment. | State that the student clicks to start checkout and completes each payment manually. No recurring card debit is implemented. |
| Student may pay the full balance | Partly correct. The page can offer Pay full balance when more than the next installment remains. A full-balance payment is allocated across unpaid installments, oldest first. | Keep the option, with the condition and server-confirmed update explained. |
| Visa, Mastercard, AmEx, Diners, Discover, JCB, Apple Pay, Samsung Pay, UnionPay, and Tabby are available | Not supported by the current source. The code creates a Stripe Checkout session but does not configure this fixed list. Flywire, N-Genius, PayTabs, and Tabby are not integrated in this code. Account-level method availability is unknown. | Remove the promised list. Say the exact methods must be confirmed in the approved merchant account and tested in checkout. |
| Payment success emails an invoice to the student and admin | Incorrect for the current application. No payment email/receipt sender was found. The success page displays payment status; it does not send an invoice or finance copy. Stripe's own receipt settings are separate and unverified. | Do not promise email receipts. Add a separate receipt/finance-email feature if the client requires it. |
| Flywire is the recommended provider | A possible business recommendation, not a statement about the current integration. The gateway manager currently supports Stripe only. Flywire's published coverage figures are platform-level and do not confirm this merchant's eligibility or enabled methods. | Keep Flywire as a provider to evaluate, clearly separate from the current Stripe implementation, and require account-specific confirmation. |
| Screenshot links such as `payment-steps_files/image1.png` | The referenced `payment-steps_files` directory was not included with the uploaded Markdown, so those images cannot be shown from the provided attachment. | Removed the broken image references from the refined copy. Add the screenshots again if they are needed. |

## Recommended fix plan

### Priority 0 — Align the client story with the actual provider

1. Decide whether the near-term provider is the current Stripe implementation or whether the client wants Flywire/N-Genius instead.
2. Before recommending a provider as the final choice, confirm the client's legal entity country, education-recipient eligibility, payer countries, required currencies/methods, fees, settlement currency, refund process, and provider onboarding.
3. If Flywire or N-Genius is selected, plan and build a separate gateway adapter and verify the complete checkout, callback, and payment-status flow. Do not present it as live or imply that changing one environment variable is enough.
4. Until the provider account and checkout are tested, do not promise a fixed payment-method list.

### Priority 0 — Correct the client-facing steps

1. Replace “student ID” with “private payment link for the payment plan.”
2. Explain that staff shares the link manually and must keep it private.
3. Explain that the installment schedule is a schedule, not automatic card collection. The student must start each payment and complete the provider checkout.
4. Remove the claim that student and finance receive an invoice/receipt email. State the current behavior accurately or wait until email delivery is implemented.
5. Keep the current provider and the proposed provider recommendation in separate sections.

### Priority 1 — Complete required payment operations before promising them

1. If receipts are part of the client requirement, implement a confirmation email to the student and a finance copy only after server-verified payment settlement. Agree the sender, recipients, template, and retry behavior, and make delivery idempotent.
2. Add protection against multiple pending checkouts for the same installment or plan. Current source can create a new transaction per checkout request.
3. Add durable provider-event deduplication and test repeated, delayed, and out-of-order callbacks. Existing signature verification and payment-state checks are useful, but the implementation plan records event-ledger and duplicate-session protections as outstanding.
4. Confirm whether finance needs a reconciliation export or Shadobooks connection. The current payment module has neither a Shadobooks connector nor an export.
5. Confirm which student, programme, course, university, and payment-purpose fields the client actually needs; the current form has only the fields listed in the refined document.

### Priority 2 — Test, update visuals, and approve release

1. Run the payment feature tests in an approved isolated test environment with PHP/Composer available. The tests are written but were not run in this workspace.
2. Test the selected provider's sandbox end to end: enabled payment methods, successful payment, cancellation, pending confirmation, amount/currency checks, and callback replay.
3. Attach the matching screenshots and verify every image link resolves; the uploaded Markdown did not include its referenced screenshot folder.
4. Obtain client approval for the final wording, payment methods, receipts, and finance workflow before describing the process as production-ready.

The broader implementation status and existing launch gates are tracked in [`payment-implementation-plan.md`](payment-implementation-plan.md). No PHP payment behavior was changed during this Markdown review.
