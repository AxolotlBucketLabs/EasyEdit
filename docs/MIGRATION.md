# Migrating from BuilderTools

This guide covers the [PocketMine 5 BuilderTools branch](https://github.com/CzechPMDevs/BuilderTools/tree/1f950f8428c7762a2e76c43629b30d3e17dd8141), which identifies itself as 2.0.0-beta1. The default 1.4 branch targets PocketMine 4. Its world fixer and native schematic format require separate handling.

## Switch an existing server

1. Stop the server and back up worlds, player data and both plugins' data folders. Keep the original schematics.
2. Remove BuilderTools from the active plugins folder. Restart with EasyEdit and check `//commands` and `//sel cuboid` in a test world.
3. To use overlapping BuilderTools names, set `buildertools-compatibility: true` in EasyEdit's config and restart. This changes `//fill` to selection filling, exposes `//draw` and `/buildertools`, and makes `//drain` operate on the selection. Use `//flood` and `//drain --connected` for the connected operations in this mode. With compatibility disabled, the original EasyEdit defaults remain in effect.
4. Assign EasyEdit permissions explicitly. Legacy `buildertools.command.<command>` permissions confer no EasyEdit access. Selection uses `easyedit.select`, edits `easyedit.edit`, generation `easyedit.generate`, clipboard `easyedit.clipboard`, history `easyedit.history`, and brushes `easyedit.brush`. Disk access requires `easyedit.readdisk` or `easyedit.writedisk`. Inventory clearing requires `easyedit.clearinventory`. Consult `plugin.yml` for defaults and other permissions.
5. Test a small selection, undo and redo, a chest and a directional block before editing production worlds. Check command conflicts with `//commands` and the server's help. The server command map controls which plugin owns a shared label. EasyEdit does not unregister another plugin's commands. Remove the conflicting plugin and restart if its label wins.

## Command ownership

Equivalent means the same basic workflow. Adapted means syntax, defaults, limits or data handling differ. All commands still require the corresponding EasyEdit permission. Aliases below are the BuilderTools names; use `//commands` for EasyEdit's flags.

| BuilderTools command and aliases | EasyEdit owner | Status and differences |
| --- | --- | --- |
| `//pos1` (`//1`), `//pos2` (`//2`) | `//pos1`, `//pos2` | Adapted. Coordinates may be supplied explicitly. |
| `//hpos1` (`//h1`), `//hpos2` (`//h2`) | `//hpos1`, `//hpos2` | Adapted. Targeting uses a bounded ray and rejects missing targets. Short aliases are opt-in. |
| `//selection`, `//sel` | `//sel` | Adapted. Modes are `cuboid`, `extend`, `poly`. Start a polygon with `//pos1` and add vertices with `//pos2`. The vertices define the height range. See [selection design](COMMANDS.md#selection). |
| `//wand`, `//chunk` | `//wand`, `//chunk` | Equivalent for cuboid selection. `//chunk --selection` expands to chunk bounds. |
| `//fill`, `//set`, `//change` | `//set`, opt-in `//fill` and `//change` | Adapted. The default `//fill` is a connected fill. Compatibility mode exposes it as `//flood`. |
| `//replace`, `//naturalize`, `//center`, `//walls` (`//wall`), `//outline` (`//hset`) | `//replace`, `//naturalize`, `//center`, `//walls`, `//sides` (`//hset`, opt-in `//outline`) | Adapted. `//sides` includes all six faces and supports thickness. `//walls` uses horizontal faces. Commands without defined polygon semantics reject polygon selections. |
| `//line`, `//move`, `//stack` | `//line`, `//move`, `//stack` | Adapted. Use EasyEdit's direction and pattern flags shown in help. |
| `//mask` | `//mask` | Adapted. `//mask` shows the current mask, `//mask stone` sets one, `//mask !stone` inverts it, and `//mask clear` removes it. The mask restricts supported edits, copy and paste. Unsupported masked operations are rejected. |
| `//copy`, `//cut`, `//paste`, `//merge`, `//rotate`, `//flip`, `//clearclipboard` (`//cc`) | Same names, with `//merge` mapped to a paste mode | Adapted. Clipboard data is held in the session. Copy can exclude blocks. Polygon holes remain unselected through transforms. Use `//clearclipboard` for the full name. |
| `//undo`, `//redo` | Same names | Equivalent history workflow. History is session-local and does not survive a restart. |
| `//cube`, `//hcube`, `//sphere`, `//hsphere`, `//cylinder` (`//cyl`), `//hcylinder` (`//hcyl`), `//pyramid`, `//hpyramid` | Shape commands and hollow aliases | Adapted. Use EasyEdit's size and pattern arguments. Check the preview and dimensions on a small example. |
| `//draw` | Opt-in `//draw` or `//brush` | Adapted. `//draw sphere 2 false` uses the held block; `off` disables it and `on` resumes it. Shapes include cube, sphere, cylinder and their hollow variants. Radius is 1 to 10. `true` enables gravity placement. |
| `//drain` | `//drain`, `//drain --connected` | Adapted. Selection mode removes water and lava in the selection, including disconnected cells. Connected mode starts at the player and is bounded. |
| `//biome` | `//biome` | Adapted. `//biome list` discovers registered names and IDs. Biome edits support undo and redo. |
| `//tree`, `//island`, `//decoration` (`//d`) | `//tree`, `//island`, `//decoration` | Adapted. Tree types are oak, birch, jungle and spruce. Island radius is 1 to 32 and depth 1 to 16. Decoration accepts one block, radius 1 to 32, density 0 to 100 and an optional seed. `//d` is opt-in. |
| `//blockinfo` (`//bi`, `//debug`), `//id` | `//blockinfo`, `//iteminfo` | Adapted. `//iteminfo` inspects the held item. `//debug` and `//id` are opt-in. |
| `//clearinventory` (`//ci`) | `//clearinventory confirm` | Adapted. Clears the executing player's inventory only, with a dedicated permission and explicit confirmation. |
| `//schematic` (`//schem`, `//schematics`) | `//schem` | Adapted. `list`, `load <name>`, `unload`, `create <name>` and `paste <name>` use the EasyEdit schematic directory. Creation requires a cuboid and no active mask. |
| `//help` (`//?`, `/buildertools`, `//commands`) | `//commands`, opt-in `/buildertools` | Adapted. EasyEdit provides paginated help. Use the full command name when another plugin owns an alias. |

The reference derives permissions from `buildertools.command.<name>` and defaults them to operator. Its [configuration](https://github.com/CzechPMDevs/BuilderTools/blob/1f950f8428c7762a2e76c43629b30d3e17dd8141/resources/config.yml) specifies a 128-block ray, 16 polygon points, a 250,000-block clipboard and a 1,000,000-block fill limit. Its command implementations report invalid arguments and permission failures before dispatch. EasyEdit uses its own limits, parsing, messages and task scheduling. Check its config and command help before copying automation.

## Examples

```text
//sel cuboid
//pos1 10 70 10
//pos2 20 75 20
//mask !air
//set stone
//mask clear
//undo
//redo
//schem create house
//schem list
//schem paste house
```

Use `//sel poly`, start with `//pos1`, then add vertices with `//pos2`. The minimum and maximum Y values of the vertices define the inclusive height. Polygon selections support set, replace, copy, cut and biome operations. Inspect the selection before editing.

## Schematic and world data

EasyEdit writes Sponge schematics. It reads Sponge, MCEdit and MCStructure with the block-state mappings available to the target server. Unsupported block states, MCEdit extended IDs or tiles, entity lists and populated MCStructure secondary layers are rejected during import. Check orientation and block entities in a disposable world before importing valuable builds. Back up the original files. Older data versions may require conversion in the source editor.

BuilderTools `.btschematics` use PHP serialization. EasyEdit does not deserialize them. Export from a trusted BuilderTools installation to a supported format where possible, then validate the result on a copy of the world. There is no native-format converter in this release. Clipboard, undo and redo data are not migrated between plugins.

The 1.4 world fixer has no safe automatic equivalent. For legacy worlds, stop the server, back up the world and record explicit source and destination block-state mappings. Run a separate offline dry run that counts affected states and identifies tiles before applying any changes to a copy. Preserve tile data only for compatible destinations, review samples and retain the original for recovery. Placed Bedrock blocks cannot reliably reveal the original Java state. For a known mapping, test an explicit `//replace` on a copied world and inspect the affected states with `//blockinfo` first. EasyEdit does not provide an automatic `//fix` command.

Edits can be partially applied when a task is cancelled. Use undo while the session and server are still running. After a crash or restart, restore from the world backup if the resulting state is uncertain. Session history is not a durable recovery log.

## Reference runtime evidence

On PocketMine-MP 5.44.3 with PHP 8.4.28, the unmodified reference fails during `registerItems()` with `Unable to register WoodenAxe`. The folder loader also rejects its Composer namespace mapping. In a disposable copy, removing the packaging manifest and skipping only obsolete item registration allowed the plugin to enable and expose its help command. This probe verifies registration after that adjustment, not the original wand or full editing behavior. The pinned source remains the authority for unexecuted behavior.
