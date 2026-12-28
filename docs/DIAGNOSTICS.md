# Diagnostic evidence

EasyEdit does not automatically upload crash reports. Task failures are reported through the server logger and the initiating session. The optional data download configured by `download-data` and `data-source` fetches block conversion data.

Axolotl-PM 5.53.0 has its own crash reporting in `pocketmine.yml`. Its default `auto-report.enabled` is true and its default host is `crash.axolotl-pm.org`. When the server's submission conditions permit, it posts to `https://crash.axolotl-pm.org/submit/api`. Set `auto-report.enabled: false` to disable that server submission. The server's `send-code` and `send-settings` options also affect report contents. Review the server configuration before sharing a crash dump.

## Reproduction records

| Report | Evidence still needed | Reproduction |
|---|---|---|
| [#126](https://github.com/platz1de/EasyEdit/issues/126) | WaterdogPE, backend, client and plugin versions, and a sanitized decode stack trace | Transfer between the affected servers and capture the command packet failure. |
| [#130](https://github.com/platz1de/EasyEdit/issues/130) | KaraiAntiCheat version and configuration, backend version, and sanitized logs | Edit a disposable world with the reported injector and compare the client display with the anti-cheat enabled. |
| [#133](https://github.com/platz1de/EasyEdit/issues/133) | Server implementation, version, plugin list and command registration logs | Compare the command list before and after loading EasyEdit on the identified platform. |
| [#118](https://github.com/platz1de/EasyEdit/issues/118) | Original world or minimal reproduction, edit bounds, configuration and logs | Reproduce the brush and undo on a copy of the world, including tiles and entities. |
| [#116](https://github.com/platz1de/EasyEdit/issues/116) | Original schematic, source and destination bounds, axis, and mapping versions | Compare each rotation and flip with the original, including directional blocks and tiles. |
| [#132](https://github.com/platz1de/EasyEdit/issues/132) | Installed data revision and the missing mapping error | Check the bundled data and the requested server version with downloads disabled. |

The [protocol validation](NETWORK-VALIDATION.md) records a reproduced and fixed WaterdogPE encoding failure, an outgoing handler probe for #130, and Axolotl-PM command-list checks for #133. These checks do not recover the original reports' versions or logs.

For image-only reports, request the server and plugin versions, exact command and arguments, expected and actual results, minimal world or schematic, and the relevant log excerpt. Record the platform and whether other plugins are required. Remove player names, addresses, tokens, filesystem paths and world names before sharing logs. Keep reports unverified until the required environment or reproduction is available.

## Optional local export design

If an export becomes necessary, make it an operator-initiated command with a preview before saving. Include only plugin, server and PHP versions, the data version, and an explicit allowlist of non-sensitive configuration values. Exclude player identifiers, IP addresses, paths, world names, coordinates, raw logs, tokens and arbitrary configuration. Keep any log excerpts separate for manual review. Save only on explicit confirmation to a server-controlled local filename. Provide no automatic upload or network transport.
