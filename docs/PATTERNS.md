# Patterns

Patterns choose blocks or test positions before placing a child pattern. Use `//set <pattern>` or a command that accepts a pattern. Test destructive patterns on a small selection first.

## Blocks and tags

Use a block name such as `stone` or `red_wool`. Legacy IDs and full or partial block states depend on the installed conversion data. Examples include `4`, `stone:1`, `oak_leaves[persistent=false]` and `sea_pickle[pickles=4]`. The `hand` keyword uses the held block, or air if the held item has no block. `//blockinfo` gives the block information stick.

Prefix a tag with `#` to match a group of block types. `//replace #ores stone` replaces matching ores, while `//set #wool` selects wool states. Available tags depend on the conversion data. The [original wiki tag list](https://github.com/platz1de/EasyEdit/wiki/Block-Pattern) describes the historical set.

## Random choices and alternatives

Separate choices with commas. `dirt,stone,air` chooses among the three blocks. Prefix a choice with a percentage to weight it, as in `70%dirt,30%grass`. `10%stone,10%dirt` leaves an 80 percent chance of no change. Weights above 100 are scaled proportionally.

Use dots to try alternatives in order. `block;stone(grass).air` places grass on stone and air elsewhere. When no alternative matches, the position stays unchanged. A chain can also be one choice in a comma-separated pattern.

## Conditions

A condition runs its child when it matches. Prefix it with `!` to invert it.

| Condition | Example | Behavior |
| --- | --- | --- |
| Block | `block;stone(grass)` | Match the current block. Tags such as `block;#wool(stone)` also work. |
| Above and below | `above;stone(grass)`, `below;stone(grass)` | Check the block immediately below or above the current position, respectively. |
| Solid | `solid(stone)` | Match blocks outside `terrain-ignored-blocks`. This does not test physical solidity. |
| Odd and even | `odd;x(stone)`, `even;y;z(stone)` | Check parity on the selected axes. |
| Divisible | `divisible;16;x;z(stone)` | Match when both coordinates are divisible by 16. |
| Walls | `walls;2(stone)` | Select the horizontal boundary with a thickness of two blocks. |
| Sides | `sides;5(stone)` | Select the boundary including top and bottom. |
| Center | `center(red_wool)` | Select the center of a supported shape. |

The parser does not support the historical `around`, `horizontal` or `embed` conditions. The [original wiki](https://github.com/platz1de/EasyEdit/wiki) by platz1de and its contributors retains those examples.
