# Selection performance

Run `php tools/benchmark-selection.php` with `AXOLOTL_PM_DIR` pointing to the server checkout and its Composer dependencies. The script alternates seven runs of the historical vector getter loop and the current `CubicConstructor` over the same cuboid and chunk indexes. It verifies block count, a coordinate checksum and simulated tile positions. It reports median elapsed time and peak memory delta.

On PHP 8.4.28 for Windows, the 131,072-block run measured 24.48 ms for the vector loop and 17.73 ms for the current constructor. Peak deltas were 1,616 and 3,080 bytes respectively. Results vary with hardware and PHP settings.

This measures traversal only. It does not measure chunk loading, block writes, tile NBT, network updates or world persistence. The current constructor already uses integer coordinates in its inner loop, as in Iridia's `1394e56c` and `c41040ac`. No additional optimization was adopted on the basis of this microbenchmark. Compare real set, copy, paste and undo workloads on the same disposable world before changing the chunk or tile paths.
