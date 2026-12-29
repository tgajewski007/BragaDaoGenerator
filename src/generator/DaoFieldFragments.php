<?php
namespace braga\daogenerator\generator;

/** Internal fragment of DAO generation; called by DAOFileGenerator. */
trait DaoFieldFragments
{
	protected function generateGetters(Table $table)
	{
		$generated = "";
		foreach($table->getColumny() as $column)
		{
			$generated .= $this->generateGetter($column);
		}
		return $generated;
	}
	protected function generateOriginalProperties(Table $table)
	{
		$fields = [];
		foreach($table->getColumny() as $column)
		{
			$name = ucfirst($column->getClassFieldName());
			$type = $column->getPHPType();
			$fields[] = <<<PHP
				private ?{$type} \$original{$name} = null;
			PHP;
		}
		if(!$fields) return '';
		$fieldLines = ltrim(implode("\n", $fields));
		return <<<PHP
			{$fieldLines}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateOriginalSetters(Table $table)
	{
		$methods = [];
		foreach($table->getColumny() as $column)
		{
			$name = ucfirst($column->getClassFieldName());
			$type = $column->getPHPType();
			$methods[] = <<<PHP
				private function setOriginal{$name}(?{$type} \$value): void
				{
					\$this->original{$name} = \$value;
				}
				// -----------------------------------------------------------------------------------------------------------------

			PHP;
		}
		return implode('', $methods);
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateOriginalGetters(Table $table)
	{
		$methods = [];
		foreach($table->getColumny() as $column)
		{
			$name = ucfirst($column->getClassFieldName());
			$type = $column->getPHPType();
			$methods[] = <<<PHP
				public function getOriginal{$name}(): ?{$type}
				{
					return \$this->original{$name};
				}
				// -----------------------------------------------------------------------------------------------------------------

			PHP;
		}
		return implode('', $methods);
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateOriginalValueHelpers(Table $table)
	{
		$captures = [];
		foreach($table->getColumny() as $column)
		{
			$name = ucfirst($column->getClassFieldName());
			$captures[] = <<<PHP
					\$this->setOriginal{$name}(\$this->{$column->getClassFieldName()});
			PHP;
		}
		$pk = array_values($table->getPk());
		if(count($pk) === 1)
		{
			$captures[] = <<<PHP
					\$this->persistedKey = \$this->{$pk[0]->getClassFieldName()};
			PHP;
		}
		$keyCheck = '';
		if(count($pk) === 1)
		{
			$field = $pk[0]->getClassFieldName();
			$getter = 'get' . ucfirst($field);
			$prefix = $table->getErrorPrefix();
			$code = $this->exceptionCode($table, '09');
			$keyCheck = <<<PHP
				if(\$this->persistedKey !== \$this->{$field} || \$this->persistedKey !== \$this->{$getter}())
				{
					throw new \\braga\\tools\\exception\\BragaException('{$prefix}09 Cannot change a persisted primary key', {$code});
				}
			PHP;
		}
		$captureLines = ltrim(implode("\n", $captures));
		$keyCheck = str_replace("\n", "\n\t", ltrim($keyCheck));
		return <<<PHP
			private function captureOriginalValues(): void
			{
				{$captureLines}
			}
			// -----------------------------------------------------------------------------------------------------------------
			private function assertPrimaryKeyUnchanged(): void
			{
				{$keyCheck}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateGetter(Column $c)
	{
		$generatedAccessorName = ucfirst($c->getClassFieldName());
		$generatedFieldName = $c->getClassFieldName();
		return <<<PHP
			/**
			 * @return ?{$c->getPHPType()}
			 */
			public function get{$generatedAccessorName}(): ?{$c->getPHPType()}
			{
				return \$this->{$generatedFieldName};
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateIsReaded()
	{
		return <<<PHP
			protected function isReaded(): bool
			{
				return \$this->readed;
			}
			// -----------------------------------------------------------------------------------------------------------------
			protected function setReaded()
			{
				\$this->readed = true;
			}
			// -----------------------------------------------------------------------------------------------------------------
			public function isForUpdate(): bool
			{
				return \$this->forUpdate;
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateSetter(Column $c, string $functionAccess = "public")
	{
		$generatedAccessorName = ucfirst($c->getClassFieldName());
		$setterBody = '';
		switch($c->getType())
		{
			case ColumnType::CHAR:
			case ColumnType::VARCHAR:
				$generatedFieldName = $c->getClassFieldName();
				$generatedColumnSize = $c->getSize();
				$setterBody = <<<PHP
						if(empty(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = null;
						}
						else
						{
							\$this->{$generatedFieldName} = mb_substr(\${$generatedFieldName}, 0, {$generatedColumnSize});
						}

				PHP;
				break;
			case ColumnType::NUMBER:
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						if(is_numeric(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = intval(\${$generatedFieldName});
						}
						else
						{
							\$this->{$generatedFieldName} = null;
						}

				PHP;
				break;
			case ColumnType::DATE:
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						if(empty(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = null;
						}
						else
						{
							\$this->{$generatedFieldName} = date(PHP_DATE_FORMAT, strtotime(\${$generatedFieldName}));
						}

				PHP;
				break;
			case ColumnType::TIME:
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						if(empty(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = null;
						}
						else
						{
							\$this->{$generatedFieldName} = date(PHP_TIME_FORMAT, strtotime(\${$generatedFieldName}));
						}

				PHP;
				break;
			case ColumnType::DATETIME:
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						if(empty(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = null;
						}
						else
						{
							\$this->{$generatedFieldName} = date(PHP_DATETIME_FORMAT, strtotime(\${$generatedFieldName}));
						}

				PHP;
				break;
			case ColumnType::FLOAT:
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						if(is_numeric(\${$generatedFieldName}))
						{
							\$this->{$generatedFieldName} = floatval(\${$generatedFieldName});
						}
						else
						{
							\$this->{$generatedFieldName} = null;
						}

				PHP;
				break;
			case ColumnType::TEXT:
			case ColumnType::ENUM:
			default :
				$generatedFieldName = $c->getClassFieldName();
				$setterBody = <<<PHP
						\$this->{$generatedFieldName} = \${$generatedFieldName};
				PHP;
				break;
		}
		$setterBody = trim($setterBody, "\t\n");
		return <<<PHP
			/**
			 * @param {$c->getPHPType()}|null \${$c->getClassFieldName()}
			 * @return static
			 */
			{$functionAccess} function set{$generatedAccessorName}(\${$c->getClassFieldName()}): static
			{
				{$setterBody}
				return \$this;
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// ------------------------------------------------------------------------------------------------------------------
	protected function generateSetters(Table $t)
	{
		$generated = "";
		foreach($t->getColumny() as $column)
		{
			if(!$column->isDatabaseGenerated())
			{
				$generated .= $this->generateSetter($column);
			}
			else
			{
				$generated .= $this->generateSetter($column, "private");
			}
		}
		return $generated;
	}
	// ------------------------------------------------------------------------------------------------------------------
	protected function generateSetAllFromDB(Table $t)
	{
		$generatedClassName = $t->getClassName();
		$setters = [];
		foreach($t->getColumny() as $c)
			/* @var $c Column */
		{
			$setter = ucfirst($c->getClassFieldName());
			$key = $c->getKey();
			$setters[] = <<<PHP
					\$this->set{$setter}(\$db->f("{$key}"));
			PHP;
		}
		$setterLines = ltrim(implode("\n", $setters));
		return <<<PHP
			/**
			 * Methods set all atributes in object of class {$generatedClassName} from object class DB
			 * @return void
			 */
			protected function setAllFromDB(DataSource \$db): void
			{
				{$setterLines}
				\$this->setReaded();
				\$this->captureOriginalValues();
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// ------------------------------------------------------------------------------------------------------------------
	protected function generateConstruktor(Table $t)
	{
		$parameters = [];
		$conditions = [];
		$arguments = [];
		$parameterDocumentation = [];
		foreach($t->getPk() as $c)
			/* @var $c Column */
		{
			$parameterDocumentation[] = "@param {$c->getPHPType()} \${$c->getClassFieldName()}";
			$parameters[] = "\${$c->getClassFieldName()} = null";
			$conditions[] = "!is_null(\${$c->getClassFieldName()})";
			$arguments[] = "\${$c->getClassFieldName()}";
		}
		$generatedParameters = implode(", ", $parameters);
		$generatedConditions = implode(" && ", $conditions);

		$generatedArguments = implode(", ", $arguments);
		$generatedErrorPrefix = $t->getErrorPrefix();
		$generatedTableName = $t->getName();
		$generatedKeyExpression = implode(" . \", \".", $arguments);
		$generatedErrorCode = $this->exceptionCode($t, '01');
		$parameterDocumentation = implode("\n\t * ", $parameterDocumentation);
		$generated = <<<PHP
			/**
			 * {$parameterDocumentation}
			 * @throws ExecutionSqlException
			 * @throws BragaException
			 */
			protected function __construct({$generatedParameters})
			{
				if({$generatedConditions})
				{
					if(!\$this->retrieve({$generatedArguments}))
					{
						throw new BragaException("{$generatedErrorPrefix}01 {$generatedTableName}(" . {$generatedKeyExpression} . ")  does not exists", {$generatedErrorCode});
					}
				}
			}
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateProperties(Table $table)
	{
		$properties = [];
		foreach($table->getColumny() as $column)
		{
			$properties[] = <<<PHP
				protected ?{$column->getPHPType()} \${$column->getClassFieldName()} = null;
			PHP;
		}
		$propertyLines = ltrim(implode("\n", $properties));
		return <<<PHP
			// -----------------------------------------------------------------------------------------------------------------
			/**
			 * @var static[]
			 */
			private int|string|float|null \$persistedKey = null;
			// -----------------------------------------------------------------------------------------------------------------
			{$propertyLines}
			protected bool \$readed = false;
			protected bool \$forUpdate = false;
			// -----------------------------------------------------------------------------------------------------------------

		PHP;
	}
	// -----------------------------------------------------------------------------------------------------------------
}
