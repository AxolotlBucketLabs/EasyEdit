# Local verification

Use PHP 8.4 and an Axolotl-PM 5.53.0 checkout with its Composer dependencies installed. Set `AXOLOTL_PM_DIR` to that checkout and initialize the `resources/repo` submodule.

Run PHPStan from the EasyEdit directory with `php "$env:AXOLOTL_PM_DIR/vendor/bin/phpstan.phar" analyse -c phpstan.neon --no-progress` in PowerShell. The configuration uses level `max`. The [quality workflow](../.github/workflows/quality.yml) lists the PHP syntax and CLI regression checks.

## Server scenarios

Use a disposable Axolotl-PM world. These scenarios deliberately edit blocks, change permissions, generate chunks and manipulate history. Do not run them on a production server.

Install the pinned Golem and GolemAgent builds described in the [BedrockEngineeringSuite guide](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/ef2b772f5127dc61883f20b60ae4d615e2c92394/docs/golem.md). Build EasyEdit with DevTools and install the resulting PHAR. Copy the PHP files in `tests/golem/` to the GolemAgent data directory's `scripts/` folder. Run a scenario with `golem --data <GolemAgent-data> --input tests/golem/permissions.jsonl`. The other JSONL files exercise the corresponding features. Start with a fresh disposable world when comparing benchmark variants.

The local verification used 16 scenarios together, the permission scenario separately, and a separate shutdown-during-edit probe. The negative-coordinate scenario also checks a live player entity, collision boxes, block persistence and clipboard transforms. Golem does not establish real-client rendering or compatibility with third-party proxies and anti-cheat plugins.

Disable server crash submission with `auto-report.enabled: false` in the test server's `pocketmine.yml`. Disable anonymous statistics and automatic updates there as well if the test server should make no such requests.
