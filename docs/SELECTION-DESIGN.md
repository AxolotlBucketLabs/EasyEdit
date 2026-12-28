# Selection design review

The Iridia fork's `5398730e`, `79f793de` and `e2ffe750` introduce polygon, convex and multiple-region selections. The existing `//chunk` and `//chunk --selection` cover the chunk commands. The following constraints apply to a port of the other modes.

## Polygon

`//sel poly` uses ordered X/Z vertices and inclusive minimum and maximum Y. `//pos1` starts a new polygon and `//pos2` appends a vertex. At least three distinct vertices are required. Self-intersections, collinear edges and duplicate vertices are rejected. The limit is 64 vertices and 65,536 bounding columns. Boundary blocks are included. Traversal tests exact membership, including at negative chunk coordinates.

## Convex polyhedron

Build a hull from distinct block positions, reject collinear and coplanar inputs, and use consistently oriented planes for inclusion. Set a vertex limit before constructing the hull. Define whether points on a face are included and cover flat and thin hulls in tests. Building and rendering the hull must never silently substitute its bounding box for the actual selection.

## Multiple regions

Represent regions in one world and visit the union of their positions. Overlap must be deduplicated before counting, writing, copying or recording undo. Enforce a region limit and bound memory by deduplicating per chunk. Define how adding, removing and replacing a region interact with the wand and selection commands.

## Shared requirements

`SelectionSerializer` accepts an explicit list of types. Add a versioned payload and round-trip tests for every new type. `Selection` currently stores two bounds, and `Session::getCube()` guards commands that require a cuboid. Keep such guards for commands without a defined meaning on irregular shapes. Never pass bounds to an editing command as a substitute for the selected positions.

Copy must preserve holes as unselected cells through paste, rotation and flipping. Undo must record only changed cells, including tile data, and restore each position once. Outlines should show the actual boundary and refresh after chunk delivery. Test overlapping regions, concavity, negative chunk boundaries, thin shapes, copy/paste, tiles and undo/redo on a disposable world before exposing each mode.

Polygon selection is implemented with dedicated serialization, traversal and outline handling. Set, replace, copy, cut and biome operations use its exact membership. Other selection edits reject polygons before writing. Convex and multiple-region modes remain design proposals. The existing chunk selection is available now.
