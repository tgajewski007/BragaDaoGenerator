<?php
namespace braga\daogenerator\generator;
/**
 * Created on 23-03-2013 07:57:30
 * author Tomasz Gajewski
 * package frontoffice
 * error prefix
 */
class DAOFileGenerator
{
	use DaoReadFragments, DaoWriteFragments, DaoRelationFragments, DaoFieldFragments;
	// -----------------------------------------------------------------------------------------------------------------
	/**
	 * @var Project
	 */
	protected $project = null;
	// -----------------------------------------------------------------------------------------------------------------
	function __construct(Project $p)
	{
		$this->project = $p;
	}
	protected function exceptionCode(Table $table, string $suffix): int
	{
		preg_match('/\A[A-Za-z]{2}:([0-9]{3})\z/', $table->getErrorPrefix(), $matches);
		return (int)($matches[1] . $suffix);
	}
	// -----------------------------------------------------------------------------------------------------------------
	public function GO()
	{
		FilesGenerator::validatePrimaryKeys($this->project);
		FilesGenerator::validateExceptionPrefixes($this->project);
		foreach($this->project->getTables() as $t)
			/* @var     $t Table */
		{
			$path = $this->project->getProjectFolder() . $this->project->getDaoFolder() . DIRECTORY_SEPARATOR . $t->getClassName() . "DAO.php";
			@mkdir(dirname($path), 0777, true);
			$code = "<?php\n" . $this->generateNameSpace($t) . $this->prepareClass($t);
			$this->writeFile($path, $code);
		}
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function prepareClass(Table $t)
	{
		$body = $this->generateProperties($t)
			. $this->generateOriginalProperties($t)
			. $this->generateConstruktor($t)
			. $this->generateStaticGetMethod($t)
			. $this->generateStaticGetForUpdateMethod($t)
			. $this->generateStaticGetByDataSourceMethod($t)
			. $this->generateIsReaded()
			. $this->generateSetters($t)
			. $this->generateSetterObject($t)
			. $this->generateOriginalSetters($t)
			. $this->generateGetters($t)
			. $this->generateGetKey($t)
			. $this->generateGetterCollection($t)
			. $this->generateGetterObject($t)
			. $this->generateOriginalGetters($t)
			. $this->generateOriginalValueHelpers($t)
			. $this->generateRead($t)
			. $this->generateCreate($t)
			. $this->generateUpdate($t)
			. $this->generateDestroy($t)
			. $this->generateSetAllFromDB($t)
			. $this->generateGetAllForForeginColumn($t);
		$classBody = str_ends_with($body, "\n") ? substr($body, 0, -1) : $body;
		return $this->generateClassDocumentation($t) . $this->generateClassHead($t, $classBody);
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateClassHead(Table $t, string $body): string
	{
		$generatedClassName = $t->getClassName();
		return <<<PHP
		class {$generatedClassName}DAO implements DAO
		{
		{$body}
		}

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateClassDocumentation(Table $t)
	{
		$generatedAuthor = $this->project->getAuthor();
		$generatedProjectName = $this->project->getName();
		$generatedErrorPrefix = $t->getErrorPrefix();
		$generatedVersion = Project::VERSION;
		return <<<PHP
		/**
		 * @author {$generatedAuthor}
		 * @package {$generatedProjectName}
		 * error prefix {$generatedErrorPrefix}
		 * Genreated by BragaDaoGenereator ver {$generatedVersion}
		 * class generated automatically, please do not modify under pain of OVERWRITTEN WITHOUT WARNING
		 */

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateNameSpace(Table $t)
	{
		$generated = "";
		if(strlen($this->project->getNameSpace()) > 0)
		{
			$generatedNamespace = $this->project->getNameSpace();
			$generated .= <<<PHP
			namespace {$generatedNamespace}dao;

			use braga\\db\\DAO;
			use braga\\db\\DaoCache;
			use braga\\db\\DataSource;
			use braga\\db\\exception\\ExecutionSqlException;

			PHP;
			if($this->project->getDataBaseStyle() == DataBaseStyle::PGSQL)
			{
				$generated .= "use braga\db\pgsql\DB;\n";
			}
			elseif($this->project->getDataBaseStyle() == DataBaseStyle::ORACLE)
			{
				$generated .= "use braga\db\oracle\DB;\n";
			}
			else
			{
				$generated .= "use braga\db\mysql\DB;\n";
			}
			$generated .= "use braga\\tools\\exception\\BragaException;\n";
		}
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function writeFile(string $path, string $code): void
	{
		if(file_put_contents($path, $code) !== strlen($code))
		{
			throw new \braga\tools\exception\BragaException('BR:40401 Nie udało się zapisać wygenerowanego pliku: ' . $path, 40401);
		}
	}
	// -----------------------------------------------------------------------------------------------------------------
}
// =============================================================================
function RandomStringLetterOnly($dlugosc)
{
	$keychars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
	$randkey = "";
	$max = strlen($keychars) - 1;
	for($i = 0; $i < $dlugosc; $i++)
	{
		$randkey .= substr($keychars, rand(0, $max), 1);
	}
	return $randkey;
}
?>
