<?php

namespace App\Services\aiAssistant;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class AnthropicAIService
{
  protected $client;

  public function __construct()
  {
    $this->client = new Client([
      'base_uri' => 'https://api.anthropic.com',
      'headers' => [
        'Content-Type' => 'application/json',
        'X-API-Key' => env('ANTHROPIC_API_KEY'),
      ],
    ]);
  }

  public function sendMessage($message)
  {
    try {
      $response = $this->client->post('/v1/messages', [
        'json' => [
          'model' => 'claude-2',
          'max_tokens' => 1000,
          'messages' => [
            ['role' => 'user', 'content' => $message],
          ],
        ],
      ]);

      $body = json_decode($response->getBody(), true);
      Log::info('Anthropic API Response', ['response' => $body]);

      if (isset($body['choices'][0]['text'])) {
        return $body['choices'][0]['text'];
      } else {
        return 'No valid response received from AI service.';
      }
    } catch (GuzzleException $e) {
      $errorResponse = json_decode($e->getResponse()->getBody(), true);
      $errorMessage = $errorResponse['error']['message'] ?? 'An error occurred while processing your request.';

      if (strpos($errorMessage, 'credit balance') !== false) {
        return 'The AI service is temporarily unavailable due to low credit balance. Please try again later.';
      }

      Log::error('Anthropic API Error', ['error' => $errorMessage]);
      return 'An error occurred while processing your request.';
    }
  }
}
