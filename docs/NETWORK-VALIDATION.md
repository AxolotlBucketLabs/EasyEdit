# Bedrock protocol validation

The December 28, 2026 run used [BedrockEngineeringSuite](https://github.com/NhanAZ/BedrockEngineeringSuite/tree/b903f903bbca1753462b5dfbb793372667df2458), Axolotl-PM 5.53.0, PHP 8.4.28 and Bedrock protocol 2259. Golem exercises server-side behavior. Golem network uses a protocol client over RakNet. Neither renders a game window, so visual appearance still requires a graphical client if that evidence is needed.

## Results

| Area | Evidence |
|---|---|
| Editing and history | The initial 17 Golem scenarios passed together, and the server exited cleanly. Later scenarios covered polygons, masks, generation, schematics, draining and restart behavior. The direct network scenario checked command help, block updates and ordered set, size, paste, undo and redo responses. |
| [#126](https://github.com/platz1de/EasyEdit/issues/126) | A real WaterdogPE proxy initially failed to encode `AvailableCommandsPacket`. Sharing flag enums by alias set fixed the reproduced failure. The proxy then connected to both backends, and the network client received command lists and completed edits before and after transfer, including undo. This verifies the tested proxy version. The reporter's original versions and logs remain unavailable. |
| [#130](https://github.com/platz1de/EasyEdit/issues/130) | The compatibility probe passed an outgoing injector through a concrete packet handler and compared its encoded bytes with the canonical packet. The real network client received block updates. KaraiAntiCheat itself was unavailable, so its integration and visual behavior remain unverified. |
| [#133](https://github.com/platz1de/EasyEdit/issues/133) | The Axolotl-PM network client received command descriptions for the tested commands. The original report mentions Aternos but does not identify the implementation or version. This does not establish Bedrock Dedicated Server compatibility. |

The WaterdogPE run used [WaterdogPE](https://github.com/WaterdogPE/WaterdogPE/tree/8f1f54dcffd6fc02f056e4697656c64850018b86), Java 17 and a locally built suite client with the small [dimension acknowledgement patch](../tests/bedrock-network/suite-dimension-ack.patch). The unmodified client connected through the proxy but could not complete its dimension-change handshake. The patch is only for this test client. The tested Waterdog jar had SHA-256 `b62e4984052018b9d18d7cadf338280188bdaef1540123032230e893d7625d33`.

## Reproduce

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

## BuilderTools compatibility checks

On a disposable server, set `buildertools-compatibility: true`, `language: eng` and `download-data: false`. Use offline authentication only on the isolated loopback server. Give `NetEasy` operator access and leave `NetGuest` without it. Run the [operator](../tests/bedrock-network/buildertools-compatibility.jsonl) and [guest](../tests/bedrock-network/buildertools-guest.jsonl) scenarios with the same `golem network` options above, using the corresponding names and redirecting output to separate files. Verify with `php tests/bedrock-network/verify-buildertools.php operator.jsonl guest.jsonl`.

The local run received command delivery and block updates, exercised selection, mask, draw settings, clipboard clearing, biome discovery and schematic listing, and denied inventory clearing to the guest. Interactive drawing and visual rendering still require a graphical client.

To check a shared label, install the disposable [CommandConflictProbe](../tests/fixtures/CommandConflictProbe) fixture before EasyEdit and run the [conflict scenario](../tests/bedrock-network/buildertools-conflict.jsonl) as the operator. The shared `//draw` reaches the probe and `/easyedit:/draw` reaches EasyEdit. Pass the conflict output as the third argument to `verify-buildertools.php`. Other plugin load orders can produce different shared-label ownership.
