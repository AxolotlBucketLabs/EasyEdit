# Conditional patterns

Conditions control when a child pattern runs. Use `condition(child)` for one child or separate children with commas.

| Condition | Example | Behavior |
| --- | --- | --- |
| [Block](Checkblock-Pattern.md) | `block;stone(grass)` | Matches the block at the current position. |
| [Solid](Solid-Pattern.md) | `solid(stone)` | Matches blocks outside the configured terrain ignore list. |
| [Above](Above-Pattern.md) | `above;stone(grass)` | Checks the block below the current position. |
| [Below](Below-Pattern.md) | `below;stone(grass)` | Checks the block above the current position. |
| [Not](Not-Pattern.md) | `!block;stone(grass)` | Inverts a condition. |
| [Odd](Odd-Pattern.md) | `odd;x(stone)` | Tests odd coordinates on the specified axes. |
| [Even](Even-Pattern.md) | `even;y;z(stone)` | Tests even coordinates on the specified axes. |
| [Divisible](Divisible-Pattern.md) | `divisible;16;x;z(stone)` | Tests coordinates divisible by a positive number. |
| [Walls](Wall-Pattern.md) | `walls;2(stone)` | Selects the horizontal boundary of a supported shape. |
| [Sides](Sides-Pattern.md) | `sides;2(stone)` | Includes the top and bottom boundaries. |
| [Center](Center-Pattern.md) | `center(stone)` | Selects the center of a supported shape. |

The historical [embed](Embed-Pattern.md), [around](Around-Pattern.md) and [horizontal](Horizontal-Pattern.md) patterns are unavailable in this parser. Shape conditions do not support every selection type.

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Conditional-Patterns)
