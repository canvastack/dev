<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft;

use Canvastack\Canvastack\Library\Components\Table\Craft\Core\DatatablesProcessor;
use Canvastack\Canvastack\Library\Components\Table\Craft\Services\FilterService;
use Canvastack\Canvastack\Controllers\Core\Craft\Includes\Privileges;

/**
 * Main Datatables Entry Point
 * Coordinates between different services to process datatable requests
 */
class Datatables
{
    use Privileges;

    private DatatablesProcessor $processor;
    private FilterService $filterService;
    
    public $filter_model = [];
    public $filter_datatables = [];

    public function __construct()
    {
        $this->processor = new DatatablesProcessor();
        $this->filterService = new FilterService();
    }

    /**
     * Main processing method that delegates to DatatablesProcessor
     */
    public function process($method, $data, $filters = [], $filter_page = [])
    {
        return $this->processor->process($method, $data, $filters, $filter_page);
    }

    /**
     * Filter datatable method that delegates to FilterService
     */
    public function filter_datatable($request)
    {
        $this->filter_datatables = $this->filterService->filter_datatable($request);
    }

    /**
     * Initialize filter datatables method that delegates to FilterService
     */
    public function init_filter_datatables($get = [], $post = [], $connection = null)
    {
        return $this->filterService->init_filter_datatables($get, $post, $connection);
    }
}