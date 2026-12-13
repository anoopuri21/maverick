<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Filament\Forms\Components\MediaPicker;
use App\Settings\BachelorLandingPageSettings;
use App\Support\BachelorLandingPageContentDefaults;
use App\Support\BachelorLandingPageOptions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManageAdmissions extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Admissions';

    protected static ?string $slug = 'blp-admissions';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-admissions';

    public array $data = [];

    public function mount(): void
    {
        $content = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = BachelorLandingPageContentDefaults::merge(
            BachelorLandingPageContentDefaults::all(),
            is_array($content) ? $content : [],
        );

        foreach (['documents.groups', 'checklist.items', 'final.reassurance'] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items) ? array_values(array_filter($items, 'is_array')) : []);
        }
        foreach (['documents.groups' => 'items'] as $parentPath => $childKey) {
            $items = data_get($content, $parentPath, []);
            foreach ($items as &$group) {
                $group[$childKey] = array_values(array_filter(
                    is_array($group[$childKey] ?? null) ? $group[$childKey] : [],
                    'is_array',
                ));
            }
            unset($group);
            data_set($content, $parentPath, $items);
        }

        $formContent = [];
        foreach (['documents', 'checklist', 'counsellor', 'final'] as $section) {
            data_set($formContent, $section, $content[$section]);
            data_set($formContent, "ui.eyebrows.{$section}", data_get($content, "ui.eyebrows.{$section}"));
        }
        foreach (['counsellor_primary', 'counsellor_secondary', 'final_primary', 'final_secondary'] as $action) {
            data_set($formContent, "ui.actions.{$action}", data_get($content, "ui.actions.{$action}"));
        }
        foreach ([
            'counsellor_image', 'counsellor_image_asset_id', 'counsellor_image_alt',
            'final_cta_background', 'final_cta_background_asset_id', 'final_cta_background_alt',
        ] as $field) {
            data_set($formContent, "media.{$field}", data_get($content, "media.{$field}"));
        }

        $this->form->fill(['content' => $formContent]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_admissions_hint')
                    ->label('')
                    ->content('Manage admissions documents, the route checklist, admissions support and the final enquiry call to action. Form field labels and security settings remain fixed elsewhere.'),
                Tabs::make('Bachelor admissions sections')
                    ->tabs([
                        Tab::make('Admission Documents')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                $this->sectionCopy('documents', 'Section eyebrow'),
                                Section::make('Document groups')
                                    ->schema([
                                        Repeater::make('content.documents.groups')
                                            ->label('Document groups')
                                            ->schema([
                                                TextInput::make('number')->label('Display number')->required()->maxLength(3),
                                                TextInput::make('title')->label('Group title')->required()->maxLength(120),
                                                TextInput::make('qualifier')->label('Optional qualifier')->maxLength(60),
                                                Repeater::make('items')
                                                    ->label('Checklist items')
                                                    ->schema([
                                                        TextInput::make('text')->label('Document item')->required()->maxLength(240),
                                                    ])
                                                    ->defaultItems(0)
                                                    ->reorderable()
                                                    ->addActionLabel('Add document item')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Document group')
                                            ->addActionLabel('Add document group')
                                            ->columnSpanFull(),
                                        $this->richEditor('content.documents.note')->label('Closing note')->maxLength(500)->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Route Checklist')
                            ->icon('heroicon-o-check-circle')
                            ->schema([
                                $this->sectionCopy('checklist', 'Section eyebrow'),
                                Section::make('Checklist cards')
                                    ->schema([
                                        Repeater::make('content.checklist.items')
                                            ->label('Checklist items')
                                            ->schema([
                                                TextInput::make('title')->label('Card title')->required()->maxLength(120),
                                                $this->richEditor('text')->label('Card copy')->required()->maxLength(700)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Checklist item')
                                            ->addActionLabel('Add checklist item')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Counsellor')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->schema([
                                $this->sectionCopy('counsellor', 'Section eyebrow'),
                                Section::make('Admissions support copy and image')
                                    ->schema([
                                        $this->richEditor('content.counsellor.secondary')
                                            ->label('Additional paragraph')
                                            ->maxLength(1000)
                                            ->columnSpanFull(),
                                        TextInput::make('content.ui.actions.counsellor_primary')
                                            ->label('Primary button text')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.ui.actions.counsellor_secondary')
                                            ->label('Secondary button text')
                                            ->required()
                                            ->maxLength(100),
                                        TextInput::make('content.media.counsellor_image')->hidden(),
                                        MediaPicker::forField('content.media.counsellor_image', 'bachelor-landing/counsellor')
                                            ->label('Admissions support image')
                                            ->columnSpanFull(),
                                        TextInput::make('content.media.counsellor_image_alt')
                                            ->label('Image alternative text')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Final CTA')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                $this->sectionCopy('final', 'Section eyebrow'),
                                Section::make('Final enquiry content')
                                    ->schema([
                                        TextInput::make('content.ui.actions.final_primary')
                                            ->label('Enquiry button text')
                                            ->required()
                                            ->maxLength(100),
                                        Repeater::make('content.final.reassurance')
                                            ->label('Reassurance points')
                                            ->schema([
                                                Select::make('icon')->label('Icon')->options(BachelorLandingPageOptions::icons())->required(),
                                                TextInput::make('text')->label('Reassurance text')->required()->maxLength(180),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['text'] ?? 'Reassurance point')
                                            ->addActionLabel('Add reassurance point')
                                            ->columnSpanFull(),
                                        TextInput::make('content.media.final_cta_background')->hidden(),
                                        MediaPicker::forField('content.media.final_cta_background', 'bachelor-landing/final-cta')
                                            ->label('Final enquiry background image')
                                            ->columnSpanFull(),
                                        TextInput::make('content.media.final_cta_background_alt')
                                            ->label('Background image alternative text')
                                            ->required()
                                            ->maxLength(180)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save admissions sections')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];
        foreach (['documents', 'checklist', 'counsellor', 'final'] as $section) {
            $sectionData = data_get($data, "content.{$section}");
            if (is_array($sectionData)) {
                $content[$section] = array_replace(
                    is_array($content[$section] ?? null) ? $content[$section] : [],
                    $sectionData,
                );
            }
        }

        $content['documents']['groups'] = array_values(array_filter(
            is_array($content['documents']['groups'] ?? null) ? $content['documents']['groups'] : [],
            'is_array',
        ));
        foreach ($content['documents']['groups'] as &$group) {
            $group['items'] = array_values(array_filter(
                is_array($group['items'] ?? null) ? $group['items'] : [],
                'is_array',
            ));
        }
        unset($group);
        foreach (['checklist.items', 'final.reassurance'] as $path) {
            $items = data_get($content, $path, []);
            data_set($content, $path, is_array($items) ? array_values(array_filter($items, 'is_array')) : []);
        }

        $icons = array_keys(BachelorLandingPageOptions::icons());
        foreach ($content['final']['reassurance'] as &$item) {
            $item['icon'] = in_array($item['icon'] ?? null, $icons, true) ? $item['icon'] : 'message';
        }
        unset($item);

        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $content['ui']['eyebrows'] = is_array($content['ui']['eyebrows'] ?? null) ? $content['ui']['eyebrows'] : [];
        foreach (['documents', 'checklist', 'counsellor', 'final'] as $section) {
            $content['ui']['eyebrows'][$section] = data_get($data, "content.ui.eyebrows.{$section}");
        }
        $content['ui']['actions'] = is_array($content['ui']['actions'] ?? null) ? $content['ui']['actions'] : [];
        foreach (['counsellor_primary', 'counsellor_secondary', 'final_primary'] as $action) {
            $content['ui']['actions'][$action] = data_get($data, "content.ui.actions.{$action}");
        }

        $formMedia = data_get($data, 'content.media', []);
        $content['media'] = is_array($content['media'] ?? null) ? $content['media'] : [];
        foreach (['counsellor_image', 'final_cta_background'] as $field) {
            foreach (["{$field}", "{$field}_asset_id", "{$field}_alt"] as $key) {
                if (is_array($formMedia) && array_key_exists($key, $formMedia)) {
                    $content['media'][$key] = $formMedia[$key];
                }
            }
            $content['media'] = MediaPicker::syncFieldFromAsset($content['media'], $field);
        }

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor admissions sections saved')->success()->send();
        }
    }

    private function sectionCopy(string $key, string $eyebrowLabel): Section
    {
        return Section::make('Section introduction')
            ->schema([
                TextInput::make("content.ui.eyebrows.{$key}")
                    ->label($eyebrowLabel)
                    ->required()
                    ->maxLength(100),
                TextInput::make("content.{$key}.heading")
                    ->label('Section heading')
                    ->required()
                    ->maxLength(180)
                    ->columnSpanFull(),
                $this->richEditor("content.{$key}.intro")
                    ->label('Section introduction')
                    ->required()
                    ->maxLength(1600)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
