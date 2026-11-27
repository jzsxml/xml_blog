<?php

namespace App\Jobs;

use App\Exceptions\WechatChannelsLinkException;
use App\Models\ToolRecord;
use App\Services\ShortVideoService;
use App\Support\AsyncTaskStatus;
use App\Support\ParseWechatContact;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ParseShortVideoJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    /**
     * @param  array{url: string, platform: string|null}  $payload
     */
    public function __construct(
        public string $taskId,
        public array $payload,
        public string $ip,
        public ?int $userId = null,
    ) {}

    public function handle(ShortVideoService $parser): void
    {
        try {
            $result = $parser->parse(
                $this->payload['url'],
                $this->payload['platform'] ?? null,
            );

            ToolRecord::log(
                'short-video',
                $this->ip,
                $this->payload['url'],
                $result,
                $result['title'] ?? $result['desc'] ?? $result['platform_label'] ?? null,
                null,
                $this->userId,
            );

            AsyncTaskStatus::finish($this->taskId, true, '解析完成', $result);
        } catch (WechatChannelsLinkException $exception) {
            AsyncTaskStatus::finish($this->taskId, false, $exception->getMessage(), [
                'code' => 'wechat_channels',
                'contact' => $exception->contact(),
            ]);
        } catch (InvalidArgumentException $exception) {
            AsyncTaskStatus::finish($this->taskId, false, $exception->getMessage(), ParseWechatContact::asyncMeta());
        } catch (RuntimeException $exception) {
            ToolRecord::log('short-video', $this->ip, $this->payload['url'], null, null, $exception->getMessage(), $this->userId);
            AsyncTaskStatus::finish($this->taskId, false, $exception->getMessage(), ParseWechatContact::asyncMeta());
        } catch (Throwable $error) {
            report($error);
            AsyncTaskStatus::finish($this->taskId, false, '解析失败，请稍后重试。', ParseWechatContact::asyncMeta());
        }
    }
}
