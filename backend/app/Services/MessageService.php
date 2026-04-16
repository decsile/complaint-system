<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Message;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;

class MessageService
{
    public function handle(array $data, $files = null): array
    {
        return DB::transaction(function () use ($data, $files) {

            // 🔥 1. пользователь
            $user = UserProfile::firstOrCreate([
                'telegram_id' => $data['telegram_id']
            ]);

            $isNew = false;

            // 🔥 2. ищем активную заявку
            $complaint = Complaint::query()
                ->where('user_profile_id', $user->id)
                ->whereIn('status', [
                    ComplaintStatus::NEW->value,
                    ComplaintStatus::IN_PROGRESS->value,
                ])
                ->lockForUpdate()
                ->first();

            // 🔥 3. создаём если нет
            if (!$complaint) {
                $complaint = Complaint::create([
                    'user_profile_id' => $user->id,
                    'user_external_id' => $data['telegram_id'],
                    'status' => ComplaintStatus::NEW->value,
                ]);

                $isNew = true;
            }

            // 🔥 4. сообщение
            $message = Message::create([
                'complaint_id' => $complaint->id,
                'sender_type' => 'user',
                'text' => $data['text'] ?? null, // важно!
            ]);

            // 🔥 5. нормализация файлов
            $files = $files ?? [];

            if (!is_array($files)) {
                $files = [$files];
            }

            // 🔥 6. сохранение вложений
            foreach ($files as $file) {
                if (!$file) {
                    continue;
                }

                $path = $file->store('attachments', 'public');

                $message->attachments()->create([
                    'path' => $path,
                    'type' => $this->detectType($file),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            $complaint->update([
                'last_message_at' => now()
            ]);

            // 🔥 8. ответ
            return [
                'complaint_id' => $complaint->id,
                'message_id' => $message->id,
                'is_new' => $isNew,
            ];
        });
    }

    private function detectType($file): string
    {
        $mime = $file->getMimeType();

        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }

        return 'file';
    }
}
