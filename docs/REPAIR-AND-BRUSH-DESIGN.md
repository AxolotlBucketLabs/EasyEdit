# Repair and face brush design

## Block repair

Reports #24 and #93 describe imported Java blocks with incorrect states. A placed block does not retain its original Java state, so an automatic repair cannot reliably infer its intended orientation or properties. The schematic converter already uses versioned conversion data. Check the source schematic and conversion version first.

For a known mapping, use `//replace` with an explicit source and destination pattern on a copied world. Inspect the affected block states with `//blockinfo` and count the source before applying the replacement. Keep undo history and verify a small sample. A future `//fix` should require explicit mappings or a documented, deterministic rule set, offer a dry run with counts and sample positions, and reject unknown states. It must preserve tile data when a mapping permits it and reject incompatible tile replacements.

## Face brushes

The builder rod already extends a connected block face with `ExtendBlockFaceTask`, bounded by `fill-distance`. Brush replace can use the existing checkblock pattern. A face brush needs an explicit top or bottom choice, a radius limit, and a rule for disconnected blocks. The clicked face alone is insufficient to define whether a brush should follow terrain or stay on a plane.

`//brush expand 2` extends the clicked block's top face and `//brush expand-down 2` extends its bottom face. The size is a horizontal distance in block steps, limited to 1–64 and capped by `fill-distance`. The brush follows connected matching blocks, replaces only air and skips source tiles. A Golem test covers both faces, a chunk boundary and undo.

For smoothing, a proposed `//brush smooth` face option should sample an immutable one-block halo, restrict changes to the chosen surface and radius, and skip tiles and liquids until their behavior is defined. The worker must load the halo chunks and record all changed blocks for undo.

Verify top and bottom surfaces, cliffs, holes, chunk boundaries, occupied destinations and undo/redo before enabling face smoothing. The existing terrain smooth brush remains available. Face smoothing has not been implemented.
