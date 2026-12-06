<?php

namespace App\Support\Admin;

use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * „Един бизнес, едно място“: за даден бизнес (домейн и/или телефон) намира същия бизнес в другите места
 * (писма до бизнеси, обаждания, LinkedIn, запитвания и проекти), за да не се свържат двама от нас по различен канал.
 * Търси по индекса business_keys (App\Support\Admin\BusinessKeys), на порции, без заявка на ред.
 *
 * Всяко съвпадение е масив: type, id, label, name, who (кой), at (кога), talked (някой вече е говорил с бизнеса),
 * detail (какво е станало) и url. „Говорил“ е: обаждане с резултат, LinkedIn след „Намерен“, писмо, което е изпратено,
 * или запитване/проект. Партньорските и други записи без контакт се показват, но не пречат.
 */
class BusinessMatch
{
    public const LABELS = [
        'call' => 'Обаждания',
        'prospect' => 'Писма до бизнеси',
        'linkedin' => 'LinkedIn',
        'project' => 'Запитвания',
    ];

    /**
     * Съвпаденията за един запис (без самия него и без запитването, в което е превърнат).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function for(Model $model): Collection
    {
        return self::forMany([$model])[$model->getKey()] ?? collect();
    }

    /**
     * Съвпаденията за много записа наведнъж (от един и същи вид): ключ е ключът на записа.
     *
     * @param  iterable<Model>  $models
     * @return array<int|string, Collection<int, array<string, mixed>>>
     */
    public static function forMany(iterable $models): array
    {
        $inputs = [];
        foreach ($models as $model) {
            $inputs[$model->getKey()] = [
                'keys' => BusinessKeys::for($model),
                'self' => [BusinessKeys::ownerType($model), $model->getKey()],
                'project' => $model instanceof Project ? $model->getKey() : ($model->project_id ?? null),
                'isProject' => $model instanceof Project,
            ];
        }

        return self::resolve($inputs);
    }

    /**
     * Съвпадения за въведени данни (формуляр за добавяне, търсене), още преди да има запис.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function forInput(?string $website = null, ?string $phone = null, ?string $email = null, ?string $market = null): Collection
    {
        $keys = [];
        if ($d = BusinessKeys::domain($website)) {
            $keys[] = ['domain', $d];
        }
        if ($d = BusinessKeys::emailDomain($email)) {
            $keys[] = ['domain', $d];
        }
        foreach (BusinessKeys::phones($phone, $market) as $p) {
            $keys[] = ['phone', $p];
        }

        return self::resolve([0 => ['keys' => $keys, 'self' => null, 'project' => null, 'isProject' => false]])[0] ?? collect();
    }

    /** Първото съвпадение, с което някой вече е говорил, като текст за лога на автопилота, или null. */
    public static function talkedReason(Collection $matches): ?string
    {
        $match = $matches->firstWhere('talked', true);

        return $match ? 'вече има контакт: ' . self::line($match) . ($match['detail'] ? ' (' . $match['detail'] . ')' : '') : null;
    }

    /** „Обаждания, Владимир, 02.12“: частта след „Вече е в“. */
    public static function line(array $match): string
    {
        return collect([$match['label'], $match['who'], $match['at']?->timezone('Europe/Sofia')->format('d.m')])->filter()->join(', ');
    }

    /**
     * @param  array<int|string, array{keys: list<array{0: string, 1: string}>, self: ?array, project: ?int, isProject: bool}>  $inputs
     * @return array<int|string, Collection>
     */
    private static function resolve(array $inputs): array
    {
        $result = array_map(fn () => collect(), $inputs);
        $all = [];
        foreach ($inputs as $input) {
            foreach ($input['keys'] as [$kind, $key]) {
                $all[$kind][$key] = true;
            }
        }
        if (! $all) {
            return $result;
        }

        // Един заявка на порция ключове: kind + key → собственици.
        $owners = [];
        foreach ($all as $kind => $keys) {
            foreach (array_chunk(array_keys($keys), 400) as $chunk) {
                foreach (DB::table('business_keys')->where('kind', $kind)->whereIn('key', $chunk)->get(['key', 'owner_type', 'owner_id']) as $row) {
                    $owners[$kind . '|' . $row->key][] = [$row->owner_type, (int) $row->owner_id];
                }
            }
        }

        $wanted = [];
        $found = [];
        foreach ($inputs as $id => $input) {
            $set = [];
            foreach ($input['keys'] as [$kind, $key]) {
                foreach ($owners[$kind . '|' . $key] ?? [] as [$type, $ownerId]) {
                    if ($input['self'] && $input['self'][0] === $type && (string) $input['self'][1] === (string) $ownerId) {
                        continue;
                    }
                    $set[$type . ':' . $ownerId] = [$type, $ownerId];
                    $wanted[$type][$ownerId] = true;
                }
            }
            $found[$id] = $set;
        }
        if (! $wanted) {
            return $result;
        }

        $models = self::load($wanted);
        foreach ($found as $id => $set) {
            $input = $inputs[$id];
            $items = collect();
            foreach ($set as [$type, $ownerId]) {
                $model = $models[$type][$ownerId] ?? null;
                if (! $model) {
                    continue;
                }
                // Записът, който е превърнат в това запитване (и обратно), е същият бизнес, не „друго място“.
                if ($type === 'project' && $input['project'] && (int) $input['project'] === (int) $ownerId && ! $input['isProject']) {
                    continue;
                }
                if ($input['isProject'] && $type !== 'project' && (int) ($model->project_id ?? 0) === (int) $input['project']) {
                    continue;
                }
                $items->push(self::item($type, $model));
            }
            // Първо тези, с които вече е говорено, после по-новите.
            $result[$id] = $items->sortBy([['talked', 'desc'], fn ($a, $b) => ($b['at']?->timestamp ?? 0) <=> ($a['at']?->timestamp ?? 0)])->values();
        }

        return $result;
    }

