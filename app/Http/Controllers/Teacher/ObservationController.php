<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ObservationController extends Controller
{
    private const PER_PAGE = 30;

    public function index(): View
    {
        $observations = $this->paginateObservations();

        return view('teacher.observations.index', [
            'observations' => $observations,
            'selectedId' => $observations->first()?->id,
            'isDetail' => false,
        ]);
    }

    /**
     * Shows the same page as the index, opened on the given observation.
     */
    public function show(string $id): View
    {
        $observation = DB::table('agent_observations')->where('id', $id)->first(['id', 'created_at']);

        abort_if(is_null($observation), 404);

        $newerCount = DB::table('agent_observations')
            ->where('created_at', '>', $observation->created_at)
            ->orWhere(fn (Builder $query) => $query
                ->where('created_at', $observation->created_at)
                ->where('id', '>', $observation->id))
            ->count();

        return view('teacher.observations.index', [
            'observations' => $this->paginateObservations(intdiv($newerCount, self::PER_PAGE) + 1),
            'selectedId' => $observation->id,
            'isDetail' => true,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, \stdClass>
     */
    private function paginateObservations(?int $page = null): LengthAwarePaginator
    {
        return DB::table('agent_observations as o')
            ->leftJoin('agent_configs as ac', 'o.agent_config_id', '=', 'ac.id')
            ->leftJoin('users as u', 'o.user_id', '=', 'u.id')
            ->select(
                'o.id',
                'o.category',
                'o.content',
                'o.conversation_id',
                'o.created_at',
                'ac.name as agent_name',
                'u.name as student_name',
            )
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id')
            ->paginate(self::PER_PAGE, page: $page)
            ->withPath(route('teacher.observations.index'));
    }
}
