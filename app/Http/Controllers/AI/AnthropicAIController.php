<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Services\aiAssistant\AnthropicAIService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AnthropicAIController extends Controller
{
  protected AnthropicAIService $anthropicAIService;

  public function __construct(AnthropicAIService $anthropicAIService)
  {
    $this->anthropicAIService = $anthropicAIService;
  }

  public function index(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    return view('ai.index');
  }

  public function sendMessage(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $message = $request->input('message');
    $response = $this->anthropicAIService->sendMessage($message);

    return view('content.aiAssistant.ai-response', compact('response'));
  }
}
