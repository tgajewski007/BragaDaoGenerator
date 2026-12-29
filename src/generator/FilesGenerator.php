<?php

namespace braga\daogenerator\generator;

/**
 * Created on 10-03-2013 17:00:08
 * author Tomasz Gajewski
 * package frontoffice
 * error prefix
 */
class FilesGenerator
{
	// -------------------------------------------------------------------------
	/**
	 * @var Project
	 */
	static $project = null;
	/**
	 * @var \DOMDocument
	 */
	protected $xmlDocument = null;
	// -------------------------------------------------------------------------
	public static function GO(Project $p)
	{
		self::$project = $p;
		$f = new self();
		$f->init();
		self::validatePrimaryKeys(self::$project);
		self::validateExceptionPrefixes(self::$project);
		$f->prepareDAOFile();
		$f->prepareClassFile();
		// $f->prepareMainFile();
		$f->finish();
	}
	// -------------------------------------------------------------------------
	protected function prepareMainFile()
	{
		$d = new MainFileGenerator(self::$project);
		$d->GO();
	}
	// -------------------------------------------------------------------------
	protected function prepareClassFile()
	{
		$d = new ClassFileGenerator(self::$project);
		$d->GO();
	}
	// -------------------------------------------------------------------------
	protected function prepareDAOFile()
	{
		switch(self::$project->getDataBaseStyle())
		{
			case DataBaseStyle::ORACLE:
				$d = new OracleDAOFileGenerator(self::$project);
				break;
			case DataBaseStyle::PGSQL:
				$d = new PostgreDAOFileGenerator(self::$project);
				break;
			default :
				$d = new DAOFileGenerator(self::$project);
				break;
		}
		$d->GO();
	}
	// -------------------------------------------------------------------------
	protected function init()
	{
		if(file_exists(self::$project->getXmlFile()))
		{
				$this->xmlDocument = new \DOMDocument();
				if(!$this->xmlDocument->load(self::$project->getXmlFile()))
					throw new \braga\tools\exception\BragaException('BR:40301 Cannot read project XML: ' . self::$project->getXmlFile(), 40301);
				$this->readProject();
		}
		self::validatePrimaryKeys(self::$project);
		self::validateExceptionPrefixes(self::$project);
		$this->createXmlDoc();
	}
	// -------------------------------------------------------------------------
	/**
	 * @param Project $p
	 * @return Project
	 */
	public static function loadFromXML(Project $p)
	{
		self::$project = $p;
		if(file_exists(self::$project->getXmlFile()))
		{
				$d = new self();
				$d->xmlDocument = new \DOMDocument();
				if(!$d->xmlDocument->load(self::$project->getXmlFile()))
					throw new \braga\tools\exception\BragaException('BR:40305 Cannot read project XML: ' . self::$project->getXmlFile(), 40305);
				$d->readProject();
				self::validatePrimaryKeys(self::$project);
		}
		self::validateExceptionPrefixes(self::$project);
		return self::$project;
	}

	public static function validatePrimaryKeys(Project $project): void
	{
		foreach($project->getTables() as $table)
		{
			$pk = $table->getPk();
			if(count($pk) > 1)
			{
				$names = array_map(static fn($column) => $column->getName(), array_values($pk));
				throw new \braga\tools\exception\BragaException('BR:40303 Composite primary key in table ' . $table->getName() . ': ' . implode(', ', $names), 40303);
			}
		}
	}

