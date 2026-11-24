<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesBulkIds;
use App\Http\Controllers\Controller;
use App\Models\Resource;
use App\Models\Tag;
use App\Services\ResourceUploadService;
use App\Support\AdminResourceCover;
use App\Support\SafeHttpUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\RedirectResponse as HttpRedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    use ValidatesBulkIds;
    /**
     * 单个文件上限兜底值（KB）：默认 60 MB，可在 config/resources.php 覆盖。
     */
    public const MAX_SIZE_KB = 61440;

    public function __construct(protected ResourceUploadService $uploads)
    {
    }

    /**
     * 当前生效的单文件上限（KB）。
     */
    public function maxSizeKb(): int
    {
        return max(1024, (int) config('resources.max_kb', self::MAX_SIZE_KB));
    }

    /**
     * 资源列表。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        return view('admin.resources.index', [
            'resources' => Resource::query()
                ->with('tags')
                ->search($search)
                ->ordered()
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
            'totalDownloads' => (int) Resource::sum('downloads'),
            'totalSize' => (int) Resource::sum('file_size'),
            'maxSizeKb' => $this->maxSizeKb(),
        ]);
    }

    /**
     * 上传资源表单。
     */
    public function create(): View
    {
        return view('admin.resources.form', [
            'resource' => new Resource([
                'status' => 'published',
                'sort_order' => (int) Resource::query()->max('sort_order') + 1,
            ]),
            'maxSizeKb' => $this->maxSizeKb(),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 保存上传的资源。
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        if ($data['source_type'] === 'file') {
            try {
                $file = $this->resolveFile($request);
            } catch (RuntimeException $exception) {
                return back()->withInput()->withErrors(['file' => $exception->getMessage()]);
            }

            if ($file !== null) {
                $data = [...$data, ...$file];
            }
        }

        if ($cover = $this->storeCover($request)) {
            $data['cover_image'] = $cover;
        }

        $resource = Resource::create($data);
        $resource->tags()->sync(Tag::resolveIds($request->input('tags')));

        $message = $resource->isNetdisk()
            ? "资源《{$resource->title}》已保存（网盘链接）。"
            : "资源《{$resource->title}》已上传（{$resource->humanSize()}）。";

        return redirect()
            ->route('admin.resources.index')
            ->with('success', $message);
    }

    /**
     * 编辑资源表单。
     */
    public function edit(Resource $resource): View
    {
        return view('admin.resources.form', [
            'resource' => $resource->load('tags'),
            'maxSizeKb' => $this->maxSizeKb(),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 更新资源：上传新文件会替换旧文件。
     */
    public function update(Request $request, Resource $resource): RedirectResponse
    {
        $data = $this->validatedData($request, $resource);

        if ($data['source_type'] === 'file') {
            try {
                $file = $this->resolveFile($request);
            } catch (RuntimeException $exception) {
                return back()->withInput()->withErrors(['file' => $exception->getMessage()]);
            }

            if ($file !== null) {
                // 先落新文件再删旧文件：中途失败也不会把原文件弄丢
                $data = [...$data, ...$file];
                $this->deleteFile($resource->file_path);
            }
        } elseif ($resource->hasLocalFile()) {
            // 由「本地文件」改为「网盘链接」时，清理已上传的文件
            $this->deleteFile($resource->file_path);
        }

        if ($cover = $this->storeCover($request)) {
            $data['cover_image'] = $cover;
        }

        $resource->update($data);
        $resource->tags()->sync(Tag::resolveIds($request->input('tags')));

        return redirect()
            ->route('admin.resources.index')
            ->with('success', "资源《{$resource->title}》已更新。");
    }

    /**
     * 删除资源及其文件。
     */
    public function destroy(Resource $resource): RedirectResponse
    {
        $title = $resource->title;

        $this->deleteFile($resource->file_path);
        $resource->delete();

        return redirect()
            ->route('admin.resources.index')
            ->with('success', "资源《{$title}》已删除，文件同时清理。");
    }

    /**
     * 后台预览下载（不受发布状态限制）。
     */
    public function download(Resource $resource): StreamedResponse|HttpRedirectResponse
    {
        if ($resource->isNetdisk()) {
            return redirect()->route('resources.show', $resource);
        }

        $disk = Storage::disk('local');

        abort_unless($resource->hasLocalFile() && $disk->exists($resource->file_path), 404, '文件不存在或已被清理。');

        return $disk->download($resource->file_path, $resource->original_name ?? basename($resource->file_path));
    }

    /**
     * 批量删除资源：本地文件与标签关联一并清理。
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        $resources = Resource::query()->whereIn('id', $ids)->get();

        foreach ($resources as $resource) {
            $this->deleteFile($resource->file_path);
            $resource->tags()->detach();
            $resource->delete();
        }

        return back()->with('success', '已删除 '.$resources->count().' 个资源，文件同时清理。');
    }

    /**
     * 批量发布 / 隐藏。
     */
    public function updateStatus(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);

        $status = (string) $request->validate([
            'status' => ['required', 'in:published,draft'],
        ], [], ['status' => '状态'])['status'];

        $updated = Resource::query()->whereIn('id', $ids)->update(['status' => $status]);
        $label = Resource::STATUSES[$status] ?? $status;

        return back()->with('success', "已把 {$updated} 个资源设为「{$label}」。");
    }

    /**
     * 取出勾选的资源 ID：至少勾一条，并只保留真实存在的记录。
     *
     * @return list<int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = $request->validate(
            $this->bulkIdRules('资源'),
            $this->bulkIdMessages('资源'),
            ['ids' => '资源'],
        )['ids'];

        return Resource::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * 取出本次提交的新文件：优先消费分片上传的 upload_id，其次兼容直传的 file。
     *
     * @return array<string, mixed>|null
     */
    protected function resolveFile(Request $request): ?array
    {
        $uploadId = trim((string) $request->input('upload_id', ''));

        if ($uploadId !== '') {
            return $this->uploads->consume($uploadId, $request->user()?->id);
        }

        if ($request->hasFile('file')) {
            return $this->storeFile($request->file('file'));
        }

        return null;
    }

    /**
     * 保存上传文件并整理文件属性。
     *
     * @return array<string, mixed>
     */
    protected function storeFile(UploadedFile $file): array
    {
        return [
            'file_path' => $file->store('resources', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'file_size' => (int) $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'extension' => strtolower($file->getClientOriginalExtension()),
        ];
    }

    /**
     * 保存封面图到 public/images/resources，返回站内相对路径。
     */
    protected function storeCover(Request $request): ?string
    {
        if (! $request->hasFile('cover_file')) {
            return null;
        }

        $file = $request->file('cover_file');

        if (! $file->isValid()) {
            return null;
        }

        $directory = public_path('images/resources');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = Str::random(16).'.'.$extension;

        $file->move($directory, $name);

        return '/images/resources/'.$name;
    }

    /**
     * 删除存储的本地文件。
     */
    protected function deleteFile(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk('local')->delete($path);
    }

    /**
     * 校验并整理资源数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Resource $resource = null): array
    {
        $isNetdisk = $request->input('source_type') === 'netdisk';
        $isCreate = $resource === null;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'source_type' => ['required', 'string', Rule::in(array_keys(Resource::SOURCE_TYPES))],
            'description' => ['nullable', 'string', 'max:500'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_file' => ['nullable', 'image', 'max:4096'],
            'content' => ['nullable', 'string'],
            'size_label' => ['nullable', 'string', 'max:50'],
            'netdisk_provider' => [
                $isNetdisk ? 'required' : 'nullable',
                'string',
                Rule::in(array_keys(Resource::NETDISK_PROVIDERS)),
            ],
            'netdisk_url' => [$isNetdisk ? 'required' : 'nullable', 'string', 'max:500', 'url', SafeHttpUrl::validationRule()],
            'netdisk_code' => ['nullable', 'string', 'max:50'],
            'netdisk_tip' => ['nullable', 'string', 'max:255'],
            'upload_id' => [
                'nullable',
                'uuid',
                function (string $attribute, mixed $value, \Closure $fail) use ($isNetdisk) {
                    if ($isNetdisk || blank($value)) {
                        return;
                    }

                    if (! $this->uploads->ready((string) $value)) {
                        $fail('文件尚未上传完成，请重新上传。');
                    }
                },
            ],
            'file' => [
                (! $isNetdisk && $isCreate && blank($request->input('upload_id'))) ? 'required' : 'nullable',
                'file',
                'max:'.$this->maxSizeKb(),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $extension = strtolower($value->getClientOriginalExtension());

                    if ($extension === '') {
                        $fail('无法识别文件类型，请使用带扩展名的文件名。');

                        return;
                    }

                    // 白名单：只允许 Resource::EXTENSION_TYPES 中声明过的后缀
                    if (! array_key_exists($extension, Resource::EXTENSION_TYPES)) {
                        $fail("基于安全策略，不允许上传 .{$extension} 文件。");

                        return;
                    }

                    // 兜底：即使后缀伪装，也拒绝可执行脚本内容
                    if (in_array($extension, Resource::BLOCKED_EXTENSIONS, true)) {
                        $fail("基于安全策略，不允许上传 .{$extension} 文件。");

                        return;
                    }

                    $mime = strtolower((string) $value->getMimeType());

                    if (preg_match('/php|x-httpd|javascript|x-sh|x-shell|cgi|asp|jsp/i', $mime)) {
                        $fail('文件内容类型不被允许，请更换文件后重试。');
                    }
                },
            ],
            'tags' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:published,draft'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'netdisk_provider.required' => '请选择网盘平台。',
            'netdisk_url.required' => '请填写网盘分享地址，或把来源切换为「本地文件上传」。',
            'netdisk_url.url' => '网盘地址需要以 http:// 或 https:// 开头。',
            'file.required' => '请选择要上传的资源文件，或把来源切换为「网盘链接」。',
        ], [
            'title' => '资源名称',
            'slug' => '链接别名',
            'source_type' => '资源来源',
            'description' => '简介',
            'cover_image' => '封面图',
            'cover_file' => '封面图',
            'content' => '资源介绍',
            'size_label' => '文件大小说明',
            'netdisk_provider' => '网盘',
            'netdisk_url' => '网盘地址',
            'netdisk_code' => '提取码',
            'netdisk_tip' => '注意事项',
            'file' => '资源文件',
            'upload_id' => '资源文件',
            'status' => '状态',
            'sort_order' => '排序',
            'tags' => '标签',
        ]);

        unset($data['file'], $data['upload_id'], $data['tags'], $data['cover_file']);

        // 表单里的封面要么是已有路径，要么留空表示不设置
        if (array_key_exists('cover_image', $data)) {
            $data['cover_image'] = AdminResourceCover::normalize($data['cover_image'] ?? null);
        }

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $resource?->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($isNetdisk) {
            // 网盘资源不保留本地文件信息
            $data['file_path'] = null;
            $data['original_name'] = null;
            $data['file_size'] = 0;
            $data['mime_type'] = null;
            $data['extension'] = null;
        } else {
            $data['netdisk_provider'] = null;
            $data['netdisk_url'] = null;
            $data['netdisk_code'] = null;
            $data['netdisk_tip'] = null;
        }

        return $data;
    }

    /**
     * 生成唯一的 slug。
     */
    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'resource-'.Str::lower(Str::random(6));
        $slug = $base;
        $index = 2;

        while (Resource::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
