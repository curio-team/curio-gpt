<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AgentConfig;
use App\Services\ModelPricingService;
use App\Services\OpenAiModelService;
use App\Services\SdApiService;
use App\Services\UsageLimitService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Ai\Files\Document as AiDocument;

class AgentConfigController extends Controller
{
    /**
     * The headings groups are listed under, in the order they are shown.
     */
    private const GROUP_SECTIONS = ['current', 'general', 'upcoming', 'past'];

    /**
     * The headings models are listed under, in the order they are shown.
     */
    private const MODEL_GROUPS = ['recommended', 'general', 'specialised', 'versions', 'unpriced'];

    /**
     * Models made for a single field. OpenAI only gives approved organizations access to some of them.
     */
    private const SPECIALISED_MODEL = '/-(cyber|daybreak|rosalind|law|healthcare|codex|search)(-|$)/';

    public function __construct(
        private readonly SdApiService $sdApiService,
        private readonly OpenAiModelService $openAiModels,
        private readonly ModelPricingService $pricing,
    ) {}

    public function index(): View
    {
        $agents = AgentConfig::orderBy('name')->get();
        $groups = collect($this->sdApiService->getGroups())->keyBy('id');

        return view('teacher.agents.index', compact('agents', 'groups'));
    }

    public function create(): View
    {
        $groups = $this->mapAndSortGroups($this->sdApiService->getGroups());
        $modelIds = $this->openAiModels->listChatModels();
        $models = $this->mapAndSortModelsWithPricing($modelIds);

        return view('teacher.agents.create', compact('groups', 'models'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
            'instructions' => ['required', 'string', 'max:50000'],
            'allowed_groups' => ['nullable', 'array'],
            'allowed_groups.*' => ['integer'],
            'allowed_models' => ['nullable', 'array'],
            'allowed_models.*' => ['string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_enabled' => ['required', 'boolean'],
            'history_is_disabled' => ['required', 'boolean'],
            'turn_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'available_from' => ['nullable', 'date_format:H:i'],
            'available_until' => ['nullable', 'date_format:H:i'],
            'monitoring_is_enabled' => ['required', 'boolean'],
            'monitoring_instructions' => ['nullable', 'string', 'max:50000'],
            'monitoring_model' => ['nullable', 'string', 'max:100'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('agent-images', 'public');
        }

        unset($validated['image']);

        AgentConfig::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('teacher.agents.index')
            ->with('success', __('app.teacher.agents.flash.created'));
    }

    public function edit(AgentConfig $agent): View
    {
        $groups = $this->mapAndSortGroups($this->sdApiService->getGroups());
        $modelIds = $this->openAiModels->listChatModels();
        $models = $this->mapAndSortModelsWithPricing($modelIds);

        return view('teacher.agents.edit', compact('agent', 'groups', 'models'));
    }

    public function update(Request $request, AgentConfig $agent): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
            'instructions' => ['required', 'string', 'max:50000'],
            'allowed_groups' => ['nullable', 'array'],
            'allowed_groups.*' => ['integer'],
            'allowed_models' => ['nullable', 'array'],
            'allowed_models.*' => ['string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_enabled' => ['required', 'boolean'],
            'history_is_disabled' => ['required', 'boolean'],
            'turn_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'available_from' => ['nullable', 'date_format:H:i'],
            'available_until' => ['nullable', 'date_format:H:i'],
            'monitoring_is_enabled' => ['required', 'boolean'],
            'monitoring_instructions' => ['nullable', 'string', 'max:50000'],
            'monitoring_model' => ['nullable', 'string', 'max:100'],
        ]);

        if ($request->hasFile('image')) {
            if ($agent->image_path) {
                Storage::disk('public')->delete($agent->image_path);
            }

            $validated['image_path'] = $request->file('image')->store('agent-images', 'public');
        }

        unset($validated['image']);

        $agent->update($validated);

        return redirect()->route('teacher.agents.index')
            ->with('success', __('app.teacher.agents.flash.updated'));
    }

    public function destroy(AgentConfig $agent): RedirectResponse
    {
        if ($agent->image_path) {
            Storage::disk('public')->delete($agent->image_path);
        }

        $agent->delete();

        return redirect()->route('teacher.agents.index')
            ->with('success', __('app.teacher.agents.flash.deleted'));
    }

    /**
     * Revoke student access to all conversation history for this agent.
     * Sets revoked_at on all related conversations; data remains for teachers.
     */
    public function revokeHistory(AgentConfig $agent): RedirectResponse
    {
        DB::table('agent_conversations')
            ->where('agent_config_id', $agent->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        return redirect()
            ->route('teacher.agents.index')
            ->with('success', __('app.teacher.agents.flash.history_revoked'));
    }

    /**
     * Upload an attachment for the given agent: store privately and upload to provider.
     */
    public function storeAttachment(Request $request, AgentConfig $agent): RedirectResponse
    {
        $validated = $request->validate([
            'attachment' => ['required', 'file', 'max:20480'], // 20MB limit
        ]);

        try {
            $file = $validated['attachment'];

            // Store privately on local disk
            $path = $file->store('agent-attachments/'.$agent->id, 'local');

            // Upload to provider via Laravel AI SDK
            $stored = AiDocument::fromStorage($path, disk: 'local')->put();

            $attachments = $agent->attachments ?? [];
            $attachments[] = [
                'id' => (string) Str::uuid7(),
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'storage_path' => $path,
                'provider' => 'openai',
                'provider_file_id' => $stored->id,
                'uploaded_at' => now()->toISOString(),
            ];

            $agent->update(['attachments' => $attachments]);

            return back()->with('success', __('app.teacher.agents.flash.attachment_uploaded'));
        } catch (\Throwable $e) {
            // Best-effort cleanup of local file if we created one but provider failed
            if (isset($path)) {
                Storage::disk('local')->delete($path);
            }

            return back()->withErrors(['attachment' => __('app.teacher.agents.flash.upload_failed', ['msg' => $e->getMessage()])]);
        }
    }

    /**
     * Download a previously uploaded attachment from private storage.
     */
    public function downloadAttachment(AgentConfig $agent, string $attachmentId)
    {
        $attachment = collect($agent->attachments ?? [])->firstWhere('id', $attachmentId);
        abort_if(! $attachment, 404);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        $path = $attachment['storage_path'] ?? null;
        abort_if(! $path || ! $disk->exists($path), 404);

        $filename = $attachment['name'] ?? basename($path);
        $mime = $attachment['mime'] ?? null;

        return $disk->download($path, $filename, array_filter([
            'Content-Type' => $mime,
        ]));
    }

    /**
     * Delete an attachment from provider and private storage.
     */
    public function destroyAttachment(AgentConfig $agent, string $attachmentId): RedirectResponse
    {
        $attachments = collect($agent->attachments ?? []);
        $attachment = $attachments->firstWhere('id', $attachmentId);

        if (! $attachment) {
            return back()->withErrors(['attachment' => __('app.teacher.agents.flash.attachment_not_found')]);
        }

        // Delete from provider (best-effort)
        try {
            if (! empty($attachment['provider_file_id'])) {
                AiDocument::fromId($attachment['provider_file_id'])->delete();
            }
        } catch (\Throwable $e) {
            // ignore provider deletion failures
        }

        // Delete local file
        if (! empty($attachment['storage_path'])) {
            Storage::disk('local')->delete($attachment['storage_path']);
        }

        $remaining = $attachments->reject(fn ($a) => ($a['id'] ?? null) === $attachmentId)->values()->all();
        $agent->update(['attachments' => $remaining]);

        return back()->with('success', __('app.teacher.agents.flash.attachment_deleted'));
    }

    /**
     * List the groups by section and name, so that the classes of this school year are not lost among
     * those of earlier years. Past classes are listed from new to old.
     *
     * @param  iterable<int, array{id: int, name: string, type?: string, date_start?: string|null, date_end?: string|null}>  $groups
     * @return array<int, array{id: string, name: string, section: string, years: string|null}>
     */
    private function mapAndSortGroups(iterable $groups): array
    {
        return Collection::make($groups)
            ->map(function (array $group) {
                $startYear = substr($group['date_start'] ?? '', 0, 4);
                $endYear = substr($group['date_end'] ?? '', 0, 4);
                $section = $this->groupSection($group);

                return [
                    'id' => (string) $group['id'],
                    'name' => $group['name'],
                    'section' => $section,
                    'years' => $section === 'general' ? null : (implode('–', array_unique(array_filter([$startYear, $endYear]))) ?: null),
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => array_search($a['section'], self::GROUP_SECTIONS, true) <=> array_search($b['section'], self::GROUP_SECTIONS, true),
                fn (array $a, array $b) => $a['section'] === 'past' ? $b['years'] <=> $a['years'] : 0,
                fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']),
            ])
            ->values()
            ->all();
    }

    /**
     * The heading a group is listed under. Groups that are not a class, like "docenten", exist for decades.
     *
     * @param  array{id: int, name: string, type?: string, date_start?: string|null, date_end?: string|null}  $group
     * @return 'current'|'general'|'upcoming'|'past'
     */
    private function groupSection(array $group): string
    {
        $today = now()->toDateString();

        return match (true) {
            filled($group['date_end'] ?? null) && $group['date_end'] < $today => 'past',
            filled($group['date_start'] ?? null) && $group['date_start'] > $today => 'upcoming',
            ($group['type'] ?? 'class') !== 'class' => 'general',
            default => 'current',
        };
    }

    /**
     * Build enriched model list with pricing and sort cheapest first within each group.
     * Uses a single overall-per-1M estimate (no input/output split) for ranking and display.
     *
     * @param  array<int,string>  $modelIds
     * @return array<int,array{id:string,display:string,input_per_million:float|null,output_per_million:float|null,cached_input_per_million:float|null,overall_per_million:float|null,relative_cost:float|null,group:string,sort_key:float}>
     */
    private function mapAndSortModelsWithPricing(array $modelIds): array
    {
        $defaultRates = $this->pricing->getRates(AgentConfig::DEFAULT_MODEL);
        $defaultOverall = $defaultRates ? ($defaultRates['input_per_million'] + $defaultRates['output_per_million']) / 2.0 : null;

        $items = collect($modelIds)->map(function (string $id) use ($defaultOverall) {
            $rates = $this->pricing->getRates($id) ?? [];
            $input = $rates['input_per_million'] ?? null;
            $output = $rates['output_per_million'] ?? null;
            $cached = $rates['cached_input_per_million'] ?? null;

            if ($input !== null) {
                $input = (float) $input;
            }
            if ($output !== null) {
                $output = (float) $output;
            }
            if ($cached !== null) {
                $cached = (float) $cached;
            }

            // Compute a single overall per-1M estimate for simpler comparison.
            $overall = null;
            if ($input !== null && $output !== null) {
                $overall = ($input + $output) / 2.0;
            } elseif ($input !== null) {
                $overall = $input;
            } elseif ($output !== null) {
                $overall = $output;
            }

            $sortKey = $overall !== null ? (float) $overall : 999999.0;

            if ($overall !== null) {
                $display = '  '.__('app.teacher.agents.form.per_million_cost', ['price' => number_format($overall, 3)]);
            } else {
                $display = '  ('.__('app.teacher.agents.form.pricing_unknown').')';
            }

            return [
                'id' => $id,
                'display' => $display,
                'input_per_million' => $input,
                'output_per_million' => $output,
                'cached_input_per_million' => $cached,
                'overall_per_million' => $overall,
                'relative_cost' => $overall !== null && $defaultOverall ? $overall / $defaultOverall : null,
                'group' => $this->modelGroup($id, $overall !== null),
                'sort_key' => $sortKey,
            ];
        })
            ->sortBy([
                fn (array $a, array $b) => array_search($a['group'], self::MODEL_GROUPS, true) <=> array_search($b['group'], self::MODEL_GROUPS, true),
                ['sort_key', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->all();

        return $items;
    }

    /**
     * The heading a model is listed under, so that the few models most assistants need are not lost among the rest.
     *
     * @return 'recommended'|'general'|'specialised'|'versions'|'unpriced'
     */
    private function modelGroup(string $id, bool $hasPrice): string
    {
        return match (true) {
            in_array($id, OpenAiModelService::RECOMMENDED_MODELS, true) => 'recommended',
            ! $hasPrice => 'unpriced',
            UsageLimitService::baseModel($id) !== $id => 'versions',
            preg_match(self::SPECIALISED_MODEL, $id) === 1 => 'specialised',
            default => 'general',
        };
    }
}
