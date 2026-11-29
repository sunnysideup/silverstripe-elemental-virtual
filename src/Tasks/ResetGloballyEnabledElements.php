<?php

namespace DNADesign\ElementalVirtual\Tasks;

use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Dev\BuildTask;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DB;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

class ResetGloballyEnabledElements extends BuildTask
{
    protected static string $commandName = 'elemental-virtual-reset-globally-enabled';

    protected string $title = 'Reset Globally Enabled elements';

    protected static string $description = "Reset individual elements 'AvailableGlobally' setting via the YAML config";

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        // get all classes of BaseElement
        $elementClasses = ClassInfo::subclassesFor(BaseElement::class);
        $default = Config::inst()->get(BaseElement::class, 'default_global_elements') ? 1 : 0;

        $table = BaseElement::singleton()->baseTable();
        $tables = [
            $table => 'ID',
            $table . '_Live' => 'ID',
            $table . '_Versions' => 'RecordID',
        ];

        // first update all to the default
        foreach (array_keys($tables) as $tableName) {
            DB::query(sprintf('UPDATE "%s" SET "AvailableGlobally" = %d', $tableName, $default));
        }

        foreach ($elementClasses as $class) {
            $isGlobal = Config::inst()->get($class, 'default_global_elements') ? 1 : 0;
            $ids = $class::get()->getIDList();
            if (!empty($ids)) {
                $idStr = implode(',', array_map('intval', $ids));
                foreach ($tables as $tableName => $idColumn) {
                    DB::query(sprintf(
                        'UPDATE "%s" SET "AvailableGlobally" = %d WHERE "%s" IN (%s)',
                        $tableName,
                        $isGlobal,
                        $idColumn,
                        $idStr
                    ));
                }
            }
        }

        return Command::SUCCESS;
    }
}
