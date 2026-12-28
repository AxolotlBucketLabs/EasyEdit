# Repair and face brush design

## Block repair

Reports #24 and #93 describe imported Java blocks with incorrect states. A placed block does not retain its original Java state, so an automatic repair cannot reliably infer its intended orientation or properties. The schematic converter already uses versioned conversion data. Check the source schematic and conversion version first.

For a known mapping, use `//replace` with an explicit source and destination pattern on a copied world. Inspect the affected block states with `//blockinfo` and count the source before applying the replacement. Keep undo history and verify a small sample. A future `//fix` should require explicit mappings or a documented, deterministic rule set, offer a dry run with counts and sample positions, and reject unknown states. It must preserve tile data when a mapping permits it and reject incompatible tile replacements.

## Face brushes

The builder rod already extends a connected block face with `ExtendBlockFaceTask`, bounded by `fill-distance`. Brush replace can use the existing checkblock pattern. A face brush needs an explicit top or bottom choice, a radius limit, and a rule for disconnected blocks. The clicked face alone is insufficient to define whether a brush should follow terrain or stay on a plane.

`//brush expand 2` extends the clicked block's top face and `//brush expand-down 2` extends its bottom face. The size is a horizontal distance in block steps, limited to 1 to 64 and capped by `fill-distance`. The brush follows connected matching blocks, replaces only air and skips source tiles. A Golem test covers both faces, a chunk boundary and undo.

`//brush smooth-top 5` and `//brush smooth-bottom 5` smooth the selected surface within a horizontal radius of 1 to 16 blocks. The worker samples the original 3×3 neighborhood and moves a matching surface by at most one layer toward its median height. It requires all nine matching surface samples, skips tiles and occupied destinations, and leaves the existing terrain smooth brush unchanged. The vertical search is bounded by the radius around the clicked block. Undo and redo record the affected blocks.

The Golem test checks both faces across a chunk boundary, a protected chest inventory, and undo/redo. This conservative operation does not fill holes or infer surfaces across different materials. More complex cliff and liquid behavior remains outside its scope.
