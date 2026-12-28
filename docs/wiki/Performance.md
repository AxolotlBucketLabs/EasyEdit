# Performance

EasyEdit processes edits in smaller parts and loads chunks as needed. Large edits still consume server time, memory, disk space and network bandwidth. Test large selections on a disposable world and keep a backup.

Use `//status` to inspect the current operation. Operators with the required permission can run `//benchmark` on a temporary world. Results depend on the server, hardware, world and selection.

The original wiki reported around 450,000 blocks per second under optimal conditions and discussed selections above 100 million blocks with 1 GB of server memory. These historical figures do not establish limits or performance for this fork.

See [selection performance](../SELECTION-PERFORMANCE.md) for measured workloads, memory and undo checks.

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Performance)
