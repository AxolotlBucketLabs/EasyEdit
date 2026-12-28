# Development validation

The source folder and built PHAR were boot-tested on [Axolotl-PM 5.53.0](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9). The [compatibility probe](../tests/fixtures/CompatibilityProbe) compares block-update packets with the server encoder and checks selection and worker-message serialization. To run it, install the probe folder alongside EasyEdit on a disposable server and look for `EasyEdit compatibility probe passed` in the log.

The [Golem scenario](../tests/golem/edit-history.jsonl) also checks set, undo and redo on a disposable world. Install the pinned Golem and GolemAgent from [BedrockEngineeringSuite](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/ef2b772f5127dc61883f20b60ae4d615e2c92394/docs/golem.md), then copy `tests/golem/easyedit-block.php` to the GolemAgent data directory's `scripts/` folder. Run the scenario with the suite's `golem --data <GolemAgent-data> --input tests/golem/edit-history.jsonl` command. The scenario expects the default test world around coordinates 256, 90, 256 to be unmodified.

PHPStan is configured at `max`. Set `AXOLOTL_PM_DIR` to a checkout of the target server with its Composer dependencies installed, then run PHPStan against this repository.

```sh
AXOLOTL_PM_DIR=/path/to/Axolotl-PM /path/to/phpstan analyse -c phpstan.neon
```

Run `php tests/conversion-data.php` with the same `AXOLOTL_PM_DIR` to validate the bundled conversion and rotation data.

The boot probe and Golem scenarios cover selected behavior. Real Bedrock rendering and third-party integrations remain unverified. Block conversion uses the bundled data and its version fallback where an exact mapping is unavailable. Automatic data downloads are controlled by `download-data` in the plugin configuration.

See [local verification](TESTING.md) for the expanded regression scenarios and [diagnostic evidence](DIAGNOSTICS.md) for crash-report settings.

See the [plugin API](PLUGIN-API.md), [Axolotl-PM roadmap](ROADMAP.md) and [upstream issue and PR triage](UPSTREAM-TRIAGE.md) for compatibility work and remaining validation.
