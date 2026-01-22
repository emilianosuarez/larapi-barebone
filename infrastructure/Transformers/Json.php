<?php
namespace Infrastructure\Transformers;

use Infrastructure\Lib\Helper;

class Json
{
    public static function response($data = null, $statusCode = 200, $pagination = null)
    {
        $data = self::filterFields($data);

        $response = [
            'data' => $data,
            'pagination' => $pagination,
        ];

        if (! $pagination) {
            $response = $data;
        }

        if (is_object($response)) {
            return $response;
        }

        return response($response, $statusCode)->header('Content-Type', 'application/json');
    }

    protected static function filterFields($data)
    {
        $request = request();
        if (! $request) {
            return $data;
        }

        $fields = $request->input('fields', null);
        if (! $fields) {
            return $data;
        }
        $fields = explode(',', $fields);

        $relationFields = array_filter($fields, function ($field) {
            return strpos($field, '.') !== false;
        });

        $relationGroups = [];
        if (! empty($relationFields)) {
            foreach ($relationFields as $relationField) {
                list($relation, $field) = explode('.', $relationField);
                if (! isset($relationGroups[$relation])) {
                    $relationGroups[$relation] = [];
                }
                $relationGroups[$relation][] = $field;
            }
            $fields = array_diff($fields, $relationFields);
            $fields = array_merge($fields, array_keys($relationGroups));
        }

        if (! self::isCollection($data)) {
            $data = collect($data);
        }

        $relationGroups = collect($relationGroups);
        $isObjectsCollection = is_object($data->first());
        if ($isObjectsCollection) {
            return $data->map(function ($record) use ($fields, $relationGroups) {
                $record = self::filterRelationFields($relationGroups, $record);
                return collect($record)->only($fields);
            });
        }

        $record = self::filterRelationFields($relationGroups, $data);

        if (is_object($record->first()) || is_array($record->first())) {
            return $record->select($fields);
        }
        return $record->only($fields);
    }
    
    protected static function filterRelationFields($relationGroups, $record)
    {
        if ($relationGroups->isNotEmpty()) {
            $relationGroups->each(function ($fields, $relation) use (&$record) {
                if (isset($record[$relation]) && (self::isCollection($record[$relation]))) {
                    foreach ($record[$relation] as $idx => $relationRecord) {
                        $relatedObject = collect($relationRecord)->only($fields);
                        $record[$relation][$idx] = $relatedObject;
                    }
                } elseif (isset($record[$relation])) {
                    $relatedObject = collect($record[$relation])->only($fields);
                    unset($record[$relation]);
                    $record[$relation] = $relatedObject;
                }
            });
        }
        return $record;
    }

    protected static function isCollection($data)
    {
        return is_a($data, 'Illuminate\Database\Eloquent\Collection') || is_a($data, 'Illuminate\Support\Collection');
    }
}
