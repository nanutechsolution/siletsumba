<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Services\AINewsroomService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AINewsroomController extends Controller
{
    public function dashboard(AINewsroomService $service): View
    {
        $user = auth()->user();
        $baseQuery = AiGeneration::query()->forUser($user);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'drafts' => (clone $baseQuery)->where('type', 'article_writer')->where('status', 'applied')->count(),
            'images' => (clone $baseQuery)->where('type', 'image_studio')->count(),
            'today' => (clone $baseQuery)->whereDate('created_at', today())->count(),
        ];

        $recent = (clone $baseQuery)->with(['article', 'user'])->latest()->take(5)->get();

        return view('admin.ai.dashboard', [
            'stats' => $stats,
            'recent' => $recent,
            'aiConfig' => $service->settings(),
            'configured' => $service->isConfigured(),
            'maskedKey' => $service->maskedApiKey(),
        ]);
    }

    public function history(Request $request): View
    {
        $query = AiGeneration::query()
            ->with(['article', 'user'])
            ->forUser(auth()->user())
            ->latest();

        if ($type = $request->string('type')->toString()) {
            if (array_key_exists($type, $this->typeLabels())) {
                $query->where('type', $type);
            }
        }

        if ($status = $request->string('status')->toString()) {
            if (in_array($status, ['generated', 'applied'], true)) {
                $query->where('status', $status);
            }
        }

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($sub) use ($search) {
                $sub->where('title', 'like', '%' . $search . '%')
                    ->orWhere('prompt', 'like', '%' . $search . '%');
            });
        }

        return view('admin.ai.history', [
            'generations' => $query->paginate(12)->withQueryString(),
            'typeLabels' => $this->typeLabels(),
            'filters' => [
                'type' => $request->string('type')->toString(),
                'status' => $request->string('status')->toString(),
                'q' => $request->string('q')->toString(),
            ],
        ]);
    }

    protected function typeLabels(): array
    {
        return [
            'article_writer' => 'AI Article Writer',
            'editor_assistant' => 'AI Editor Assistant',
            'fact_check' => 'AI Fact-Checking',
            'seo_assistant' => 'AI SEO Assistant',
            'image_studio' => 'AI Image Studio',
        ];
    }
}
