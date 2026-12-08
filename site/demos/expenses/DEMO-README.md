# Track Expenses web demo

Actual Expo/React Native application exported for `/demos/expenses/` from a source copy of the user's Track Expenses project on 8 December 2026. No source project files were modified. The export uses Expo SDK 58's documented `experiments.baseUrl` configuration.

Expenses stay in this browser's local SQLite storage. No account or expense-upload backend is included. Please use fictional purchases when exploring the demo. Receipt scanning and voice input are clearly labelled previews.

The host must serve this directory over HTTPS (or localhost during development) with `Cross-Origin-Opener-Policy: same-origin` and `Cross-Origin-Embedder-Policy: credentialless`. `.htaccess` supplies the headers on Apache. Extensionless routes must resolve to their exported `.html` files. Native device behavior is separate from this web demo.

Source: https://github.com/NirojG/Track-expenses-app/tree/development

The original Expo template's MIT attribution is retained in `LICENSE`.
