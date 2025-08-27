<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Core;

use Canvastack\Canvastack\Models\Admin\System\DynamicTables;
use Canvastack\Canvastack\Library\Components\Table\Craft\Services\ImageService;
use Canvastack\Canvastack\Library\Components\Table\Craft\Services\ActionService;
use Canvastack\Canvastack\Library\Components\Table\Craft\Support\PrivilegeManager;
use Yajra\DataTables\DataTables as DataTable;

/**
 * Core processor for datatables operations
 * Handles the main processing logic and coordination
 */
class DatatablesProcessor
{
    private QueryBuilder $queryBuilder;
    private ColumnFormatter $columnFormatter;
    private ImageService $imageService;
    private ActionService $actionService;
    private PrivilegeManager $privilegeManager;

    public function __construct()
    {
        $this->queryBuilder = new QueryBuilder();
        $this->columnFormatter = new ColumnFormatter();
        $this->imageService = new ImageService();
        $this->actionService = new ActionService();
        $this->privilegeManager = new PrivilegeManager();
    }

    public function process($method, $data, $filters = [], $filter_page = [])
    {
        // Initialize model and basic configuration
        $config = $this->initializeConfiguration($method, $data);
        
        // Build the query
        $queryResult = $this->queryBuilder->buildQuery($config, $data, $filters);
        
        // Setup privileges and actions
        $actionConfig = $this->privilegeManager->setupActions($data, $config, $queryResult['table_name']);
        
        // Create DataTable instance
        $datatables = $this->createDataTableInstance($queryResult, $config);
        
        // Apply column formatting
        $this->columnFormatter->applyFormatting($datatables, $data, $config, $queryResult);
        
        // Apply image column processing
        $this->imageService->processImageColumns($datatables, $queryResult['model']);
        
        // Add action column
        $this->actionService->addActionColumn($datatables, $actionConfig, $data);
        
        // Generate final result
        return $this->generateResult($datatables, $data->datatables->records['index_lists']);
    }

    private function initializeConfiguration($method, $data)
    {
        $model_type = $data->datatables->model[$method['difta']['name']]['type'];
        $model_source = $data->datatables->model[$method['difta']['name']]['source'];
        
        $config = [
            'model_type' => $model_type,
            'model_source' => $model_source,
            'table_name' => null,
            'first_field' => 'id',
            'blacklists' => ['password', 'action', 'no']
        ];

        if ($model_type === 'model') {
            $config['table_name'] = $model_source->getTable();
        } elseif ($model_type === 'sql') {
            // Handle SQL type if needed
        }

        // Adjust first field and blacklists based on column configuration
        if (!in_array('id', $data->datatables->columns[$config['table_name']]['lists'])) {
            $config['first_field'] = $data->datatables->columns[$config['table_name']]['lists'][0];
            $config['blacklists'] = ['password', 'action', 'no', 'id'];
        }

        return $config;
    }

    private function createDataTableInstance($queryResult, $config)
    {
        return DataTable::of($queryResult['model'])
            ->setTotalRecords($queryResult['limit']['total'])
            ->setFilteredRecords($queryResult['limit']['total'])
            ->blacklist($config['blacklists'])
            ->smart(true);
    }

    private function generateResult($datatables, $indexLists)
    {
        if ($indexLists === true) {
            return $datatables->addIndexColumn()->make(true);
        } else {
            return $datatables->make();
        }
    }
}