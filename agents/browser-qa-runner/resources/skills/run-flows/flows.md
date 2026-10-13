# Standing flows

Edit this file to match your app. The nightly smoke run walks every flow, against `QA_BASE_URL`.

## Sign in

1. Open `/login` → the sign-in form is visible.
2. Enter the test account's email and password and submit → lands on `/dashboard`.
3. → the account's name is shown in the navigation.

## Checkout

1. Signed in, open `/pricing` → the plans are listed with prices.
2. Choose the first paid plan → the payment form opens.
3. Pay with test card `4242 4242 4242 4242`, any future expiry, any CVC → the payment intent
   completes and a confirmation is shown.

## Rules

- Screenshot every failure.
- Record console errors with their exact text.
- Nightly runs use staging only.
