# Logical connections

Use dots to try patterns in order. If a condition fails, the next pattern is tried. If no pattern matches, the block stays unchanged.

For example, `//set block;stone(grass).air` sets stone to grass and all other selected blocks to air.

The same chain can be one choice in a comma-separated pattern. For example, `stone,90%block;stone(grass).air,wool` mixes the chain with stone and wool choices.

See [random patterns](Random-Pattern.md) for weights and [conditional patterns](Conditional-Patterns.md) for available conditions.

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Logical-Connection)
