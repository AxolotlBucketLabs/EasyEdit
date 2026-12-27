<?php

declare(strict_types=1);

$server = getenv("AXOLOTL_PM_DIR");
if ($server === false || !is_file($server . "/vendor/autoload.php")) {
	throw new RuntimeException("Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with Composer dependencies installed");
}

require_once $server . "/vendor/autoload.php";
