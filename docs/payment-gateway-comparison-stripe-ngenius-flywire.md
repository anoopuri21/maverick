# Payment Gateway Comparison Report

**Prepared:** 23 October 2026<br>
**Providers:** Stripe, N-Genius Online, and Flywire

**Scope note:** The website's payment plans are in AED, so the Stripe fee example below uses public UAE pricing. The Stripe account's legal country has not been confirmed; if it is registered in another country, its fees and documents may differ. The current website code uses Stripe Checkout only. N-Genius and Flywire are being evaluated and are **not currently integrated**.

“Merchant” means the school or business receiving the money. “Payer” means the student or customer making the payment.

## 1. Stripe

### Documentation Requirements

- Requirements depend on the account country and business type.
- For a UAE account, Stripe requires a valid UAE trade licence or freelancer permit. Depending on the legal structure, it may also require the Memorandum of Association (MOA), proof of an active bank account, and identity documents for the business representative, owners, and managers.
- Stripe may ask for passports, Emirates IDs, or residence visas, depending on a person's nationality and place of residence. Owners with 25% or more ownership must be identified. A Power of Attorney may be needed if the account representative is not named on the trade licence or MOA.
- The account's Dashboard shows the final document list. Stripe may ask for more information during verification. [1](https://support.stripe.com/questions/uae-account-activation-requirements) (Stripe UAE activation requirements) [2](https://support.stripe.com/questions/uae-business-verification-requirements) (Stripe UAE business verification)

### Processing Fees & Charges

- **Public UAE card rate:** 2.9% + AED 1.00 for each successful domestic card payment.
- **International card:** add 1% to the card rate.
- **Currency conversion:** add 1% when Stripe must convert the payment currency. If a payment is both international and needs conversion, both extra charges may apply.
- **Other charges:** Stripe lists AED 60 for receiving a card dispute and AED 60 for manually responding to one; the response fee is returned if the dispute is won. Under standard pricing, Stripe does not charge an extra fee to refund a card payment, but the original processing and conversion fees are not returned. Other payment methods may have different prices.
- **UAE VAT on Stripe fees:** Stripe says it will not charge UAE VAT on its fees when a valid UAE VAT ID is provided and verified. If no valid VAT ID is on file, Stripe applies UAE VAT to its fees. The UAE standard VAT rate is 5%. This is tax on Stripe's service fees, not automatically tax on the school's tuition or the customer's payment. [2](https://stripe.com/ae/pricing?offset=450) (Stripe UAE pricing) [2](https://support.stripe.com/embedded-connect/questions/taxes-on-stripe-fees-for-uae-businesses) (Stripe UAE VAT guidance) [2](https://tax.gov.ae/-/media/Files/EN/PDF/Guides/Taxable-Person-Guide-June-2018.pdf) (UAE Federal Tax Authority VAT guide)

### Currency Support & Exchange Charges