	/** Validate the project prefix and all table prefixes before writing output. */
	public static function validateExceptionPrefixes(Project $project): void
	{
		$projectPrefix = $project->getErrorPrefix();
		if(!is_string($projectPrefix) || !preg_match('/\A[A-Za-z]{2}:\z/', $projectPrefix))
		{
			throw new \braga\tools\exception\BragaException('BR:40306 Project error prefix must be two letters followed by a colon, for example BP:', 40306);
		}
		$seen = [];
		foreach($project->getTables() as $table)
		{
			$prefix = $table->getErrorPrefix();
			if(!is_string($prefix) || !preg_match('/\A[A-Za-z]{2}:[0-9]{3}\z/', $prefix) || substr($prefix, 0, 3) !== $projectPrefix)
			{
				throw new \braga\tools\exception\BragaException('BR:40307 Invalid error prefix for table ' . $table->getName() . '; expected ' . $projectPrefix . ' followed by exactly three digits', 40307);
			}
			if(isset($seen[$prefix]))
			{
				throw new \braga\tools\exception\BragaException('BR:40308 Duplicate error prefix ' . $prefix . ' for tables ' . $seen[$prefix] . ' and ' . $table->getName(), 40308);
			}
			$seen[$prefix] = $table->getName();
		}
	}
	// -------------------------------------------------------------------------
	protected function readProject()
	{
		$p = $this->xmlDocument->getElementsByTagName("project")->item(0);
		if(!$p) throw new \braga\tools\exception\BragaException('BR:40302 Project XML has no project element', 40302);
		foreach($p->getElementsByTagName('table') as $xmlTable)
		{
			$names = [];
			foreach($xmlTable->getElementsByTagName('column') as $xmlColumn)
				if($xmlColumn->getAttribute('pk') === 'true') $names[] = $xmlColumn->getAttribute('name');
			if(count($names) > 1)
				throw new \braga\tools\exception\BragaException('BR:40304 Composite primary key in table ' . $xmlTable->getAttribute('name') . ': ' . implode(', ', $names), 40304);
		}

		if(!is_null($p->getAttribute("name")))
		{
			if(self::$project->getName() == "Project1")
			{
				self::$project->setName($p->getAttribute("name"));
			}
		}
		if(!is_null($p->getAttribute("author")))
		{
			if(is_null(self::$project->getAuthor()))
			{
				self::$project->setAuthor($p->getAttribute("author"));
			}
		}
		if(!is_null($p->getAttribute("errorPrefix")))
		{
			if(is_null(self::$project->getErrorPrefix()))
			{
				self::$project->setErrorPrefix($p->getAttribute("errorPrefix"));
			}
		}
		if(!is_null($p->getAttribute("namespace")))
		{
			if(is_null(self::$project->getNameSpace()))
			{
				self::$project->setNameSpace($p->getAttribute("namespace"));
			}
		}
		if(!is_null($p->getAttribute("dataBaseStyle")))
		{
			if(is_null(self::$project->getDataBaseStyle()))
			{
				self::$project->setDataBaseStyle($p->getAttribute("dataBaseStyle"));
			}
		}
		$tables = $p->getElementsByTagName("table");

		// odczyt tablic
		$tmp = array();
		foreach($tables as $t)
			/** @var \DOMElement $t */
		{
			$table = Table::import($t);
			if(!self::$project->isTableExists($table))
			{
				self::$project->addTable($table);
				$tmp[$table->getKey()] = $table;
			}
		}
		// odczyt column
		foreach($tables as $t)
			/** @var \DOMElement $t */
		{
			$table = Table::import($t);
			if(isset($tmp[$table->getKey()]))
			{
				foreach($t->getElementsByTagName("column") as $c)
					/** @var \DOMElement $c */
				{
					$column = Column::import($c);
					$tmp = self::$project->getTables();
					$tmp[$table->getKey()]->addColumn($column);
				}
				foreach($t->getElementsByTagName("fk") as $c)
					/** @var \DOMElement $c */
				{
					$fk = ForeginKey::import($c);
					$tmp = self::$project->getTables();
					$tmp[$table->getKey()]->addFK($fk);
				}
			}
		}
	}
	// -------------------------------------------------------------------------
	protected function createXmlDoc()
	{
		$this->xmlDocument = new \DOMDocument("1.0", "UTF-8");
		$p = new \DOMElement("project", null);
		$this->xmlDocument->appendChild($p);
		$p->setAttribute("name", self::$project->getName());
		$p->setAttribute("author", self::$project->getAuthor());
		$p->setAttribute("errorPrefix", self::$project->getErrorPrefix());
		$p->setAttribute("namespace", self::$project->getNameSpace());
		$p->setAttribute("dataBaseStyle", self::$project->getDataBaseStyle());

		foreach(self::$project->getTables() as $table)
			/* @var $table Table */
		{
			$t = new \DOMElement("table");
			$p->appendChild($t);
			$table->export($t);
			foreach($table->getColumny() as $columna)
				/* @var $columna Column */
			{
				$c = new \DOMElement("column");
				$t->appendChild($c);
				$columna->export($c);
			}

			foreach($table->getFk() as $fk)
				/* @var $fk ForeginKey */
			{
				$k = new \DOMElement("fk");
				$t->appendChild($k);
				$fk->export($k);
			}
		}
	}
	// -------------------------------------------------------------------------
	protected function finish()
	{
		$dir = dirname(self::$project->getXmlFile());
		@mkdir($dir, 0777, true);
		$this->xmlDocument->formatOutput = true;
		$this->xmlDocument->save(self::$project->getXmlFile());
	}
	// -------------------------------------------------------------------------
}
?>
