<?php
namespace braga\daogenerator\generator;
/**
 * Created on 25-05-2013 15:55:23
 * author Tomasz Gajewski
 * package frontoffice
 * error prefix
 */
class MainFileGenerator
{
	// -------------------------------------------------------------------------
	/**
	 *
	 * @var Project
	 */
	protected $project = null;
	// -------------------------------------------------------------------------
	function __construct(Project $p)
	{
		$this->project = $p;
	}
	// -------------------------------------------------------------------------
	public function GO()
	{
		@mkdir($this->project->getProjectFolder(), 0777, true);
		$file = $this->project->getProjectFolder() . DIRECTORY_SEPARATOR . "objdao.php";
		$code = "<?php\n" . $this->generateDoc() . $this->generateDaoFiles() . $this->generateClassFiles() . "?>";
		if(file_put_contents($file, $code) !== strlen($code))
		{
			throw new \braga\tools\exception\BragaException('BR:40501 Nie udało się zapisać wygenerowanego pliku: ' . $file, 40501);
		}
	}
	// -------------------------------------------------------------------------
	protected function generateClassFiles()
	{
		$generated = "";
		foreach($this->project->getTables() as $t)
			/* @var $t Table */
		{
			$txt = "require_once '" . $this->project->getObjFolder() . "/" . $t->getClassName() . ".php';";
			$generated .= $txt . "\n";
		}
		return $generated;
	}
	// -------------------------------------------------------------------------
	protected function generateDaoFiles()
	{
		$generated = "";
		foreach($this->project->getTables() as $t)
			/* @var $t Table */
		{
			$txt = "require_once '" . $this->project->getDaoFolder() . "/" . $t->getClassName() . "DAO.php';";
			$generated .= $txt . "\n";
		}
		return $generated;
	}
	// -------------------------------------------------------------------------
	protected function generateDoc()
	{
		$generatedDate = date("d-m-Y H:i:s");
		return <<<PHP
		/**
		 * Created on {$generatedDate}
		 * list of files to include
		 * OVERWRITTEN WITHOUT WARNING
		 */

		PHP;
	}
	// -------------------------------------------------------------------------
}
