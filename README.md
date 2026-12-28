# EasyEdit

EasyEdit is a world-editing plugin for Axolotl-PM, based on [EasyEdit](https://github.com/platz1de/EasyEdit) by platz1de. It provides selections, block and biome editing, brushes, history, and schematic tools.

[![CI](https://github.com/AxolotlBucketLabs/EasyEdit/actions/workflows/build.yml/badge.svg?branch=main)](https://github.com/AxolotlBucketLabs/EasyEdit/actions/workflows/build.yml)
[![Axolotl PM](https://img.shields.io/badge/Axolotl%20PM-5.53.0-blue)](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9)
[![GPLv3](https://img.shields.io/badge/License-GPLv3-blue)](LICENSE)
[![Discord](https://img.shields.io/discord/1568295845374206052?label=Discord&logo=discord&logoColor=white&color=5865F2)](https://discord.gg/Pk4FrNvHnM)

## Requirements

| Component | Version |
| --- | --- |
| Axolotl-PM | `5.53.0` or a compatible API version |
| PHP | `8.4` for development and validation |
| DevTools | `4.3.0` for building the PHAR |

The plugin declares API `5.53.0`. Validation uses [this Axolotl-PM revision](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9) and [DevTools 4.3.0](https://github.com/AxolotlBucketLabs/DevTools/tree/950edd29601275212a9cca5b1f57d705c06b3dba).

## Install and build

Initialize the bundled conversion data in the source checkout.

```sh
git submodule update --init --recursive
```

Place the checkout in `plugins/EasyEdit` and install [DevTools](https://github.com/AxolotlBucketLabs/DevTools/releases/tag/v4.3.0) as `plugins/DevTools.phar`. Restart the server and run `/devtools doctor EasyEdit` and `/devtools build EasyEdit` as an operator.

```text
/devtools doctor EasyEdit
/devtools build EasyEdit
```

DevTools writes `build/EasyEdit.phar`. To install the artifact, copy it into the destination server's `plugins/` directory and remove the source folder from that server's plugin directory. Restart the server.

## Configuration

Edit `plugins/EasyEdit/config.yml` after the first start.

| Setting | Purpose |
| --- | --- |
| `language` | Choose a [supported language](resources/config.yml), `auto` for the server language, or `custom` to edit `messages.yml`. |
| `buildertools-compatibility` | Enable BuilderTools aliases and alternate command defaults after removing BuilderTools. |
| `enable-command-completion` | Show command arguments and flags in the Bedrock client. |
| `history-depth` | Limit undo and redo steps. `-1` keeps the default unlimited history. |
| `allow-history-other` | Allow authorized users to access another player's history. |
| `download-data` | Allow or disable downloads of newer conversion data. Bundled data remains available offline. |
| `fill-distance` | Set the distance limit used by fill and face brushes. |

See [the default configuration](resources/config.yml) for all settings and their defaults.

<details>
<summary>Supported languages</summary>

| Code | Language | Code | Language |
| --- | --- | --- | --- |
| `bul` | Bulgarian | `chs` | Simplified Chinese |
| `deu` | German | `eng` | English |
| `fra` | French | `idn` | Indonesian |
| `ita` | Italian | `jpn` | Japanese |
| `kor` | Korean | `lav` | Latvian |
| `nld` | Dutch | `rus` | Russian |
| `spa` | Spanish | `tur` | Turkish |
| `ukr` | Ukrainian | `vie` | Vietnamese |

</details>

## Commands and permissions

With an account that has `easyedit.select` and `easyedit.edit`, run these commands in order.

- `//pos1` selects the first corner.
- `//pos2` selects the second corner.
- `//set stone` fills the selection with stone.

See the [command and permission reference](docs/COMMANDS.md) for the full command list and schematic formats. Use `//commands` in game to browse available commands. The [pattern guide](docs/wiki/README.md) covers patterns and other operator topics. For existing BuilderTools servers, see the [migration guide](docs/BUILDERTOOLS-MIGRATION.md).

## Integration and validation

The [documentation index](docs/README.md) links to the plugin API, testing instructions, diagnostics, roadmap and upstream triage.

PHPStan runs at `max`. See [local testing](docs/TESTING.md) for the pinned server checkout and validation commands.

## License

EasyEdit is distributed under the [GNU General Public License version 3](LICENSE). The conversion data is maintained in its [own repository](https://github.com/platz1de/EasyEdit-Data).
