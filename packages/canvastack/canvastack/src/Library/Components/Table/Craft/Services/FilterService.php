<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Services;

/**
 * Handles filter processing and management for datatables
 */
class FilterService
{
    public function filter_datatable($request)
    {
        return $request->all();
    }

    public function init_filter_datatables($get = [], $post = [], $connection = null)
    {
        if (empty($get['filterDataTables'])) {
            return null;
        }

        // Extract connection if provided
        if (!empty($post['grabCoDIYC'])) {
            $connection = $post['grabCoDIYC'];
            unset($post['grabCoDIYC']);
        }

        // Extract filters
        $filters = [];
        if (!empty($post['_diyF'])) {
            $filters = $post['_diyF'];
            unset($post['_diyF']);
        }

        // Parse filter data
        $fdata = explode('::', $post['_fita']);
        $filterConfig = [
            'table' => $fdata[1],
            'target' => $fdata[2],
            'prev' => $fdata[3]
        ];

        // Handle foreign keys
        $foreignKeyQueries = $this->buildForeignKeyQueries($post);

        // Clean up POST data
        $this->cleanupPostData($post);

        // Build WHERE clauses
        $whereClause = $this->buildWhereClause($post, $filters);
        $previousWhereClause = $this->buildPreviousWhereClause($filterConfig['prev']);

        // Build final SQL query
        $sql = $this->buildFilterQuery(
            $filterConfig,
            $foreignKeyQueries,
            $whereClause,
            $previousWhereClause
        );

        return canvastack_query($sql, 'SELECT', $connection);
    }

    private function buildForeignKeyQueries($post)
    {
        if (empty($post['_forKeys'])) {
            return '';
        }

        $fKeys = json_decode($post['_forKeys']);
        $fKeyQueries = [];

        foreach ($fKeys as $fqs => $fqt) {
            $tqs = explode('.', $fqs)[0];
            $tqt = explode('.', $fqt)[0];
            $fKeyQueries[] = "LEFT JOIN {$tqs} ON {$fqs} = {$fqt}";
        }

        return implode(' ', $fKeyQueries);
    }

    private function cleanupPostData(&$post)
    {
        $fieldsToRemove = [
            'filterDataTables', '_fita', '_token', '_n', '_forKeys'
        ];

        foreach ($fieldsToRemove as $field) {
            if (isset($post[$field])) {
                unset($post[$field]);
            }
        }
    }

    private function buildWhereClause($post, $filters)
    {
        $wheres = [];

        // Add POST data conditions
        foreach ($post as $key => $value) {
            $wheres[] = "`{$key}` = '{$value}'";
        }

        // Add filter conditions
        if (!empty($filters)) {
            foreach ($filters as $filter) {
                $fieldName = $filter['field_name'];
                $dataValue = $filter['value'];

                if (is_array($dataValue)) {
                    $valueList = implode("', '", $dataValue);
                    $wheres[] = "`{$fieldName}` IN ('{$valueList}')";
                } else {
                    $wheres[] = "`{$fieldName}` = '{$dataValue}'";
                }
            }
        }

        return implode(' AND ', $wheres);
    }

    private function buildPreviousWhereClause($prev)
    {
        if ($prev === '#null') {
            return '';
        }

        $previous = explode("#", $prev);
        $preFields = explode('|', $previous[0]);
        $preFieldData = explode('|', $previous[1]);

        $previousConditions = [];
        foreach ($preFields as $index => $fieldName) {
            if (isset($preFieldData[$index])) {
                $previousConditions[] = "`{$fieldName}` = '{$preFieldData[$index]}'";
            }
        }

        return empty($previousConditions) ? '' : ' AND ' . implode(' AND ', $previousConditions);
    }

    private function buildFilterQuery($config, $foreignKeyQueries, $whereClause, $previousWhereClause)
    {
        $baseQuery = "SELECT DISTINCT `{$config['target']}` FROM `{$config['table']}`";
        
        if (!empty($foreignKeyQueries)) {
            $baseQuery .= " {$foreignKeyQueries}";
        }
        
        $baseQuery .= " WHERE {$whereClause}{$previousWhereClause}";
        
        return $baseQuery;
    }
}