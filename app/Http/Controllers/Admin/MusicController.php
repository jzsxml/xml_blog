<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesBulkIds;
use App\Http\Controllers\Controller;
use App\Support\SafeHttpUrl;
use App\Models\MusicTrack;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * 音乐盒曲目管理：上传音频/封面、维护排序与发布状态。
 */
class MusicController extends Controller
{
    use ValidatesBulkIds;
    /**
     * 音频上传体积上限（KB）。受 php.ini 的 post_max_size（默认 8M）限制，
     * 更大的文件建议改用「音频外链」放到对象存储 / CDN。
     */
    protected const AUDIO_MAX_KB = 8192;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $tracks = MusicTrack::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            }))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('admin.music.index', [
            'tracks' => $tracks,
            'search' => $search,
            'total' => MusicTrack::query()->count(),
            'publishedCount' => MusicTrack::query()->published()->count(),
            'audioMaxKb' => self::AUDIO_MAX_KB,
        ]);
    }

    public function create(): View
    {
        return view('admin.music.form', [
            'track' => new MusicTrack(['is_published' => true]),
            'audioMaxKb' => self::AUDIO_MAX_KB,
            'extensions' => MusicTrack::AUDIO_EXTENSIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new MusicTrack);
    }

    public function edit(MusicTrack $music): View
    {
        return view('admin.music.form', [
            'track' => $music,
            'audioMaxKb' => self::AUDIO_MAX_KB,
            'extensions' => MusicTrack::AUDIO_EXTENSIONS,
        ]);
    }

    public function update(Request $request, MusicTrack $music): RedirectResponse
    {
        return $this->save($request, $music);
    }

    public function destroy(MusicTrack $music): RedirectResponse
    {
        $music->deleteFiles();
        $music->delete();

        return redirect()
            ->route('admin.music.index')
            ->with('success', '曲目《'.$music->title.'》已删除，音频文件已同步清理。');
    }

    /**
     * 批量删除曲目：本地音频与封面文件一并清理。
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        $tracks = MusicTrack::query()->whereIn('id', $ids)->get();

        foreach ($tracks as $track) {
            $track->deleteFiles();
            $track->delete();
        }

        return back()->with('success', '已删除 '.$tracks->count().' 首曲目，音频文件已同步清理。');
    }

    /**
     * 批量发布 / 取消发布。
     */
    public function updateStatus(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);

        $published = (bool) $request->validate([
            'published' => ['required', 'boolean'],
        ], [
            'published.required' => '请选择要切换成的状态。',
        ])['published'];

        $updated = MusicTrack::query()->whereIn('id', $ids)->update(['is_published' => $published]);

        return back()->with('success', '已'.($published ? '发布' : '取消发布')." {$updated} 首曲目。");
    }

    /**
     * 取出勾选的曲目 ID：至少勾一条，并只保留真实存在的记录。
     *
     * @return list<int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = $request->validate(
            $this->bulkIdRules('曲目'),
            $this->bulkIdMessages('曲目'),
            ['ids' => '曲目'],
        )['ids'];

        return MusicTrack::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * 保存曲目：上传文件 / 外链 / 保持不变。
     */
    protected function save(Request $request, MusicTrack $track): RedirectResponse
    {
        // 音频规则：新增曲目必须有音频（上传或外链），编辑时若已存在音频则可保持不变
        $audioFileRules = [
            'nullable',
            'file',
            'max:'.self::AUDIO_MAX_KB,
            $this->audioExtensionRule(),
        ];

        if (! $track->exists) {
            // 没有填外链时必须上传音频（Laravel 12 的 Rule 类已不再提供 requiredWithout）
            $audioFileRules[] = 'required_without:audio_url';
        }

        $data = $request->validate(
            [
                'title' => ['required', 'string', 'max:120'],
                'artist' => ['nullable', 'string', 'max:60'],
                'description' => ['nullable', 'string', 'max:500'],
                'tags' => ['nullable', 'string', 'max:255'],
                'duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
                'is_published' => ['nullable', 'boolean'],
                'audio_file' => $audioFileRules,
                'audio_url' => ['nullable', 'string', 'max:500', 'url', SafeHttpUrl::validationRule()],
                'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
                'cover_url' => ['nullable', 'string', 'max:500', 'url', SafeHttpUrl::validationRule()],
                'remove_cover' => ['nullable', 'boolean'],
            ],
            [
                'title.required' => '请填写曲目名称。',
                'title.max' => '曲目名称不能超过 :max 个字符。',
                'audio_file.required' => '请上传音频文件，或填写音频外链地址。',
                'audio_file.required_without' => '请上传音频文件，或填写音频外链地址。',
                'audio_file.max' => '音频不能超过 :max KB（PHP 默认上传上限 8MB，可在 php.ini 调整 post_max_size / upload_max_filesize）。',
                'audio_url.url' => '音频外链需要以 http:// 或 https:// 开头。',
                'cover_file.image' => '封面必须是图片文件。',
                'cover_file.mimes' => '封面仅支持 jpg / png / webp 格式。',
                'cover_file.max' => '封面不能超过 :max KB。',
                'cover_url.url' => '封面外链需要以 http:// 或 https:// 开头。',
                'duration.integer' => '时长必须是数字（秒）。',
                'sort_order.integer' => '排序值必须是数字。',
            ],
            [
                'title' => '曲目名称',
                'artist' => '歌手 / 作者',
                'description' => '简介',
                'tags' => '标签',
                'duration' => '时长',
                'sort_order' => '排序',
                'audio_file' => '音频文件',
                'audio_url' => '音频外链',
                'cover_file' => '封面图片',
                'cover_url' => '封面外链',
            ],
        );

        $track->title = $data['title'];
        $track->artist = trim((string) ($data['artist'] ?? ''));
        $track->description = trim((string) ($data['description'] ?? ''));
        $track->tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($tag) => trim((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $track->duration = (int) ($data['duration'] ?? 0);
        $track->sort_order = (int) ($data['sort_order'] ?? 0);
        $track->is_published = $request->boolean('is_published');

        // 音频：上传文件优先，其次是外链，都没有则保持原值
        if ($request->hasFile('audio_file')) {
            /** @var UploadedFile $file */
            $file = $request->file('audio_file');
            $extension = strtolower($file->getClientOriginalExtension());

            $this->deleteLocalFile($track->audio);

            $track->audio = (string) $file->store(MusicTrack::AUDIO_DIRECTORY, 'local');
            $track->original_name = $file->getClientOriginalName();
            $track->file_size = (int) $file->getSize();
            $track->mime_type = MusicTrack::AUDIO_MIME_TYPES[$extension] ?? $file->getMimeType();
        } elseif (SafeHttpUrl::sanitize((string) ($data['audio_url'] ?? '')) !== null) {
            $this->deleteLocalFile($track->audio);

            $track->audio = SafeHttpUrl::sanitize((string) $data['audio_url']);
            $track->original_name = null;
            $track->file_size = 0;
            $track->mime_type = null;
        }

        // 封面：移除 / 上传 / 外链
        if ($request->boolean('remove_cover')) {
            $this->deleteLocalFile($track->cover);
            $track->cover = null;
        } elseif ($request->hasFile('cover_file')) {
            $this->deleteLocalFile($track->cover);
            $track->cover = (string) $request->file('cover_file')->store(MusicTrack::COVER_DIRECTORY, 'local');
        } elseif (SafeHttpUrl::sanitize((string) ($data['cover_url'] ?? '')) !== null) {
            $this->deleteLocalFile($track->cover);
            $track->cover = SafeHttpUrl::sanitize((string) $data['cover_url']);
        }

        $track->save();

        return redirect()
            ->route('admin.music.index')
            ->with('success', '曲目《'.$track->title.'》已保存。');
    }

    /**
     * 音频扩展名白名单（不同浏览器 / 服务端对 m4a、aac 的 MIME 判断不一致，这里按扩展名校验）。
     */
    protected function audioExtensionRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                return;
            }

            $extension = strtolower($value->getClientOriginalExtension());

            if (! in_array($extension, MusicTrack::AUDIO_EXTENSIONS, true)) {
                $fail('音频仅支持 '.implode(' / ', MusicTrack::AUDIO_EXTENSIONS).' 格式。');

                return;
            }

            // 扩展名可以伪造，这里再挡一层：内容被识别成文本 / 脚本的一律拒绝
            $mime = strtolower((string) $value->getMimeType());

            if ($mime !== '' && (str_starts_with($mime, 'text/') || str_contains($mime, 'php') || str_contains($mime, 'html'))) {
                $fail('音频文件内容不是有效的音频（识别为 '.$mime.'）。');
            }
        };
    }

    /**
     * 删除本站上传的文件（外链地址不处理）。
     */
    protected function deleteLocalFile(?string $path): void
    {
        if (filled($path) && ! preg_match('#^https?://#i', (string) $path)) {
            Storage::disk('local')->delete((string) $path);
        }
    }
}