    /** @return array<string, array<int, Model>> */
    private static function load(array $wanted): array
    {
        $models = [];
        $queries = [
            'call' => fn ($ids) => OutreachCall::with('caller:id,name')->whereIn('id', $ids),
            'prospect' => fn ($ids) => OutreachProspect::with('approver:id,name')->whereIn('id', $ids),
            'linkedin' => fn ($ids) => LinkedinProspect::with(['assignee:id,name', 'inviter:id,name', 'messenger:id,name'])->whereIn('id', $ids),
            'project' => fn ($ids) => Project::with('assignee:id,name')->whereIn('id', $ids),
        ];
        foreach ($wanted as $type => $ids) {
            foreach (array_chunk(array_keys($ids), 400) as $chunk) {
                foreach ($queries[$type]($chunk)->get() as $model) {
                    $models[$type][$model->getKey()] = $model;
                }
            }
        }

        return $models;
    }

    /** Първото име: „Владимир“, не „Владимир Петров“. */
    private static function first(?string $name): ?string
    {
        $first = preg_split('/\s+/u', trim((string) $name))[0] ?? '';

        return $first !== '' ? $first : null;
    }

    /** @return array<string, mixed> */
    private static function item(string $type, Model $m): array
    {
        $base = ['type' => $type, 'id' => $m->getKey(), 'label' => self::LABELS[$type]];

        return $base + match ($type) {
            'call' => [
                'name' => $m->name,
                'who' => self::first($m->caller?->name),
                'at' => $m->called_at ?? $m->created_at,
                'status' => $m->status,
                'talked' => $m->status !== 'new',
                'detail' => $m->status !== 'new' ? (OutreachCall::STATUSES[$m->status] ?? $m->status) : null,
                'url' => route('admin.outreach.calls.next', ['call' => $m->id]),
            ],
            'prospect' => [
                'name' => $m->displayName(),
                'who' => self::first($m->approver?->name),
                'at' => $m->sent_at ?? $m->created_at,
                'talked' => $m->sent_at !== null,
                'detail' => $m->sent_at ? 'писмо ' . (OutreachProspect::STATUSES[$m->status] ?? $m->status) : null,
                'url' => route('admin.outreach.index', ['q' => $m->company ?: $m->email]),
            ],
            'linkedin' => [
                'name' => $m->name . ($m->company && $m->kind === 'person' ? ' (' . $m->company . ')' : ''),
                'who' => self::first(($m->messenger ?? $m->inviter ?? $m->assignee)?->name),
                'at' => collect([$m->replied_at, $m->messaged_at, $m->connected_at, $m->invited_at])->filter()->first() ?? $m->created_at,
                'status' => $m->status,
                'talked' => $m->status !== 'found',
                'detail' => $m->status !== 'found' ? $m->statusLabel() : null,
                'url' => route('admin.linkedin.index', ['q' => $m->company ?: $m->name]),
            ],
            'project' => [
                'name' => preg_replace('/^(Запитване( за оферта)? от |Проверка на сайт: )/u', '', (string) $m->name),
                'who' => self::first($m->assignee?->name),
                'at' => $m->created_at,
                'talked' => true,
                'detail' => $m->stage ? ($m->stageLabel()) : $m->statusLabel(),
                'url' => route('admin.projects.show', $m),
            ],
        };
    }
}
