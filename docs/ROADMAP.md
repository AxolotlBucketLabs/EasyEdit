# EasyEdit roadmap for Axolotl-PM

## Scope

The goal is to keep editing operations safe on Axolotl-PM 5.53.0 and PHP 8.4, with PHPStan at `max`. The starting revision was `80629394`. Tests used server revision [`6f76778a`](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9), part of release 5.53.0. `plugin.yml` declares API 5.53.0. Bedrock protocol support follows that server.

The [upstream issue and PR triage](UPSTREAM-TRIAGE.md) covers 144 items from the December 27, 2026 snapshot. The fork review covered 11 forks, 30 branches and 1,493 accessible commits on December 28, 2026. Git was used to inventory shared history, with code review focused on 60 differing commits. A closed or merged status alone does not establish correct behavior on Axolotl-PM.

Independent changes are committed locally on `main`. Fork changes are adapted to the current API contract and tested where practical. Proposals needing more evidence or changes to stored data formats are tracked in the later milestones.

## M1 — Lifecycle and task failures

- [x] `6fb8908f` handles cancellation while waiting for block states during shutdown. The baseline hung in three runs, and the patch passed three runs on a disposable server.
- [x] `30402faa` sends success messages only for successful tasks while retaining undo data for partial edits. Tests cover direct and serialized success, failure and cancellation callbacks.
- [x] `77a99bc8` separates serializer registration from runtime ID registration in workers. A test simulates an occupied ID. Test with a custom-block plugin on a server as well.
- [x] A disposable-server probe stops with a large edit pending and exits normally. Golem disconnects a player during a worker edit and undoes the completed blocks through the retained session. A separate live test cancels after partial progress and verifies that undo restores sampled blocks and creates redo history.

## M2 — World data and history

- [x] `2944c07d` uses `World::setChunk()` for full chunk replacements and retains the subchunk update path for small edits. A disposable-server probe verified that a block survives save, unload and reload.
- [x] `5ae51403` resends virtual window and outline blocks after a client receives a chunk. Protocol testing covers outgoing updates; graphical appearance remains unverified.
- [x] Test #118, #122 and older undo reports with blocks, tiles, entities and collision across chunks, negative coordinates, undo/redo and save/reload. Golem covers sphere-brush undo with a chest across a chunk boundary and a live player near a negative-coordinate edit. Collision queries are checked before and after undo, redo and save/reload. The original #118 world and the original reports remain unverified.
- [x] Test #116 and the rotate/flip reports on all three axes with large selections and negative offsets. Golem checks four rotations and paired flips on each axis over 1,054 blocks at negative coordinates, including a directional stair, an inventory tile and undo/redo. A separate test covers excluded blocks. Vertical tile flips use the sum of both Y bounds. The original schematic remains unavailable.
- [x] Golem scenarios cover `history-depth`, cut/paste with a chest inventory, multi-step undo/redo and world unload. A new edit clears redo history, while replaying a redo preserves remaining redo entries. Unloading removes that world's selection and undo entries, preserves another world's history and retains the independent clipboard.

## M3 — Compatibility and automated checks

- [x] `c875c955` adds PHP 8.4 CI, PHPStan `max` and regression tests using a pinned Axolotl-PM source revision. Equivalent commands passed locally. The GitHub Actions workflow has yet to run.
- [x] `3b2290a5` uses bundled block-state metadata when offline and reports missing bundled files clearly. The regression test detected a zero version before the fix.
- [x] A clean local clone initialized the pinned data submodule and passed DevTools folder validation and PHAR build. Axolotl-PM 5.53.0 ran the PHAR with bundled data and with a failed loopback download. Manifest tests cover exact and fallback versions and reject malformed metadata. No Bedrock client was connected.
- [x] Validate client-facing protocol behavior using BedrockEngineeringSuite in place of a graphical client. Direct network checks, a real WaterdogPE transfer and an outgoing packet-handler probe passed. CI checks command help, keys, placeholders, formatting codes and command tokens in all 16 translations. See [protocol validation](NETWORK-VALIDATION.md) for the visual and KaraiAntiCheat limitations.

