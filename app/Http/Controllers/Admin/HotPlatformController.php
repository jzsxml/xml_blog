<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotPlatform;
use App\Support\HotFetchTelemetry;
use App\Support\SafeHttpUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HotPlatformController extends Controller
{
    /**
     * 热榜平台列表。
     */
    public function index(): View
    {
        return view('admin.hot-platforms.index', [
            'platforms' => HotPlatform::query()
                ->withCount('items')
                ->ordered()
                ->paginate(20),
            'lastHotFetch' => HotFetchTelemetry::last(),
        ]);
    }

    /**
     * 新增平台表单。
     */
    public function create(): View
    {
        return view('admin.hot-platforms.form', [
            'platform' => new HotPlatform([
                'is_enabled' => true,
                'sort_order' => (int) HotPlatform::query()->max('sort_order') + 1,
            ]),
        ]);
    }

    /**
     * 保存新平台。
     */
    public function store(Request $request): RedirectResponse
    {
        $platform = HotPlatform::create($this->validatedData($request));

        return redirect()
            ->route('admin.hot-platforms.index')
            ->with('success', "热榜平台《{$platform->name}》已创建。");
    }

    /**
     * 编辑平台表单。
     */
    public function edit(HotPlatform $hotPlatform): View
    {
        return view('admin.hot-platforms.form', [
            'platform' => $hotPlatform,
        ]);
    }

    /**
     * 更新平台。
     */
    public function update(Request $request, HotPlatform $hotPlatform): RedirectResponse
    {
        $hotPlatform->update($this->validatedData($request, $hotPlatform));

        return redirect()
            ->route('admin.hot-platforms.index')
            ->with('success', "热榜平台《{$hotPlatform->name}》已更新。");
    }

    /**
     * 删除平台（榜单条目会一并删除）。
     */
    public function destroy(HotPlatform $hotPlatform): RedirectResponse
    {
        $name = $hotPlatform->name;
        $hotPlatform->delete();

        return redirect()
            ->route('admin.hot-platforms.index')
            ->with('success', "热榜平台《{$name}》及其条目已删除。");
    }

    /**
     * 校验并整理平台数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?HotPlatform $platform = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'slug' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('hot_platforms', 'slug')->ignore($platform?->id),
            ],
            'icon' => ['nullable', 'string', 'max:20'],
            'color' => ['nullable', 'string', Rule::in(array_keys(HotPlatform::COLORS))],
            'source_url' => ['nullable', 'string', 'max:500', 'url', SafeHttpUrl::validationRule()],
            'description' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'slug.unique' => '该标识已被占用，请换一个（例如 baidu、zhihu）。',
            'slug.alpha_dash' => '标识只能包含字母、数字、下划线与中划线。',
            'source_url.url' => '来源地址需要以 http:// 或 https:// 开头。',
        ], [
            'name' => '平台名称',
            'slug' => '平台标识',
            'icon' => '图标',
            'color' => '图标配色',
            'source_url' => '来源地址',
            'description' => '平台说明',
            'is_enabled' => '是否启用',
            'sort_order' => '排序',
        ]);

        $data['is_enabled'] = $request->boolean('is_enabled');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if (filled($data['source_url'] ?? null)) {
            $data['source_url'] = SafeHttpUrl::sanitize((string) $data['source_url']);
        }

        return $data;
    }
}
