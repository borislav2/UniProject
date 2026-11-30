<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Календар на блога: месечна мрежа със статиите по дата (чернови с дата, насрочени, публикувани). Часовете са по София.
 * Влачат се само чернови и насрочени за в бъдеще статии; сменя се единствено published_at (часът остава),
 * а updated_at не се мърда, защото е dateModified на статията (вижте CLAUDE.md).
 */
class PostCalendarController extends Controller
{
    public const TZ = 'Europe/Sofia';

    /** Колко дни напред търсим дупки (дни без статия). */
    public const GAP_DAYS = 14;

    public function index(Request $request)
    {
        $today = now(self::TZ)->startOfDay();
        $month = $this->month((string) $request->query('m'), $today);
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $posts = Post::with(['category', 'author'])
            ->whereNotNull('published_at')
            ->whereBetween('published_at', [$gridStart->copy()->utc(), $gridEnd->copy()->utc()])
            ->orderBy('published_at')->get();

        $byDay = $posts->groupBy(fn (Post $p) => $p->published_at->copy()->timezone(self::TZ)->toDateString());

        // Дупките се броят по насрочените и публикуваните (чернова не излиза сама), през целите следващи 14 дни.
        $windowEnd = $today->copy()->addDays(self::GAP_DAYS - 1)->endOfDay();
        $filled = Post::where('status', 'published')->whereNotNull('published_at')
            ->whereBetween('published_at', [$today->copy()->utc(), $windowEnd->copy()->utc()])
            ->pluck('published_at')
            ->map(fn ($at) => $at->copy()->timezone(self::TZ)->toDateString())->unique()->all();
        $gaps = [];
        for ($d = $today->copy(); $d->lte($windowEnd); $d->addDay()) {
            if (! in_array($d->toDateString(), $filled, true)) {
                $gaps[] = $d->toDateString();
            }
        }

        $categoryIds = PostCategory::orderBy('id')->pluck('id')->values()->flip();
        $days = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $key = $d->toDateString();
            $days[] = [
                'date' => $key,
                'day' => $d->day,
                'inMonth' => $d->month === $month->month,
                'isToday' => $d->isSameDay($today),
                'past' => $d->lt($today),
                'inWindow' => $d->betweenIncluded($today, $windowEnd),
                'gap' => in_array($key, $gaps, true),
                'chips' => ($byDay[$key] ?? collect())->map(fn (Post $p) => $this->chip($p, $categoryIds))->values()->all(),
            ];
        }

        return view('admin.posts.calendar', [
            'month' => $month,
            'monthLabel' => $month->copy()->locale('bg')->isoFormat('MMMM YYYY'),
            'prev' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'isCurrentMonth' => $month->isSameMonth($today),
            'days' => $days,
            'weeks' => array_chunk($days, 7),
            'gapCount' => count($gaps),
            'gapDays' => $gaps,
            'legend' => $posts->pluck('category')->filter()->unique('id')->map(fn ($c) => ['name' => $c->trOrBg('name', 'bg'), 'color' => $categoryIds[$c->id] % 8])->values()->all(),
            'undated' => Post::where('status', 'draft')->whereNull('published_at')->count(),
        ]);
    }

    /** Сменя само деня на published_at, часът остава. Само за чернови и насрочени за в бъдеще. */
    public function move(Request $request, Post $post): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        if (! $post->published_at) {
            return $this->refuse('Статията няма дата. Задайте я в редактора.');
        }
        $isDraft = $post->status === 'draft';
        if (! $isDraft && $post->published_at->lte(now())) {
            return $this->refuse('Публикувана статия не се мести от календара.');
        }

        $time = $post->published_at->copy()->timezone(self::TZ);
        $target = Carbon::createFromFormat('Y-m-d', $data['date'], self::TZ)
            ->setTime($time->hour, $time->minute, $time->second);

        // Насрочена статия не бива тихо да се публикува заради преместване в миналото.
        if (! $isDraft && $target->lte(now())) {
            return $this->refuse('Насрочена статия не може да се премести в миналото. Изберете по-късен ден.');
        }

        // Само published_at: без updated_at (dateModified на статията не се мести при такава промяна).
        $post->timestamps = false;
        $post->published_at = $target->copy()->utc();
        $post->save();

        return response()->json(['ok' => true, 'date' => $data['date'], 'time' => $target->format('H:i')]);
    }

    private function refuse(string $message): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message], 422);
    }

    private function month(string $value, Carbon $today): Carbon
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $m) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
            return Carbon::create((int) $m[1], (int) $m[2], 1, 0, 0, 0, self::TZ);
        }

        return $today->copy()->startOfMonth();
    }

    private function chip(Post $post, $categoryIds): array
    {
        $at = $post->published_at->copy()->timezone(self::TZ);
        $kind = $post->status === 'draft' ? 'draft' : ($post->published_at->isFuture() ? 'scheduled' : 'published');

        return [
            'id' => $post->id,
            'time' => $at->format('H:i'),
            'title' => $post->trOrBg('title') ?: 'Без заглавие',
            'kind' => $kind,
            'badge' => ['draft' => 'Чернова', 'scheduled' => 'Насрочена', 'published' => 'Публикувана'][$kind],
            'color' => $post->category ? $categoryIds[$post->post_category_id] % 8 : null,
            'category' => $post->category?->trOrBg('name', 'bg'),
            'author' => $post->author?->name,
            'draggable' => $kind !== 'published',
            'url' => route('admin.posts.edit', $post),
            'move' => route('admin.posts.calendar.move', $post),
        ];
    }
}
