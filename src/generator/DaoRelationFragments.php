<?php
namespace braga\daogenerator\generator;

/** Internal fragment of DAO generation; called by DAOFileGenerator. */
trait DaoRelationFragments
{
	protected function generateGetAllForForeginColumn(Table $table)
	{
		$generated = "";
		foreach($table->getFk() as $fk)
		{
			$fkTable = $fk->getTable();
			$functioName = "getAllBy";
			foreach($fk->getColumn() as $c)
				/* @var $c ConnectedColumn */
			{
				$classFieldName = Column::convertFieldNameToClassName($c->fkColumnName);
				if(substr($classFieldName, 0, 2) == "id")
				{
					$functioName .= substr($classFieldName, 2);
				}
				else
				{
					$functioName .= $classFieldName;
				}
			}

			$generatedClassName = $table->getClassName();
			$generatedNamespace = $this->project->getNameSpace();
			$generatedObjectFolder = $this->project->getObjFolder();
			$generatedClassName2 = $fkTable->getClassName();
			$generatedObjectVariable = lcfirst($fkTable->getClassName());
			$conditions = [];
			$separator = "WHERE";
			foreach($fk->getColumn() as $c)
			{
				foreach($table->getColumny() as $column)
				{
					if($c->fkColumnName == $column->getName())
					{
						$val = mb_strtoupper($column->getName());
						$conditions[] = "{$separator} {$column->getName()} = :{$val} ";
						$separator = "AND";
					}
				}
			}
			$bindings = [];
			foreach($fk->getColumn() as $connectedColumn)
			{
				foreach($table->getColumny() as $column)
				{
					if($connectedColumn->fkColumnName == $column->getName())
					{
						foreach($fk->getTable()->getPk() as $pkColumn)
						{
							if($pkColumn->getName() == $connectedColumn->pkColumnName)
							{
								$parameterName = mb_strtoupper($column->getName());
								$objectName = lcfirst($fkTable->getClassName());
								$getterName = ucfirst($pkColumn->getClassFieldName());
								$bindings[] = "\$db->setParam(\"{$parameterName}\", \${$objectName}->get{$getterName}());";
							}
						}
					}
				}
			}

			$conditionLines = implode("\n\t\t\t\t", $conditions);
			$bindingLines = implode("\n\t\t", $bindings);
			$generated .= <<<PHP
				/**
				 * Methods return colection of  {$generatedClassName}
				 * @return \\braga\\db\\Collection|\\{$generatedNamespace}{$generatedObjectFolder}\\{$generatedClassName}[]
				 */
				public static function {$functioName}({$generatedClassName2}DAO \${$generatedObjectVariable}, \$forUpdate = false): \\braga\\db\\Collection
				{
					\$prototype = \\{$generatedNamespace}{$generatedObjectFolder}\\{$generatedClassName}::get();
					\$prototype->forUpdate = \$forUpdate;
					\$forUpdateString = \$forUpdate ? "FOR UPDATE " : "";
					\$db = new DB();
					\$sql = <<<SQL
						SELECT *\x20
						FROM {$table->getName()}\x20
						{$conditionLines}
						{\$forUpdateString};
						SQL;
					{$bindingLines}
					\$db->query(\$sql);
					return new \\braga\\db\\Collection(\$db, \$prototype, (bool)\$forUpdate);
				}
				// -----------------------------------------------------------------------------------------------------------------

			PHP;
		}
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateGetterObject(Table $table)
	{
		$generated = "";
		foreach($table->getFk() as $fk)
		{
			$arguments = [];
			$functionName = "get";
			foreach($fk->getTable()->getPk() as $c)
			{
				foreach($fk->getColumn() as $cc)
				{
					if($c->getName() == $cc->pkColumnName)
					{
						foreach($table->getColumny() as $x)
						{
							if($x->getName() == $cc->fkColumnName)
							{
								$arguments[] = "\$this->get" . ucfirst($x->getClassFieldName()) . "()";
								if(substr($x->getClassFieldName(), 0, 2) == "id")
								{
									$functionName .= substr($x->getClassFieldName(), 2);
								}
								else
								{
									$functionName .= $x->getClassFieldName();
								}
							}
						}
					}
				}
			}
			$generatedNamespace = $this->project->getNameSpace();
			$generatedObjectFolder = $this->project->getObjFolder();
			$relatedClassName = $fk->getTable()->getClassName();
			$generatedParameters = implode(", ", $arguments);
			$generated .= <<<PHP
				/**
				 * @return \\{$generatedNamespace}{$generatedObjectFolder}\\{$relatedClassName}
				 * @throws ExecutionSqlException
				 * @throws BragaException
				 */
				public function {$functionName}(\$forUpdate = false): \\{$generatedNamespace}{$generatedObjectFolder}\\{$relatedClassName}
				{
					if(\$forUpdate)
					{
						return \\{$generatedNamespace}{$generatedObjectFolder}\\{$relatedClassName}::getForUpdate({$generatedParameters});
					}
					else
					{
						return \\{$generatedNamespace}{$generatedObjectFolder}\\{$relatedClassName}::get({$generatedParameters});
					}
				}
				// -----------------------------------------------------------------------------------------------------------------

			PHP;
		}
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateSetterObject(Table $table)
	{
		$generated = "";
		foreach($table->getFk() as $fk)
		{
			$values = [];
			foreach($fk->getTable()->getPk() as $c)
			{
				foreach($fk->getColumn() as $cc)
				{
					if($c->getName() == $cc->pkColumnName)
					{
						foreach($table->getColumny() as $x)
						{
							if($x->getName() == $cc->fkColumnName)
							{
								$values[] = "\$" . lcfirst($fk->getTable()->getClassName()) . "->get" . ucfirst($c->getClassFieldName()) . "()";
								if(substr($x->getClassFieldName(), 0, 2) == "id")
								{
									$functionName = substr($x->getClassFieldName(), 2);
								}
								else
								{
									$functionName = $x->getClassFieldName();
								}
							}
						}
					}
				}
			}
			$generatedClassName3 = $fk->getTable()->getClassName();
			$generatedObjectVariable2 = lcfirst($fk->getTable()->getClassName());
			$assignments = [];
			foreach($values as $value)
			{
				$assignments[] = "\$this->id" . ucfirst($functionName) . " = " . $value . ";";
			}
			$assignmentLines = implode("\n\t\t", $assignments);
			$generated .= <<<PHP
				/**
				 * @param {$generatedClassName3}DAO \${$generatedObjectVariable2}
				 * @return static
				 */
				public function set{$functionName}({$generatedClassName3}DAO \${$generatedObjectVariable2}): static
				{
					{$assignmentLines}
					return \$this;
				}
				// -----------------------------------------------------------------------------------------------------------------

			PHP;
		}
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
	protected function generateGetterCollection(Table $table)
	{
		$generated = "";
		foreach($this->project->getTables() as $t)
		{
			if($t != $table)
			{
				foreach($t->getFk() as $fk)
					/* @var $fk ForeginKey */
				{
					if($fk->getTableName() == $table->getName() && $fk->getTableSchema() == $table->getSchema())
					{
						$functionName = "getAllBy";
						$objectName = "";
						foreach($fk->getColumn() as $c)
							/* @var $c ConnectedColumn */
						{
							$classFieldName = Column::convertFieldNameToClassName($c->fkColumnName);
							if(substr($classFieldName, 0, 2) == "id")
							{
								$objectName .= substr($classFieldName, 2);
								$functionName .= substr($classFieldName, 2);
							}
							else
							{
								$objectName .= $classFieldName;
								$functionName .= $classFieldName;
							}
						}

						$generatedClassName4 = $t->getClassName();
						$generatedNamespace = $this->project->getNameSpace();
						$generatedObjectFolder = $this->project->getObjFolder();
						$generated .= <<<PHP
							/**
							 * Methods returns colection of objects {$generatedClassName4}
							 * @return \\braga\\db\\Collection|\\{$generatedNamespace}{$generatedObjectFolder}\\{$generatedClassName4}[]
							 */
							public function get{$generatedClassName4}sFor{$objectName}(\$forUpdate = false): \\braga\\db\\Collection
							{
								return \\{$generatedNamespace}{$generatedObjectFolder}\\{$generatedClassName4}::{$functionName}(\$this, \$forUpdate);
							}
							// -----------------------------------------------------------------------------------------------------------------

						PHP;
					}
				}
			}
		}
		return $generated;
	}
	// -----------------------------------------------------------------------------------------------------------------
}
