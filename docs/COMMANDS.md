# Commands and permissions

Use `//commands` in game to browse commands and flags available to your account. Arguments in angle brackets are required. Arguments in square brackets are optional. The examples below use the default command names.

Permission names in the tables omit the `easyedit.` prefix. For example, `select` means `easyedit.select`. Commands listing multiple permissions require all of them. See [plugin.yml](../plugin.yml) for defaults.

## Selection

| Command | Permission | Action |
| --- | --- | --- |
| `//pos1 [x] [y] [z]`, `//pos2 [x] [y] [z]` | `select` | Set a corner or add a polygon vertex. Omit coordinates to use your position. |
| `//hpos1`, `//hpos2` | `select` | Set a position using the block you target. |
| `//sel <cuboid\|extend\|poly>` | `select` | Set the selection mode. `//selection` is an alias. |
| `//extend [direction] [count]` | `select` | Extend the selection. `//extend vertical` extends it vertically. |
| `//chunk [--selection]` | `select` | Select the current chunk or expand the selection to chunk bounds. |
| `//deselect` | `select` | Clear the selection. |
| `//size [--count]`, `//count [-d]` | `select` | Inspect bounds or count blocks. The detailed count includes block states. |
| `//view` | `select` | View the selection. `//show` is an alias. |
| `//wand` | `util` | Get a selection axe. Selecting also requires `select`. |

In polygon mode, `//pos1` starts the polygon and `//pos2` adds vertices. The vertices define the inclusive height range. Polygon selections support set, replace, copy, cut and biome edits. Other operations reject polygons when their behavior is undefined. Polygons require 3 to 64 distinct vertices, cannot cross themselves or contain collinear edges, and are limited to 65,536 bounding columns.

## Editing

| Command | Permission | Action |
| --- | --- | --- |
| `//set <pattern>` | `edit` | Set selected blocks. |
| `//replace [block] <pattern>` | `edit` | Replace matching blocks. Without a source block, replace blocks outside the configured terrain ignore list. |
| `//overlay <pattern>`, `//naturalize`, `//smooth` | `edit` | Overlay, naturalize or smooth the selection. |
| `//center [pattern]`, `//walls [pattern]`, `//sides [pattern]` | `edit` | Edit the center, horizontal walls or all faces of a supported selection. |
| `//move [direction] [count]` | `edit` | Move the selection. |
| `//stack [direction] [count]`, `//istack [direction] [count]` | `generate`, `edit` | Repeat the selection. `//istack` places only into air. |
| `//biome <id\|name\|list>` | `edit` | Set a registered biome or list available biomes. |
| `//mask [block\|!block\|clear]` | `edit` | Inspect, set, invert or clear the session mask. |
| `//extinguish [radius]` | `edit` | Extinguish fire in the selection. |

`//expand` aliases `//extend`. `//middle`, `//wall` and `//side` alias the corresponding shape commands. `//hset` and `//hollow` alias `//sides`. Some operations require a cuboid and reject polygon selections. An active mask restricts supported edits.

## Clipboard and history

| Command | Permission | Action |
| --- | --- | --- |
| `//copy [--center] [--exclude <block>]` | `clipboard` | Copy the selection. Excluded blocks remain untouched on paste. |
| `//cut [--center]` | `clipboard`, `edit` | Copy and remove the selection. |
| `//paste`, `//insert`, `//merge`, `//rpaste` | `clipboard`, `edit` | Paste all blocks, only into air, only non-air blocks or only over solid blocks, respectively. |
| `//rotate`, `//flip [direction]` | `clipboard` | Rotate the clipboard by 90 degrees or flip it on an axis. |
| `//clearclipboard` | `clipboard` | Clear the session clipboard. |
| `//undo [count]`, `//redo [count]` | `history`, `edit` | Undo or redo edits in your session. |
| `//undo <target> [count]`, `//redo <target> [count]` | `history`, `history.other`, `edit` | Access another player's history when enabled in the configuration. |

History and clipboard data are session-local. Use `//schem` to save a selection for later use.

## Schematics

| Command | Permission | Action |
| --- | --- | --- |
| `//schem list` | `clipboard`, `readdisk` | List files in the schematic directory. |
| `//schem unload` | `clipboard` | Clear the session clipboard. |
| `//schem load <name>` | `clipboard`, `readdisk` | Load a named schematic into the clipboard. |
| `//schem create <name>` | `clipboard`, `writedisk` | Save a cuboid selection to disk. Clear the active mask first. |
| `//schem paste <name>` | `clipboard`, `readdisk`, `edit` | Paste a named schematic. |
| `//loadschematic <name>`, `//saveschematic <name>` | `clipboard` and `readdisk` or `writedisk` | Load to or save from the clipboard. The aliases are `//load` and `//save`. |

