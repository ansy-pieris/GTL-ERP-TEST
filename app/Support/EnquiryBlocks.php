<?php

namespace App\Support;                                            // small helper tools live here

use App\Models\Enquiry;                                           // the enquiry being saved / loaded
use App\Models\PackagingType;                                     // packaging choices
use App\Models\QuestionOption;                                    // question options
use App\Models\Service;                                           // services
use App\Models\ServiceActivity;                                   // activities
use App\Models\ServiceQuestion;                                   // questions
use App\Models\ServiceType;                                       // types
use Illuminate\Support\Collection;                                // a list of records
use Illuminate\Support\Str;                                       // makes the random keys for "add another" rows

// The "brain" of the service blocks: which questions apply, how blocks are saved, how they're loaded back for editing
class EnquiryBlocks
{
    protected static array $cache = [];                           // services already looked up during this page load

    // The 6 cargo sizes: form field => database column
    public const CARGO_SIZES = [
        'length'   => 'length_cm',
        'width'    => 'width_cm',
        'height'   => 'height_cm',
        'weight'   => 'weight_kg',
        'volume'   => 'volume_cbm',
        'quantity' => 'quantity',
    ];

    // ── FINDING WHAT APPLIES ───────────────────────────────────────────────

    // Look up a service once per page load (with its types), then reuse it
    public static function service($id): ?Service
    {
        if (blank($id)) return null;
        return static::$cache[$id] ??= Service::with('serviceTypes')->find($id);
    }

    // Does this service have any active types? (then a Type must be picked)
    public static function hasTypes(?Service $service): bool
    {
        return (bool) $service?->serviceTypes->where('is_active', true)->count();
    }

    // The service's active questions that show for this type (no stickers = all types), in drag order
    public static function questionsFor(Service $service, $typeId): Collection
    {
        return ServiceQuestion::where('service_id', $service->id)
            ->active()                                            // switched-on only, in order
            ->with(['serviceTypes', 'options.serviceTypes'])      // stickers loaded in one go
            ->get()
            ->filter(fn (ServiceQuestion $q) => $q->serviceTypes->isEmpty()
                || $q->serviceTypes->contains('id', (int) $typeId))
            ->values();
    }

    // NEW: an empty starting point for a block's answers — every checklist starts as an EMPTY LIST
    // (without this, the browser treats all its tick boxes as one switch and ticks them all together)
    public static function blankAnswers($serviceId, $typeId): array
    {
        $service = static::service($serviceId);
        if (! $service) return [];

        $answers = [];
        foreach (static::questionsFor($service, $typeId) as $q) {
            if ($q->kind === 'checklist') {
                $answers[$q->id] = ['options' => []];             // an empty list, ready for ticks
            }
        }
        return $answers;
    }

    // A question's active options that show for this type
    public static function optionsFor(ServiceQuestion $question, $typeId): Collection
    {
        return $question->options
            ->where('is_active', true)
            ->filter(fn (QuestionOption $o) => $o->serviceTypes->isEmpty()
                || $o->serviceTypes->contains('id', (int) $typeId))
            ->values();
    }

    // The service's own active activities, in order
    public static function activitiesFor(Service $service): Collection
    {
        return ServiceActivity::where('service_id', $service->id)->where('is_active', true)->orderBy('sort_order')->get();
    }

    // The VAS service's active activities (used as "Additional services" in other blocks)
    public static function vasActivities(): Collection
    {
        $vas = Service::where('code', 'VAS')->first();
        return $vas ? static::activitiesFor($vas) : collect();
    }

    // The service's active packaging, in order
    public static function packagingFor(Service $service): Collection
    {
        return PackagingType::where('service_id', $service->id)->active()->get();
    }

    // ── SAVING ─────────────────────────────────────────────────────────────

