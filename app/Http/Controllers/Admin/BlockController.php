<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlockController extends Controller
{
    /**
     * 区块列表。
     */
    public function index(): View
    {
        return view('admin.blocks.index', [
            'blocks' => Block::query()->ordered()->get(),
        ]);
    }

    /**
     * 新建区块表单。
     */
    public function create(): View
    {
        return view('admin.blocks.form', [
            'block' => new Block([
                'type' => 'html',
                'position' => 'site_top',
                'is_enabled' => true,
                'sort_order' => (int) Block::query()->max('sort_order') + 1,
            ]),
        ]);
    }

    /**
     * 保存新区块。
     */
    public function store(Request $request): RedirectResponse
    {
        $block = Block::create($this->validatedData($request));
        Block::flushCache();

        return redirect()
            ->route('admin.blocks.index')
            ->with('success', "区块《{$block->name}》创建成功。");
    }

    /**
     * 编辑区块表单。
     */
    public function edit(Block $block): View
    {
        return view('admin.blocks.form', [
            'block' => $block,
        ]);
    }

    /**
     * 更新区块。
     */
    public function update(Request $request, Block $block): RedirectResponse
    {
        $previousSlug = $block->slug;

        $block->update($this->validatedData($request, $block));
        Block::flushCache([$previousSlug, $block->slug]);

        return redirect()
            ->route('admin.blocks.index')
            ->with('success', "区块《{$block->name}》已更新。");
    }

    /**
     * 删除区块。
     */
    public function destroy(Block $block): RedirectResponse
    {
        $name = $block->name;
        $slug = $block->slug;

        $block->delete();
        Block::flushCache([$slug]);

        return redirect()
            ->route('admin.blocks.index')
            ->with('success', "区块《{$name}》已删除。");
    }

    /**
     * 校验并整理区块数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Block $block = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(array_keys(Block::TYPES))],
            'position' => ['required', 'string', Rule::in(array_keys(Block::POSITIONS))],
            'content' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    // 区块内容可能是 <script> 等无文本内容，这里只判断是否为空
                    if (trim((string) $value) === '') {
                        $fail('区块内容不能为空。');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_enabled' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'name' => '名称',
            'slug' => '标识',
            'type' => '类型',
            'position' => '显示位置',
            'content' => '内容',
            'description' => '备注',
            'is_enabled' => '是否启用',
            'sort_order' => '排序',
        ]);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name'], $block?->id);
        $data['is_enabled'] = $request->boolean('is_enabled');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /**
     * 生成唯一的标识。
     */
    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'block-'.Str::lower(Str::random(6));
        $slug = $base;
        $index = 2;

        while (Block::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