`//schematic` and `//schematics` alias `//schem`. EasyEdit reads Sponge, MCEdit and MCStructure files and writes Sponge files. See [migration guidance](MIGRATION.md#schematic-and-world-data) for format limits.

## Generation

| Command | Permission | Action |
| --- | --- | --- |
| `//cube <size> <pattern>`, `//hcube <size> <pattern>` | `generate`, `edit` | Generate a cube or hollow cube. |
| `//sphere <radius> <pattern>`, `//hsphere <radius> <pattern>` | `generate`, `edit` | Generate a sphere or hollow sphere. |
| `//cylinder <radius> <height> <pattern>`, `//hcylinder <radius> <height> <pattern>` | `generate`, `edit` | Generate a cylinder or hollow cylinder. |
| `//pyramid <size> <pattern> [height]`, `//hpyramid <size> <pattern> [height]` | `generate`, `edit` | Generate a pyramid or hollow pyramid. |
| `//tree <type> [seed]`, `//tree list` | `generate`, `edit` | Place a supported tree or list tree types. |
| `//island <radius> [depth] [seed]` | `generate`, `edit` | Generate a bounded island. |
| `//decoration <block> <radius> [density] [seed]` | `generate`, `edit` | Decorate exposed surfaces. |
| `//noise` | `generate`, `edit` | Apply the noise generator to the selection. |

Shape commands also accept named flags such as `--hollow` and `--thickness` where supported.

### Generation limits

`//tree list` lists oak, birch, jungle and spruce. `//tree oak 123` uses a seed. The surrounding chunks must be loaded, and placement skips blocks whose state changed after planning.

`//island` accepts a radius of 1 to 32 and a depth of 1 to 16, defaulting to 8. The grass surface is at the player's block position. The tapered layers replace only air and water without tiles. A seed controls variation at the edge.

`//decoration` accepts a radius of 1 to 32 and a density of 0 to 100 percent, defaulting to 90. It searches up to 16 blocks above and below the player and preserves occupied blocks and tiles. A seed controls placement.

Generation uses normal edit history and the active session mask. Cancellation can leave a partial edit that can be undone while the session remains available.

## Brushes and utilities

| Command | Permission | Action |
| --- | --- | --- |
| `//brush sphere`, `//brush cube`, `//brush cylinder`, `//brush pyramid` | `brush`, `edit` to use | Create a shape brush. |
| `//brush cone`, `//brush torus`, `//brush ellipsoid` | `brush`, `edit` to use | Create another shape brush. |
| `//brush smooth`, `//brush naturalize`, `//brush paste` | `brush`, `edit` to use | Smooth, naturalize or paste with a brush. |
| `//brush expand`, `//brush expand-down`, `//brush smooth-top`, `//brush smooth-bottom` | `brush`, `edit` to use | Edit connected faces or smooth a surface. See [face brushes](#face-brushes). |
| `//fill [block] [direction]`, `//drain [--selection\|--connected]` | `generate`, `edit` | Fill a connected area or drain liquids. Defaults depend on compatibility mode. |
| `//line [find\|solid] <x> <y> <z> [block]` | `generate`, `edit` | Draw a line or find a path to a position. |
| `//blockinfo`, `//iteminfo` | `util` | Get a block information stick or inspect the held item. |
| `//builderrod` | `rod` | Get the builder rod. |
| `//clearinventory confirm` | `clearinventory` | Clear the executing player's inventory. |
| `//thru`, `//unstuck`, `//up [amount]` | `util`, plus `edit` for `//up` | Move through blocks, find a safe position or move upward. |
| `//commands [page]` | `info` | List available commands. |
| `//status`, `//cancel`, `//benchmark` | `manage` | Inspect or cancel the current task, or run a benchmark on a temporary world. |
| `//pastestates` | `manage`, `generate`, `edit` | Place known block states for debugging. |

The `//br` alias opens brush commands. See [patterns](PATTERNS.md) for block and condition syntax.

### Face brushes

`//brush expand 2` extends the connected top face and `//brush expand-down 2` extends the bottom face. The horizontal distance is limited to 1 to 64 and capped by `fill-distance`. The brush replaces air and skips source tiles.

`//brush smooth-top 5` and `//brush smooth-bottom 5` smooth a surface within a radius of 1 to 16. The worker uses a 3 by 3 neighborhood and moves a matching surface by at most one layer toward the median. It requires nine matching samples and skips tiles and occupied destinations. Undo and redo record the changes.

## BuilderTools compatibility

Set `buildertools-compatibility` to `true` and restart to enable overlapping aliases and `//draw`. In this mode, `//fill` fills the selection and `//flood` runs the connected fill. `//drain` defaults to selection mode. See the [migration guide](MIGRATION.md) for permissions, conflicts and differences.
