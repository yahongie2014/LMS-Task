<?php

namespace App\Filament\Resources\MeetingResource\Pages;

use App\Filament\Resources\MeetingResource;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Jubaer\Zoom\Facades\Zoom;

class CreateMeeting extends CreateRecord
{
    protected static string $resource = MeetingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $clientId = config('zoom.client_id');
        $clientSecret = config('zoom.client_secret');
        $accountId = config('zoom.account_id');

        if (empty($clientId) || empty($clientSecret) || empty($accountId)) {
            Notification::make()
                ->danger()
                ->title('Zoom Credentials Missing')
                ->body('Please set ZOOM_CLIENT_KEY, ZOOM_CLIENT_SECRET, and ZOOM_ACCOUNT_ID in your .env file.')
                ->persistent()
                ->send();

            $this->halt();
        }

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

        $response = Zoom::createMeeting($zoomData);

        if (!($response['status'] ?? false)) {
            $errorMessage = $response['message'] ?? 'Failed to communicate with Zoom API.';

            Notification::make()
                ->danger()
                ->title(__('messages.zoom_api_error'))
                ->body($errorMessage)
                ->persistent()
                ->send();

            $this->halt();
        }

        $zoomResult = $response['data'] ?? [];

        $data['meeting_id'] = (string) ($zoomResult['id'] ?? '');
        $data['start_url'] = $zoomResult['start_url'] ?? null;
        $data['join_url'] = $zoomResult['join_url'] ?? null;
        if (!empty($zoomResult['password'])) {
            $data['password'] = $zoomResult['password'];
        }
        $data['created_by'] = auth()->id();

        Notification::make()
            ->success()
            ->title(__('messages.zoom_meeting_created_successfully'))
            ->send();

        return static::getModel()::create($data);
    }
}
