<?php

namespace App\Filament\Resources\MeetingResource\Pages;

use App\Filament\Resources\MeetingResource;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Jubaer\Zoom\Facades\Zoom;

class EditMeeting extends EditRecord
{
    protected static string $resource = MeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->after(function ($record) {
                    if ($record->meeting_id) {
                        try {
                            Zoom::deleteMeeting((string) $record->meeting_id);
                        } catch (\Throwable $e) {
                            // ignore remote deletion failure
                        }
                    }
                }),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (!empty($record->meeting_id)) {
            $zoomData = [
                'topic' => $data['topic'],
                'agenda' => $data['agenda'] ?? '',
                'type' => (int) ($data['type'] ?? 2),
                'duration' => (int) ($data['duration'] ?? 60),
                'timezone' => $data['timezone'] ?? config('app.timezone', 'UTC'),
                'settings' => [
                    'join_before_host' => (bool) ($data['settings']['join_before_host'] ?? false),
                    'host_video' => (bool) ($data['settings']['host_video'] ?? false),
                    'participant_video' => (bool) ($data['settings']['participant_video'] ?? false),
                    'mute_upon_entry' => (bool) ($data['settings']['mute_upon_entry'] ?? false),
                    'waiting_room' => (bool) ($data['settings']['waiting_room'] ?? false),
                    'audio' => $data['settings']['audio'] ?? 'both',
                    'auto_recording' => $data['settings']['auto_recording'] ?? 'none',
                    'approval_type' => (int) ($data['settings']['approval_type'] ?? 0),
                ],
            ];

            if (!empty($data['password'])) {
                $zoomData['password'] = $data['password'];
            }

            if (!empty($data['start_time'])) {
                $zoomData['start_time'] = Carbon::parse($data['start_time'])->toIso8601String();
            }

            $response = Zoom::updateMeeting((string) $record->meeting_id, $zoomData);

            if (!($response['status'] ?? false)) {
                Notification::make()
                    ->warning()
                    ->title(__('messages.zoom_api_error'))
                    ->body($response['message'] ?? 'Failed to update meeting on Zoom. Local record updated.')
                    ->send();
            }
        }

        $record->update($data);

        return $record;
    }
}
