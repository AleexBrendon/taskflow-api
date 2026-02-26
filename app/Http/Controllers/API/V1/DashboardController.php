<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Não autenticado'
            ], 401);
        }

        return Cache::remember(
            "dashboard_user_{$user->id}",
            now()->addMinutes(3),
            function () use ($user) {

                /*
                |--------------------------------------------------------------------------
                | Projects Count
                |--------------------------------------------------------------------------
                */

                $projectsCount = Project::where('user_id', $user->id)->count();

                /*
                |--------------------------------------------------------------------------
                | Tasks Count (via project relationship)
                |--------------------------------------------------------------------------
                */

                $tasksCount = Task::whereHas('project', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->count();

                /*
                |--------------------------------------------------------------------------
                | Completed Tasks
                |--------------------------------------------------------------------------
                */

                $completedCount = Task::whereHas('project', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->where('status', 'done')
                    ->count();

                $completionRate = $tasksCount > 0
                    ? round(($completedCount / $tasksCount) * 100, 2)
                    : 0;

                /*
                |--------------------------------------------------------------------------
                | Monthly Statistics (last 6 months)
                |--------------------------------------------------------------------------
                */

                $monthlyTasks = Task::selectRaw("
                        TO_CHAR(created_at, 'YYYY-MM') as month,
                        COUNT(*) as total
                    ")
                    ->whereHas('project', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->where('created_at', '>=', now()->subMonths(6))
                    ->groupBy('month')
                    ->orderBy('month')
                    ->get()
                    ->keyBy('month');

                $monthlyProjects = Project::selectRaw("
                        TO_CHAR(created_at, 'YYYY-MM') as month,
                        COUNT(*) as total
                    ")
                    ->where('user_id', $user->id)
                    ->where('created_at', '>=', now()->subMonths(6))
                    ->groupBy('month')
                    ->orderBy('month')
                    ->get()
                    ->keyBy('month');

                /*
                |--------------------------------------------------------------------------
                | Timeline builder
                |--------------------------------------------------------------------------
                */

                $months = collect();

                for ($i = 5; $i >= 0; $i--) {
                    $month = now()->subMonths($i);
                    $key = $month->format('Y-m');

                    $months->push([
                        'name' => $month->format('M'),
                        'projetos' => $monthlyProjects[$key]->total ?? 0,
                        'tasks' => $monthlyTasks[$key]->total ?? 0,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Recent Activities
                |--------------------------------------------------------------------------
                */

                $recent = Task::whereHas('project', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(fn($task) => [
                        'id' => $task->id,
                        'title' => $task->title,
                        'status' => $task->status,
                        'created_at' => $task->created_at,
                    ]);

                return [
                    'projectsCount' => $projectsCount,
                    'tasksCount' => $tasksCount,
                    'completedCount' => $completedCount,
                    'completionRate' => $completionRate,
                    'monthlyStats' => $months,
                    'recentActivities' => $recent,
                ];
            }
        );
    }
}