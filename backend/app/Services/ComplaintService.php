<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ComplaintService
{
    public function reply(int $complaintId, string $text, int $operatorId): void
    {
        $message = null;
        $chatId = null;

        DB::transaction(function () use ($complaintId, $text, $operatorId, &$message, &$chatId) {

            $complaint = Complaint::where('id', $complaintId)
                ->lockForUpdate()
                ->firstOrFail();

            // ❌ REJECTED — сразу стоп
            if ($complaint->status === ComplaintStatus::REJECTED) {
                throw new \DomainException('REJECTED');
            }

            // 🔄 CLOSED → reopen
            if ($complaint->status === ComplaintStatus::CLOSED) {
                $complaint->update([
                    'operator_id' => $operatorId,
                    'status' => ComplaintStatus::IN_PROGRESS->value,
                ]);
            }

            // 🔥 авто-захват
            if (is_null($complaint->operator_id)) {
                $complaint->update([
                    'operator_id' => $operatorId,
                    'status' => ComplaintStatus::IN_PROGRESS->value,
                ]);
            }

            // ❌ чужая заявка
            if ((int)$complaint->operator_id !== (int)$operatorId) {
                abort(403, 'Это обращение обрабатывается другим оператором');
            }

            // 💬 сообщение
            $message = Message::create([
                'complaint_id' => $complaint->id,
                'sender_type' => 'operator',
                'text' => trim($text),
                'operator_id' => $operatorId,
            ]);

            $chatId = $complaint->user_external_id;
        });

        // 📩 Telegram (вне транзакции)
        try {
            Http::post(
                "https://api.telegram.org/bot" . env('TELEGRAM_BOT_TOKEN') . "/sendMessage",
                [
                    'chat_id' => $chatId,
                    'text' => $text,
                ]
            );
        } catch (\Throwable $e) {
            // логируем, но не ломаем систему
            logger()->error('Telegram send failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function take(int $id, int $operatorId): void
    {
        DB::transaction(function () use ($id, $operatorId) {

            $complaint = Complaint::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!is_null($complaint->operator_id)) {
                abort(403, 'Обращение уже взял в работу другой оператор');
            }

            $complaint->update([
                'operator_id' => $operatorId,
                'status' => ComplaintStatus::IN_PROGRESS->value,
            ]);
        });
    }

    public function reject(int $id, int $operatorId): void
    {
        $chatId = null;

        DB::transaction(function () use ($id, $operatorId, &$chatId) {

            $complaint = Complaint::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $complaint->status === ComplaintStatus::IN_PROGRESS &&
                $complaint->operator_id !== $operatorId
            ) {
                abort(403, 'Обращение уже взята другим оператором');
            }

            $complaint->update([
                'status' => ComplaintStatus::REJECTED->value,
            ]);

            $chatId = $complaint->user_external_id;
        });

//        try {
//            Http::post(
//                "https://api.telegram.org/bot" . env('TELEGRAM_BOT_TOKEN') . "/sendMessage",
//                [
//                    'chat_id' => $chatId,
//                    'text' => "
//Данный чат — оперативный ресурс для экстренных ситуаций.\n
//Вы можете обратиться c жалобой на единую (интегрированную) республиканскую информационную систему учета и обработки обращений граждан и юридических лиц обращения.бел
//",
//
//                    'reply_markup' => json_encode([
//                        'inline_keyboard' => [
//                            [
//                                [
//                                    'text' => 'Перейти на обращения.бел',
//                                    'url' => 'https://обращения.бел'
//                                ]
//                            ]
//                        ]
//                    ])
//                ]
//            );
//        } catch (\Throwable $e) {
//            logger()->error('Telegram send failed', [
//                'error' => $e->getMessage(),
//            ]);
//        }
    }

    public function close(int $id, int $operatorId): void
    {
        $chatId = null;

        DB::transaction(function () use ($id, $operatorId, &$chatId) {

            $complaint = Complaint::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int)$complaint->operator_id !== (int)$operatorId) {
                abort(403, 'Это обращение взято в работу другим оператором');
            }

            $complaint->update([
                'status' => ComplaintStatus::CLOSED->value,
            ]);

            $chatId = $complaint->user_external_id;
        });

//        try {
//            Http::post(
//                "https://api.telegram.org/bot" . env('TELEGRAM_BOT_TOKEN') . "/sendMessage",
//                [
//                    'chat_id' => $chatId,
//                    'text' => "✅ Ваше обращение обработано. \n Спасибо за обращение.",
//                ]
//            );
//        } catch (\Throwable $e) {
//            logger()->error('Telegram send failed', [
//                'error' => $e->getMessage(),
//            ]);
//        }
    }
}
