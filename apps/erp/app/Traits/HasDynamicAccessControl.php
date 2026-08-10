<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait HasDynamicAccessControl
{
    /**
     * Intercept all method calls on the Livewire component to enforce access control.
     */
    public function callMethod($method, $params, $isRoot = false)
    {
        $restrictedMethods = [
            'save' => 'edit',
            'store' => 'edit',
            'update' => 'edit',
            'destroy' => 'full',
            'delete' => 'full',
            'remove' => 'full',
            'reject' => 'edit',
            'approve' => 'edit',
            'rejectsingle' => 'edit',
            'approvesingle' => 'edit',
            'approveselected' => 'edit',
            'rejectselected' => 'edit',
        ];

        // Check if component defines a $menuKey property
        $menuKey = property_exists($this, 'menuKey') ? $this->menuKey : null;

        // If no explicit menuKey is set, try to resolve it from the current route path
        if (!$menuKey) {
            $path = request()->route()?->uri() ?: request()->path();
            if ($path) {
                $menuKey = \App\Http\Middleware\SystemAccessMiddleware::getMenuKeyFromPath($path);
            }
        }

        if ($menuKey) {
            $user = Auth::user();
            if ($user && !$user->isOwner()) {
                $requiredLevel = 'view';
                $lowerMethod = strtolower($method);
                
                foreach ($restrictedMethods as $pattern => $level) {
                    if (str_starts_with($lowerMethod, $pattern)) {
                        $requiredLevel = $level;
                        break;
                    }
                }

                if ($requiredLevel !== 'view' && !$user->hasAccess($menuKey, $requiredLevel)) {
                    abort(403, 'Tindakan ini tidak diizinkan untuk tingkat akses akun Anda.');
                }
            }
        }

        return parent::callMethod($method, $params, $isRoot);
    }
}
