<?php

namespace Canvastack\Canvastack\Library\Components\Table\Craft\Services;

/**
 * Handles image processing and validation for datatables
 */
class ImageService
{
    private $image_checker = ['jpg', 'jpeg', 'png', 'gif'];
    public $form; // Assuming this is injected or set elsewhere

    public function processImageColumns($datatables, $model)
    {
        $is_image = [];
        if (!empty($this->form->imageTagFieldsDatatable)) {
            $is_image = array_keys($this->form->imageTagFieldsDatatable);
            $datatables->rawColumns(array_merge_recursive(['action', 'flag_status'], $is_image));
        }

        foreach ($model->get() as $modelData) {
            $this->imageViewColumn($modelData, $datatables);
            break; // Process only first row for column setup
        }
    }

    private function setAssetPath($file_path, $http = false, $public_path = 'public')
    {
        if ($http === true) {
            $assetsURL = explode('/', url()->asset('assets'));
            $stringURL = explode('/', $file_path);
            return implode('/', array_unique(array_merge_recursive($assetsURL, $stringURL)));
        }

        $file_path = str_replace($public_path . '/', public_path("\\"), $file_path);
        return $file_path;
    }

    private function checkValidImage($string, $local_path = true)
    {
        $filePath = $this->setAssetPath($string);
        
        if (file_exists($filePath)) {
            foreach ($this->image_checker as $check) {
                if (strpos($string, $check) !== false) {
                    return true;
                } else {
                    return false;
                }
            }
        } else {
            $filePath = explode('/', $string);
            $lastSrc = array_key_last($filePath);
            $lastFile = $filePath[$lastSrc];
            $info = "This File [ {$lastFile} ] Do Not or Never Exist!";
            return "<div class=\"show-hidden-on-hover missing-file\" title=\"{$info}\"><i class=\"fa fa-warning\"></i>&nbsp;{$lastFile}</div>";
        }
    }

    private function imageViewColumn($model, $datatables)
    {
        $imageField = [];
        
        foreach ($model as $field => $strImg) {
            $checkResult = $this->checkValidImage($strImg);
            if ($checkResult !== false) {
                if ($checkResult === true) {
                    $imageField[$field] = $checkResult;
                }
            }
        }

        foreach ($imageField as $field => $imgSrc) {
            if (isset($model->{$field})) {
                $datatables->editColumn($field, function($model) use ($field) {
                    return $this->generateImageHtml($model->{$field}, $field);
                });
            }
        }
    }

    private function generateImageHtml($imagePath, $field)
    {
        $label = ucwords(str_replace('-', ' ', canvastack_clean_strings($field)));
        $imgCheck = $this->checkValidImage($imagePath);
        
        if ($imgCheck !== false) {
            $filePath = explode('/', $imagePath);
            $lastSrc = array_key_last($filePath);
            $lastFile = $filePath[$lastSrc];
            unset($filePath[$lastSrc]);
            
            $thumb = implode('/', $filePath) . '/thumb/tnail_' . $lastFile;
            $displayPath = $imagePath;
            
            if (!empty($this->setAssetPath($thumb))) {
                $displayPath = $thumb;
            }
            
            if ($imgCheck === true) {
                $alt = "imgsrc::{$label}";
                return canvastack_unescape_html(
                    "<center><img class=\"cdy-img-thumb\" src=\"{$displayPath}\" alt=\"{$alt}\" /></center>"
                );
            } else {
                return canvastack_unescape_html($imgCheck);
            }
        } else {
            $filePath = explode('/', $imagePath);
            $lastSrc = array_key_last($filePath);
            return $filePath[$lastSrc];
        }
    }
}