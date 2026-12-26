# Student Payment Steps and Gateway Recommendation

## Important status note

This guide describes the payment flow currently present in the website's source code. The current code implements **Stripe-hosted Checkout only**. The live merchant account, production credentials, and enabled payment methods have not been verified. **Flywire and N-Genius are recommendations to evaluate; neither is integrated in the current code.**

## How the current payment process works

### 1. Staff creates a payment plan

1. Sign in to the admin panel and open **Payments → Payment Plans**.
2. Select **New payment plan**.
3. Enter the student's name and email, programme title, total amount in AED, number of installments, and first due date. Phone number and notes are optional.
4. The system creates a monthly schedule. The number of installments can be from 1 to 24. The final installment may be adjusted by a small amount so the schedule adds up exactly to the total fee.

This creates a payment-plan record for the student. It does **not** create a student login or a separate student account.

### 2. Staff shares the private payment link

- The system creates a unique private link for the plan when the plan is created. This is a payment-link token, **not a student ID**.
- In the plan list, **Link** displays the link and **Open** opens the payment page. **Edit** updates editable student/plan details; the current edit form does not expose the total fee, installment count, or due-date schedule.
- The link is not emailed automatically by the current application; staff must share it separately.
- Anyone who has the link can view the plan details. Share it only with the intended student and do not post it publicly.

### 3. Student reviews the plan

The student opens the link and can see the programme, total fee, installment schedule, due dates, amounts paid, and remaining balance. A student login is not required.

### 4. Student chooses what to pay

- The student can pay the next unpaid installment shown on the page.
- If more than that installment remains, the page can also offer **Pay full balance**.
- Each payment is a separate checkout that the student starts manually. The current system does **not** automatically charge a saved card every month.

### 5. Student completes checkout

The current website redirects the student to **Stripe-hosted Checkout**. The student completes the payment there and may need to complete their bank's security verification.

The website code does not define a fixed list of card brands, wallets, or buy-now-pay-later methods. The methods shown depend on the active Stripe account, its settings, currency, and payer eligibility. Confirm and test the exact list before promising methods such as Apple Pay, Samsung Pay, UnionPay, or Tabby.

### 6. Website confirms the result

The website waits for Stripe's server-side confirmation and checks that the paid amount and currency match the payment plan. When payment is confirmed, it marks the relevant installment paid and updates the remaining balance. A full-balance payment is applied to the oldest unpaid installments first.

- If the result is still being confirmed, the student sees a pending message. They should wait and check the plan before trying to pay again.
- If checkout is cancelled, the student can return to the same payment link and try again.

### 7. Receipt and offline payments

- The current application shows payment status on the web page, but it does **not** automatically email an invoice or receipt to the student or copy the finance team. Do not promise those emails until they are implemented and tested. Stripe may send its own receipt if separately configured; that setting has not been verified here.
- For a payment made outside online checkout, staff can manually record an installment as paid, select a method such as bank transfer, cash, or cheque, and enter a reference. This is a manual record, not an automatic bank reconciliation.

## Payment provider recommendation

### First provider to evaluate: Flywire

For an eligible education institution whose priority is collecting tuition or course fees from students in different countries, **Flywire is the first provider I recommend evaluating**.

**Why it may fit:**

- It has a dedicated education payment solution, not just a general checkout.
- Students may be offered cards, bank transfers, and local payment options based on their location and the institution.
- Flywire publishes network-level figures of 240+ countries/territories and 140+ currencies. These figures do not guarantee that every country, method, or currency will be available to this institution.
- Its education tools and integration options may support payment tracking and institution workflows; confirm which features and system integrations are available for this client.
- Hosted and API integration options can be reviewed against the website's needs.

Before selection, ask Flywire to confirm in writing:

- that the institution and its legal/merchant country can be onboarded;
- which payer countries, currencies, and payment methods will be enabled for this account;
- fees, exchange rates, settlement currency, refunds, and payment support;
- the integration and callback requirements.

Sources: [Flywire Education](https://www.flywire.com/industries/education/solution/payments) · [Flywire Integrations](https://www.flywire.com/platform/integrations)

### Next alternative: N-Genius Online

Evaluate **N-Genius Online** next if UAE merchant acquiring and UAE/local payment options are the main priority.

- It is a regional option to compare for a standard online checkout and local payment needs.
- Its hosted page and integration methods can be reviewed against the website.
- The exact methods depend on the merchant outlet, agreement, and currency; confirm the account setup before making a promise.

Sources: [N-Genius Online](https://www.network.ae/en/merchant-solutions/ecommerce-payments/n-genius-online) · [Configured hosted-page methods](https://docs.ngenius-payments.com/reference/selective-payment-method-on-hosted-paypage)

### Do not confuse the recommendation with the current integration

The current source code supports Stripe only. Selecting Flywire or N-Genius would require a separate provider integration, testing, and account approval; it is not a settings-only change. Website hosting in India is a technical deployment detail. It does not determine whether the merchant's legal entity can pass provider onboarding or receive settlement.
