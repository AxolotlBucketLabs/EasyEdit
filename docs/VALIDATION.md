# Development validation

The [local testing guide](TESTING.md) covers the pinned server checkout, PHPStan, CLI checks, PHAR builds and Golem scenarios. See [protocol validation](NETWORK-VALIDATION.md) for Bedrock network and WaterdogPE results.

The [compatibility probe](../tests/fixtures/CompatibilityProbe) compares block-update packets with the server encoder and checks selection and worker-message serialization. Install the probe alongside EasyEdit on a disposable server and look for `EasyEdit compatibility probe passed` in the log.

See [diagnostic evidence](DIAGNOSTICS.md) for crash-report settings and [upstream triage](UPSTREAM-TRIAGE.md) for the historical report review.
