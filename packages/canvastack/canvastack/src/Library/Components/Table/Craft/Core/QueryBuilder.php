<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Core;

use Canvastack\Canvastack\Models\Admin\System\DynamicTables;

/**
 * Handles query building logic for datatables
 */
class QueryBuilder
{
    public function buildQuery($config, $data, $filters = [])
    {
        $table_name = $config['table_name'];
        $model_source = $config['model_source'];
        $first_field = $config['first_field'];
        
        // Initialize model
        if ($config['model_type'] === 'model') {
            $model_data = $model_source;
        } elseif ($config['model_type'] === 'sql') {
            $model_data = new DynamicTables($model_source);
        }

        // Handle model processing if exists
        if (!empty($data->datatables->modelProcessing[$table_name])) {
            canvastack_model_processing_table($data->datatables->modelProcessing, $table_name);
        }

        // Apply joins if foreign keys exist
        $joinFields = ["{$table_name}.*"];
        if (!empty($data->datatables->columns[$table_name]['foreign_keys'])) {
            $joinData = $this->applyJoins($model_data, $data->datatables->columns[$table_name]['foreign_keys'], $table_name);
            $model_data = $joinData['model'];
            $joinFields = $joinData['fields'];
        }

        // Apply conditions
        $model_data = $this->applyConditions($model_data, $data, $table_name);

        // Apply filters
        $model_data = $this->applyFilters($model_data, $filters, $table_name, $first_field);

        // Apply pagination
        $limit = $this->calculatePagination($model_data);
        $model_data->skip($limit['start'])->take($limit['length']);

        // Apply ordering
        $this->applyOrdering($model_data, $data, $table_name);

        return [
            'model' => $model_data,
            'table_name' => $table_name,
            'join_fields' => $joinFields,
            'limit' => $limit
        ];
    }

    private function applyJoins($model_data, $foreign_keys, $table_name)
    {
        $fieldsets = [];
        $joinFields = ["{$table_name}.*"];

        foreach ($foreign_keys as $fkey1 => $fkey2) {
            $ftables = explode('.', $fkey1);
            $model_data = $model_data->leftJoin($ftables[0], $fkey1, '=', $fkey2);
            $fieldsets[$ftables[0]] = canvastack_get_table_columns($ftables[0]);
        }

        foreach ($fieldsets as $fstname => $fieldRows) {
            foreach ($fieldRows as $fieldset) {
                if ($fieldset === 'id') {
                    $joinFields[] = "{$fstname}.{$fieldset} as {$fstname}_{$fieldset}";
                } else {
                    $joinFields[] = "{$fstname}.{$fieldset}";
                }
            }
        }

        return [
            'model' => $model_data->select($joinFields),
            'fields' => $joinFields
        ];
    }

    private function applyConditions($model_data, $data, $table_name)
    {
        $where_conditions = [];
        
        if (!empty($data->datatables->conditions[$table_name]['where'])) {
            foreach ($data->datatables->conditions[$table_name]['where'] as $conditional_where) {
                if (!is_array($conditional_where['value'])) {
                    $where_conditions['o'][] = [
                        $conditional_where['field_name'],
                        $conditional_where['operator'],
                        $conditional_where['value']
                    ];
                } else {
                    $where_conditions['i'][$conditional_where['field_name']] = $conditional_where['value'];
                }
            }

            if (!empty($where_conditions['o'])) {
                $model_data = $model_data->where($where_conditions['o']);
            }

            if (!empty($where_conditions['i'])) {
                foreach ($where_conditions['i'] as $field => $values) {
                    $model_data = $model_data->whereIn($field, $values);
                }
            }
        }

        return $model_data;
    }

    private function applyFilters($model_data, $filters, $table_name, $first_field)
    {
        if (empty($filters) || $filters !== true) {
            return $model_data->where("{$table_name}.{$first_field}", '!=', null);
        }

        $fstrings = [];
        foreach ($filters as $name => $value) {
            $excluded_params = ['filters', 'draw', 'columns', 'order', 'start', 'length', 'search', 'difta', '_token', '_'];
            
            if (!in_array($name, $excluded_params) && $value !== '') {
                if (!is_array($value)) {
                    $fstrings[] = [$name => urldecode($value)];
                } else {
                    foreach ($value as $val) {
                        $fstrings[] = [$name => urldecode($val)];
                    }
                }
            }
        }

        if (!empty($fstrings)) {
            $processed_filters = [];
            foreach ($fstrings as $fdata) {
                foreach ($fdata as $fkey => $fvalue) {
                    $processed_filters[$fkey][] = $fvalue;
                }
            }

            if (!empty($processed_filters)) {
                $fconds = [];
                foreach ($processed_filters as $fieldname => $rowdata) {
                    foreach ($rowdata as $dataRow) {
                        $fconds[$fieldname] = $dataRow;
                    }
                }
                return $model_data->where($fconds);
            }
        }

        return $model_data;
    }

    private function calculatePagination($model_data)
    {
        $limitTotal = count($model_data->get());
        
        $limit = [
            'start' => request()->get('start', 0),
            'length' => request()->get('length', 10),
            'total' => intval($limitTotal)
        ];

        return $limit;
    }

    private function applyOrdering($model_data, $data, $table_name)
    {
        if (!empty($data->datatables->columns[$table_name]['orderby'])) {
            $order_by = $data->datatables->columns[$table_name]['orderby'];
            $model_data->orderBy($order_by['column'], $order_by['order']);
        } else {
            $model_data->orderBy($data->datatables->columns[$table_name]['lists'][0], 'desc');
        }
    }
}