    // Write the blocks on screen into the 5 tables (old blocks are replaced)
    public static function save(Enquiry $enquiry, array $blocks): void
    {
        $enquiry->serviceBlocks()->delete();                      // remove old blocks (their answers etc. go automatically)

        foreach (array_values($blocks) as $i => $b) {             // each block, in screen order
            $service = Service::find($b['service_id'] ?? null);
            if (! $service) continue;                             // safety: skip a block with no service
            $type = ServiceType::find($b['service_type_id'] ?? null);

            // The block itself (with COPIES of the names)
            $kind = $service->asks_period ? ($b['period_kind'] ?? 'fixed') : null;
            $block = $enquiry->serviceBlocks()->create([
                'service_id'        => $service->id,
                'service_name'      => $service->name,
                'service_type_id'   => $type?->id,
                'service_type_name' => $type?->name,
                'required_from'     => $b['required_from'] ?? null,
                'period_kind'       => $kind,
                'period_value'      => $kind === 'fixed' ? ($b['period_value'] ?? null) : null,
                'period_unit'       => $kind === 'fixed' ? ($b['period_unit'] ?? null) : null,
                'sort_order'        => $i + 1,
            ]);

            // The answers — only for the questions that applied to this service + type
            foreach (static::questionsFor($service, $type?->id) as $qi => $q) {
                $a = $b['answers'][$q->id] ?? [];
                $na = (bool) ($a['na'] ?? false);
                $base = [                                         // COPY of the question's wording
                    'service_question_id' => $q->id,
                    'question_label'      => $q->label,
                    'kind'                => $q->kind,
                    'unit'                => $q->unit,
                    'section'             => $q->section,
                    'sort_order'          => $qi + 1,
                ];

                if ($q->kind === 'number') {
                    if (! $na && blank($a['value'] ?? null)) continue;    // left empty (only allowed if not required)
                    $block->answers()->create($base + ['is_na' => $na, 'value_number' => $na ? null : $a['value']]);
                } elseif ($q->kind === 'text') {
                    if (blank($a['value'] ?? null)) continue;             // nothing typed
                    $block->answers()->create($base + ['value_text' => $a['value']]);
                } else {                                                  // dropdown / checklist
                    $ids = $q->kind === 'dropdown' ? array_filter([$a['value'] ?? null]) : ($a['options'] ?? []);
                    if (empty($ids)) continue;                            // nothing picked
                    $answer = $block->answers()->create($base);
                    foreach (QuestionOption::whereIn('id', $ids)->orderBy('sort_order')->get() as $opt) {
                        $answer->options()->create([
                            'question_option_id' => $opt->id,
                            'option_label'       => $opt->label,          // COPY of the option text
                            'specify_text'       => $opt->asks_specify ? ($a['specify'] ?? null) : null,
                        ]);
                    }
                }
            }

            // The cargo rows (N/A ticked → saved empty)
            if ($service->asks_cargo_details) {
                foreach (array_values($b['cargo'] ?? []) as $ri => $r) {
                    $packaging = PackagingType::find($r['packaging_type_id'] ?? null);
                    $row = [
                        'packaging_type_id' => $packaging?->id,
                        'packaging_name'    => $packaging?->name ?? '—',  // COPY of the packaging name
                        'packaging_specify' => $packaging?->asks_specify ? ($r['packaging_specify'] ?? null) : null,
                        'sort_order'        => $ri + 1,
                    ];
                    foreach (static::CARGO_SIZES as $field => $column) {
                        $row[$column] = ! empty($r["{$field}_na"]) ? null : ($r[$field] ?? null);
                    }
                    $block->cargoRows()->create($row);
                }
            }

            // The activities: the service's own, then the VAS extras (with COPIES of the names)
            foreach ([false => $b['activities'] ?? [], true => $b['vas'] ?? []] as $isAdditional => $ids) {
                foreach (ServiceActivity::whereIn('id', $ids)->orderBy('sort_order')->get() as $act) {
                    $block->activities()->create([
                        'service_activity_id' => $act->id,
                        'activity_name'       => $act->name,
                        'is_additional'       => (bool) $isAdditional,
                    ]);
                }
            }
        }
    }

    // ── LOADING BACK (for the Edit page) ───────────────────────────────────

    // Turn the saved blocks back into the shape the form expects
    public static function toState(Enquiry $enquiry): array
    {
        $state = [];

        foreach ($enquiry->serviceBlocks()->with(['answers.options', 'cargoRows', 'activities'])->get() as $block) {
            $answers = static::blankAnswers($block->service_id, $block->service_type_id);   // CHANGED: start with empty checklists
            foreach ($block->answers as $a) {
                if (! $a->service_question_id) continue;          // the original question is gone — can't refill it
                $answers[$a->service_question_id] = match ($a->kind) {
                    'number'   => ['value' => $a->value_number, 'na' => $a->is_na],
                    'text'     => ['value' => $a->value_text],
                    'dropdown' => ['value' => $a->options->first()?->question_option_id,
                                   'specify' => $a->options->firstWhere('specify_text', '!=', null)?->specify_text],
                    default    => ['options' => $a->options->pluck('question_option_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
                                   'specify' => $a->options->firstWhere('specify_text', '!=', null)?->specify_text],
                };
            }

            $cargo = [];
            foreach ($block->cargoRows as $r) {
                $row = ['packaging_type_id' => $r->packaging_type_id, 'packaging_specify' => $r->packaging_specify];
                foreach (static::CARGO_SIZES as $field => $column) {
                    $row[$field] = $r->{$column};
                    $row["{$field}_na"] = $r->{$column} === null; // empty = N/A
                }
                $cargo[(string) Str::uuid()] = $row;
            }

            $state[(string) Str::uuid()] = [
                'service_id'      => $block->service_id,
                'service_type_id' => $block->service_type_id,
                'required_from'   => $block->required_from?->format('Y-m-d'),
                'period_kind'     => $block->period_kind ?? 'fixed',
                'period_value'    => $block->period_value,
                'period_unit'     => $block->period_unit,
                'answers'         => $answers,
                'cargo'           => $cargo,
                'activities'      => $block->activities->where('is_additional', false)->pluck('service_activity_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
                'wants_vas'       => $block->activities->where('is_additional', true)->isNotEmpty(),   // open the VAS list if any were ticked
                'vas'             => $block->activities->where('is_additional', true)->pluck('service_activity_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
            ];
        }

        return $state;
    }
}