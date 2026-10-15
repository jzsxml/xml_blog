{{-- 音乐盒入口：首屏只有这一个按钮（不含播放器 DOM，也不含歌单数据）。

     播放器改成「按需加载」：点它（或在音乐盒页点播放）时，前端才会去
     /music/player 取播放器片段插入页面，再执行 music-player.js。
     播放器插入后这个入口会被移除，位置由播放器自己的按钮接管。 --}}
<button type="button" data-mb-launcher data-url="{{ route('music.player') }}"
        class="fixed bottom-5 left-5 z-40 flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm font-medium text-slate-600 shadow-lg shadow-slate-900/10 ring-1 ring-slate-200 transition hover:text-indigo-600">
    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
    </svg>
    音乐盒
</button>