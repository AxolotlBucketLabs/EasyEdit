# EasyEdit guide

This guide covers patterns, performance, translations and the original release history. For command syntax and permissions, see the [command reference](../COMMANDS.md). For BuilderTools migration, see the [migration guide](../BUILDERTOOLS-MIGRATION.md).

## Patterns

- [Pattern overview](Patterns.md)
- [Block patterns and tags](Block-Pattern.md)
- [Random and weighted patterns](Random-Pattern.md)
- [Logical connections](Logical-Connection.md)
- [Conditional patterns](Conditional-Patterns.md)

### Conditions

- [Block checks](Checkblock-Pattern.md)
- [Solid blocks](Solid-Pattern.md)
- [Above](Above-Pattern.md) and [below](Below-Pattern.md)
- [Negation](Not-Pattern.md)
- [Odd](Odd-Pattern.md), [even](Even-Pattern.md) and [divisible](Divisible-Pattern.md) coordinates
- [Walls](Wall-Pattern.md), [sides](Sides-Pattern.md) and [center](Center-Pattern.md)

### Historical patterns

The current parser does not support [around](Around-Pattern.md), [horizontal](Horizontal-Pattern.md) or [embed](Embed-Pattern.md). Their pages retain the original examples for readers of older configurations.

## Maintenance

- [Performance](Performance.md)
- [Translations](Translations.md)
- [Upstream changelog](Changelog.md)

## Source

This guide adapts the [original EasyEdit wiki](https://github.com/platz1de/EasyEdit/wiki) by platz1de and its contributors. The imported snapshot is wiki commit `c5337db9035e9a12dfcc246f4d17e4b32de1d325`. The original home page listed v3.0 as its newest release. Historical examples and release notes describe the original project where indicated.

The original wiki linked to [Poggit](https://poggit.pmmp.io/p/EasyEdit) for downloads and [EasyEdit-Data](https://github.com/platz1de/EasyEdit-Data) for conversion data. This fork uses the data revision in [`.gitmodules`](../../.gitmodules).
