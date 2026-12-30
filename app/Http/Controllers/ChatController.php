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
        $agents = $this->accessibleAgents($request->user());

        return view('index', compact('agents'));
    }

    public function show(Request $request, AgentConfig $agentConfig): View
    {
        $agents = $this->accessibleAgents($request->user());

        abort_unless($agents->contains($agentConfig), 403);

        $usage = $this->usageLimits->summary($request->user(), $agentConfig->selectableModels());

        return view('chat', compact('agentConfig', 'agents', 'usage'));
    }

    /**
     * Teachers can chat with every agent, students only with those shared with one of their groups.
     *
     * @return Collection<int, AgentConfig>
     */
    private function accessibleAgents(User $user): Collection
    {
        $agents = AgentConfig::orderBy('name')
            ->get(['id', 'name', 'description', 'image_path', 'allowed_groups']);

        if ($user->isTeacher()) {
            return $agents;
        }

        $userGroupIds = $this->sdApiService->getPersonalGroupIds();

        return $agents
            ->filter(fn (AgentConfig $agent) => $agent->isAllowedForGroups($userGroupIds))
            ->values();
    }
}
