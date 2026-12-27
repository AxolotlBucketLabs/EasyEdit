<?php

namespace platz1de\EasyEdit\command;

use platz1de\EasyEdit\session\Session;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;

abstract class OverloadedCommand extends EasyEditCommand
{
	/**
	 * @var array<string, SubCommand>
	 */
	private array $children = [];

	/**
	 * @param string       $name
	 * @param SubCommand[] $subcommands
	 * @param string[]     $permissions
	 * @param string[]     $aliases
	 */
	public function __construct(string $name, array $subcommands, private bool $defaultToFirst, array $permissions, array $aliases = [])
	{
		parent::__construct($name, $permissions, $aliases);
		foreach ($subcommands as $cmd) {
			foreach ($cmd->getNames() as $n) {
				$this->children[$n] = $cmd;
			}
		}
	}

	public function getExecutor(array &$args): CommandExecutor
	{
		if (isset($args[0]) && isset($this->children[strtolower($args[0])])) {
			$name = strtolower($args[0]);
			array_shift($args);
			return $this->children[$name];
		}
		return $this->defaultToFirst ? $this->children[array_key_first($this->children)] : $this;
	}

	/**
	 * @return CommandOverload[]
	 */
	public function getCompletionOverloads(Session $session): array
	{
		$result = [];
		$seen = [];
		foreach ($this->children as $child) {
			$id = spl_object_id($child);
			if (isset($seen[$id])) {
				continue;
			}
			$seen[$id] = true;
			$selector = CommandParameter::enum("type", new CommandHardEnum(
				"EasyEditType" . substr(hash("sha256", get_class($child)), 0, 16),
				array_values($child->getNames())
			), 0);
			foreach ($child->getCompletionOverloads($session) as $overload) {
				$result[] = new CommandOverload(false, [$selector, ...$overload->getParameters()]);
			}
		}
		return $result;
	}
}