## M4 — Commands, patterns and usability

- [x] `a791dada` removes the extra zero endpoint from weighted random selection so a 0% pattern cannot be selected. A regression test covers this case.
- [x] `//iteminfo`, geometric brushes, axis aliases and command completion are present on `main`. These were compared with #30, #115, #128 and related protocol changes.
- [x] #71 and #123 have a filtering option through checkblock. `//brush expand`, `//brush expand-down`, `//brush smooth-top` and `//brush smooth-bottom` implement bounded face operations. See the [behavior and tests](REPAIR-AND-BRUSH-DESIGN.md).
- [x] `//copy --exclude <block>` omits matching blocks and their tiles. A Golem scenario verifies paste, undo and redo. The flag cannot be combined with `--remove`.
- [x] `//size` shows the world and selection bounds for #20 and #55. `//size --count` scans the selection on demand; `//count` also provides a block breakdown.

## M5 — Selections and performance

- [x] `//chunk` selects the current chunk through the full world height. `//chunk --selection` expands the selection bounds to whole chunks. Tests cover negative coordinates and the selection command.
- [x] Evaluated Iridia's chunk commands and documented the [selection contracts](SELECTION-DESIGN.md). Polygon support was subsequently added in M9. Convex and multiple-region modes remain proposals because bounds-only editing could modify unselected blocks.
- [x] The [traversal benchmark](SELECTION-PERFORMANCE.md) checks counts and simulated tile positions. A disposable-world comparison measures set, copy, paste and undo with a real chest for the current loop and an adapted historical vector loop. The single-run samples show no consistent end-to-end gain. The original fork's separate lookup changes were not isolated.

## M6 — Features requiring design

- [x] `//biome <id>` implements #84, #119 and #141 for registered biome IDs. History stores changed positions and their previous biome, including Y. Undo/redo use full chunk updates for biome changes. A disposable-server test checks vertical and chunk boundaries, adjacent data, a chest inventory, and save/reload.
- [x] #24 and #93 request `//fix`. The [repair design](REPAIR-AND-BRUSH-DESIGN.md) records why automatic inference is unsafe and specifies explicit mappings and a dry run for any future command.
- [x] #101 is addressed by the versioned [plugin API](PLUGIN-API.md). It validates loaded worlds and bounds, reports completion on the server thread, and releases temporary history. Per-operation cancellation and rollback are unavailable in version 1.

## M7 — Reports and integrations needing evidence

- [x] Review available evidence for #126, #130 and #133 and test the available environments. The original logs and versions remain unavailable. WaterdogPE was reproduced and fixed, the outgoing handler was tested, and Axolotl-PM command lists were checked. The original KaraiAntiCheat and #133 environments remain unverified. See [protocol validation](NETWORK-VALIDATION.md).
- [x] [Diagnostic evidence requirements](DIAGNOSTICS.md) record missing evidence and reproduction conditions for incomplete reports. Unverified reports remain unverified.
- [x] The [optional export design](DIAGNOSTICS.md) specifies an operator preview, an explicit local save and a data allowlist. EasyEdit has no automatic crash-report upload.

## Fork decisions

