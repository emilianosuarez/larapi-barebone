<?php
namespace Infrastructure\Http\Middleware;

use Closure;
use Symfony\Component\HttpFoundation\ParameterBag;
use Infrastructure\Lib\Log;

class TransformData
{
    /**
    * Handle an incoming request.
    *
    * @param  \Illuminate\Http\Request  $request
    * @param  \Closure  $next
    * @return mixed
    */
    public function handle($request, Closure $next)
    {
        $uri = $request->path();

        if ($request->getMethod() !== 'GET') {
            return $next($request);
        }

        if ($request->has('filters')) {
            $filtersJson = json_decode($request->get('filters'), true);
            if ($filtersJson) {
                foreach ($filtersJson as $key => $value) {
                    $input = [$key => $value];
                    $request->merge($input);
                }
            }
        }

        if ($request->isJson()) {
            $this->clean($request->json());
        } else {
            $this->clean($request->request);
        }

        $defaultLimit = intval(env('DEFAULT_QUERY_LIMIT', 100));

        // Check if the request has a limit. If not, add it.
        if (! $request->has('limit') || (intval($request->get('limit')) > $defaultLimit)) {
            $limit = $defaultLimit;
        } else {
            $limit = intval($request->get('limit'));
        }

        if (! $this->disableLimit($uri)) {
            $request->merge([
                'limit' => $limit,
            ]);
        }

        // Check if a sort is present. If not, then apply a default sort
        if (! $request->has('sort')) {
            $sortField = $this->getDefaultSortField($request->input('filter_groups', []));

            $sort = [
                [
                    'key' => $sortField,
                    'direction' => 'ASC',
                ],
            ];

            $request->merge([
                'sort' => $sort,
            ]);
        }
        return $next($request);
    }

    private function disableLimit($uri)
    {
        $exccludedUris = [
            'couriers/waiting-shippings',
        ];

        return in_array($uri, $exccludedUris);
    }

    /**
    * Clean the request's data by removing mask from phonenumber.
    *
    * @param  \Symfony\Component\HttpFoundation\ParameterBag  $bag
    * @return void
    */
    private function clean(ParameterBag $bag)
    {
        $bag->replace($this->cleanData($bag->all()));
    }

    /**
    * Check the parameters and clean the number
    *
    * @param  array  $data
    * @return array
    */
    private function cleanData(array $data)
    {
        return collect($data)->map(function ($value, $key) {
            if ($key === 'phone') {
                // Remove 'formaters' character from the number: '(', ')', white spaces, and '-'
                $phone = preg_replace('/([\(\)\s\-])/', '', $value);

                // Check if the phone number has '+' at the beginning
                if (strpos($value, '+') === false) {
                    $phone = '+' . $phone;
                }

                return $phone;
            } else {
                return $value;
            }
        })->all();
    }

    /**
    * Based on the filters apply returns the field name we should sort by
    *
    * @param  array  $filterGroups
    * @return string
    */
    private function getDefaultSortField(array $filterGroups)
    {
        $sortField = 'created_at';
        try {
            $filterFields = [];
            foreach ($filterGroups as $filterGroup) {
                $filters = $filterGroup["filters"];
                foreach ($filters as $filter) {
                    $filterFields[] = $filter['key'] ?? $filter[0];
                }
            }
            $filterFields = array_flip($filterFields);
            if (isset($filterFields['updated_at']) && !isset($filterFields['created_at'])) {
                $sortField = 'updated_at';
            }
        } catch (\Exception $e) {
            // Nothing just prevent failures
            Log::error("Middleware TransformData :: getDefaultSortField " . Log::getExceptionMessageFormatted($e));
        }

        return $sortField;
    }
}
