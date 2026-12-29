<?php
namespace braga\daogenerator\generator;
/**
 * Created on 23-03-2013 14:29:33
 * author Tomasz Gajewski
 * package frontoffice
 * error prefix
 */
class ClassFileGenerator extends DAOFileGenerator
{
	// -----------------------------------------------------------------------------------------------------------------
	// -----------------------------------------------------------------------------------------------------------------
	public function GO()
	{
		FilesGenerator::validatePrimaryKeys($this->project);
		FilesGenerator::validateExceptionPrefixes($this->project);
		foreach($this->project->getTables() as $t)
			/* @var $t Table */
		{
			@mkdir($this->project->getProjectFolder() . DIRECTORY_SEPARATOR . $this->project->getObjFolder(), 0777, true);
			$file = $this->project->getProjectFolder() . $this->project->getObjFolder() . DIRECTORY_SEPARATOR . $t->getClassName() . ".php";
			if(!file_exists($file))
			{
				$code = "<?php\n" . $this->generateNameSpace($t) . $this->prepareClass($t);
				$this->writeFile($file, $code);
			}
		}
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateNameSpace(Table $t)
	{
		if(strlen($this->project->getNameSpace()) > 0)
		{
			$generatedNamespace = $this->project->getNameSpace();
			$generatedDaoFolder = $this->project->getDaoFolder();
			$generatedClassName = $t->getClassName();
			$databaseNamespace = match ($this->project->getDataBaseStyle())
			{
				DataBaseStyle::PGSQL => 'pgsql',
				DataBaseStyle::ORACLE => 'oracle',
				default => 'mysql',
			};
			$databaseImport = 'use braga\\db\\' . $databaseNamespace . '\\DB;';
			return <<<PHP
			namespace {$generatedNamespace}obj;

			use braga\db\BusinesObject;
			use braga\db\Collection;
			use {$generatedNamespace}{$generatedDaoFolder}\\{$generatedClassName}DAO;
			{$databaseImport}
			use braga\tools\exception\BragaException;

			PHP;
		}
		return "";
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function prepareClass(Table $t)
	{
		$body = $this->generateCheck($t)
			. $this->generateSave($t)
			. $this->generateKill($t)
			. $this->generateGetAllExample($t);
		return $this->generateClassDocumentation($t) . $this->generateClassHead($t, $body);
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateCheck($t)
	{
		return <<<PHP
			/**
			 * Methods validate data before save
			 * @return true
			 * @throw BragaException
			 */
			protected function check(): bool
			{
				// TODO: add special validate
				return true;
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateGetAllExample($t)
	{
		return <<<PHP
			/**
			 * This method returns a collection of objects
			 * @return Collection|static[]
			 */
			public static function getAll(): Collection
			{
				// TODO: this is example of method selecting multi rec from table
				\$db = new DB();
				\$sql = <<<SQL
					SELECT *\x20
					FROM {$t->getName()}\x20
					SQL;
				\$db->query(\$sql);
				return new Collection(\$db, static::get(), false);
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateKill($t)
	{
		$generatedClassName = $t->getClassName();
		return <<<PHP
			/**
			 * Method removes an object of class {$generatedClassName}
			 * @return true
			 * @throw BragaException
			 */
			public function kill(): bool
			{
				// TODO: this method may be changed when record can not be deleted from table
				return \$this->destroy();
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateSave($t)
	{
		$generatedClassName = $t->getClassName();
		return <<<PHP
			/**
			 * Method saves the object of the class {$generatedClassName}
			 * @return true
			 * @throw BragaException
			 */
			public function save(): bool
			{
				// TODO: please set attrib independens of clients ex lastupdate
				if(\$this->check())
				{
					if(\$this->isReaded())
					{
						return \$this->update();
					}
					else
					{
						return \$this->create();
					}
				}
				else
				{
					return false;
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateClassHead(Table $t, string $body): string
	{
		$generatedClassName = $t->getClassName();
		$classBody = str_ends_with($body, "\n") ? substr($body, 0, -1) : $body;
		return <<<PHP
		class {$generatedClassName} extends {$generatedClassName}DAO implements BusinesObject
		{
			// -----------------------------------------------------------------------------------------------------------------
			{$classBody}
		}

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateClassDocumentation(Table $t)
	{
		$generatedDate = date("d-m-Y H:i:s");
		$generatedAuthor = $this->project->getAuthor();
		$generatedProjectName = $this->project->getName();
		$generatedErrorPrefix = $t->getErrorPrefix();
		$generatedVersion = Project::VERSION;
		return <<<PHP
		/**
		 * Created on {$generatedDate}
		 * @author {$generatedAuthor}
		 * @package {$generatedProjectName}
		 * error prefix {$generatedErrorPrefix}
		 * Generated by SimplePHPDAOClassGenerator ver {$generatedVersion}
		 */

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	// -----------------------------------------------------------------------------------------------------------------
}
?>
