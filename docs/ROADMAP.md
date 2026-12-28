# EasyEdit roadmap

## Scope

Target Axolotl-PM 5.53.0, PHP 8.4 and PHPStan `max`. Validation uses [server revision 6f76778a](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9). The [migration guide](MIGRATION.md) defines the BuilderTools 2.0 reference and the limits of replacement.

## Completed milestones

The milestone IDs remain stable so the [upstream triage](#upstream-triage-snapshot) can be read alongside the decisions. The [development guide](DEVELOPMENT.md) contains the test procedures, measured results and their limits.

| Milestone | Outcome |
| --- | --- |
| M1 | Handle shutdown and cancellation, preserve partial history and separate worker serializer registration. |
| M2 | Verify chunk persistence, tile and entity handling, clipboard transforms and undo across chunk boundaries. |
| M3 | Pin the server target, validate PHP 8.4 and PHPStan, build the PHAR and test network command delivery. |
| M4 | Add command completion, item inspection, geometric brushes, filtering and bounded face brushes. |
| M5 | Add chunk selection and compare traversal workloads. The measured end-to-end samples showed no consistent gain. |
| M6 | Add biome history and the versioned [plugin API](PLUGIN-API.md). Keep automatic world repair outside the supported scope. |
| M7 | Reproduce the WaterdogPE failure and check outgoing packets and command lists. Original report environments remain unverified. |
| M8 | Map BuilderTools commands and permissions against the pinned reference. |
| M9 | Add polygon selection, targeted positions and session masks. Reject unsupported polygon operations. |
| M10 | Add opt-in BuilderTools aliases, selection draining and inventory utilities. Check operator and guest permissions over the network. |
| M11 | Add bounded tree, island, decoration and pyramid generation with history. |
| M12 | Support named schematics and validate supported import formats. Reject native PHP-serialized BuilderTools files. |
| M13 | Document migration and offline repair limits. Verify restart and session cleanup. |
| M14 | Run static, CLI, build, disposable-server and network checks. |

## Remaining limits

- Graphical client rendering and the original KaraiAntiCheat environment remain unverified. The network tests cover packet delivery and the tested proxy version.
- Original issue worlds, versions and logs are still needed to confirm the reported environments.
- Convex and multiple-region selections are proposals. A convex mode needs bounded vertices and explicit face inclusion. Multiple regions need deduplication before counting, copying, writing and recording undo. Both need tests across negative coordinates and chunk boundaries.
- Native BuilderTools schematic conversion and automatic world-wide repair are unsupported. See [migration](MIGRATION.md#schematic-and-world-data) for safe handling.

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

The fork audit covered 11 forks, 30 branches and 1,493 accessible commits on December 28, 2026. Shared history was inventoried with Git and code review focused on 60 differing commits. These decisions describe the audit snapshot.

## Upstream triage snapshot

The table preserves the December 27, 2026 issue and PR states and the decisions made during that audit. The milestones above record subsequent implementation and validation.

<details>
<summary>Show the upstream issue and PR audit</summary>

| Item | State | Summary | Milestone and action |
|---|---|---|---|
| [#1](https://github.com/platz1de/EasyEdit/issues/1) | Closed | Paste failed with a getChunk argument type error on an older API. | M2 · Test editing, history and recovery in a disposable world. |
| [#2](https://github.com/platz1de/EasyEdit/issues/2) | Closed | Undo prevented later commands from running, with an ItemFactory error in the log. | M2 · Test editing, history and recovery in a disposable world. |
| [#3](https://github.com/platz1de/EasyEdit/issues/3) | Closed | Undo reported success without changing the world, including on the dev build at the time. | M2 · Test editing, history and recovery in a disposable world. |
| [#5](https://github.com/platz1de/EasyEdit/issues/5) | Closed | Requested hset, cube and hcube. | M4 · Compare current command syntax, block data and behavior. |
| [#6](https://github.com/platz1de/EasyEdit/issues/6) | Closed | Requested percentage weights and structure rotation. | M4 · Compare current command syntax, block data and behavior. |
| [#7](https://github.com/platz1de/EasyEdit/issues/7) | Closed | Asked about ExtendedBlocks on API 3. The maintainer had ended support for that API. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#8](https://github.com/platz1de/EasyEdit/issues/8) | Closed | A world unloaded by AutoDisableWorlds caused a Position error. | M2 · Test editing, history and recovery in a disposable world. |
| [#9](https://github.com/platz1de/EasyEdit/pull/9) | Merged | PR to check data before the EditThread waits. | M1 · The older wait-loop change was reviewed. Shutdown was fixed in 6fb8908f. |
| [#10](https://github.com/platz1de/EasyEdit/issues/10) | Closed | Unclear request for an entity cleanup command. | M7 · The scope is unclear or outside the current target. |
| [#11](https://github.com/platz1de/EasyEdit/issues/11) | Closed | Tile and chest data was reportedly lost intermittently when setting blocks in a chunk. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#12](https://github.com/platz1de/EasyEdit/issues/12) | Closed | Requested separate translation files. | M3 · Compare translation keys and current locale content. |
| [#13](https://github.com/platz1de/EasyEdit/issues/13) | Closed | Requested a builder wand that expands across connected block faces. | M4 · Compare existing brushes and patterns before extending them. |
| [#16](https://github.com/platz1de/EasyEdit/pull/16) | Merged | PR adding a Japanese translation. | M3 · Compare translation keys and current locale content. |
| [#17](https://github.com/platz1de/EasyEdit/issues/17) | Closed | Sponge schematic import lacked a palette or contained unknown blocks. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#18](https://github.com/platz1de/EasyEdit/issues/18) | Closed | PM4 failed to load conversion data and log the exception. The maintainer referred the reporter to dev. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#19](https://github.com/platz1de/EasyEdit/issues/19) | Closed | Display issue possibly unrelated to EasyEdit. | M7 · The scope is unclear or outside the current target. |
| [#20](https://github.com/platz1de/EasyEdit/issues/20) | Open | Requested blockinfo popups, world and biome names, and selection block counts. | M4 · `//size` shows world and bounds, with an optional `--count` scan. `//blockinfo` shows the world and biome at the targeted block. |
| [#21](https://github.com/platz1de/EasyEdit/issues/21) | Closed | Version 2 failed to create the schematics directory at startup. | M1 · Main creates the directory recursively and checks it again. The mkdir error has not been reproduced. |
| [#22](https://github.com/platz1de/EasyEdit/issues/22) | Closed | An unloaded chunk caused an edit-thread error. The reporter wanted plugin errors isolated. | M2 · Test editing, history and recovery in a disposable world. |
| [#23](https://github.com/platz1de/EasyEdit/issues/23) | Closed | An ordinary wooden axe triggered the wand in creative mode. The maintainer described this as intended. | M4 · Compare current commands and user interface behavior. |
| [#24](https://github.com/platz1de/EasyEdit/issues/24) | Open | Requested a fix command for blocks imported from Java Edition. | M6 · Defer `//fix` until block repair rules and conversion data are defined. |
| [#25](https://github.com/platz1de/EasyEdit/issues/25) | Closed | Requested PM5 support before the API was released. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#26](https://github.com/platz1de/EasyEdit/issues/26) | Closed | Smoothing accessed a missing key at index -1. | M2 · Test editing, history and recovery in a disposable world. |
| [#27](https://github.com/platz1de/EasyEdit/issues/27) | Closed | Replacing chests, barrels and spawners did not remove old tiles. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#28](https://github.com/platz1de/EasyEdit/issues/28) | Closed | A fork passed an array to putInt. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#29](https://github.com/platz1de/EasyEdit/pull/29) | Merged | PR adding a Vietnamese translation. | M3 · Compare translation keys and current locale content. |
| [#30](https://github.com/platz1de/EasyEdit/issues/30) | Open | Requested item IDs and durability in iteminfo. | M4 · Iteminfo is present on main. Maximum durability was outside PR #115’s scope. |
| [#31](https://github.com/platz1de/EasyEdit/issues/31) | Closed | Negative subchunk Y was outside the valid range. | M2 · Test editing, history and recovery in a disposable world. |
| [#32](https://github.com/platz1de/EasyEdit/issues/32) | Closed | Percentage weights in patterns did not behave as expected. | M4 · Commit a791dada fixes selection of a 0% pattern. A regression test covers it. |
| [#33](https://github.com/platz1de/EasyEdit/issues/33) | Closed | Requested PM 4.10. The maintainer confirmed compatibility at the time. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#34](https://github.com/platz1de/EasyEdit/issues/34) | Closed | Confusion between `//fill` and `//set` in a selection. | M4 · Compare current command syntax, block data and behavior. |
| [#35](https://github.com/platz1de/EasyEdit/issues/35) | Closed | Asked for paid customization. The maintainer declined. | M7 · The scope is unclear or outside the current target. |
| [#36](https://github.com/platz1de/EasyEdit/issues/36) | Closed | Asked where a variable was defined in ExtendBlockFaceTask. | M7 · The scope is unclear or outside the current target. |
| [#37](https://github.com/platz1de/EasyEdit/issues/37) | Closed | Replacing leaves by an old ID failed because of the persistent state. | M4 · Compare current command syntax, block data and behavior. |
| [#38](https://github.com/platz1de/EasyEdit/issues/38) | Closed | The wand could not set pos2 through interaction. A PM5 fix was expected. | M4 · Compare current commands and user interface behavior. |
| [#39](https://github.com/platz1de/EasyEdit/issues/39) | Closed | `Server::broadcastPackets` was no longer available in a newer API. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#40](https://github.com/platz1de/EasyEdit/issues/40) | Closed | Copy did not create a clipboard on a PM5 beta. The reporter confirmed the fix. | M2 · Test editing, history and recovery in a disposable world. |
| [#41](https://github.com/platz1de/EasyEdit/issues/41) | Closed | A large height passed to the up command exceeded world bounds and caused a crash. | M2 · Test editing, history and recovery in a disposable world. |
| [#42](https://github.com/platz1de/EasyEdit/pull/42) | Merged | PR adding an Indonesian translation. | M3 · Compare translation keys and current locale content. |
| [#43](https://github.com/platz1de/EasyEdit/issues/43) | Closed | The EditThread constructor expected ThreadedLogger but received MainLogger. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#44](https://github.com/platz1de/EasyEdit/issues/44) | Closed | Replace read an uninitialized `HeightMapCache::ignore`. | M2 · Test editing, history and recovery in a disposable world. |
| [#45](https://github.com/platz1de/EasyEdit/issues/45) | Closed | Brush and set displayed incorrect blocks until reconnecting. A registry mismatch was suspected. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#46](https://github.com/platz1de/EasyEdit/pull/46) | Merged | PR adding a Russian translation. | M3 · Compare translation keys and current locale content. |
| [#47](https://github.com/platz1de/EasyEdit/issues/47) | Closed | Loading a large schematic exhausted a buffer near 131,000 blocks. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#48](https://github.com/platz1de/EasyEdit/issues/48) | Closed | Cut and undo stopped working without a useful log, and the server became unresponsive. | M2 · Test editing, history and recovery in a disposable world. |
| [#49](https://github.com/platz1de/EasyEdit/issues/49) | Closed | Custom blocks displayed incorrectly after copying. The maintainer linked a fix. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#50](https://github.com/platz1de/EasyEdit/issues/50) | Closed | Loading a schematic exhausted a buffer. Duplicate of #47. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#51](https://github.com/platz1de/EasyEdit/issues/51) | Closed | Requested a command to clear a selection. | M4 · Compare current commands and user interface behavior. |
| [#52](https://github.com/platz1de/EasyEdit/pull/52) | Closed, unmerged | Russian translation PR closed because the translation was already on dev. | M3 · Compare translation keys and current locale content. |
| [#53](https://github.com/platz1de/EasyEdit/issues/53) | Closed | Requested brush replace. The maintainer explained how to use checkblock patterns. | M4 · Compare existing brushes and patterns before extending them. |
| [#54](https://github.com/platz1de/EasyEdit/pull/54) | Merged | PR adding a Spanish translation. | M3 · Compare translation keys and current locale content. |
| [#55](https://github.com/platz1de/EasyEdit/issues/55) | Closed | Requested an automatic block count after selecting two positions, related to #20. | M4 · `//size --count` provides an opt-in count without scanning after every selection. |
| [#56](https://github.com/platz1de/EasyEdit/issues/56) | Closed | HeightMapCache::$ignore was uninitialized. Duplicate of #44. | M2 · Test editing, history and recovery in a disposable world. |
| [#57](https://github.com/platz1de/EasyEdit/issues/57) | Closed | Rotate failed at several angles. The text lacked details. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#58](https://github.com/platz1de/EasyEdit/issues/58) | Closed | Crash involving an uninitialized HeightMapCache. The maintainer linked it to #44. | M2 · Test editing, history and recovery in a disposable world. |
| [#59](https://github.com/platz1de/EasyEdit/issues/59) | Closed | Loadschematic did not work. The report closed without a response. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#60](https://github.com/platz1de/EasyEdit/issues/60) | Closed | An unknown block tag caused UnsupportedBlockStateException. | M4 · Compare current command syntax, block data and behavior. |
| [#61](https://github.com/platz1de/EasyEdit/issues/61) | Closed | A large schematic exhausted a buffer. The maintainer marked it as a duplicate of #47. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#62](https://github.com/platz1de/EasyEdit/issues/62) | Closed | The report concerned overlay, but the log showed an uninitialized HeightMapCache. | M2 · Test editing, history and recovery in a disposable world. |
| [#63](https://github.com/platz1de/EasyEdit/issues/63) | Closed | An invalid tag caused a crash. Duplicate of #60. | M4 · Compare current command syntax, block data and behavior. |
| [#64](https://github.com/platz1de/EasyEdit/issues/64) | Closed | Requested Customies custom-block support. Duplicate of #49. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#65](https://github.com/platz1de/EasyEdit/issues/65) | Closed | Replacing a single block caused a HeightMapCache error. Duplicate of #44. | M2 · Test editing, history and recovery in a disposable world. |
| [#66](https://github.com/platz1de/EasyEdit/issues/66) | Closed | PM 5.3 failed to upgrade a block state with a missing color. Restarting did not help the reporter. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#67](https://github.com/platz1de/EasyEdit/issues/67) | Closed | The reporter thought undo skipped too many steps. The maintainer explained that copy does not enter history. | M2 · Test editing, history and recovery in a disposable world. |
| [#68](https://github.com/platz1de/EasyEdit/issues/68) | Closed | Stacking south accessed an unloaded chunk. The maintainer linked a fix. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#69](https://github.com/platz1de/EasyEdit/issues/69) | Closed | A large schematic exhausted a buffer. The maintainer linked commit 30756c0. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#70](https://github.com/platz1de/EasyEdit/issues/70) | Closed | Rotate failed. The maintainer linked commit d02199e and the dev branch. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#71](https://github.com/platz1de/EasyEdit/issues/71) | Open | Requested brush expand, replace and smoothing on top or bottom faces. | M4 · Checkblock covers replace filtering. Bounded top and bottom expansion is implemented and tested. Face smoothing remains a design proposal. |
| [#72](https://github.com/platz1de/EasyEdit/issues/72) | Closed | Suggested replacing the internal DiskResourceProvider with fopen. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#73](https://github.com/platz1de/EasyEdit/issues/73) | Closed | Requested skipping air during paste. The maintainer explained paste modes. | M4 · Compare current command syntax, block data and behavior. |
| [#74](https://github.com/platz1de/EasyEdit/issues/74) | Closed | Flip accessed an unloaded chunk. The maintainer linked commit d02199e. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#75](https://github.com/platz1de/EasyEdit/issues/75) | Closed | Naturalize brush behaved differently at edges. The maintainer suggested a cylindrical brush. | M4 · Compare existing brushes and patterns before extending them. |
| [#76](https://github.com/platz1de/EasyEdit/issues/76) | Closed | getResourcePath conflicted with the PluginBase signature. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#77](https://github.com/platz1de/EasyEdit/issues/77) | Closed | Unknown block tag 10306. The log was incomplete, and the reporter later said it was fixed. | M4 · Compare current command syntax, block data and behavior. |
| [#78](https://github.com/platz1de/EasyEdit/issues/78) | Closed | Replacing non-persistent leaves did not match. The maintainer suggested using tags or states. | M4 · Compare current command syntax, block data and behavior. |
| [#79](https://github.com/platz1de/EasyEdit/issues/79) | Closed | Flip iterated a closed generator. The changes were split and later combined under #82. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#80](https://github.com/platz1de/EasyEdit/issues/80) | Closed | A PM fork changed createBlockUpdatePackets. The fork was unsupported. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#81](https://github.com/platz1de/EasyEdit/issues/81) | Closed | Requested brush masks or filters. Checkblock patterns covered part of the request. | M4 · Compare existing brushes and patterns before extending them. |
| [#82](https://github.com/platz1de/EasyEdit/issues/82) | Closed | Rotate and flip returned zero or failed on a closed generator for large selections. PR #91 is related. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#83](https://github.com/platz1de/EasyEdit/issues/83) | Open | Requested skipping selected block types during copy. Merge only skips air during paste. | M4 · Implemented `//copy --exclude <block>`. Golem verified paste, undo and redo. |
| [#84](https://github.com/platz1de/EasyEdit/issues/84) | Open | Requested biome editing. | M6 · `//biome <id>` supports registered biome IDs with history and save/reload tests. |
| [#85](https://github.com/platz1de/EasyEdit/issues/85) | Closed | Merge reportedly turned leaves into air. The report lacked confirmation. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#86](https://github.com/platz1de/EasyEdit/issues/86) | Closed | CopyTask returned a float where an int was declared. | M2 · Test editing, history and recovery in a disposable world. |
| [#87](https://github.com/platz1de/EasyEdit/issues/87) | Closed | Asked how to use the held block for set. The maintainer said it was supported. | M4 · Compare current command syntax, block data and behavior. |
| [#88](https://github.com/platz1de/EasyEdit/issues/88) | Closed | Large structures failed to rotate. Duplicate of #82. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#89](https://github.com/platz1de/EasyEdit/issues/89) | Closed | Saving slabs failed on the top_slot_bit state after the 1.20.30 metadata change. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#90](https://github.com/platz1de/EasyEdit/pull/90) | Closed, unmerged | Rotate/flip PR closed. The maintainer requested the dev branch and use of Tab. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#91](https://github.com/platz1de/EasyEdit/pull/91) | Merged | PR fixing rotate/flip for #82, merged into dev. | M2 · The rotate/flip fix was merged upstream. Add tests for axes and large selections. |
| [#92](https://github.com/platz1de/EasyEdit/issues/92) | Closed | Rotation of a large region failed. Duplicate of #82. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#93](https://github.com/platz1de/EasyEdit/issues/93) | Closed | Requested Java/Bedrock block fixes. Duplicate of #24. | M4 · Compare current command syntax, block data and behavior. |
| [#94](https://github.com/platz1de/EasyEdit/issues/94) | Closed | Crash while staff were building. The report mainly contained images. | M2 · Test editing, history and recovery in a disposable world. |
| [#95](https://github.com/platz1de/EasyEdit/issues/95) | Closed | Requested mcstructure format support. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#96](https://github.com/platz1de/EasyEdit/issues/96) | Closed | Large-region rotation failed. Duplicate of #82. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#97](https://github.com/platz1de/EasyEdit/issues/97) | Closed | Brush produced only sand because of extra spaces in the pattern. | M4 · Compare existing brushes and patterns before extending them. |
| [#98](https://github.com/platz1de/EasyEdit/issues/98) | Closed | Asked how to create a flat surface with fill. The maintainer suggested set. | M4 · Compare current command syntax, block data and behavior. |
| [#99](https://github.com/platz1de/EasyEdit/issues/99) | Closed | Asked how to create a schematic. The maintainer suggested saving to Sponge .schem. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#100](https://github.com/platz1de/EasyEdit/issues/100) | Closed | Schematic NBT encountered an unimplemented AbstractListTag. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#101](https://github.com/platz1de/EasyEdit/issues/101) | Open | Requested a simple API for other plugins to place blocks. | M6 · Implemented version 1 of the trusted server-thread cuboid API. See [plugin API](PLUGIN-API.md) for lifecycle and cancellation limitations. |
| [#102](https://github.com/platz1de/EasyEdit/issues/102) | Closed | Invalid argument crash on join. The maintainer linked commit 7a213a3 as a duplicate fix. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#103](https://github.com/platz1de/EasyEdit/pull/103) | Closed, unmerged | PR to block PM forks was closed without merging. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#104](https://github.com/platz1de/EasyEdit/issues/104) | Closed | Requested a rotate/flip fix. Duplicate of #82. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#105](https://github.com/platz1de/EasyEdit/issues/105) | Closed | `ChunkSerializer::getSubChunkCount` changed its argument count. The maintainer linked f122535. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#106](https://github.com/platz1de/EasyEdit/pull/106) | Closed, unmerged | LoaderManager PR closed. The maintainer fixed the issue differently in f122535. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#107](https://github.com/platz1de/EasyEdit/pull/107) | Closed, unmerged | A dev PR used the wrong base and reported the removal of PacketSerializerContext. | M3 · The PR was closed for using the wrong base. #108 removed PacketSerializerContext. |
| [#108](https://github.com/platz1de/EasyEdit/pull/108) | Merged | PR removing PacketSerializerContext, merged into dev. | M3 · Main uses the current encoder. Check packets with the compatibility probe. |
| [#109](https://github.com/platz1de/EasyEdit/issues/109) | Closed | Missing class or PacketSerializerContext error. The maintainer recommended v3.1.0. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#110](https://github.com/platz1de/EasyEdit/issues/110) | Closed | The wand repeatedly triggered a PacketSerializerContext error. The maintainer recommended v3.1.0. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#111](https://github.com/platz1de/EasyEdit/issues/111) | Closed | Shapes smaller than about 32 blocks generated incorrectly. The reporter confirmed v3.1.0 worked. | M4 · Compare current command syntax, block data and behavior. |
| [#112](https://github.com/platz1de/EasyEdit/issues/112) | Closed | Cut, flip and paste produced no structure. The reporter identified a vertical flip, as in #116. | M2 · Test copy, transformations and paste across chunk boundaries. |
| [#113](https://github.com/platz1de/EasyEdit/issues/113) | Closed | Requested an API update. Poggit release metadata had omitted the API version. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#114](https://github.com/platz1de/EasyEdit/pull/114) | Merged | PR adding history-depth to limit undo, with 0 disabling it and -1 allowing unlimited history. | M2 · Main has history-depth. Test its limits with undo and redo. |
| [#115](https://github.com/platz1de/EasyEdit/pull/115) | Merged | PR adding iteminfo with NBT and IDs, replacing the durability focus of #30. | M4 · Main has iteminfo and a test for item information. |
| [#116](https://github.com/platz1de/EasyEdit/issues/116) | Open | A Y-axis flip reported success without changing the structure. The report suggested axis aliases. | M2 · Test Y-axis flips with negative coordinates, directional blocks and tiles. Main contains offset logic. |
| [#117](https://github.com/platz1de/EasyEdit/issues/117) | Closed | A pasted schematic showed only half the structure. Evidence was incomplete. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#118](https://github.com/platz1de/EasyEdit/issues/118) | Open | Brush undo turned the area around a sphere into air in one world, risking data loss. | M2 · A disposable-world Golem test checks sphere brush undo and redo across a chunk boundary, including chest inventory. The original world and reported data loss remain unverified. |
| [#119](https://github.com/platz1de/EasyEdit/issues/119) | Open | Requested a `//biome` command. | M6 · Implemented `//biome <id>`, with vertical biome history and save/reload tests. |
| [#120](https://github.com/platz1de/EasyEdit/issues/120) | Closed | Saving .schem damaged slab and grass states. The maintainer linked a 1.21 data update. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#121](https://github.com/platz1de/EasyEdit/issues/121) | Closed | Using `/fill` outside a selection flooded the map. The reporter misunderstood the command. | M4 · Compare current command syntax, block data and behavior. |
| [#122](https://github.com/platz1de/EasyEdit/pull/122) | Merged | PR clearing collision-box cache when injecting chunks so entities move correctly. | M2 · Full chunks use `World::setChunk` and the injection path clears collision cache. See 2944c07d. |
| [#123](https://github.com/platz1de/EasyEdit/issues/123) | Closed | Requested brush replace. Duplicate of #71, with checkblock suggested. | M4 · Compare existing brushes and patterns before extending them. |
| [#124](https://github.com/platz1de/EasyEdit/pull/124) | Merged | PR synchronizing Vietnamese translations. | M3 · The Vietnamese translation is present on main. |
| [#125](https://github.com/platz1de/EasyEdit/issues/125) | Closed | Schematic lacked the Width tag. It may have been invalid or unsupported. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#126](https://github.com/platz1de/EasyEdit/issues/126) | Open | WaterdogPE reported an AvailableCommandsPacket decode error during a server transfer. | M7 · Obtain proxy and client versions and logs, then test with WaterdogPE. |
| [#127](https://github.com/platz1de/EasyEdit/issues/127) | Closed | Copy encountered a state translator error. The maintainer pointed to 1.21.60 mapping data. | M2 · Test with Axolotl-PM schematic, tile and mapping data. |
| [#128](https://github.com/platz1de/EasyEdit/pull/128) | Merged | PR adding cube, pyramid, cone, torus and ellipsoid brushes. | M4 · The geometric brushes are present on main. |
| [#129](https://github.com/platz1de/EasyEdit/issues/129) | Open | The server crashed when a player disconnected after cut/paste. | M2 · Main checks isConnected() in the teleport callback. Test disconnection at the relevant time. |
| [#130](https://github.com/platz1de/EasyEdit/issues/130) | Open | KaraiAntiCheat did not handle an injector, causing display problems during edits. | M7 · Reproduce with KaraiAntiCheat to establish the injector interaction. |
| [#131](https://github.com/platz1de/EasyEdit/pull/131) | Merged | PR adding Ukrainian and updating Russian translations. | M3 · Compare Ukrainian and Russian translations with current keys. |
| [#132](https://github.com/platz1de/EasyEdit/issues/132) | Open | Flip lacked data. The maintainer suspected resources/repo was incomplete. | M3 · Commit 3b2290a5 fixes offline data versioning and clarifies missing-file errors. The original report still needs verification. |
| [#133](https://github.com/platz1de/EasyEdit/issues/133) | Open | Vanilla commands reportedly disappeared on Bedrock Dedicated Server. The platform was unconfirmed. | M7 · Identify the server version and obtain logs before drawing conclusions. |
| [#134](https://github.com/platz1de/EasyEdit/issues/134) | Open | Setting blocks failed after PM 5.34.1. PR #135 was superseded by #136. | M3 · Main uses the current encoder. Retain packet tests and test set on the server. |
| [#135](https://github.com/platz1de/EasyEdit/pull/135) | Closed, unmerged | PR updating ext-encoding closed in favor of #136. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#136](https://github.com/platz1de/EasyEdit/pull/136) | Merged | PR moving packet encoding to pmmp/ext-encoding, merged into dev. | M3 · Main uses the current encoder. Test packet serialization. |
| [#137](https://github.com/platz1de/EasyEdit/pull/137) | Merged | PR updating Japanese translations. | M3 · Compare Japanese translations with current keys. |
| [#138](https://github.com/platz1de/EasyEdit/pull/138) | Closed, unmerged | PR replacing PacketSerializer with ByteBufferWriter, closed without merging. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#139](https://github.com/platz1de/EasyEdit/issues/139) | Closed | Missing PacketSerializer. The maintainer identified a duplicate of #134. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#140](https://github.com/platz1de/EasyEdit/issues/140) | Closed | Small spheres behaved incorrectly. The maintainer explained the fast-set path difference. | M4 · Compare current command syntax, block data and behavior. |
| [#141](https://github.com/platz1de/EasyEdit/issues/141) | Open | Requested a biome command, related to #119 and #84. | M6 · Implemented `//biome <id>` with undo/redo. |
| [#142](https://github.com/platz1de/EasyEdit/pull/142) | Merged | PR fixing implicit nullable declarations deprecated in PHP 8.4. | M3 · Main uses explicit nullable declarations for PHP 8.4. |
| [#143](https://github.com/platz1de/EasyEdit/issues/143) | Closed | Set failed because of PacketSerializer. The maintainer suspected a duplicate of #134. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#144](https://github.com/platz1de/EasyEdit/issues/144) | Closed | PacketSerializer was missing. The maintainer identified a duplicate of #134. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#145](https://github.com/platz1de/EasyEdit/issues/145) | Closed | The NG-PocketMine fork changed the createBlockUpdatePackets signature. It was unsupported. | M3 · Check against the target Axolotl-PM and PHP versions. |
| [#146](https://github.com/platz1de/EasyEdit/pull/146) | Merged | PR updating `CommonTypes::putBlockPosition` for Bedrock 1.26.10. | M3 · Main uses the Axolotl-PM 5.53.0 protocol. Verify it with the compatibility probe. |
| [#147](https://github.com/platz1de/EasyEdit/issues/147) | Closed | Asked about an Amsonia port. The maintainer agreed and noted the data dependency. | M6 · Define the integration contract and its limits. |

</details>
