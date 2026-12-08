<?php

namespace App\View\Composers;

use App\Models\Setting;
use App\Support\Menus;
use Illuminate\View\View;

/** Settings and menus shared by every public page. Registered as a singleton, so queried once. */
class SiteComposer
{
    private ?array $data = null;

    public function compose(View $view): void
    {
        $view->with($this->data ??= $this->load());
    }

    private function load(): array
    {
        $settings = Setting::pluck('value', 'key');
        $phone = $settings->get('phone');

        return [
            'settings' => $settings,
            'menus' => Menus::all(),
            'phone' => $phone,
            'tel' => $phone ? 'tel:'.preg_replace('/[^\d+]/', '', $phone) : null,
        ];
    }
}
