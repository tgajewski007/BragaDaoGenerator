<?php
namespace braga\daogenerator\generator;

/** Internal fragment of DAO generation; called by DAOFileGenerator. */
trait DaoReadFragments
{
	protected function generateGetKey($t)
	{
		$primaryKey = $t->getPk()[0] ?? null;
		$keyExpression = $primaryKey !== null ? '$this->get' . ucfirst($primaryKey->getClassFieldName()) . '()' : '';
		return <<<PHP
			public function getKey()
			{
				return {$keyExpression};
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateStaticGetByDataSourceMethod($t)
	{
		$primaryKey = $t->getPk()[0] ?? null;
		$keyExpression = $primaryKey !== null ? '$db->f("' . $primaryKey->getName() . '")' : '';
		return <<<PHP
			/**
			 * @param DataSource \$db
			 * @return static
			 */
			public static function getByDataSource(DataSource \$db, bool \$forUpdate = false): static
			{
				\$key = {$keyExpression};
				\$object = \\braga\\db\\DaoCache::get(self::class, \$key);
				if(\$object && (!\$forUpdate || \$object->forUpdate))
				{
					return \$object;
				}
				if(!\$object)
				{
					\$object = new static();
				}
				try
				{
					\$object->setAllFromDB(\$db);
					\$object->forUpdate = \$forUpdate;
				}
				catch(\\Throwable \$e)
				{
					\\braga\\db\\DaoCache::remove(self::class, \$key);
					throw \$e;
				}
				\\braga\\db\\DaoCache::put(self::class, \$key, \$object);
				return \$object;
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateStaticGetMethod(Table $t)
	{
		// Reverse pomija tabele bez PK; zachowujemy dotychczasowe generowanie
		// dla modeli tworzonych ręcznie bez klucza, bez zmiany jego polityki.
		$primaryKey = $t->getPk()[0] ?? null;
		$parameterDocumentation = '';
		$parameter = '';
		$condition = '';
		$key = '';
		if($primaryKey !== null)
		{
			$key = '$idDAO';
			$parameterDocumentation = " * @param {$primaryKey->getPHPType()} {$key}";
			$parameter = "{$key} = null";
			$condition = in_array($primaryKey->getType(), [ ColumnType::FLOAT, ColumnType::NUMBER ], true)
				? "is_numeric({$key})" : "!empty({$key})";
		}
		return <<<PHP
			/**
			{$parameterDocumentation}
			 * @return static
			 * @throws ExecutionSqlException
			 * @throws BragaException
			 */
			public static function get({$parameter}): static
			{
				if({$condition})
				{
					\$key = {$key};
					\$object = \\braga\\db\\DaoCache::get(self::class, \$key);
					if(!\$object)
					{
						\$object = new static({$key});
						\\braga\\db\\DaoCache::put(self::class, \$key, \$object);
					}
					return \$object;
				}
				else
				{
					return new static();
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateStaticGetForUpdateMethod(Table $table)
	{
		$primaryKey = $table->getPk()[0] ?? null;
		$key = '$idDAO';
		$parameterDocumentation = " * @param {$primaryKey->getPHPType()} {$key}";
		$parameter = $primaryKey !== null ? "{$key} = null" : '';
		$condition = '';
		if($primaryKey !== null)
		{
			$condition = in_array($primaryKey->getType(), [ ColumnType::FLOAT, ColumnType::NUMBER ], true) ? "is_numeric({$key})" : "!empty({$key})";
		}
		$columnName = $primaryKey?->getName() ?? '';
		$parameterName = mb_strtoupper($columnName);
		$generatedErrorPrefix = $table->getErrorPrefix();
		$invalidKeyErrorCode = $this->exceptionCode($table, '05');
		$notFoundErrorCode = $this->exceptionCode($table, '06');
		$generatedTableName = $table->getName();
		return <<<PHP
			/**
			$parameterDocumentation
			 * @return static
			 * @throws ExecutionSqlException
			 * @throws BragaException
			 */
			public static function getForUpdate({$parameter}): static
			{
				if({$condition})
				{
					\$object = \\braga\\db\\DaoCache::get(self::class, {$key});
					if(\$object && \$object->forUpdate)
					{
						return \$object;
					}
				}
				else
				{
					throw new BragaException("{$generatedErrorPrefix}05 Empty or wrong object id type", {$invalidKeyErrorCode});
				}
				\$db = new DB();
				\$sql = <<<SQL
					SELECT *\x20
					FROM {$table->getName()}\x20
					WHERE {$columnName} = :{$parameterName}\x20
					FOR UPDATE\x20
					SQL;
				\$db->setParam("{$parameterName}", {$key});
				\$db->query(\$sql);
				if(\$db->nextRecord())
				{
					\$retval = static::getByDataSource(\$db, true);
					return \$retval;
				}
				else
				{
					throw new BragaException("{$generatedErrorPrefix}06 {$generatedTableName}(" . {$key} . ")  does not exists", {$notFoundErrorCode});
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateRead(Table $t)
	{
		$primaryKey = $t->getPk()[0] ?? null;
		$key = $primaryKey !== null ? '$' . $primaryKey->getClassFieldName() : '';
		$columnName = $primaryKey?->getName() ?? '';
		$parameterName = mb_strtoupper($columnName);
		// Reverse pomija tabele bez PK; dla modeli ręcznych zachowujemy dotychczasowe SELECT bez WHERE.
		$whereClause = $primaryKey !== null ? "WHERE {$columnName} = :{$parameterName} " : '';
		$binding = $primaryKey !== null ? "\$db->setParam(\"{$parameterName}\", {$key});" : '';
		$generatedClassName = $t->getClassName();
		$generatedTableName = $t->getName();
		$generatedErrorPrefix = $t->getErrorPrefix();
		$generatedErrorCode = $this->exceptionCode($t, '07');
		return <<<PHP
			/**
			 * Method read object of class {$generatedClassName} you can read all of atrib by get...() function
			 * select record from table {$generatedTableName}
			 * @return bool
			 * @throws ExecutionSqlException
			 * @throws \\Throwable
			 * @throws \\braga\\db\\exception\\GeneralSqlException
			 * @throws BragaException
			 */
			protected function retrieve({$key}): bool
			{
				\$db = new DB();
				\$sql = <<<SQL
					SELECT *\x20
					FROM {$t->getName()}\x20
					{$whereClause}
					SQL;
				{$binding}
				\$db->query(\$sql);
				if(\$db->nextRecord())
				{
					\$this->setAllFromDB(\$db);
					return true;
				}
				else
				{
					throw new ExecutionSqlException(\$db, "{$generatedErrorPrefix}07 Read record from table {$generatedTableName} fail", {$generatedErrorCode});
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
}
