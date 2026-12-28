<?php

namespace platz1de\EasyEdit;

use platz1de\EasyEdit\command\CommandManager;
use platz1de\EasyEdit\command\defaults\brush\BrushCommand;
use platz1de\EasyEdit\command\defaults\brush\DrawCommand;
use platz1de\EasyEdit\command\defaults\clipboard\CopyCommand;
use platz1de\EasyEdit\command\defaults\clipboard\ClearClipboardCommand;
use platz1de\EasyEdit\command\defaults\clipboard\SchematicCommand;
use platz1de\EasyEdit\command\defaults\clipboard\FlipCommand;
use platz1de\EasyEdit\command\defaults\clipboard\LoadSchematicCommand;
use platz1de\EasyEdit\command\defaults\clipboard\PasteCommand;
use platz1de\EasyEdit\command\defaults\clipboard\RotateCommand;
use platz1de\EasyEdit\command\defaults\clipboard\SaveSchematicCommand;
use platz1de\EasyEdit\command\defaults\generation\CubeCommand;
use platz1de\EasyEdit\command\defaults\generation\TreeCommand;
use platz1de\EasyEdit\command\defaults\generation\IslandCommand;
use platz1de\EasyEdit\command\defaults\generation\DecorationCommand;
use platz1de\EasyEdit\command\defaults\generation\PyramidCommand;
use platz1de\EasyEdit\command\defaults\generation\CylinderCommand;
use platz1de\EasyEdit\command\defaults\generation\NoiseCommand;
use platz1de\EasyEdit\command\defaults\generation\SphereCommand;
use platz1de\EasyEdit\command\defaults\history\HistoryAccessCommand;
use platz1de\EasyEdit\command\defaults\movement\ThruCommand;
use platz1de\EasyEdit\command\defaults\movement\UnstuckCommand;
use platz1de\EasyEdit\command\defaults\movement\UpCommand;
use platz1de\EasyEdit\command\defaults\selection\AliasedContextCommand;
use platz1de\EasyEdit\command\defaults\selection\BiomeCommand;
use platz1de\EasyEdit\command\defaults\selection\ChunkCommand;
use platz1de\EasyEdit\command\defaults\selection\CountCommand;
use platz1de\EasyEdit\command\defaults\selection\DeselectCommand;
use platz1de\EasyEdit\command\defaults\selection\ExtendCommand;
use platz1de\EasyEdit\command\defaults\selection\ExtinguishCommand;
use platz1de\EasyEdit\command\defaults\selection\GenericPositionCommand;
use platz1de\EasyEdit\command\defaults\selection\MoveCommand;
use platz1de\EasyEdit\command\defaults\selection\NaturalizeCommand;
use platz1de\EasyEdit\command\defaults\selection\OverlayCommand;
use platz1de\EasyEdit\command\defaults\selection\ReplaceCommand;
use platz1de\EasyEdit\command\defaults\selection\SetCommand;
use platz1de\EasyEdit\command\defaults\selection\SelectionModeCommand;
use platz1de\EasyEdit\command\defaults\selection\MaskCommand;
use platz1de\EasyEdit\command\defaults\selection\SizeCommand;
use platz1de\EasyEdit\command\defaults\selection\SmoothCommand;
use platz1de\EasyEdit\command\defaults\selection\StackCommand;
use platz1de\EasyEdit\command\defaults\selection\ViewCommand;
use platz1de\EasyEdit\command\defaults\utility\BenchmarkCommand;
use platz1de\EasyEdit\command\defaults\utility\BlockInfoCommand;
use platz1de\EasyEdit\command\defaults\utility\ClearInventoryCommand;
use platz1de\EasyEdit\command\defaults\utility\BuilderRodCommand;
use platz1de\EasyEdit\command\defaults\utility\CancelCommand;
use platz1de\EasyEdit\command\defaults\utility\DrainCommand;
use platz1de\EasyEdit\command\defaults\utility\FillCommand;
use platz1de\EasyEdit\command\defaults\utility\HelpCommand;
use platz1de\EasyEdit\command\defaults\utility\ItemInfoCommand;
use platz1de\EasyEdit\command\defaults\utility\LineCommand;
use platz1de\EasyEdit\command\defaults\utility\PasteStatesCommand;
use platz1de\EasyEdit\command\defaults\utility\StatusCommand;
use platz1de\EasyEdit\command\defaults\utility\WandCommand;
use platz1de\EasyEdit\command\FlagRemapAlias;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\environment\MainThreadHandler;
use platz1de\EasyEdit\environment\ThreadEnvironmentHandler;
use platz1de\EasyEdit\listener\ChunkRefreshListener;
use platz1de\EasyEdit\listener\DefaultEventListener;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use platz1de\EasyEdit\thread\EditAdapter;
use platz1de\EasyEdit\thread\EditThread;
use platz1de\EasyEdit\utils\ConfigManager;
use platz1de\EasyEdit\world\clientblock\Registry;
use platz1de\EasyEdit\world\clientblock\RegistryUpdateTask;
use pocketmine\plugin\PluginBase;
use pocketmine\Server;
use pocketmine\utils\AssumptionFailedError;

class EasyEdit extends PluginBase
{
	private static EasyEdit $instance;
	private static ThreadEnvironmentHandler $environment;

