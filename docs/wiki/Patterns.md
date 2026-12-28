# Patterns

Patterns choose the blocks an edit places. They can also test the existing block or its position before placing a child pattern.

Start with a [block pattern](Block-Pattern.md), such as `stone`. Use commas for [random choices](Random-Pattern.md) and dots for [ordered alternatives](Logical-Connection.md).

## Nested patterns

Write a condition followed by its child in parentheses, such as `block;stone(grass)`. The child runs when the condition matches. See [conditional patterns](Conditional-Patterns.md) for the available conditions.

For example, `//set block;stone(grass).air` replaces stone with grass and other blocks with air within the selection. Test destructive patterns on a small selection first.

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Patterns)
