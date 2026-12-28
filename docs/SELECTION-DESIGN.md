# Selection design

## Supported modes

Use `//sel cuboid`, `//sel extend` or `//sel poly` to choose a session selection mode. Changing the mode resets the selection.

In polygon mode, `//pos1` starts a polygon and `//pos2` adds an ordered X/Z vertex. The minimum and maximum vertex Y values define the inclusive height. Boundary blocks are included. The selection requires at least three distinct vertices and rejects duplicate vertices, self-intersections and collinear edges.

The polygon limit is 64 vertices and 65,536 bounding columns. Serialization and traversal preserve the vertices and test exact membership. Set, replace, copy, cut and biome edits support polygons. Commands without defined polygon behavior reject them before writing.

Copy preserves unselected holes through paste, rotation and flipping. Undo records changed positions and tile data. The `//chunk` command selects the current chunk, and `//chunk --selection` expands the selection to chunk bounds.

## Proposed modes

The Iridia fork also contains convex and multiple-region selections. EasyEdit does not expose these modes.

A convex selection would need a bounded vertex count, consistently oriented hull planes and explicit face inclusion rules. Flat and collinear inputs need validation.

Multiple regions would need a bounded union of positions in one world. Overlap must be deduplicated before counting, copying, writing or recording undo. Define how adding and removing regions interact with the wand before exposing the mode.

Any new mode needs serialization round-trip tests, accurate outlines and tests across negative coordinates and chunk boundaries. Never substitute a bounding box for the selected positions.
