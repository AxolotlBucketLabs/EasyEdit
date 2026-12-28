# Local testing

Use PHP 8.4 and the [pinned Axolotl-PM 5.53.0 checkout](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9) with its Composer dependencies installed. Initialize the `resources/repo` submodule in the EasyEdit checkout.

## Static checks

Set `AXOLOTL_PM_DIR` to the server checkout. From the EasyEdit directory, run PHPStan with the project configuration.

```powershell
$env:AXOLOTL_PM_DIR = 'C:/path/to/Axolotl-PM'
php "$env:AXOLOTL_PM_DIR/vendor/bin/phpstan.phar" analyse -c phpstan.neon --no-progress
php tests/conversion-data.php
php tests/language-keys.php
```

PHPStan uses level `max`. The [quality workflow](../.github/workflows/quality.yml) lists all PHP syntax and CLI regression checks. The [build workflow](../.github/workflows/build.yml) builds the PHAR with the pinned DevTools revision.

## Server scenarios

Use a disposable Axolotl-PM world. The scenarios edit blocks, change permissions, generate chunks and manipulate history. Do not run them on a production server.

Install the pinned Golem and GolemAgent builds described in the [BedrockEngineeringSuite guide](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/b903f903bbca1753462b5dfbb793372667df2458/docs/golem.md). Build EasyEdit with DevTools and install the PHAR. Copy the PHP files in `tests/golem/` to the GolemAgent data directory's `scripts/` folder.

Run a scenario from the EasyEdit directory, replacing the data path with the server's GolemAgent directory.

```powershell
golem --data C:/path/to/GolemAgent-data --input tests/golem/edit-history.jsonl
```

The other JSONL files cover selection, masks, clipboard transforms, generation, schematics, permissions and history. Restart scenarios require stopping the disposable server and removing or reinstalling EasyEdit between the corresponding files. Start with a fresh world when comparing benchmark variants.

Disable server crash submission with `auto-report.enabled: false` in the test server's `pocketmine.yml`. Disable anonymous statistics and automatic updates there if the server should make no such requests.

## Network validation

The [protocol validation guide](NETWORK-VALIDATION.md) covers the Bedrock network client and WaterdogPE. It records which behaviors were tested and which still require a graphical client.