- Stripe's documentation lists card payments in **135+ currencies**. Which currencies and payment methods are available depends on the account country and the specific payment method. [1](https://docs.stripe.com/currencies) (Stripe supported currencies)
- If the payment currency differs from the Stripe settlement currency, Stripe may convert the funds and charge the conversion fee noted above. The payer's card issuer or bank may also charge its own foreign-currency fee.
- UAE Stripe accounts can enable settlement in additional supported currencies, up to 18 currencies where available. A separate matching bank account is needed for each settlement currency. Stripe's UAE pricing page also lists a **1% fee, with a US$25 minimum, for USD payouts to a local bank account**. [2](https://docs.stripe.com/payouts/multi-currency-settlement) (Stripe multi-currency settlement) [2](https://stripe.com/ae/pricing?offset=450) (Stripe UAE payout pricing)
- **Optional Adaptive Pricing:** If enabled, Stripe can show a customer a local-currency price. Stripe says the exchange rate shown to the customer includes a conversion price starting at 2%; the business does not pay an extra Adaptive Pricing conversion fee, but normal payment-processing fees still apply. This setting has not been verified for the current account. [9](https://docs.stripe.com/payments/currencies/localize-prices/adaptive-pricing) (Stripe Adaptive Pricing)

## 2. N-Genius Online (Network International)

### Documentation Requirements

- For UAE online payments, Network says the merchant needs an active Network International UAE merchant account.
- Network's public N-Genius materials do not provide one complete document checklist for every merchant. As preparation, keep the following ready: a valid trade licence, company/MOA or other ownership documents, IDs for owners and authorised signatories, bank/IBAN proof, VAT certificate if registered, website and business details, and expected payment volumes.
- This is a **preparation list, not a confirmed N-Genius Online checklist**. Ask Network for the exact list for this business and product before applying. [2](https://www.network.ae/en/merchant-solutions/ecommerce-payments/developers) (Network developer/onboarding information) [3](https://www.network.ae/en/contact-us/merchant-self-onboarding) (Network merchant self-onboarding)

### Processing Fees & Charges

- Network does not publish one standard N-Genius transaction rate. It says pricing is customised for the merchant, so request a written fee schedule.
- Network's UAE merchant terms say fees and other amounts are **exclusive of VAT and other applicable taxes**. The UAE standard VAT rate is 5%; ask Network to show the base fee, VAT, and total separately on the quote and tax invoice.
- The UAE merchant terms also allow an application-defined minimum-volume fee if monthly payment volume is AED 20,000 or less. The amount must be checked in the merchant's application or agreement.
- Ask whether any statement, refund, dispute, or optional service charges apply to this specific online account. Do not assume a fee listed for a different Network product applies to N-Genius Online. [6](https://www.network.ae/files/NI_UAE-Merchant-Agreement_T&Cs-%20Effective_1.10.25.pdf) (Network UAE merchant terms) [9](https://www.network.ae/en/faqs) (Network merchant fee and VAT FAQs) [1](https://www.network.ae/en/merchant-solutions/ecommerce-payments/n-genius-online) (N-Genius Online pricing information) [2](https://tax.gov.ae/-/media/Files/EN/PDF/Guides/Taxable-Person-Guide-June-2018.pdf) (UAE Federal Tax Authority VAT guide)

### Currency Support & Exchange Charges

- N-Genius can offer Multi-Currency Pricing (MCP) for orders created in AED. It can show a supported local currency to the payer. The available currency list depends on the merchant account and can be retrieved through the N-Genius integration; there is no single public currency count that confirms what this account can use. [2](https://docs.ngenius-payments.com/docs/mcp-multi-currency-pricing) (N-Genius MCP) [1](https://docs.ngenius-payments.com/docs/using-mcp-multi-currency-pricing-with-the-websdk) (N-Genius supported-currency lookup)
- For eligible online AED payments made with a foreign Visa or Mastercard, optional Dynamic Currency Conversion (DCC) can let the payer choose their card's currency. The payer sees the exchange rate and amount before paying. With DCC, the merchant is still paid in AED.
- N-Genius uses Global Blue for the DCC exchange rate. The merchant may receive a share of the currency-conversion markup; the share is set in the merchant's Network agreement. The exact customer markup, merchant share, and any other FX charges must be confirmed in writing. [5](https://docs.ngenius-payments.com/docs/global-blue-dcc) (N-Genius Global Blue DCC)

## 3. Flywire

### Documentation Requirements

- Flywire's public KYC guide says it reviews the business's activity and legal structure, beneficial owners and authorised signatories, expected payment activity, and bank-account and credit information.
- Keep business registration or licence documents, ownership information, IDs for owners and signatories, bank evidence, website/business details, and expected payment volumes ready. Flywire may ask for more information depending on its review.
- Flywire describes the checks but does not publish one fixed document list for every merchant. Ask Flywire for the exact checklist for this business and payment solution. [1](https://assets.flywire.com/documents/Flywire-Understanding-the-KYC-Process.pdf) (Flywire KYC guide)

### Processing Fees & Charges

- No fixed merchant percentage or fee schedule for this specific account is confirmed in the public information reviewed. Request a written merchant quote showing the price for each payment method, currency, and expected volume.
- The total shown to a payer may include the amount due to the institution, Flywire or partner fees, and currency-conversion costs. The total depends on the institution, payer location, currency, payment method, and amount.
- The payer's own bank, card issuer, or payment provider may add separate charges that are not included in Flywire's displayed total.
- Flywire's payer terms allow additional refund-related charges, including a possible 1% refund-processing charge in some cases. This is not a standard fee on every payment; confirm the merchant's refund terms in the quote.
- Public information reviewed does not confirm whether UAE VAT is included in Flywire's merchant-side fees. Ask Flywire to state the billing entity, VAT/TRN treatment, and whether each fee is VAT-inclusive or VAT-exclusive. [3](https://help.flywire.com/hc/en-us/articles/360010509940-What-is-included-in-the-amount-I-have-to-pay) (Flywire payer total and fee details) [3](https://www.flywire.com/legal/terms-of-use) (Flywire payer terms and possible refund fees)

### Currency Support & Exchange Charges

- Flywire's education service advertises payment options in **140+ currencies across 240+ countries and territories**. Actual currencies and methods depend on the payer's route, institution, and payment option. [9](https://www.flywire.com/industries/education/solution/payments) (Flywire education payments)
- Flywire or its payment partner provides the exchange rate and total amount for the selected payment option when the payment request is created. Flywire says the quoted rate is valid until the due date shown on the payment request; a new request may have a different rate. [6](https://help.flywire.com/hc/en-us/articles/360012603733-What-rate-will-be-applied-to-my-payment) (Flywire exchange-rate guidance)
- The institution can receive payment in its chosen currency, subject to the agreed solution. Ask Flywire to show the settlement currency, any FX markup, who pays each fee, and the settlement timing in the merchant quote.
- A payer's bank or card issuer may still add its own foreign-transaction or conversion fee. Flywire does not set those independent bank/card fees. [3](https://help.flywire.com/hc/en-us/articles/360010509940-What-is-included-in-the-amount-I-have-to-pay) (Flywire payer fee details)

**Before making a decision, get a written quote from each provider confirming the exact onboarding checklist, domestic and international rates, fixed fees, FX markup, settlement currency and timing, refunds/disputes, minimum-volume fees, VAT treatment, and currencies enabled for this merchant account.**