<?php

namespace App\Services;

use App\Repositories\DynamicUiRepository;

class DynamicUiService
{
    protected DynamicUiRepository $repository;

    public function __construct(DynamicUiRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Mempersiapkan payload JSON Schema UI
     */
    public function getPageSchema(string $userId, ?string $outletId, string $pageRoute, string $locale = 'id'): array
    {
        $rawComponents = $this->repository->getUserUiSchema($userId, $outletId, $pageRoute, $locale);
        
        $components = [];
        foreach ($rawComponents as $comp) {
            $components[] = [
                'component_id' => $comp->component_id,
                'key' => $comp->component_key,
                'type' => $comp->component_type,
                'parent' => $comp->parent_key,
                'order' => (int) $comp->display_order,
                'icon' => $comp->icon_name,
                'label' => $comp->label,
                'config' => json_decode($comp->config_json ?? '{}', true),
            ];
        }

        return [
            'page_route' => $pageRoute,
            'locale' => $locale,
            'components' => $components,
        ];
    }
}
