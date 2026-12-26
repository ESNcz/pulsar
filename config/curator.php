<?php

declare(strict_types=1);
use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Schemas\MediaForm;
use App\Filament\Resources\Media\Tables\MediaTable;
use App\Models\Media;
use Awcodes\Curator\Enums\CurationFormats;
use Awcodes\Curator\Providers\GlideUrlProvider;
use Awcodes\Curator\Resources\Media\MediaResource;

return [
    'curation_formats' => CurationFormats::toArray(),
    'curation_max_dimension' => 8192,
    /*
     * Uploads live in storage/app/public (served via the public/storage link),
     * which is kept across updates.
     */
    'default_disk' => 'public',
    'default_directory' => null,
    'default_visibility' => 'public',
    'features' => [
        'curations' => false, // hand-made crops: the website shows only the original images (docs/plan.md, "Photos in fixed shapes")
        'file_swap' => true,
        'directory_restriction' => false,
        'preserve_file_names' => false, // not read by Curator 5 – see AppServiceProvider
        'tenancy' => [
            'enabled' => false,
            'relationship_name' => null,
        ],
    ],
    /*
     * Signs image URLs. Derived from APP_KEY so every site has its own secret
     * without another .env value; rotating APP_KEY invalidates image URLs.
     */
    'glide_token' => filled(env('APP_KEY')) ? hash_hmac('sha256', 'curator-glide', (string) env('APP_KEY')) : null,
    'model' => Media::class,
    'path_generator' => null,
    'resource' => [
        'label' => 'Media',
        'plural_label' => 'Media',
        'default_layout' => 'grid',
        'navigation' => [
            'group' => null,
            'icon' => 'heroicon-o-photo',
            'sort' => null,
            'should_register' => true,
            'should_show_badge' => false,
        ],
        'resource' => MediaResource::class,
        'pages' => [
            'create' => CreateMedia::class,
            'edit' => EditMedia::class,
            'index' => ListMedia::class,
        ],
        'schemas' => [
            'form' => MediaForm::class,
        ],
        'tables' => [
            'table' => MediaTable::class,
        ],
    ],
    'temporary_url_expiration' => 5,
    'url_provider' => GlideUrlProvider::class,
];
