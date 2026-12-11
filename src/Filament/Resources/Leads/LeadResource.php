<?php

declare(strict_types=1);

namespace PrismCms\Leads\Filament\Resources\Leads;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Filament\Resources\Leads\Pages\ManageLeads;
use PrismCms\Leads\Models\Lead;

/**
 * The lead inbox: every enquiry, newest first, with spam hidden until asked for. Opening one
 * shows the classifier's reasoning; marking it records the owner's decision, which the
 * classifier learns from.
 */
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('prism-leads::leads.admin.navigation');
    }

    public static function getNavigationBadge(): ?string
    {
        $toReview = Lead::query()->where('status', LeadStatus::PendingReview)->notSpam()->count();

        return $toReview > 0 ? (string) $toReview : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('prism-leads::leads.fields.name'))
                    ->description(fn (Lead $record): ?string => implode(' · ', array_filter([$record->email, $record->phone])) ?: null)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('message')
                    ->label(__('prism-leads::leads.fields.message'))
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('status')->label(__('prism-leads::leads.admin.status'))->badge(),
                TextColumn::make('classification')
                    ->label(__('prism-leads::leads.admin.classification'))
                    ->badge()
                    ->placeholder(__('prism-leads::leads.admin.not_classified')),
                TextColumn::make('submitted_at')->label(__('prism-leads::leads.admin.submitted_at'))->since()->sortable(),
            ])
            ->filters([
                Filter::make('hide_spam')
                    ->label(__('prism-leads::leads.admin.hide_spam'))
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->notSpam()),
                SelectFilter::make('status')->label(__('prism-leads::leads.admin.status'))->options(LeadStatus::class),
            ])
            ->recordActions([
                ViewAction::make()->slideOver()->extraModalFooterActions(self::reviewActions()),
                ActionGroup::make(self::reviewActions())->label(__('prism-leads::leads.admin.mark'))->button(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('prism-leads::leads.admin.enquiry'))
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label(__('prism-leads::leads.fields.name'))->placeholder('—'),
                    TextEntry::make('submitted_at')->label(__('prism-leads::leads.admin.submitted_at'))->dateTime(),
                    TextEntry::make('email')->label(__('prism-leads::leads.fields.email'))->placeholder('—')->copyable(),
                    TextEntry::make('phone')->label(__('prism-leads::leads.fields.phone'))->placeholder('—')->copyable(),
                    TextEntry::make('message')
                        ->label(__('prism-leads::leads.fields.message'))
                        ->placeholder('—')
                        ->extraAttributes(['style' => 'white-space: pre-line;'])
                        ->columnSpanFull(),
                    TextEntry::make('form_type')->label(__('prism-leads::leads.admin.form_type'))->placeholder('—'),
                    TextEntry::make('submission_count')->label(__('prism-leads::leads.admin.submission_count')),
                ]),
            Section::make(__('prism-leads::leads.admin.review'))
                ->columns(2)
                ->schema([
                    TextEntry::make('status')->label(__('prism-leads::leads.admin.status'))->badge(),
                    TextEntry::make('human_classification')
                        ->label(__('prism-leads::leads.admin.decision'))
                        ->badge()
                        ->placeholder(__('prism-leads::leads.admin.not_reviewed')),
                    TextEntry::make('classification')
                        ->label(__('prism-leads::leads.admin.classification'))
                        ->badge()
                        ->placeholder(__('prism-leads::leads.admin.not_classified')),
                    TextEntry::make('classification_confidence')
                        ->label(__('prism-leads::leads.admin.confidence'))
                        ->suffix('%')
                        ->placeholder('—'),
                    TextEntry::make('classification_reason')
                        ->label(__('prism-leads::leads.admin.reason'))
                        ->placeholder('—')
                        ->columnSpanFull(),
                    IconEntry::make('email_mx_valid')->label(__('prism-leads::leads.admin.email_mx_valid'))->boolean()->placeholder('—'),
                ]),
        ]);
    }

    /** @return list<Action> one per decision the owner can record */
    private static function reviewActions(): array
    {
        return array_map(
            fn (LeadStatus $status): Action => Action::make('mark'.$status->name)
                ->label($status->getLabel())
                ->icon(match ($status) {
                    LeadStatus::Valid => Heroicon::CheckCircle,
                    LeadStatus::Replied => Heroicon::PaperAirplane,
                    LeadStatus::Unanswerable => Heroicon::ExclamationTriangle,
                    default => Heroicon::NoSymbol,
                })
                ->color($status->getColor())
                ->hidden(fn (Lead $record): bool => $record->status === $status)
                ->action(fn (Lead $record) => $record->review($status, auth()->id())),
            [LeadStatus::Valid, LeadStatus::Replied, LeadStatus::Unanswerable, LeadStatus::Spam],
        );
    }

    public static function getPages(): array
    {
        return ['index' => ManageLeads::route('/')];
    }
}
