<?php
namespace braga\daogenerator\generator;

/** Internal fragment of DAO generation; called by DAOFileGenerator. */
trait DaoWriteFragments
{
	protected function generateDestroy(Table $t)
	{
		$primaryKey = $t->getPk()[0] ?? null;
		$generatedClassName = $t->getClassName();
		$generatedTableName = $t->getName();
		$whereCondition = '';
		$parameterBinding = '';
		if($primaryKey !== null)
		{
			$columnName = $primaryKey->getName();
			$parameterName = mb_strtoupper($columnName);
			$getter = 'get' . ucfirst($primaryKey->getClassFieldName());
			$whereCondition = "WHERE {$columnName} = :{$parameterName} ";
			$parameterBinding = "\$db->setParam(\"{$parameterName}\", \$this->{$getter}());";
		}
		$generatedErrorPrefix = $t->getErrorPrefix();
		$generatedErrorCode = $this->exceptionCode($t, '04');
		return <<<PHP
			/**
			 * Method removes object of class {$generatedClassName}
			 * removed are record from table {$generatedTableName}
			 * @return bool
			 * @throws ExecutionSqlException
			 * @throws \\Throwable
			 * @throws \\braga\\db\\exception\\GeneralSqlException
			 * @throws BragaException
			 */
			protected function destroy(): bool
			{
				\$this->assertPrimaryKeyUnchanged();
				\$db = new DB();
				\$sql = <<<SQL
					DELETE\x20
					FROM {$generatedTableName}\x20
					{$whereCondition}
					SQL;
				{$parameterBinding}
				try
				{
					\$db->query(\$sql);
				}
				finally
				{
					\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
				}
				if(1 == \$db->getRowAffected())
				{
					return true;
				}
				else
				{
					throw new ExecutionSqlException(\$db, "{$generatedErrorPrefix}04 Delete record from table {$generatedTableName} fail", {$generatedErrorCode});
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateUpdate(Table $t)
	{
		$data = array();
		$primaryKey = $t->getPk()[0] ?? null;
		foreach($t->getColumny() as $column)
			/* @var $column Column */
		{
			if(!$column->isPK() && $column instanceof Column
				&& !($this->project->getDataBaseStyle() === DataBaseStyle::PGSQL && $column->isDatabaseGenerated()))
			{
				$data[$column->getKey()] = $column;
			}
		}

		$generatedClassName = $t->getClassName();
		$generatedTableName = $t->getName();
		$generatedErrorPrefix = $t->getErrorPrefix();
		$saveWithoutLockCode = $this->exceptionCode($t, '08');

		$columns = array();
		$params = array();
		foreach($t->getColumny() as $column)
		{
			$columns[$column->getName()] = $column->getName();
			$params[$column->getName()] = preg_replace("/[^A-Z1-9]/", "", strtoupper($column->getName()));
			if(strlen($params[$column->getName()]) == 0)
			{
				$params[$column->getName()] = RandomStringLetterOnly(8);
			}
		}

		$sqlLines = [];
		$separator = "SET";
		foreach($data as $column)
		{
			$sqlLines[] = "{$separator} {$columns[$column->getName()]} = :{$params[$column->getName()]} ";
			$separator = ",";
		}
		if($primaryKey !== null)
		{
			$sqlLines[] = "WHERE {$primaryKey->getName()} = :{$params[$primaryKey->getName()]} ";
		}
		$sqlAssignmentsAndConditions = implode("\n\t\t\t", $sqlLines);
		$columnsToBind = $primaryKey !== null ? [ $primaryKey->getKey() => $primaryKey ] + $data : $data;
		$bindings = [];
		foreach($columnsToBind as $column)
		{
			$parameterName = $params[$column->getName()];
			$getter = 'get' . ucfirst($column->getClassFieldName());
			if($column->getType() == ColumnType::BLOB)
			{
				$bindings[] = "\$db->setParam(\"{$parameterName}\", \$this->{$getter}(), \\PDO::PARAM_LOB);";
			}
			else
			{
				$bindings[] = "\$db->setParam(\"{$parameterName}\", \$this->{$getter}());";
			}
		}
		$parameterBindings = implode("\n\t\t", $bindings);
		$updateErrorCode = $this->exceptionCode($t, '03');
		return <<<PHP
			/**
			 * Method change object of class {$generatedClassName}
			 * update record in table {$generatedTableName}
			 * @return bool
			 * @throws \\Throwable
			 * @throws \\braga\\db\\exception\\GeneralSqlException
			 * @throws ExecutionSqlException
			 */
			protected function update(): bool
			{
				\$this->assertPrimaryKeyUnchanged();
				if(!\$this->forUpdate)
				{
					if(\\braga\\db\\DaoWritePolicy::requireLock())
					{
						throw new \\braga\\tools\\exception\\BragaException('{$generatedErrorPrefix}08 SaveWithoutLock', {$saveWithoutLockCode});
					}
					\\braga\\graylogger\\BaseLogger::exception(new \\braga\\tools\\exception\\BragaException("{$generatedErrorPrefix}08 SaveWithoutLock", {$saveWithoutLockCode}), \\Monolog\\Level::Critical, [ "id" => \$this->getKey(), "class" => "{$generatedClassName}" ]);
				}
				\$db = new DB();
				\$sql = <<<SQL
					UPDATE {$generatedTableName}\x20
					{$sqlAssignmentsAndConditions}
					SQL;
				{$parameterBindings}
				try
				{
					\$db->query(\$sql);
				}
				catch(\\Throwable \$e)
				{
					\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					throw \$e;
				}
				if(1 == \$db->getRowAffected())
				{
					\$cached = \\braga\\db\\DaoCache::get(self::class, \$this->getKey());
					if(\$cached !== \$this)
					{
						\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					}
					\$this->captureOriginalValues();
					return true;
				}
				else
				{
					\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					throw new \\braga\\db\\exception\\ExecutionSqlException(\$db, "{$generatedErrorPrefix}03 Update record in table {$generatedTableName} fail", {$updateErrorCode});
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateCreate(Table $t)
	{
		$data = array();
		$primaryKey = $t->getPk()[0] ?? null;
		foreach($t->getColumny() as $column)
		{
			if($column->isPK())
			{
				if(!$column->isAutoGenerated())
				{
					$data[$column->getKey()] = $column;
				}
			}
			else
			{
				$data[$column->getKey()] = $column;
			}
		}

		$generatedClassName = $t->getClassName();
		$generatedTableName = $t->getName();

		$columns = array();
		$params = array();
		foreach($data as $column)
		{
			if(!$column->isDatabaseGenerated())
			{
				$columns[$column->getName()] = $column->getName();
				$params[$column->getName()] = preg_replace("/[^A-Z1-9]/", "", strtoupper($column->getName()));
				if(strlen($params[$column->getName()]) == 0)
				{
					$params[$column->getName()] = RandomStringLetterOnly(8);
				}
			}
		}
		$generatedColumnNames = implode(", ", $columns);
		$generatedParameterNames = implode(", :", $params);

		$bindings = [];
		foreach($data as $column)
		{
			if(!$column->isDatabaseGenerated())
			{
				$parameterName = $params[$column->getName()];
				$getter = 'get' . ucfirst($column->getClassFieldName());
				if($column->getType() == ColumnType::BLOB)
				{
					$bindings[] = "\$db->setParam(\"{$parameterName}\", \$this->{$getter}(), \\PDO::PARAM_LOB);";
				}
				else
				{
					$bindings[] = "\$db->setParam(\"{$parameterName}\", \$this->{$getter}());";
				}
			}
		}

		$parameterBindings = implode("\n\t\t", $bindings);
		$generatedPrimaryKey = '';
		if($primaryKey !== null && $primaryKey->isAutoGenerated())
		{
			$setter = 'set' . ucfirst($primaryKey->getClassFieldName());
			$generatedPrimaryKey = "\$this->{$setter}(\$db->getLastInsertID());";
		}
		$generatedErrorPrefix = $t->getErrorPrefix();
		$insertErrorCode = $this->exceptionCode($t, '02');
		return <<<PHP
			/**
			 * Methods add object of class {$generatedClassName}
			 * insert record into table {$generatedTableName}
			 * @return bool
			 * @throws \\Throwable
			 * @throws \\braga\\db\\exception\\GeneralSqlException
			 * @throws ExecutionSqlException
			 */
			protected function create(): bool
			{
				\$db = new DB();
				\$sql = <<<SQL
					INSERT INTO {$generatedTableName} ({$generatedColumnNames})\x20
					VALUES (:{$generatedParameterNames})\x20
					SQL;
				{$parameterBindings}
				try
				{
					\$db->query(\$sql);
				}
				catch(\\Throwable \$e)
				{
					if(\$this->getKey() !== null)
					{
						\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					}
					throw \$e;
				}
				if(1 == \$db->getRowAffected())
				{
					{$generatedPrimaryKey}
					\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					\$this->captureOriginalValues();
					\$this->setReaded();
					return true;
				}
				else
				{
					if(\$this->getKey() !== null)
					{
						\\braga\\db\\DaoCache::remove(self::class, \$this->getKey());
					}
					throw new \\braga\\db\\exception\\ExecutionSqlException(\$db, "{$generatedErrorPrefix}02 Insert record into table {$generatedTableName} fail", {$insertErrorCode});
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
}
