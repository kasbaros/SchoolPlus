<?php
//namespace App\Services\aiAssistant;
//      $response = $this->client->post('https://api.openai.com/v1/engines/gpt-3.5-turbo/completions', [


namespace App\Services\aiAssistant;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
  protected $client;
  protected $apiKey;
  protected $maxRequestsPerMinute = 2;

  public function __construct()
  {
    $this->client = new Client();
    $this->apiKey = env('OPENAI_API_KEY');
  }

  public function sendMessage($message)
  {
    if (!$this->canMakeRequest()) {
      Log::warning('Local rate limit exceeded for OpenAI API');
      return ['error' => 'Local rate limit exceeded. Please try again later.'];
    }

    Log::info('Sending message to OpenAI', ['message' => $message]);

    try {
      $response = $this->client->post('https://api.openai.com/v1/engines/gpt-4o-mini/completions', [
        'headers' => [
          'Authorization' => 'Bearer ' . $this->apiKey,
          'Content-Type' => 'application/json',
        ],
        'json' => [
          'prompt' => $message,
          'max_tokens' => 150,
        ],
      ]);

      $this->logRateLimitInfo($response);

      $responseBody = json_decode($response->getBody()->getContents(), true);
      Log::info('Received response from OpenAI', ['response' => $responseBody]);

      return $responseBody;

    } catch (ClientException $e) {
      $this->logRateLimitInfo($e->getResponse());
      Log::error('ClientException in OpenAI request', [
        'message' => $e->getMessage(),
        'response' => $e->getResponse()->getBody()->getContents()
      ]);
      return ['error' => 'Client error: ' . $e->getMessage()];

    } catch (RequestException $e) {
      Log::error('RequestException in OpenAI request', [
        'message' => $e->getMessage()
      ]);
      return ['error' => 'Request error: ' . $e->getMessage()];

    } catch (Exception $e) {
      Log::error('Unexpected exception in OpenAI request', [
        'message' => $e->getMessage()
      ]);
      return ['error' => 'Unexpected error: ' . $e->getMessage()];
    }
  }

  protected function canMakeRequest()
  {
    $key = 'openai_request_count';
    $count = Cache::get($key, 0);

    if ($count >= $this->maxRequestsPerMinute) {
      return false;
    }

    Cache::add($key, 1, 60);
    Cache::increment($key);

    return true;
  }

  protected function logRateLimitInfo($response)
  {
    $headers = $response->getHeaders();
    $rateLimitInfo = [
      'x-ratelimit-limit-requests' => $headers['x-ratelimit-limit-requests'][0] ?? 'N/A',
      'x-ratelimit-remaining-requests' => $headers['x-ratelimit-remaining-requests'][0] ?? 'N/A',
      'x-ratelimit-reset-requests' => $headers['x-ratelimit-reset-requests'][0] ?? 'N/A',
      'x-ratelimit-limit-tokens' => $headers['x-ratelimit-limit-tokens'][0] ?? 'N/A',
      'x-ratelimit-remaining-tokens' => $headers['x-ratelimit-remaining-tokens'][0] ?? 'N/A',
      'x-ratelimit-reset-tokens' => $headers['x-ratelimit-reset-tokens'][0] ?? 'N/A',
    ];

    Log::info('OpenAI API Rate Limit Information', $rateLimitInfo);
  }
}
