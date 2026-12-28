# Block checks

The block condition checks the block at the current position before running a child pattern.

- `block;red_wool(stone)` replaces red wool with stone.
- `block;#wool(stone)` matches the wool tag, including its colors.
- `block;stone(grass)` matches the specified stone state.

The `solid` condition uses the configured terrain ignore list. It does not test physical solidity. See [solid blocks](Solid-Pattern.md).

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Checkblock-Pattern)
