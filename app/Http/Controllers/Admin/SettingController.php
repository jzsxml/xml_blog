<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /**
     * 网站配置表单。
     */
    public function edit(): View
    {
        return view('admin.settings.form', [
            'groups' => SiteSettings::groups(),
            'values' => SiteSettings::all(),
            'status' => SiteSettings::status(),
            'statusLabel' => SiteSettings::statusLabel(),
        ]);
    }

    /**
     * 保存网站配置。
     */
    public function update(Request $request): RedirectResponse
    {
        $fields = SiteSettings::fields();
        $rules = [];
        $attributes = [];
        $messages = [];

        foreach ($fields as $key => $field) {
            $label = (string) ($field['label'] ?? $key);
            $type = $field['type'] ?? 'text';

            if ($type === 'image') {
                // 图片字段：上传、外链、移除三种输入方式各占一个请求参数
                $rules["{$key}_file"] = [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp,gif',
                    'max:'.(int) ($field['max'] ?? 1024),
                ];
                $rules["{$key}_url"] = ['nullable', 'string', 'max:500', 'url'];
                $rules["{$key}_remove"] = ['nullable', 'boolean'];

                $attributes["{$key}_file"] = $label;
                $attributes["{$key}_url"] = $label.'（外链）';
                $messages["{$key}_file.image"] = "{$label}必须是图片文件。";
                $messages["{$key}_file.mimes"] = "{$label}仅支持 jpg / png / webp / gif 格式。";
                $messages["{$key}_file.max"] = "{$label}不能超过 :max KB。";
                $messages["{$key}_url.url"] = "{$label}的图片地址需要以 http:// 或 https:// 开头。";
                $messages["{$key}_url.max"] = "{$label}的图片地址过长。";

                continue;
            }

            $rules[$key] = $this->rulesFor($field);
            $attributes[$key] = $label;

            // 项目未启用中文语言包，这里按字段给出可读的中文提示
            $messages["{$key}.max"] = "{$label}不能超过 :max 个字符。";
            $messages["{$key}.string"] = "{$label}必须是文本。";
            $messages["{$key}.boolean"] = "{$label}取值不合法。";
            $messages["{$key}.in"] = "{$label}取值不合法，请从下拉列表中选择。";
        }

        $data = $request->validate($rules, $messages, $attributes);

        $values = [];

        foreach ($fields as $key => $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'image') {
                $values[$key] = $this->resolveImage($request, $key);

                continue;
            }

            $values[$key] = $type === 'switch'
                // 未勾选的开关不会出现在请求里
                ? $request->boolean($key)
                : ($data[$key] ?? '');
        }

        SiteSettings::put($values);

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', '网站配置已保存，前台已生效。');
    }

    /**
     * 按字段类型生成校验规则。
     *
     * @param  array<string, mixed>  $field
     * @return list<mixed>
     */
    protected function rulesFor(array $field): array
    {
        $max = (int) ($field['max'] ?? 255);

        return match ($field['type'] ?? 'text') {
            'switch' => ['nullable', 'boolean'],
            'select' => ['nullable', 'string', Rule::in(array_keys((array) ($field['options'] ?? [])))],
            default => ['nullable', 'string', 'max:'.$max],
        };
    }

    /**
     * 处理图片字段：上传新图 / 填写外链 / 移除 / 保持不变。
     *
     * @return string 保存到配置里的值（本地相对路径或外链地址，空字符串表示未设置）
     */
    protected function resolveImage(Request $request, string $key): string
    {
        $current = (string) SiteSettings::get($key);

        if ($request->boolean("{$key}_remove")) {
            SiteSettings::deleteMedia($current);

            return '';
        }

        if ($request->hasFile("{$key}_file")) {
            // 上传新图时清理旧文件，避免私有磁盘里堆积废弃图片
            SiteSettings::deleteMedia($current);

            return (string) $request->file("{$key}_file")->store('site', 'local');
        }

        $url = trim((string) $request->input("{$key}_url", ''));

        if ($url !== '') {
            SiteSettings::deleteMedia($current);

            return $url;
        }

        return $current;
    }
}
