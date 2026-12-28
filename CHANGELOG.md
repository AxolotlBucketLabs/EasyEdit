# Changelog

This file tracks changes to the AxolotlBucketLabs fork. The [upstream changelog](docs/wiki/Changelog.md) retains the original release history.

## Unreleased

### Added

- Support cuboid, extend and polygon selection modes, targeted positions and session masks.
- Add tree, island, decoration and pyramid generation, named schematic workflows and explicit inventory clearing.
- Expand translations to 16 languages and add structural translation checks.
- Add a versioned plugin API for trusted cuboid edits and a guide for migrating from BuilderTools.

### Changed

- Target Axolotl-PM API `5.53.0` and validate with PHP 8.4 and PHPStan `max`.
- Add opt-in BuilderTools aliases and document command conflicts and unsupported native schematic files.
- Use the DevTools build workflow and publish operator and developer guidance in `docs/`.

### Fixed

- Preserve partial-edit history on cancellation and improve shutdown and world-unload handling.
- Correct command completion encoding for the tested WaterdogPE transfer path.
- Validate schematic names and reject unsupported or oversized imported data before editing.

## Upstream baseline

The fork is based on [EasyEdit](https://github.com/platz1de/EasyEdit) by platz1de. The upstream `3.1.0` source at [`7502d15a`](https://github.com/platz1de/EasyEdit/commit/7502d15a719167d0612415edf2e5b208e5c8fcc6) is the inherited baseline. The fork has not published a versioned release yet.
