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
		$body = $this->generateAutoConvert()
			. $this->generateCheck()
			. $this->generateSave($t)
			. $this->generateKill($t)
			. $this->generateGetAllExample($t);
		return $this->generateClassDocumentation($t) . $this->generateClassHead($t, $body);
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateAutoConvert()
	{
		return <<<PHP
			/**
			 * Normalizes or completes object data before validation and saving.
			 * Called by save() before check() for both new and existing objects.
			 * Add conversions or automatically calculated values required by your business rules.
			 *
			 * @throws BragaException If the data cannot be converted.
			 */
			protected function autoConvert(): void
			{
				// TODO: Normalize or complete object data when needed.
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateCheck()
	{
		return <<<PHP
			/**
			 * Validates object data before saving.
			 * Called by save() after autoConvert() for both new and existing objects.
			 * Add business validation rules here and throw an exception when a rule fails.
			 * A successful validation returns normally without a value.
			 *
			 * @throws BragaException If the object data is invalid.
			 */
			protected function check(): void
			{
				// TODO: Validate object data and throw an exception if it is invalid.
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateGetAllExample($t)
	{
		$generatedClassName = $t->getClassName();
		return <<<PHP
			/**
			 * Example of loading a collection of {$generatedClassName} objects.
			 * The query may use joins, subqueries and WHERE conditions, but its result
			 * must contain exactly the columns of the table represented by this class,
			 * so each row can be mapped to an object. Select only that table's columns
			 * (for example, SELECT table_alias.*) and pass the result and static::get()
			 * to Collection as shown below. Do not select columns from joined tables.
			 * Access additional properties and related objects through the entity model.
			 * Adapt the query or use this method as a template for other collection queries.
			 * Pass true to getAll(true) when the loaded objects are intended for updates;
			 * Collection passes this mode to getByDataSource() while loading each object.
			 * This flag alone does not add SQL row locks. If locking is required, use an
			 * appropriate transaction and add the database-specific locking clause to the query.
			 *
			 * @param bool \$forUpdate Load objects in update mode; false by default.
			 * @return Collection|static[]
			 * @throws \\Throwable If the query or object loading fails.
			 */
			public static function getAll(bool \$forUpdate = false): Collection
			{
				// TODO: Adapt this example query to the application's needs.
				\$db = new DB();
				\$sql = <<<SQL
					SELECT {$t->getName()}.*\x20
					FROM {$t->getName()}\x20
					SQL;
				\$db->query(\$sql);
				return new Collection(\$db, static::get(), \$forUpdate);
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
			 * Removes this {$generatedClassName} object from the database.
			 * By default, destroy() performs a physical delete.
			 * For soft deletion, replace the call to destroy() with code that sets
			 * a deletion property (for example, a deletion date) and returns save().
			 * Ensure collection and lookup queries exclude soft-deleted objects when needed.
			 *
			 * @return bool Whether the operation succeeded.
			 * @throws BragaException If the operation fails.
			 * @throws \\Throwable If another error occurs during deletion.
			 */
			public function kill(): bool
			{
				// TODO: Replace with a soft delete if required by the application.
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
			 * Saves this {$generatedClassName} object to the database.
			 * First normalizes data with autoConvert(), then validates it with check().
			 * Creates a new record or updates an existing one according to isReaded().
			 * Before updating an existing object, load it with getForUpdate() or from
			 * a collection loaded in update mode, within an appropriate transaction.
			 * Exceptions from conversion or validation stop the save before the database write.
			 *
			 * @return bool Whether the operation succeeded.
			 * @throws BragaException If conversion, validation or saving fails.
			 * @throws \\Throwable If another error occurs during saving.
			 */
			public function save(): bool
			{
				\$this->autoConvert();
				\$this->check();
				if(\$this->isReaded())
				{
					return \$this->update();
				}
				else
				{
					return \$this->create();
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
		 * Generated by BragaDAOGenerator ver {$generatedVersion}
		 */

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
}