	public function onEnable(): void
	{
		self::$instance = $this;
		self::setEnvironment(new MainThreadHandler());

		if (!is_dir(self::getSchematicPath()) && !mkdir(self::getSchematicPath(), 0777, true) && !is_dir(self::getSchematicPath())) {
			throw new AssumptionFailedError("Failed to created schematic directory");
		}

		$thread = new EditThread(Server::getInstance()->getLogger());
		$thread->start();

		ConfigManager::load();

		$this->getScheduler()->scheduleRepeatingTask(new EditAdapter(), 1);

		DefaultEventListener::init();
		Server::getInstance()->getPluginManager()->registerEvents(ChunkRefreshListener::getInstance(), $this);

		CommandManager::registerCommands([
			//Selection
			new GenericPositionCommand(1),
			new GenericPositionCommand(2),
			new GenericPositionCommand(1, true),
			new GenericPositionCommand(2, true),
			new SelectionModeCommand(),
			new MaskCommand(),
			new DeselectCommand(),
			new ExtendCommand(),
			new SetCommand("/set", ConfigManager::builderToolsCompatibility() ? ["/change"] : []),
			new ReplaceCommand(),
			new OverlayCommand(),
			new NaturalizeCommand(),
			new SmoothCommand(),
			new AliasedContextCommand(SelectionContext::center(), "/center", ["/middle"]),
			new AliasedContextCommand(SelectionContext::walls(), "/walls", ["/wall"]),
			new AliasedContextCommand(SelectionContext::hollow(), "/sides", array_merge(["/side", "/hset", "/hollow"], ConfigManager::builderToolsCompatibility() ? ["/outline"] : [])),
			new MoveCommand(),
			$stack = new StackCommand(),
			new FlagRemapAlias($stack, new SingularCommandFlag("insert"), "/istack"),
			new CountCommand(),
			new BiomeCommand(),
			new ChunkCommand(),
			new SizeCommand(),
			new ExtinguishCommand(),
			new ViewCommand(),

			//History
			new HistoryAccessCommand(true), //undo
			new HistoryAccessCommand(false), //redo

			//Clipboard
			$copy = new CopyCommand(),
			new FlagRemapAlias($copy, new SingularCommandFlag("remove"), "/cut"),
			$paste = new PasteCommand(),
			new FlagRemapAlias($paste, IntegerCommandFlag::with(DynamicPasteTask::MODE_REPLACE_AIR, "mode"), "/insert"),
			new FlagRemapAlias($paste, IntegerCommandFlag::with(DynamicPasteTask::MODE_ONLY_SOLID, "mode"), "/merge"),
			new FlagRemapAlias($paste, IntegerCommandFlag::with(DynamicPasteTask::MODE_REPLACE_SOLID, "mode"), "/rpaste"),
			new RotateCommand(),
			new FlipCommand(),
			new ClearClipboardCommand(),
			new SchematicCommand(),
			new LoadSchematicCommand(),
			new SaveSchematicCommand(),

			//Generation
			new TreeCommand(),
			new IslandCommand(),
			new DecorationCommand(),
			$pyramid = new PyramidCommand(),
			new FlagRemapAlias($pyramid, new SingularCommandFlag("hollow"), "/hpyramid"),
			$sphere = new SphereCommand(),
			new FlagRemapAlias($sphere, new SingularCommandFlag("hollow"), "/hsphere", ["/hsph", "/hollowsphere"]),
			$cylinder = new CylinderCommand(),
			new FlagRemapAlias($cylinder, new SingularCommandFlag("hollow"), "/hcylinder", ["/hcy", "/hcyl", "/hollowcylinder"]),
			new NoiseCommand(),
			$cube = new CubeCommand(),
			new FlagRemapAlias($cube, new SingularCommandFlag("hollow"), "/hcube", ["/hollowcube", "/hcb"]),

			//Utility
			new HelpCommand(),
			...(ConfigManager::builderToolsCompatibility() ? [new HelpCommand(true)] : []),
			new BrushCommand(),
			...(ConfigManager::builderToolsCompatibility() ? [new DrawCommand()] : []),
			...(ConfigManager::builderToolsCompatibility() ? [new SetCommand("/fill"), new FillCommand("/flood")] : [new FillCommand()]),
			new DrainCommand(),
			new LineCommand(),
			new BlockInfoCommand(),
			new BuilderRodCommand(),
			new StatusCommand(),
			new CancelCommand(),
			new BenchmarkCommand(),
			new PasteStatesCommand(),
			new WandCommand(),
			new ItemInfoCommand(ConfigManager::builderToolsCompatibility()),
			new ClearInventoryCommand(),

			// Movement
			new ThruCommand(),
			new UnstuckCommand(),
			new UpCommand()
		]);

		Registry::registerToNetwork();
		Server::getInstance()->getAsyncPool()->addWorkerStartHook(function (int $workerId): void {
			Server::getInstance()->getAsyncPool()->submitTaskToWorker(new RegistryUpdateTask(), $workerId); //keep the registry in sync
		});
	}

	protected function onDisable(): void
	{
		EditThread::getInstance()->quit();
	}

	/**
	 * @return EasyEdit
	 */
	public static function getInstance(): self
	{
		return self::$instance;
	}

	public static function setEnvironment(ThreadEnvironmentHandler $environment): void
	{
		if (isset(self::$environment)) {
			throw new AssumptionFailedError("Environment already set");
		}
		self::$environment = $environment;
	}

	/**
	 * Use this class to call all potential thread specific methods (e.g. chunk loading)
	 * @return ThreadEnvironmentHandler
	 */
	public static function getEnv(): ThreadEnvironmentHandler
	{
		return self::$environment;
	}

	/**
	 * @return string
	 * @internal
	 */
	public static function getResourcePathLegacy(): string
	{
		return self::getInstance()->getFile() . "resources";
	}

	/**
	 * @return string
	 */
	public static function getSchematicPath(): string
	{
		return self::getInstance()->getDataFolder() . "schematics" . DIRECTORY_SEPARATOR;
	}

	/**
	 * @return string
	 */
	public static function getCachePath(): string
	{
		return self::getInstance()->getDataFolder() . "cache" . DIRECTORY_SEPARATOR;
	}
}
