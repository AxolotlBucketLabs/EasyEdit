# EasyEdit

World editor for Axolotl-PM, based on [EasyEdit](https://github.com/platz1de/EasyEdit) by platz1de.

## Axolotl-PM compatibility

The plugin declares API 5.53.0. Development and runtime checks use PHP 8.4 and [Axolotl-PM 5.53.0](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9). The pinned build tool is [DevTools 4.3.0](https://github.com/AxolotlBucketLabs/DevTools/tree/950edd29601275212a9cca5b1f57d705c06b3dba).

### Install and build

Initialize the bundled conversion data after cloning.

```sh
git submodule update --init --recursive
```

Install [DevTools](https://github.com/AxolotlBucketLabs/DevTools/releases/tag/v4.3.0) as `plugins/DevTools.phar` and place this repository in `plugins/EasyEdit`. Restart the server, then run these commands as an operator.

```text
/devtools doctor EasyEdit
/devtools build EasyEdit
```

The standalone artifact is written to `build/EasyEdit.phar`. Copy it to the destination server's `plugins/` directory and remove the development folder from that server's plugin directory to avoid loading both copies. The GitHub build workflow initializes the submodule and produces the same type of artifact.

### Validation

The source folder and built PHAR were boot-tested on the server revision above. The [compatibility probe](tests/fixtures/CompatibilityProbe) compares block-update packets with the server encoder and checks selection and worker-message serialization. To run it, install the probe folder alongside EasyEdit on a disposable server and look for `EasyEdit compatibility probe passed` in the log.

The [Golem scenario](tests/golem/edit-history.jsonl) also checks set, undo and redo on a disposable world. Install the pinned Golem and GolemAgent from [BedrockEngineeringSuite](https://github.com/NhanAZ/BedrockEngineeringSuite/blob/ef2b772f5127dc61883f20b60ae4d615e2c92394/docs/golem.md), then copy `tests/golem/easyedit-block.php` to the GolemAgent data directory's `scripts/` folder. Run the scenario with the suite's `golem --data <GolemAgent-data> --input tests/golem/edit-history.jsonl` command. The scenario expects the default test world around coordinates 256, 90, 256 to be unmodified.

PHPStan is configured at `max`. Set `AXOLOTL_PM_DIR` to a checkout of the target server with its Composer dependencies installed, then run PHPStan against this repository.

```sh
AXOLOTL_PM_DIR=/path/to/Axolotl-PM /path/to/phpstan analyse -c phpstan.neon
```

Run `php tests/conversion-data.php` with the same `AXOLOTL_PM_DIR` to validate the bundled conversion and rotation data.

The boot probe and Golem scenarios cover selected behavior. Real Bedrock rendering and third-party integrations remain unverified. Block conversion uses the bundled data and its version fallback where an exact mapping is unavailable. Automatic data downloads are controlled by `download-data` in the plugin configuration.

See [local verification](docs/TESTING.md) for the expanded regression scenarios and [diagnostic evidence](docs/DIAGNOSTICS.md) for crash-report settings.

See the [plugin API](docs/PLUGIN-API.md), [Axolotl-PM roadmap](docs/ROADMAP.md) and [upstream issue and PR triage](docs/UPSTREAM-TRIAGE.md) for compatibility work and remaining validation.

Use `//brush expand 2` or `//brush expand-down 2` to bind a brush that extends a connected top or bottom face into air. The size is the maximum number of horizontal block steps, from 1 to 64, subject to `fill-distance`.

Use `//brush smooth-top 5` or `//brush smooth-bottom 5` to smooth a matching surface by up to one layer within a horizontal radius of 1–16 blocks. Tiles and occupied destinations are preserved. See [face brush behavior](docs/REPAIR-AND-BRUSH-DESIGN.md).

## Features

- large variety of commands
- High performance:
    - async editing, allowing the server to run normally while editing in the background
    - low memory consumption by splitting your actions into multiple smaller ones
    - read more about performance [here](#Performance)
- flicker-free editing
- support for unique Patterns
    - set blocks in effectively infinite ways
    - see [Pattern Documentation](#Patterns)
- selection axe & brushes
- undo & redo your actions
- tile support
- load & save java selections (load McStructure, MCEdit & Sponge format, save to Sponge)
- rotate & flip support
- Translation support
    - See [translation guidance](resources/lang/TRANSLATE.md).

## Languages

Set `language` in `config.yml` to a code below, or use `auto` to match the server language. If the server language is unavailable, EasyEdit falls back to English. Use `custom` to edit `messages.yml`.

| Code | Language | Code | Language |
|------|----------|------|----------|
| `bul` | Bulgarian | `chs` | Simplified Chinese |
| `deu` | German | `eng` | English |
| `fra` | French | `idn` | Indonesian |
| `ita` | Italian | `jpn` | Japanese |
| `kor` | Korean | `lav` | Latvian |
| `nld` | Dutch | `rus` | Russian |
| `spa` | Spanish | `tur` | Turkish |
| `ukr` | Ukrainian | `vie` | Vietnamese |

## Commands

\<argument> - required Argument<br>
[argument] - optional Argument

Selection:

| Command                                           | Description                                                  | Permission      | Aliases/Notice                                                                  |
|---------------------------------------------------|--------------------------------------------------------------|-----------------|---------------------------------------------------------------------------------|
| //pos1 [x] [y] [z]                                | Set the first position                                       | easyedit.select | //1<br>left click a block in creative with a wooden axe                         |
| //pos2 [x] [y] [z]                                | Set the first position                                       | easyedit.select | //2<br>break a block in creative with a wooden axe                              |
| //extend [direction] [count]<br>//extend vertical | Extend the selected area                                     | easyedit.select | //expand<br>Look into the direction you want to extend to                       |
| //extend --min <x>,<y>,<z> --max <x>,<y>,<z>      | Modify the selected area by the given vectors                | easyedit.select | "Min" and "Max" refer to the corners of the selection                           |
| //set \<pattern>                                  | Set blocks in the selected area                              | easyedit.edit   |
| //replace \<block> \<pattern>                     | Replace blocks in the selected area                          | easyedit.edit   |
| //replace \<pattern>                              | Replace all solid blocks in the selected area                | easyedit.edit   |
| //overlay \<pattern>                              | Overlay blocks in the selected area                          | easyedit.edit   | Set blocks above existing blocks                                                |
| //naturalize \[pattern] \[pattern] \[pattern]     | Naturalize the selected area                                 | easyedit.edit   |
| //smooth                                          | Smooth the selected area                                     | easyedit.edit   |
| //center [pattern]                                | Set the center blocks of the selected area                   | easyedit.edit   | //middle                                                                        |
| //walls [pattern]                                 | Set the walls of the selected area                           | easyedit.edit   | //wall                                                                          |
| //sides [pattern]                                 | Set the sides of the selected area                           | easyedit.edit   | //side                                                                          |
| //move [direction] [count]                        | Move the selected area                                       | easyedit.edit   | Look into the direction you want the selected blocks to move into               |
| //stack [direction] [count]                       | Stack the selected area                                      | easyedit.edit   | Look into the direction you want the selected blocks to stack into              |
| //istack [direction] [count]                      | Stack the selected area without overwriting existing terrain | easyedit.edit   |
| //count [radius] [-d]                             | Count blocks in the selected area                            | easyedit.select |
| //size [--count]                                  | Show selection bounds and world, optionally scan selected blocks | easyedit.select |
| //biome <id>                                     | Set the biome within the selection using a registered biome ID | easyedit.edit |
| //chunk [--selection]                             | Select the current chunk or expand the selection to whole chunks | easyedit.select |
| //extinguish [radius]                             | Extinguish fire in the selected area                         | easyedit.edit   | //ext                                                                           |
| //view                                            | View the selected area                                       | easyedit.select | //show<br>also allows exporting as a 3d model (thank mojang for buggy textures) |

History:

| Command                  | Description                  | Permission                                         | Aliases/Notice             |
|--------------------------|------------------------------|----------------------------------------------------|----------------------------|
| //undo [count]           | Revert your latest change    | easyedit.history easyedit.edit                     |                            |
| //undo \<target> [count] | Revert targets latest change | easyedit.history easyedit.edit easyedit.edit.other | Can be disabled via config |
| //redo [count]           | Revert your latest undo      | easyedit.history easyedit.edit                     |                            |
| //redo \<target> [count] | Revert targets latest undo   | easyedit.history easyedit.edit easyedit.edit.other | Can be disabled via config |

Clipboard:

| Command                 | Description                                         | Permission                            | Aliases/Notice                                                    |
|-------------------------|-----------------------------------------------------|---------------------------------------|-------------------------------------------------------------------|
| //copy [--center] [--exclude <block>] | Copy the selected area | easyedit.clipboard | Excluded blocks are left untouched when pasting |
| //cut [--center]        | Cut the selected area and copy it to your clipboard | easyedit.clipboard easyedit.edit      | Copies and replaces with air                                      |
| //paste                 | Paste the clipboard                                 | easyedit.clipboard easyedit.edit      |                                                                   |
| //insert                | Insert the clipboard                                | easyedit.clipboard easyedit.edit      | Paste only into air blocks                                        |
| //merge                 | Merge current terrain with the clipboard            | easyedit.clipboard easyedit.edit      | Paste only non-air blocks                                         |
| //rpaste                | Replace current terrain with the clipboard          | easyedit.clipboard easyedit.edit      | Replace non-air blocks with non-air blocks from the selection     |
| //rotate                | Rotate the clipboard                                | easyedit.clipboard                    | Rotates by 90 Degrees                                             |
| //flip [direction]      | Flip the clipboard, mirroring at copied position    | easyedit.clipboard                    | Flips on axis you look on, always uses selected point as "mirror" |
| //load \<schematicName> | Load a saved schematic from disk                    | easyedit.readdisk easyedit.clipboard  | //loadschematic                                                   |
| //save \<schematicName> | Save your clipboard as a schematic to disk          | easyedit.writedisk easyedit.clipboard | //saveschematic                                                   |

Generation:

| Command                                                | Description                            | Permission                      | Aliases/Notice         |
|--------------------------------------------------------|----------------------------------------|---------------------------------|------------------------|
| //cube \<size> \<pattern>                              | Generate a cube                        | easyedit.generate easyedit.edit | //cb                   |
| //hcube \<size> \<pattern> [thickness]                 | Generate a hollow cube                 | easyedit.generate easyedit.edit | //hcb //hollowcube     |
| //sphere \<radius> \<pattern>                          | Generate a sphere                      | easyedit.generate easyedit.edit | //sph                  |
| //hsphere \<radius> \<pattern> [thickness]             | Generate a hollow sphere               | easyedit.generate easyedit.edit | //hsph //hollowsphere  |
| //cylinder \<radius> \<height> \<pattern>              | Generate a cylinder                    | easyedit.generate easyedit.edit | //cy                   |
| //hcylinder \<radius> \<height> \<pattern> [thickness] | Generate a hollow cylinder             | easyedit.generate easyedit.edit | //hcy //hollowcylinder |
| //noise                                                | Generate using a simple noise function | easyedit.generate easyedit.edit |                        |

Utility:

| Command                                                                | Description                                 | Permission                                      | Aliases/Notice                                                                            |
|------------------------------------------------------------------------|---------------------------------------------|-------------------------------------------------|-------------------------------------------------------------------------------------------|
| //commands [page]                                                      | List all EasyEdit commands                  | -                                               | //h //cmd                                                                                 |
| //brush sphere \[radius] \[pattern] [gravity]                          | Create a spherical Brush                    | easyedit.brush <br> (To use: easyedit.edit)     | //br sph                                                                                  |
| //brush smooth \[radius]                                               | Create a smoothing Brush                    | easyedit.brush <br> (To use: easyedit.edit)     | //br smooth                                                                               |
| //brush naturalize \[radius] \[topBlock] \[middleBlock] \[bottomBlock] | Create a naturalize Brush                   | easyedit.brush <br> (To use: easyedit.edit)     | //br nat                                                                                  |
| //brush cylinder \[radius] \[height] \[pattern] [gravity]              | Create a cylindrical Brush                  | easyedit.brush <br> (To use: easyedit.edit)     | //br cy                                                                                   |
| //brush paste [insert]                                                 | Create a pasting Brush                      | easyedit.brush <br> (To use: easyedit.edit)     | //br paste                                                                                |                                                                                                                                                                                                                                  |                             |                                                 |                                                                                          
| //fill \<Block> [direction]                                            | Fill an area                                | easyedit.edit easyedit.generate                 | Fills into looking direction                                                              |
| //drain                                                                | Drain an area                               | easyedit.edit easyedit.generate                 |
| //line \<x> \<y> \<z> \[pattern]                                       | Draw a line                                 | easyedit.edit easyedit.generate                 |                                                                                           |
| //line [find\|solid] \<x> \<y> \<z> \[pattern]                         | Find a valid path to the destination (slow) | easyedit.edit easyedit.generate                 | "find" allows diagonals                                                                   |
| //blockinfo                                                            | Get a blockinfo stick                       | easyedit.util                                   | //bi                                                                                      |
| //builderrod                                                           | Get a builder rod                           | easyedit.rod                                    | //rod<br>Expands the clicked blockface                                                    |
| //status                                                               | Check on the EditThread                     | easyedit.manage                                 |                                                                                           |
| //cancel                                                               | Cancel the current task                     | easyedit.manage                                 |                                                                                           |
| //benchmark                                                            | Start a benchmark                           | easyedit.manage                                 | This will create a temporary world and edit a few preset actions                          |
| //pastestates                                                          | Paste all known blockstates                 | easyedit.edit easyedit.generate easyedit.manage | Mainly for debugging (can be used as an oversight of all existing blocks though)          |
| //wand                                                                 | Get a wooden Axe                            | easyedit.util                                   | Every normal axe works as well (as long as you have permissions and are in creative mode) |

Movement:

| Command   | Description                 | Permission                  | Aliases/Notice                                          |
|-----------|-----------------------------|-----------------------------|---------------------------------------------------------|
| //thru    | Teleport through blocks     | easyedit.util               | //t                                                     |
| //unstuck | Teleport to a safe location | easyedit.util               | //u                                                     |
| //up      | Teleport up                 | easyedit.util easyedit.edit | Places a glass block below you for simplified selecting |

## Patterns

Visit the [wiki](https://github.com/platz1de/EasyEdit/wiki/Patterns) for information on patterns.

All variants of bedrock and java states are supported.

## Schematics

To load external schematic files, place them in the "schematics" folder inside the EasyEdit plugin data folder. <br>
Just execute `//load <schematicName>` to load them and then use `//paste` to paste them. Omitting the name (`//load`) will list all available schematics.

To save a schematic, use `//save` <schematicName>. This will save the current clipboard (which was previous copied using `//copy`) to the schematics folder.

Schematics are fully compatible with the java edition. When loading or saving a schematic, the file will be automatically converted to the java format.<br>
This includes blocks and tile entities.

Supported Formats:
- Sponge
- McEdit (reading only)
- McStructure (reading only)

## Performance

EasyEdit aims to be as fast as possible while still allowing for a ton of features. <br>
All operations are executed asynchronously, meaning that the server will not lag while editing. You can always check the status of the current operation using `//status`.

Other world editors usually load the entirety of the selection into memory, which makes your server run out of memory very quickly. <br>
EasyEdit counteracts this by loading chunks on the fly, only loading the blocks that are actually being edited at the moment. <br>
This means that you can edit huge areas without having to worry about your server crashing. There is practically no limit to how many blocks you can edit at once.