| Source | Decision |
|---|---|
| [axolotl-plugin-orphanage/EasyEdit](https://github.com/axolotl-plugin-orphanage/EasyEdit) | Highest priority. `63dc5bd` ports to 5.45 and adds Composer, PHPStan and CI. `main` already targets 5.53 and PHPStan `max`; the new CI pins the server source. `9e3b1fa` fixes shutdown, `9c910a0` fixes its static analysis warning, and `075ede1` merges the fix through [PR #1](https://github.com/axolotl-plugin-orphanage/EasyEdit/pull/1). Both behavior and analysis fixes are in `6fb8908f`. |
| [xEditedNewt/EasyEdit](https://github.com/xEditedNewt/EasyEdit) | `c4fd43f` and `e58009a` were adapted in `30402faa` and `77a99bc8`. Equivalent packet and fallback handling is already present. |
| [Iridia-Bedrock/FastAsyncWorldEdit](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit) | Parts of `8c5fd64` were adapted in `2944c07d` and `5ae51403`. [PR #1](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/1), [#2](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/2) and [#3](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/3) belong to M5. [#4](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/4) needs benchmarking. Keep the EasyEdit name and translations. |
| [Pikotyan484/EasyEdit](https://github.com/Pikotyan484/EasyEdit) | [PR #1](https://github.com/Pikotyan484/EasyEdit/pull/1), [#2](https://github.com/Pikotyan484/EasyEdit/pull/2) and [#3](https://github.com/Pikotyan484/EasyEdit/pull/3) update packet APIs and add Composer. `main` uses the current API and retains its own validation tools. |
| [DerCooleVonDem/EasyEdit](https://github.com/DerCooleVonDem/EasyEdit) | Geometric brushes are already on `main` and in upstream [#128](https://github.com/platz1de/EasyEdit/pull/128). |
| [NhanAZ-Contributions/EasyEdit](https://github.com/NhanAZ-Contributions/EasyEdit) | Axis aliases and Vietnamese translations are already integrated. |
| [SkyLake-git/EasyEdit](https://github.com/SkyLake-git/EasyEdit) | PHP 8.4, axis aliases and Bedrock updates were compared with `main`. |
| [matsuyuki1231/EasyEdit](https://github.com/matsuyuki1231/EasyEdit) | `main` has equivalent replacements for `PacketSerializerContext` and older command suggestions. |
| [altayofficial/EasyEdit](https://github.com/altayofficial/EasyEdit) | Altay support targets a separate platform and is outside the current scope. |
| [PIXRA-Network/EasyEdit-NG](https://github.com/PIXRA-Network/EasyEdit-NG) | The NetherGames shim does not apply to the Axolotl-PM API. |
| [Silentmussle913/EasyEdit-SRBWFork](https://github.com/Silentmussle913/EasyEdit-SRBWFork) | Older packet APIs and fixed IDs are superseded by the current API and the worker changes in M1. |

## Validation

Set `AXOLOTL_PM_DIR` to an Axolotl-PM 5.53.0 checkout with Composer dependencies installed. Run PHPStan with `php "$AXOLOTL_PM_DIR/vendor/bin/phpstan.phar" analyse -c phpstan.neon` and run the CLI tests in `tests/`. The `quality.yml` workflow runs these tests on PHP 8.4. Run `tests/fixtures/ChunkPersistenceProbe` only on a disposable server and world because it edits a block and shuts down the server.

Local validation used PHP 8.4.28 and Axolotl-PM 5.53.0. PHPStan `max` reported no errors. PHP syntax checks and 15 CLI regression tests passed, including translation checks for eight languages. DevTools 4.3.0 checked the project structure and built the PHAR. Sixteen Golem scenarios passed together, the permission scenario passed separately, and the shutdown-during-edit probe passed. The servers exited with code 0. The locale set later expanded to 16 languages. See [local verification](TESTING.md) for scope and instructions.

The [protocol validation](NETWORK-VALIDATION.md) records the substitute client tests and their limits. Original issue worlds and logs, graphical rendering and the reported anti-cheat environment remain external evidence. Polygon selection is implemented. Convex and multiple-region selections remain proposals under the [selection contracts](SELECTION-DESIGN.md).

## BuilderTools replacement roadmap

### Goal and reference

Make EasyEdit a practical replacement for BuilderTools on Axolotl-PM 5.53.0 and PHP 8.4. Keep PHPStan at `max`. Existing EasyEdit commands, permissions, data and plugin API must continue to work. Provide equivalent workflows for the registered BuilderTools commands, with explicit migration guidance where behavior or formats differ.

The primary reference is [BuilderTools 2.0.0](https://github.com/CzechPMDevs/BuilderTools/tree/1f950f8428c7762a2e76c43629b30d3e17dd8141), commit `1f950f8` from June 9, 2023. The default [1.4.0 branch](https://github.com/CzechPMDevs/BuilderTools/tree/b7b3f247c8cb8c5bb5bdda9d4f000a5c000d854d) targets PocketMine 4. Its world fixer is a separate legacy migration concern. The [2.0 command registration](https://github.com/CzechPMDevs/BuilderTools/blob/1f950f8428c7762a2e76c43629b30d3e17dd8141/src/czechpmdevs/buildertools/BuilderTools.php) defines the primary command scope. The branch declares `2.0.0-beta1` and targets PocketMine 5.0, so its source is a behavior reference rather than an Axolotl-PM compatibility guarantee.

### Coverage and acceptance

The [migration guide](BUILDERTOOLS-MIGRATION.md) maps the reference commands and aliases to their EasyEdit owners, with syntax differences, permission requirements and examples. Compatibility aliases are opt-in where names overlap. The guide also records the reference runtime failure and unsupported native data.

### M8. Establish the compatibility contract

- [x] Record registered commands, aliases, permissions, defaults, limits and error behavior from the pinned BuilderTools source. Separate 1.4-only behavior from the 2.0 scope.
- [x] Build a command mapping with each entry marked equivalent, adapted or missing. Include examples for operators migrating existing workflows.
- [x] Define an opt-in compatibility mode for BuilderTools aliases and permission mapping. Never grant access merely because a legacy permission exists. Document command conflicts and precedence.
- [x] Capture reference behavior on a disposable PocketMine 5 environment where the branch runs. Record any environment failures and use source evidence for behavior that cannot be executed.

The [migration guide](BUILDERTOOLS-MIGRATION.md) records the pinned reference, command mapping and runtime probe. The unmodified reference fails during item registration on the tested server. A disposable compatibility adjustment allowed help registration to be checked.

**Exit criteria** Every registered command has an owner, a planned behavior and a test or a documented reason it cannot be matched.

### M9. Selection and mask foundation

- [x] Add cuboid, extend and polygon selection modes with explicit session state and targeted position commands.
- [x] Define polygon vertices in X/Z, inclusive height bounds, boundary rules, limits and rejection of invalid shapes. Support concave polygons and negative coordinates.
- [x] Extend selection serialization, outlines and editing traversal to preserve exact membership. Commands without defined polygon semantics must reject it before writing.
- [x] Add a session mask with inspect, set and clear. Combine it predictably with command filters, copy exclusion and paste modes. Reset it on session disposal.
- [x] Test overlapping boundaries, chunk edges, empty selections, mask inversion, copy holes, transforms, tiles, undo and redo.

The [selection design](SELECTION-DESIGN.md) describes the supported polygon operations. The [polygon and mask scenario](../tests/golem/polygon-mask.jsonl), [clipboard transforms](../tests/golem/clipboard-transforms.jsonl) and [edit history](../tests/golem/edit-history.jsonl) passed on a disposable server. Convex and multiple-region selections remain outside this release.

**Exit criteria** Polygon edits never modify cells outside the selection. Masks cannot silently widen an edit. Existing cuboid scenarios still pass.

### M10. Command and brush compatibility

- [x] Add targeted positions, clipboard clearing, biome discovery and help aliases. Map `//outline` and `//hset` to the correct hollow operation.
- [x] Adapt `//draw` to existing brushes, including shape, radius, off and falling behavior. Preserve existing brush commands and permission checks.
- [x] Add selection-based draining while retaining the existing bounded connected drain. Test water and lava, disconnected regions and undo.
- [x] Add inventory clearing and held-item inspection only where equivalent behavior is missing. Require dedicated permissions for destructive utilities.
- [x] Test aliases, command completion, permission denial and command conflicts through the Bedrock network client.

The [network checks](NETWORK-VALIDATION.md#buildertools-compatibility-checks) cover command delivery, operator and guest permissions, and shared versus namespaced labels. The [completion regression](../tests/command-completion.php) also checks protocol serialization. [Selection draining](../tests/golem/selection-drain.jsonl) passed with disconnected water and lava, undo and redo. Graphical brush interaction remains unverified.

**Exit criteria** Common BuilderTools command sequences work in compatibility mode with documented differences and no loss of existing EasyEdit behavior.

### M11. Generation tools

- [x] Add `//tree` for oak, birch, jungle and spruce using supported server APIs. Record changes in history and handle placement failures.
- [x] Specify island geometry and decoration density, bounds, random seeds and replacement rules before implementing `//island` and `//decoration`.
- [x] Reuse the edit worker and cancellation paths where applicable. Enforce limits before allocating or changing blocks.
- [x] Test deterministic samples, negative chunk boundaries, protected tiles, cancellation and undo/redo.

The [generation guide](GENERATION-TOOLS.md) defines the bounds and replacement rules. [Tree and decoration tests](../tests/golem/generation-tools.jsonl), [seeded island tests](../tests/golem/island-seed.jsonl) and [pyramid tests](../tests/golem/pyramid.jsonl) passed. The shared worker's [partial cancellation test](../tests/golem/partial-cancel.jsonl) verifies recovery through undo.

**Exit criteria** Generation produces bounded edits with predictable results and recoverable history.

### M12. Schematic migration

- [x] Add named schematic discovery and loading with a clear ownership and memory policy. Support selection-based creation and named paste through the existing clipboard and task paths.
- [x] Verify MCEdit, Sponge and MCStructure imports with fixtures covering orientation, block entities, air and version fallbacks. Document which formats can be written.
- [x] Evaluate `.btschematics` import as a separate migration tool. The reference uses PHP serialization, so do not deserialize untrusted files. Prefer a constrained converter with explicit trust boundaries and size limits.
- [x] Reject traversal outside the schematic directory and handle malformed or oversized input without changing the world.

The [format fixtures](../tests/golem/schematic-formats.jsonl) cover air, a directional block, a chest inventory, dotted names, invalid IDs and oversized files. The [migration guide](BUILDERTOOLS-MIGRATION.md#schematic-and-world-data) records supported writes and the decision to reject native PHP-serialized files. No native converter is included.

**Exit criteria** Operators can migrate supported files and reproduce named paste workflows. Any unsupported native file or data loss is reported before import.

### M13. Legacy operations and migration

- [x] Review the 1.4 world fixer against the existing [repair design](REPAIR-AND-BRUSH-DESIGN.md). Define explicit source and destination mappings, dry-run counts, backups and tile handling before offering a repair command.
- [x] If a safe world-wide repair cannot be supported, provide a documented offline migration procedure and state the remaining limitation. Do not infer original Java block states from placed blocks.
- [x] Document permission, configuration, command and schematic migration. Explain how to disable BuilderTools before enabling overlapping aliases.
- [x] Verify uninstall and restart behavior, session cleanup and recovery of partial edits on a disposable world.

The [migration guide](BUILDERTOOLS-MIGRATION.md) describes the offline procedure and backup requirements. The [restart scenarios](../tests/golem/restart-prepare.jsonl) were run across server restarts with EasyEdit removed and reinstalled. World-wide repair remains an offline operation.

**Exit criteria** A server operator can follow the migration guide and identify any unsupported legacy operation before switching plugins.

### M14. Release validation

- [x] Run PHP 8.4 syntax checks, PHPStan `max`, CLI regressions, DevTools validation and a clean PHAR build on the pinned Axolotl-PM target.
- [x] Add Golem scenarios for each new behavior and BedrockEngineeringSuite network checks for command delivery, permissions and block updates. Follow [protocol validation](NETWORK-VALIDATION.md) for test limits.
- [x] Compare equivalent workloads on the same server and world. Record elapsed time, tick impact, memory, block counts and undo correctness before making performance claims.
- [x] Review all coverage rows, documentation and migration examples. Keep any unresolved difference visible in the release notes.

PHP 8.4 syntax, PHPStan `max`, CLI regressions, DevTools PHAR build and the Golem scenarios passed on Axolotl-PM 5.53.0. [Selection performance](SELECTION-PERFORMANCE.md) records the measured workloads and undo checks. The benchmark compares EasyEdit selection types, since the unmodified BuilderTools reference could not run on the tested server. Bedrock network tests verified command delivery and block updates. Native BuilderTools schematics, world-wide repair and graphical interaction remain limitations.

**Exit criteria** Primary 2.0 workflows have validation evidence or a documented limitation. Review the migration guide before adopting the plugin. Legacy 1.4 coverage is documented separately.
