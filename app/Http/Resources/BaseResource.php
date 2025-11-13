<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseResource extends JsonResource
{
    protected array $only = [];
    protected array $except = [];

    public function __construct($resource, $only = [], $except = [])
    {
        parent::__construct($resource);

        // Handle cases where Laravel passes index instead of an array
        $this->only = is_array($only) ? $only : [];
        $this->except = is_array($except) ? $except : [];
    }

    public function toArray($request): array
    {
        $data = parent::toArray($request);

        // Apply only/exclude filters
        if (!empty($this->only)) {
            $data = array_intersect_key($data, array_flip($this->only));
        }

        if (!empty($this->except)) {
            $data = array_diff_key($data, array_flip($this->except));
        }

        return $data;
    }
}

