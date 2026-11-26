<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    /**
     * 资源下载列表：搜索 + 类型筛选 + 标签筛选 + 分页。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, Resource::TYPE_GROUPS) ? $type : null;

        $tagSlug = trim((string) $request->query('tag', ''));
        $activeTag = $tagSlug === '' ? null : Tag::where('slug', $tagSlug)->first();

        $resources = Resource::query()
            ->published()
            ->with('tags')
            ->search($search)
            ->when($type, fn ($query) => $query->ofType($type))
            ->when($activeTag, fn ($query) => $query->withTag($activeTag))
            ->ordered()
            ->paginate(12)
            ->withQueryString();

        return view('blog.resources', [
            'resources' => $resources,
            'search' => $search,
            'activeType' => $type,
            'typeCounts' => Resource::typeCounts(),
            'tags' => Tag::resourceCloud(),
            'activeTag' => $activeTag,
            'totalDownloads' => (int) Resource::query()->published()->sum('downloads'),
            'netdiskCount' => Resource::query()->published()->where('source_type', 'netdisk')->count(),
        ]);
    }

    /**
     * 资源详情内页：介绍资源信息与获取方式。
     */
    public function show(Resource $resource): View
    {
        abort_unless($resource->isPublished(), 404);

        $resource->load('tags');

        $related = Resource::query()
            ->published()
            ->whereKeyNot($resource->getKey())
            ->when($resource->isNetdisk(), fn ($query) => $query->where('source_type', 'netdisk'))
            ->ordered()
            ->take(4)
            ->get();

        return view('blog.resource-detail', [
            'resource' => $resource,
            'related' => $related,
        ]);
    }

    /**
     * 在线查看 PDF：内联返回（浏览器自带阅读器打开），不计入下载次数。
     *
     * 用 response()->file() 而不是 disk->response()，前者支持 Range 请求，
     * 大文件才能边加载边翻页，而不是整本下载完才显示。
     */
    public function preview(Resource $resource): BinaryFileResponse|RedirectResponse
    {
        abort_unless($resource->isPublished(), 404);

        $disk = Storage::disk('local');

        abort_unless($resource->isPdf() && $disk->exists($resource->file_path), 404, '文件不存在或已被清理。');

        $name = $resource->original_name ?: basename((string) $resource->file_path);

        return response()->file($disk->path($resource->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                'inline',
                $name,
                Str::ascii($name) ?: 'preview.pdf',
            ),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 下载本地文件（附件下发并计数）。
     */
    public function download(Resource $resource): StreamedResponse|RedirectResponse
    {
        abort_unless($resource->isPublished(), 404);

        if ($resource->isNetdisk()) {
            return redirect()->route('resources.show', $resource);
        }

        $disk = Storage::disk('local');

        abort_unless($resource->hasLocalFile() && $disk->exists($resource->file_path), 404, '文件不存在或已被清理。');

        $resource->increment('downloads');

        return $disk->download($resource->file_path, $resource->original_name ?? basename($resource->file_path));
    }

    /**
     * 网盘外链中转：默认确认页，带签名 confirm 参数时才出站并记一次获取。
     */
    public function go(Request $request, Resource $resource): View|RedirectResponse
    {
        abort_unless($resource->isPublished(), 404);
        abort_unless($resource->isNetdisk() && filled($resource->netdisk_url), 404, '该资源没有有效的网盘地址。');

        $url = $this->validatedNetdiskUrl($resource);

        if ($request->boolean('confirm') && $request->hasValidSignature()) {
            $resource->increment('downloads');

            return redirect()->away($url);
        }

        return view('blog.resource-go', [
            'resource' => $resource,
            'targetUrl' => $url,
            'confirmUrl' => URL::signedRoute('resources.go', [
                'resource' => $resource,
                'confirm' => 1,
            ]),
        ]);
    }

    protected function validatedNetdiskUrl(Resource $resource): string
    {
        $url = trim((string) $resource->netdisk_url);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        abort_unless(in_array($scheme, ['http', 'https'], true), 404, '该资源的网盘地址无效。');

        return $url;
    }
}
