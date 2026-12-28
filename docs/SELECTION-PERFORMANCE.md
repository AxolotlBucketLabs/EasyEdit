# Selection performance

Run `php tools/benchmark-selection.php` with `AXOLOTL_PM_DIR` pointing to the server checkout and its Composer dependencies. The script alternates seven runs of the historical vector getter loop and the current `CubicConstructor` over the same cuboid and chunk indexes. It verifies block count, a coordinate checksum and simulated tile positions. It reports median elapsed time and peak memory delta.

On PHP 8.4.28 for Windows, the 131,072-block run measured 24.48 ms for the vector loop and 17.73 ms for the current constructor. Peak deltas were 1,616 and 3,080 bytes respectively. Results vary with hardware and PHP settings.

This measures traversal only. It does not measure chunk loading, block writes, tile NBT, network updates or world persistence. The current constructor already uses integer coordinates in its inner loop, as in Iridia's `1394e56c` and `c41040ac`.

## Cuboid and polygon comparison

The [selection benchmark](../tests/golem/selection-benchmark.jsonl) runs the same 32 × 16 × 32 region as a cuboid and a rectangular polygon on one disposable Axolotl-PM 5.53.0 world. It checks affected counts and every block after undo. The script records wall time, elapsed ticks, sampled peak tick usage and memory at completion. Run it with the [Golem instructions](NETWORK-VALIDATION.md).

One PHP 8.4.28 run produced the following samples. Memory values are bytes and include the running server. Tick usage is sampled once per tick. These measurements do not establish a general speed difference or compare BuilderTools on Axolotl-PM.

| Operation | Blocks | ms | Ticks | Peak tick usage | Main bytes | Worker bytes |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Cuboid set | 16,384 | 95.53 | 2 | 22.47% | 135741064 | 73071288 |
| Cuboid undo | 16,384 | 100.61 | 2 | 19.95% | 135753752 | 73114232 |
| Polygon set | 16,384 | 148.62 | 3 | 14.55% | 135759400 | 73117200 |
| Polygon undo | 16,384 | 99.57 | 2 | 18.82% | 135786200 | 73179992 |

## Disposable-world comparison

The [Golem benchmark](../tests/golem/world-benchmark.jsonl) runs set, copy, paste and undo on 16,384 blocks across four chunks, with a chest and three diamonds in the source. It checks affected counts, the pasted inventory and the restored destination. The test prints elapsed wall time and sampled main-thread and worker memory in bytes.

For comparison, apply [the historical traversal variant](../tools/legacy-cubic-traversal.patch) to a disposable clone with `git apply tools/legacy-cubic-traversal.patch`. This adapts the vector getter loop to the current constructor. Build both variants with the same server, world seed and configuration, then run the scenario in each fresh disposable world. The patch is for benchmarking only.

One Windows PHP 8.4.28 / Axolotl-PM 5.53.0 run used seed 20261228. Each operation affected 16,384 blocks in both variants.

| Operation | Vector loop ms | Integer loop ms | Vector main / worker bytes | Integer main / worker bytes |
|---|---:|---:|---:|---:|
| Set | 85.39 | 84.22 | 132104040 / 72761680 | 132125848 / 72758184 |
| Copy | 25.99 | 24.32 | 132286624 / 72654000 | 132308432 / 72650504 |
| Paste | 78.77 | 80.20 | 132762080 / 72877288 | 132768688 / 72873792 |
| Undo | 93.46 | 96.30 | 132721680 / 72872232 | 132723392 / 72868736 |

These are single-run samples, not peak memory or a statistically reliable speed comparison. The test isolates the adapted traversal loop and does not compare entire forks or independently benchmark their lookup changes. No chunk or tile optimization was adopted on this evidence.
