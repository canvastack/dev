<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Support;

/**
 * Debugging and inspection utility for datatables
 */
class Inspector
{
    public static function inspect($data)
    {
        // This method can be used for debugging and logging datatables operations
        // Implementation depends on your logging/debugging needs
        
        if (config('app.debug')) {
            // Log the inspection data if in debug mode
            \Log::info('Datatables Inspection', $data);
        }
        
        return $data;
    }
}