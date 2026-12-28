# Plugin API

Trusted server plugins can call `EasyEditApi::setCuboid()` from the server thread. Declare EasyEdit as a dependency in your plugin metadata and check `EasyEditApi::VERSION` when supporting multiple API versions. In the example, `$world` is a loaded `pocketmine\world\World` supplied by the calling plugin.

```php
use platz1de\EasyEdit\api\EasyEditApi;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;

EasyEditApi::setCuboid($world, new Vector3(0, 70, 0), new Vector3(3, 70, 3), VanillaBlocks::STONE())
    ->onComplete(function (int $changed, ?string $error): void {
        // A null error indicates success.
    });
```

Both corners are inclusive and must be in a loaded world. The plugin must authorize the caller and choose an appropriate area size. Completion runs on the server thread. The callback receives the number of changed blocks and an error message on failure or cancellation. A failed or cancelled operation can leave partial changes in the world.

The API releases its temporary history when the operation finishes. It does not add entries to a player's undo history. Server operators can cancel the currently running edit with `//cancel`, which can affect another plugin's operation. API version 1 has no per-operation cancellation or rollback.
