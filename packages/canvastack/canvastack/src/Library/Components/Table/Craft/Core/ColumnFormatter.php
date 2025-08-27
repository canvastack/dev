<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Core;

/**
 * Handles column formatting and data transformation for datatables
 */
class ColumnFormatter
{
    public function applyFormatting($datatables, $data, $config, $queryResult)
    {
        $table_name = $queryResult['table_name'];
        $model = $queryResult['model'];

        // Apply standard column formatting
        $this->applyStandardFormatting($datatables, $model);
        
        // Apply formula columns if exists
        $this->applyFormulas($datatables, $data, $table_name);
        
        // Apply data formatting if exists
        $this->applyDataFormatting($datatables, $data, $table_name);
        
        // Apply relations if exists
        $this->applyRelations($datatables, $data, $table_name, $queryResult['join_fields']);
        
        // Set row attributes if clickable
        $this->setRowAttributes($datatables, $data, $table_name);
    }

    private function applyStandardFormatting($datatables, $model)
    {
        foreach ($model->get() as $modelData) {
            if (!empty($modelData->flag_status)) {
                $datatables->editColumn('flag_status', function($model) {
                    return canvastack_unescape_html(canvastack_form_internal_flag_status($model->flag_status));
                });
            }

            if (!empty($modelData->active)) {
                $datatables->editColumn('active', function($model) {
                    return canvastack_form_set_active_value($model->active);
                });
            }

            if (!empty($modelData->update_status)) {
                $datatables->editColumn('update_status', function($model) {
                    return canvastack_form_set_active_value($model->update_status);
                });
            }

            if (!empty($modelData->request_status)) {
                $datatables->editColumn('request_status', function($model) {
                    return canvastack_form_request_status(true, $model->request_status);
                });
            }

            if (!empty($modelData->ip_address)) {
                $datatables->editColumn('ip_address', function($model) {
                    if ($model->ip_address === '::1') {
                        return canvastack_form_get_client_ip();
                    }
                    return $model->ip_address;
                });
            }
            break; // We only need to check the first row to setup column formatting
        }
    }

    private function applyFormulas($datatables, $data, $table_name)
    {
        if (empty($data->datatables->formula[$table_name])) {
            return;
        }

        $data_formula = $data->datatables->formula[$table_name];
        $data->datatables->columns[$table_name]['lists'] = canvastack_set_formula_columns(
            $data->datatables->columns[$table_name]['lists'], 
            $data_formula
        );

        foreach ($data_formula as $formula) {
            $datatables->editColumn($formula['name'], function($data) use ($formula) {
                $logic = new Formula($formula, $data);
                return $logic->calculate();
            });
        }
    }

    private function applyDataFormatting($datatables, $data, $table_name)
    {
        if (empty($data->datatables->columns[$table_name]['format_data'])) {
            return;
        }

        $data_format = $data->datatables->columns[$table_name]['format_data'];
        
        foreach ($data_format as $field => $format) {
            $datatables->editColumn($format['field_name'], function($data) use ($field, $format) {
                if ($field === $format['field_name']) {
                    $dataValue = $data->getAttributes();
                    if (!empty($dataValue[$field])) {
                        return canvastack_format(
                            $dataValue[$field],
                            $format['decimal_endpoint'],
                            $format['separator'],
                            $format['format_type']
                        );
                    }
                }
            });
        }
    }

    private function applyRelations($datatables, $data, $table_name, $joinFields)
    {
        if (empty($joinFields) && !empty($data->datatables->columns[$table_name]['relations'])) {
            foreach ($data->datatables->columns[$table_name]['relations'] as $relField => $relData) {
                $dataRelations = $relData['relation_data'];
                $datatables->editColumn($relField, function($data) use ($dataRelations) {
                    $dataID = intval($data['id']);
                    return $dataRelations[$dataID]['field_value'] ?? null;
                });
            }
        }
    }

    private function setRowAttributes($datatables, $data, $table_name)
    {
        $row_attributes = [
            'class' => null,
            'rlp' => null
        ];

        if (!empty($data->datatables->columns[$table_name]['clickable'])) {
            if (count($data->datatables->columns[$table_name]['clickable']) >= 1) {
                $rlp = function($model) {
                    return canvastack_unescape_html(encode_id(intval($model->id)));
                };
                $row_attributes['class'] = 'row-list-url';
                $row_attributes['rlp'] = $rlp;
            }
        }

        $datatables->setRowAttr($row_attributes);
    }
}