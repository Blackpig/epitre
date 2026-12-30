<?php

namespace BlackpigCreatif\Epitre\Tests\Fixtures;

use BlackpigCreatif\Epitre\EpitrePlugin;
use Filament\Panel;
use Filament\PanelProvider;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('test')
            ->path('test')
            ->plugins([
                SpatieTranslatablePlugin::make()->defaultLocales(['en', 'fr']),
                EpitrePlugin::make(),
            ]);
    }
}
