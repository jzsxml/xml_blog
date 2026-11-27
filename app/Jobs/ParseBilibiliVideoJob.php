<?php

namespace App\Jobs;

use App\Models\ToolRecord;
use App\Services\BilibiliVideoService;
use App\Support\AsyncTaskStatus;
use App\Support\ParseWechatContact;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ParseBilibiliVideoJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    /**
     * @param  array{url: string, quality: int, format: string}  $payload
     */
    public function __construct(
        public string $taskId,
        public array $payload,
        public string $ip,
        public ?int $userId = null,
    ) {}

    public function handle(BilibiliVideoService $parser): void
    {
        try {
            $result = $parser->parse(
                $this->payload['url'],
                (int) $this->payload['quality'],
                (string) $this->payload['format'],
            );

            ToolRecord::log(
                'video',
                $this->ip,
                $this->payload['url'],
                $result,
                $result['title'] ?? null,
                null,
                $this->userId,
            );

            AsyncTaskStatus::finish($this->taskId, true, '解析完成', $result);
        } catch (InvalidArgumentException $exception) {
            AsyncTaskStatus::finish($this->taskId, false, $exception->getMessage(), ParseWechatContact::asyncMeta());
        } catch (RuntimeException $exception) {
            ToolRecord::log('video', $this->ip, $this->payload['url'], null, null, $exception->getMessage(), $this->userId);
            AsyncTaskStatus::finish($this->taskId, false, $exception->getMessage(), ParseWechatContact::asyncMeta());
        } catch (Throwable $error) {
            report($error);
            AsyncTaskStatus::finish($this->taskId, false, '解析失败，请稍后重试。', ParseWechatContact::asyncMeta());
        }
    }
}
