<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MeetingResource\Pages;
use App\Models\Meeting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Jubaer\Zoom\Facades\Zoom;

class MeetingResource extends Resource
{
    protected static ?string $model = Meeting::class;

    protected static ?string $navigationIcon = 'heroicon-o-video-camera';

    public static function getNavigationGroup(): ?string
    {
        return __('messages.education');
    }

    public static function getModelLabel(): string
    {
        return __('messages.meeting');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.meetings');
    }

    public static function getNavigationLabel(): string
    {
        return __('messages.meetings');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.meeting'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('topic')
                            ->label(__('messages.topic'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('agenda')
                            ->label(__('messages.agenda'))
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('type')
                            ->label(__('messages.meeting_type'))
                            ->options([
                                1 => __('messages.instant_meeting'),
                                2 => __('messages.scheduled_meeting'),
                                3 => __('messages.recurring_no_fixed_time'),
                                8 => __('messages.recurring_fixed_time'),
                            ])
                            ->default(2)
                            ->required()
                            ->live(),

                        Forms\Components\DateTimePicker::make('start_time')
                            ->label(__('messages.start_time'))
                            ->native(false)
                            ->visible(fn (Forms\Get $get) => in_array((int)$get('type'), [2, 8]))
                            ->required(fn (Forms\Get $get) => in_array((int)$get('type'), [2, 8])),

                        Forms\Components\TextInput::make('duration')
                            ->label(__('messages.duration_minutes'))
                            ->numeric()
                            ->default(60)
                            ->suffix('min')
                            ->required(),

                        Forms\Components\Select::make('timezone')
                            ->label(__('messages.timezone'))
                            ->options([
                                'UTC' => 'UTC',
                                'Africa/Cairo' => 'Africa/Cairo',
                                'Asia/Riyadh' => 'Asia/Riyadh',
                                'Asia/Dubai' => 'Asia/Dubai',
                                'Asia/Dhaka' => 'Asia/Dhaka',
                                'Asia/Kuwait' => 'Asia/Kuwait',
                                'Europe/London' => 'Europe/London',
                                'America/New_York' => 'America/New_York',
                            ])
                            ->searchable()
                            ->default(config('app.timezone', 'UTC'))
                            ->required(),

                        Forms\Components\TextInput::make('password')
                            ->label(__('messages.meeting_password'))
                            ->maxLength(32),

                        Forms\Components\TextInput::make('meeting_id')
                            ->label('Zoom Meeting ID')
                            ->disabled()
                            ->visibleOn(['edit']),

                        Forms\Components\TextInput::make('join_url')
                            ->label(__('messages.join_url'))
                            ->disabled()
                            ->visibleOn(['edit'])
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make(__('messages.meeting_settings'))
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\Toggle::make('settings.join_before_host')
                            ->label(__('messages.join_before_host'))
                            ->default(false),

                        Forms\Components\Toggle::make('settings.host_video')
                            ->label(__('messages.host_video'))
                            ->default(false),

                        Forms\Components\Toggle::make('settings.participant_video')
                            ->label(__('messages.participant_video'))
                            ->default(false),

                        Forms\Components\Toggle::make('settings.mute_upon_entry')
                            ->label(__('messages.mute_upon_entry'))
                            ->default(false),

                        Forms\Components\Toggle::make('settings.waiting_room')
                            ->label(__('messages.waiting_room'))
                            ->default(false),

                        Forms\Components\Select::make('settings.audio')
                            ->label(__('messages.audio'))
                            ->options([
                                'both' => 'Both (Telephony & VOIP)',
                                'telephony' => 'Telephony',
                                'voip' => 'VOIP',
                            ])
                            ->default('both'),

                        Forms\Components\Select::make('settings.auto_recording')
                            ->label(__('messages.auto_recording'))
                            ->options([
                                'none' => 'None',
                                'local' => 'Local',
                                'cloud' => 'Cloud',
                            ])
                            ->default('none'),

                        Forms\Components\Select::make('settings.approval_type')
                            ->label(__('messages.approval_type'))
                            ->options([
                                0 => __('messages.automatically_approve'),
                                1 => __('messages.manually_approve'),
                                2 => __('messages.no_registration_required'),
                            ])
                            ->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('topic')
                    ->label(__('messages.topic'))
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('meeting_id')
                    ->label('Zoom ID')
                    ->copyable()
                    ->copyMessage('Copied Zoom ID')
                    ->searchable(),

                Tables\Columns\TextColumn::make('start_time')
                    ->label(__('messages.start_time'))
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration')
                    ->label(__('messages.duration_minutes'))
                    ->suffix(' min')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label(__('messages.meeting_type'))
                    ->formatStateUsing(fn ($state) => match ((int)$state) {
                        1 => __('messages.instant_meeting'),
                        2 => __('messages.scheduled_meeting'),
                        3 => __('messages.recurring_no_fixed_time'),
                        8 => __('messages.recurring_fixed_time'),
                        default => 'Meeting',
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('start')
                    ->label(__('messages.start_meeting'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->url(fn ($record) => $record->start_url, shouldOpenInNewTab: true)
                    ->visible(fn ($record) => filled($record->start_url)),

                Tables\Actions\Action::make('join')
                    ->label(__('messages.join_meeting'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn ($record) => $record->join_url, shouldOpenInNewTab: true)
                    ->visible(fn ($record) => filled($record->join_url)),

                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->after(function ($record) {
                        if ($record->meeting_id) {
                            try {
                                Zoom::deleteMeeting((string) $record->meeting_id);
                            } catch (\Throwable $e) {
                                // Ignore remote error on local deletion
                            }
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMeetings::route('/'),
            'create' => Pages\CreateMeeting::route('/create'),
            'edit' => Pages\EditMeeting::route('/{record}/edit'),
        ];
    }
}
