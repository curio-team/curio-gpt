<?php

namespace App\Http\Controllers;

use App\Models\AgentConfig;
use App\Models\User;
use App\Services\SdApiService;
use App\Services\UsageLimitService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(
        private readonly SdApiService $sdApiService,
        private readonly UsageLimitService $usageLimits,
    ) {}

    public function index(Request $request): View
    {
        $sharedAgents = $this->sharedAgents($request->user());
        $agents = $this->onlyAccessible($request->user(), $sharedAgents);

        // Enabled agents that are outside their opening hours, so students know when to come back.
        $closedAgents = $sharedAgents
            ->filter(fn (AgentConfig $agent) => $agent->is_enabled)
            ->diff($agents)
            ->values();

        return view('index', compact('agents', 'closedAgents'));
    }

    public function show(Request $request, AgentConfig $agentConfig): View
    {
        $agents = $this->accessibleAgents($request->user());

        abort_unless($agents->contains($agentConfig), 403);

        $usage = $this->usageLimits->summary($request->user(), $agentConfig->selectableModels());

        return view('chat', compact('agentConfig', 'agents', 'usage'));
    }

    /**
     * Teachers can chat with every agent, students only with those that are
     * currently available and shared with one of their groups.
     *
     * @return Collection<int, AgentConfig>
     */
    private function accessibleAgents(User $user): Collection
    {
        return $this->onlyAccessible($user, $this->sharedAgents($user));
    }

    /**
     * Every agent for teachers, for students those shared with one of their groups, available or not.
     *
     * @return Collection<int, AgentConfig>
     */
    private function sharedAgents(User $user): Collection
    {
        $agents = AgentConfig::orderBy('name')
            ->get(['id', 'name', 'description', 'image_path', 'allowed_groups', 'is_enabled', 'available_from', 'available_until']);

        if ($user->isTeacher()) {
            return $agents;
        }

        $userGroupIds = $this->sdApiService->getPersonalGroupIds();

        return $agents
            ->filter(fn (AgentConfig $agent) => $agent->isAllowedForGroups($userGroupIds))
            ->values();
    }

    /**
     * Narrows the shared agents down to those the user may chat with right now.
     *
     * @param  Collection<int, AgentConfig>  $sharedAgents
     * @return Collection<int, AgentConfig>
     */
    private function onlyAccessible(User $user, Collection $sharedAgents): Collection
    {
        if ($user->isTeacher()) {
            return $sharedAgents;
        }

        return $sharedAgents
            ->filter(fn (AgentConfig $agent) => $agent->isCurrentlyAvailable())
            ->values();
    }
}
