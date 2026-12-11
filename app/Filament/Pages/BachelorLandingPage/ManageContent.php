<?php

namespace App\Filament\Pages\BachelorLandingPage;

use App\Filament\Concerns\SavesSettingsGroups;
use App\Settings\BachelorLandingPageSettings;
use App\Support\BachelorLandingPageContentDefaults;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ManageContent extends Page implements HasForms
{
    use InteractsWithForms;
    use SavesSettingsGroups;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Bachelor Landing Page';

    protected static ?string $navigationLabel = 'Page Settings';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.bachelor-landing-page.manage-content';

    public array $data = [];

    public function mount(): void
    {
        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $savedChrome = data_get(is_array($savedContent) ? $savedContent : [], 'ui.chrome', []);
        $defaultChrome = data_get(BachelorLandingPageContentDefaults::all(), 'ui.chrome', []);
        $chrome = array_replace(
            is_array($defaultChrome) ? $defaultChrome : [],
            is_array($savedChrome) ? $savedChrome : [],
        );

        $this->form->fill(['content' => ['ui' => ['chrome' => $chrome]]]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('_content_hint')
                    ->label('')
                    ->content('Manage Bachelor landing-page navigation, branding labels and footer copy here. Section content is organized in Guidance, Admissions, Fees & FAQs, Partners and Programme pages.'),
                Section::make('Page navigation and footer copy')
                    ->description('Link targets and order stay fixed to preserve the Bachelor landing-page navigation and layout.')
                    ->schema([
                        TextInput::make('content.ui.chrome.preloader_brand')->label('Preloader brand name')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.preloader_line_one')->label('Preloader line 1')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.preloader_line_two')->label('Preloader line 2')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.logo_alt')->label('Logo alternative text')->required()->maxLength(140),
                        TextInput::make('content.ui.chrome.footer_brand')->label('Footer brand name')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.copyright_name')->label('Copyright name')->required()->maxLength(120),
                        TextInput::make('content.ui.chrome.floating_form_label')->label('Floating enquiry link accessible label')->required()->maxLength(140),
                        TextInput::make('content.ui.chrome.marquee')->label('Top message')->required()->maxLength(180)->columnSpanFull(),
                        TextInput::make('content.ui.chrome.nav_partners')->label('Navigation: partners')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_study_mode')->label('Navigation: study mode')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_courses')->label('Navigation: courses')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_documents')->label('Navigation: documents')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_fees')->label('Navigation: fees')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_checklist')->label('Navigation: checklist')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_faq')->label('Navigation: FAQ')->required()->maxLength(50),
                        TextInput::make('content.ui.chrome.nav_cta')->label('Navigation action')->required()->maxLength(50),
                        $this->richEditor('content.ui.chrome.footer_description')->label('Footer description')->required()->maxLength(400)->columnSpanFull(),
                        TextInput::make('content.ui.chrome.footer_programmes')->label('Footer: programmes heading')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_bba')->label('Footer: BBA link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_bsc')->label('Footer: BSc link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_ba')->label('Footer: BA listing link')->required()->maxLength(100),
                        TextInput::make('content.ui.chrome.footer_topup')->label('Footer: top-up link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_company')->label('Footer: company heading')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_universities')->label('Footer: universities link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_fees')->label('Footer: fees link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_before_apply')->label('Footer: checklist link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_faq')->label('Footer: FAQ link')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_contact')->label('Footer: contact heading')->required()->maxLength(80),
                        TextInput::make('content.ui.chrome.footer_contact_options')->label('Footer: contact options link')->required()->maxLength(100),
                        TextInput::make('content.ui.chrome.footer_call')->label('Footer: admissions call link')->required()->maxLength(100),
                        TextInput::make('content.ui.chrome.footer_question')->label('Footer: programme question link')->required()->maxLength(100),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save page settings')->danger()->send();

            return;
        }

        $savedContent = safe_settings(BachelorLandingPageSettings::class)->content ?? [];
        $content = is_array($savedContent) ? $savedContent : [];
        $content['ui'] = is_array($content['ui'] ?? null) ? $content['ui'] : [];
        $savedChrome = is_array($content['ui']['chrome'] ?? null) ? $content['ui']['chrome'] : [];
        $formChrome = data_get($data, 'content.ui.chrome', []);
        $content['ui']['chrome'] = array_replace($savedChrome, is_array($formChrome) ? $formChrome : []);

        if ($this->saveSettingsGroup(BachelorLandingPageSettings::class, ['content' => $content])) {
            Notification::make()->title('Bachelor page settings saved')->success()->send();
        }
    }

    private function richEditor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }
}
