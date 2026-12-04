<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Services\aiAssistant\OpenAIService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AIController extends Controller
{
  protected $aiService;

  public function __construct(OpenAIService $aiService)
  {
    $this->aiService = $aiService;
  }

  public function sendMessage(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $message = $request->input('message');
    Log::info('AI request received', ['message' => $message]);

    $response = $this->aiService->sendMessage($message);
    Log::info('AI response received', ['response' => $response]);

    return view('content.aiAssistant.ai-response', ['response' => $response]);
  }
}
