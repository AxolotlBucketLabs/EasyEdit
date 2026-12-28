# Generation tools

All generation edits use the normal edit worker and history. The player needs both `easyedit.generate` and `easyedit.edit`. An active session mask restricts writes. Use `//undo` and `//redo` while the session is available. Cancellation can leave a partial edit that can be undone through session history.

## Trees

`//tree list` lists oak, birch, jungle and spruce. Use `//tree oak 123` to choose a seed, or omit the seed for a random tree. Generation uses the server's tree factory at the player's block position. The surrounding chunks must be loaded. A placement that fails the factory checks, exceeds the bounded area or touches a tile is rejected before dispatch. The worker also skips a block if its state changed since planning.

## Islands

`//island <radius> [depth] [seed]` creates a tapered island with its grass surface at the player's block position. Radius is 1 to 32 and depth is 1 to 16, with a default depth of 8. Each lower layer narrows towards the center. A seed controls the small variation at the edge. The pattern replaces only air and water without tiles. The upper layer is grass, the next two layers are dirt and deeper layers are stone. Existing solid blocks remain in place.

## Decoration

`//decoration <block> <radius> [density] [seed]` places one block above exposed surfaces within a square of radius 1 to 32. Density is a percentage from 0 to 100, defaulting to 90. A coordinate hash and seed determine which columns are selected. The search is limited to 16 blocks above and below the player's position. Existing blocks and tiles are preserved. The terrain-ignored-blocks setting controls which blocks count as surface obstructions.

The seed makes island edges and decoration placement repeatable for the same input world. Tree results also depend on the server's tree implementation and available space. Verify any generated shape in a disposable world before applying it to a large build.
