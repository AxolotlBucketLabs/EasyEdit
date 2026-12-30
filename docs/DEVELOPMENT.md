# Development

## Local checks

Use PHP 8.4 and the [pinned Axolotl-PM 5.53.0 checkout](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9) with its Composer dependencies installed. Initialize the `resources/repo` submodule in the EasyEdit checkout.

Set `AXOLOTL_PM_DIR` to the server checkout. From the EasyEdit directory, run PHPStan with the project configuration.

```powershell
$env:AXOLOTL_PM_DIR = 'C:/path/to/Axolotl-PM'
php "$env:AXOLOTL_PM_DIR/vendor/bin/phpstan.phar" analyse -c phpstan.neon --no-progress
php tests/conversion-data.php
php tests/language-keys.php
```

PHPStan uses level `max`. The [quality workflow](../.github/workflows/quality.yml) lists all PHP syntax and CLI regression checks. The [build workflow](../.github/workflows/build.yml) builds the PHAR using the DevTools `latest` tag.

## Release preparation

The version in `plugin.yml` is authoritative. Update the matching section in [CHANGELOG.md](../CHANGELOG.md) when preparing a release. Keep the upstream baseline and attribution intact.

1. Check out the intended commit with `git submodule update --init --recursive`. Confirm `resources/repo` matches the commit recorded by the parent repository.
2. Run the quality checks above and `php tools/verify-release.php` from the project root.
3. Build with DevTools and run `php tools/verify-release.php build/EasyEdit.phar` to check the packaged manifest, source, translations and conversion data.
4. Review the data notices and provenance in `resources/repo/NOTICE.md` and `resources/repo/provenance.json`. The [data source review](https://github.com/AxolotlBucketLabs/BedrockData/blob/main/docs/easyedit-sources.md) records an outstanding review of underlying game data licensing before public distribution.
5. After approving the candidate, tag the verified commit with `v` followed by the manifest version. The build workflow checks the tag against the manifest and uploads the PHAR and build metadata.
6. Verify the tag workflow and attach its exact PHAR to the GitHub Release with the matching changelog section. Record the SHA-256 from the build metadata.

The build workflow does not publish a GitHub Release automatically.

## Server scenarios

Use a disposable Axolotl-PM world. The scenarios edit blocks, change permissions, generate chunks and manipulate history. Do not run them on a production server.

Install the pinned Golem and GolemAgent builds described in the [BedrockEngineeringSuite guide](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/b903f903bbca1753462b5dfbb793372667df2458/docs/golem.md). Build EasyEdit with DevTools and install the PHAR. Copy the PHP files in `tests/golem/` to the GolemAgent data directory's `scripts/` folder.

Run a scenario from the EasyEdit directory, replacing the data path with the server's GolemAgent directory.

```powershell
golem --data C:/path/to/GolemAgent-data --input tests/golem/edit-history.jsonl
```

The other JSONL files cover selection, masks, clipboard transforms, generation, schematics, permissions and history. Restart scenarios require stopping the disposable server and removing or reinstalling EasyEdit between the corresponding files. Start with a fresh world when comparing benchmark variants.
Run [connected rotation](../tests/golem/connected-rotation.jsonl) to check fence, wall and gate states after rotation and flips.

Disable server crash submission with `auto-report.enabled: false` in the test server's `pocketmine.yml`. Disable anonymous statistics and automatic updates there if the server should make no such requests.

## Bedrock network validation

The December 28, 2026 run used [BedrockEngineeringSuite](https://github.com/NhanAZ/BedrockEngineeringSuite/tree/b903f903bbca1753462b5dfbb793372667df2458), Axolotl-PM 5.53.0, PHP 8.4.28 and Bedrock protocol 2259. Golem exercises server-side behavior. Golem network uses a protocol client over RakNet. Neither renders a game window, so visual appearance still requires a graphical client if that evidence is needed.

### Results

| Area | Evidence |
|---|---|
| Editing and history | The initial 17 Golem scenarios passed together, and the server exited cleanly. Later scenarios covered polygons, masks, generation, schematics, draining and restart behavior. The direct network scenario checked command help, block updates and ordered set, size, paste, undo and redo responses. |
| [#126](https://github.com/platz1de/EasyEdit/issues/126) | A real WaterdogPE proxy initially failed to encode `AvailableCommandsPacket`. Sharing flag enums by alias set fixed the reproduced failure. The proxy then connected to both backends, and the network client received command lists and completed edits before and after transfer, including undo. This verifies the tested proxy version. The reporter's original versions and logs remain unavailable. |
| [#130](https://github.com/platz1de/EasyEdit/issues/130) | The compatibility probe passed an outgoing injector through a concrete packet handler and compared its encoded bytes with the canonical packet. The real network client received block updates. KaraiAntiCheat itself was unavailable, so its integration and visual behavior remain unverified. |
| [#133](https://github.com/platz1de/EasyEdit/issues/133) | The Axolotl-PM network client received command descriptions for the tested commands. The original report mentions Aternos but does not identify the implementation or version. This does not establish Bedrock Dedicated Server compatibility. |

The WaterdogPE run used [WaterdogPE](https://github.com/WaterdogPE/WaterdogPE/tree/8f1f54dcffd6fc02f056e4697656c64850018b86), Java 17 and a locally built suite client with the small [dimension acknowledgement patch](../tests/bedrock-network/suite-dimension-ack.patch). The unmodified client connected through the proxy but could not complete its dimension-change handshake. The patch is only for this test client. The tested Waterdog jar had SHA-256 `b62e4984052018b9d18d7cadf338280188bdaef1540123032230e893d7625d33`.

### Reproduce

Use disposable, loopback-only servers and worlds. The scenarios change blocks and history. Install EasyEdit and the [compatibility probe](../tests/fixtures/CompatibilityProbe) on the direct-test server. Set the plugin language to `eng`, disable data downloads, and grant operator access to the test player `NetEasy`. Disable server crash submission, statistics and automatic updates. Offline authentication is suitable only for this isolated test environment.

Build the suite at the pinned revision above using its Go toolchain. For server-side scenarios, follow its [Golem installation guide](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/b903f903bbca1753462b5dfbb793372667df2458/docs/golem.md), copy the PHP scripts in `tests/golem/` to the GolemAgent `scripts/` directory, and run each JSONL file with `golem --data <GolemAgent-data> --input <file>`. Reset simulated players between runs if a scenario fails.

For direct network validation, run the following from the EasyEdit directory with the suite executable on the path and PowerShell 7.4 or newer. Adjust the port and log path to the disposable server.

```powershell
bedrock-engineering-suite golem network --server 127.0.0.1:19132 --auth none --name NetEasy --connect-timeout 45s --timeout 30s --follow-transfers=false --capture capture-direct --input tests/bedrock-network/edit-history.jsonl > network-direct.jsonl
$serverLog = 'C:/dev-server/server.log'
php tests/bedrock-network/verify.php network-direct.jsonl capture-direct $serverLog
```

For the transfer test, prepare two disposable Axolotl-PM backends with EasyEdit, English messages and `NetEasy` as operator. Configure a loopback WaterdogPE listener with `lobby` and `game` backends, lobby first, fast transfer enabled and external reporting disabled. Build a separate suite executable after applying the patch to the pinned suite checkout. From that checkout, use `git apply --unidiff-zero <absolute-path-to-suite-dimension-ack.patch>` and `go build -o <test-executable> ./cmd/bedrock-engineering-suite`.

Replace `@GAME_PORT@` in [the transfer scenario](../tests/bedrock-network/waterdog-transfer.jsonl) with the game backend port in a temporary copy. Connect the patched executable to the proxy listener with the same network options as above and use that copy as `--input`. For example, with game on port 19134 and the proxy on 19133, run the following from EasyEdit. Set `$patchedSuite` to the executable built above and adjust the log paths.

```powershell
$patchedSuite = 'C:/suite/bin/suite-test.exe'
$scenario = Join-Path $env:TEMP 'easyedit-waterdog-scenario.jsonl'
$inputText = (Get-Content -Raw tests/bedrock-network/waterdog-transfer.jsonl).Replace('@GAME_PORT@', '19134')
[IO.File]::WriteAllText($scenario, $inputText, [Text.UTF8Encoding]::new($false))
& $patchedSuite golem network --server 127.0.0.1:19133 --auth none --name NetEasy --connect-timeout 45s --timeout 30s --follow-transfers=false --capture capture-transfer --input $scenario > network-transfer.jsonl
$proxyLog = 'C:/waterdog/logs/server.log'
$gameLog = 'C:/game/server.log'
php tests/bedrock-network/verify-waterdog.php network-transfer.jsonl capture-transfer $proxyLog $gameLog
```

Capture directories contain raw protocol data and can include identifiers, addresses and paths. Keep them private and review them before sharing. The repository contains test code and summarized results only.

### BuilderTools compatibility checks

On a disposable server, set `buildertools-compatibility: true`, `language: eng` and `download-data: false`. Use offline authentication only on the isolated loopback server. Give `NetEasy` operator access and leave `NetGuest` without it. Run the [operator](../tests/bedrock-network/buildertools-compatibility.jsonl) and [guest](../tests/bedrock-network/buildertools-guest.jsonl) scenarios with the same `golem network` options above, using the corresponding names and redirecting output to separate files. Verify with `php tests/bedrock-network/verify-buildertools.php operator.jsonl guest.jsonl`.

The local run received command delivery and block updates, exercised selection, mask, draw settings, clipboard clearing, biome discovery and schematic listing, and denied inventory clearing to the guest. Interactive drawing and visual rendering still require a graphical client.

To check a shared label, install the disposable [CommandConflictProbe](../tests/fixtures/CommandConflictProbe) fixture before EasyEdit and run the [conflict scenario](../tests/bedrock-network/buildertools-conflict.jsonl) as the operator. The shared `//draw` reaches the probe and `/easyedit:/draw` reaches EasyEdit. Pass the conflict output as the third argument to `verify-buildertools.php`. Other plugin load orders can produce different shared-label ownership.

## Selection performance

Run `php tools/benchmark-selection.php` with `AXOLOTL_PM_DIR` pointing to the server checkout and its Composer dependencies. The script alternates seven runs of the historical vector getter loop and the current `CubicConstructor` over the same cuboid and chunk indexes. It verifies block count, a coordinate checksum and simulated tile positions. It reports median elapsed time and peak memory delta.

On PHP 8.4.28 for Windows, the 131,072-block run measured 24.48 ms for the vector loop and 17.73 ms for the current constructor. Peak deltas were 1,616 and 3,080 bytes respectively. Results vary with hardware and PHP settings.

This measures traversal only. It does not measure chunk loading, block writes, tile NBT, network updates or world persistence. The current constructor already uses integer coordinates in its inner loop, as in Iridia's `1394e56c` and `c41040ac`.

### Cuboid and polygon comparison

The [selection benchmark](../tests/golem/selection-benchmark.jsonl) runs the same 32 × 16 × 32 region as a cuboid and a rectangular polygon on one disposable Axolotl-PM 5.53.0 world. It checks affected counts and every block after undo. The script records wall time, elapsed ticks, sampled peak tick usage and memory at completion. Run it with the [server scenarios](#server-scenarios).

One PHP 8.4.28 run produced the following samples. Memory values are bytes and include the running server. Tick usage is sampled once per tick. These measurements do not establish a general speed difference or compare BuilderTools on Axolotl-PM.

| Operation | Blocks | ms | Ticks | Peak tick usage | Main bytes | Worker bytes |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Cuboid set | 16,384 | 95.53 | 2 | 22.47% | 135741064 | 73071288 |
| Cuboid undo | 16,384 | 100.61 | 2 | 19.95% | 135753752 | 73114232 |
| Polygon set | 16,384 | 148.62 | 3 | 14.55% | 135759400 | 73117200 |
| Polygon undo | 16,384 | 99.57 | 2 | 18.82% | 135786200 | 73179992 |

### Disposable-world comparison

The [Golem benchmark](../tests/golem/world-benchmark.jsonl) runs set, copy, paste and undo on 16,384 blocks across four chunks, with a chest and three diamonds in the source. It checks affected counts, the pasted inventory and the restored destination. The test prints elapsed wall time and sampled main-thread and worker memory in bytes.

For comparison, apply [the historical traversal variant](../tools/legacy-cubic-traversal.patch) to a disposable clone with `git apply tools/legacy-cubic-traversal.patch`. This adapts the vector getter loop to the current constructor. Build both variants with the same server, world seed and configuration, then run the scenario in each fresh disposable world. The patch is for benchmarking only.

One Windows PHP 8.4.28 / Axolotl-PM 5.53.0 run used seed 20261228. Each operation affected 16,384 blocks in both variants.

| Operation | Vector loop ms | Integer loop ms | Vector main / worker bytes | Integer main / worker bytes |
|---|---:|---:|---:|---:|
| Set | 85.39 | 84.22 | 132104040 / 72761680 | 132125848 / 72758184 |
| Copy | 25.99 | 24.32 | 132286624 / 72654000 | 132308432 / 72650504 |
| Paste | 78.77 | 80.20 | 132762080 / 72877288 | 132768688 / 72873792 |
| Undo | 93.46 | 96.30 | 132721680 / 72872232 | 132723392 / 72868736 |

These are single-run samples, not peak memory or a statistically reliable speed comparison. The test isolates the adapted traversal loop and does not compare entire forks or independently benchmark their lookup changes. No chunk or tile optimization was adopted on this evidence.

## Translations

### Update a translation

Edit the locale file in `resources/lang/` using `eng.yml` as the source. Read the related command or task before translating a message so the wording matches what players see.

Keep keys, placeholders such as `{world}`, formatting codes such as `§c`, command names, and flags unchanged. Save the file as UTF-8 without a byte order mark. Use the project's existing terminology and update the author and date comments when appropriate.

Run the structural checks from the plugin root.

```sh
php tests/language-keys.php
```

Ask another reader familiar with the language to review meaning, spelling, and natural wording. The structural check cannot verify translation quality.

To try a translation on a disposable server, set `language` to `custom` in the plugin's `config.yml`. Copy the translated message entries into the generated `messages.yml`, keeping its `message-version` value. Restart the server to load the messages.

### Add a language

Copy `eng.yml` to a file named for the language code used by Axolotl-PM. Most codes follow ISO 639-3. Axolotl-PM uses `chs` for Simplified Chinese.

Add the code to the language list in `resources/config.yml` and update the language table in the README. Run the same structural checks and request a language review.

## Diagnostics

EasyEdit reports task failures to the server logger and the initiating session. It does not automatically upload crash reports. The optional conversion-data download uses `download-data` and `data-source`.

Axolotl-PM has separate crash reporting. On the tested 5.53.0 server, `auto-report.enabled` defaults to true and the default submission endpoint is `https://crash.axolotl-pm.org/submit/api`. Set `auto-report.enabled: false` in `pocketmine.yml` to disable submission. Review `send-code` and `send-settings` before sharing a dump.

For a reproducible report, collect server and plugin versions, the exact command, expected and actual results, a minimal world or schematic and relevant logs. Remove player names, addresses, tokens, paths and world names before sharing. The [roadmap triage](ROADMAP.md#upstream-triage-snapshot) records historical reports and evidence limits.
