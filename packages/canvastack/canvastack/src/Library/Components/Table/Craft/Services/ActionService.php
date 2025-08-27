<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Services;

/**
 * Handles action button generation and URL management for datatables
 */
class ActionService
{
    public function addActionColumn($datatables, $actionConfig, $data)
    {
        $urlTarget = $data->datatables->useFieldTargetURL ?? 'id';
        
        $datatables->addColumn('action', function($model) use ($actionConfig, $urlTarget) {
            return $this->setRowActionURLs($model, $actionConfig, $urlTarget);
        });
    }

    private function setRowActionURLs($model, $data, $field_target = 'id')
    {
        return canvastack_table_action_button(
            $model,
            $field_target,
            $data['current_url'],
            $data['action']['data'],
            $data['action']['removed']
        );
    }

    public function prepareActionData($model, $current_url, $action_list, $removed_privileges, $button_removed, $buttonsRemoval)
    {
        $action_data = [
            'model' => $model,
            'current_url' => $current_url,
            'action' => [
                'data' => $action_list,
                'removed' => []
            ]
        ];

        // Merge all removal configurations
        $all_removed = array_merge(
            $removed_privileges ?? [],
            $button_removed ?? [],
            $buttonsRemoval ?? []
        );

        $action_data['action']['removed'] = array_unique($all_removed);

        return $action_data;
    }
}