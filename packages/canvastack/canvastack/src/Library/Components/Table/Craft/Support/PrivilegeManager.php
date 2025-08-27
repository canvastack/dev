<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Support;

use Canvastack\Canvastack\Controllers\Core\Craft\Includes\Privileges;

/**
 * Manages privileges and action permissions for datatables
 */
class PrivilegeManager
{
    use Privileges;

    public function setupActions($data, $config, $table_name)
    {
        $privileges = $this->set_module_privileges();
        $column_data = $data->datatables->columns;
        
        $action_list = $this->determineActionList($column_data, $table_name);
        $removed_privileges = $this->calculateRemovedPrivileges($privileges, $action_list);
        $buttonsRemoval = $column_data[$table_name]['button_removed'] ?? [];
        
        return [
            'model' => null, // Will be set later
            'current_url' => canvastack_current_url(),
            'action' => [
                'data' => $action_list,
                'removed' => $this->mergeRemovedActions($removed_privileges, $data, $buttonsRemoval)
            ]
        ];
    }

    private function determineActionList($column_data, $table_name)
    {
        if (!isset($column_data[$table_name]['actions'])) {
            return [];
        }

        $actions = $column_data[$table_name]['actions'];
        $action_default = ['view', 'insert', 'edit', 'delete'];

        if ($actions === true) {
            return $action_default;
        } elseif (is_array($actions)) {
            return array_merge_recursive_distinct($action_default, $actions);
        }

        return [];
    }

    private function calculateRemovedPrivileges($privileges, $action_list)
    {
        if ($privileges['role_group'] <= 1) {
            return [];
        }

        if (empty($privileges['role'])) {
            return [];
        }

        $actions = null;
        $allowed_actions = [];

        if (function_exists('routelists_info') && !empty(strpos(json_encode($privileges['role']), routelists_info()['base_info']))) {
            foreach ($privileges['role'] as $roles) {
                if (canvastack_string_contained($roles, routelists_info()['base_info'])) {
                    $routename = routelists_info($roles)['last_info'];
                    
                    $this->mapRouteToAction($routename, $actions, $allowed_actions);
                }
            }

            if (!empty($actions)) {
                foreach ($action_list as $list_item) {
                    if (isset($actions[routelists_info()['base_info']][$list_item])) {
                        $allowed_actions[] = $actions[routelists_info()['base_info']][$list_item];
                    } elseif (!in_array($list_item, ['view', 'insert', 'edit', 'delete'])) {
                        $allowed_actions[] = $list_item;
                    }
                }
            }
        }

        return array_diff($action_list, $allowed_actions);
    }

    private function mapRouteToAction($routename, &$actions, &$allowed_actions)
    {
        $base_info = routelists_info()['base_info'];
        
        if (in_array($routename, ['index', 'show', 'view'])) {
            $actions[$base_info]['view'] = 'view';
        } elseif (in_array($routename, ['create', 'insert'])) {
            $actions[$base_info]['insert'] = 'insert';
        } elseif (in_array($routename, ['edit', 'modify', 'update'])) {
            $actions[$base_info]['edit'] = 'edit';
        } elseif (in_array($routename, ['destroy', 'delete'])) {
            $actions[$base_info]['delete'] = 'delete';
        }
    }

    private function mergeRemovedActions($removed_privileges, $data, $buttonsRemoval)
    {
        $base_removed = $data->datatables->button_removed ?? [];
        
        $all_removed = array_merge(
            $removed_privileges,
            $base_removed,
            $buttonsRemoval
        );

        return array_unique($all_removed);
    }
}