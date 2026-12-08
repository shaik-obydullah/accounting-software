<?php

namespace App\Http\Controllers;

use App\Services\AiAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiAssistantController extends Controller
{
    public function __construct(private readonly AiAssistantService $assistant) {}

    public function index(): View
    {
        return view('ai.assistant', [
            'messages' => session('ai_messages', []),
            'model' => (string) config('ai.ollama_model'),
        ]);
    }

    public function ask(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:1000'],
        ]);

        $messages = session('ai_messages', []);
        $question = trim((string) $validated['question']);
        $messages[] = ['role' => 'user', 'content' => $question];

        try {
            $result = $this->assistant->ask($question);
            $assistantMessage = [
                'role' => 'assistant',
                'content' => $result['answer'],
                'model' => $result['model'],
            ];
            $messages[] = $assistantMessage;
            session(['ai_messages' => $messages]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $assistantMessage,
                    'messages' => $messages,
                ]);
            }

            return redirect()
                ->route('ai.assistant')
                ->with('ai_messages', $messages);
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'cURL error') || str_contains($message, 'Connection refused') || str_contains($message, 'Could not resolve host')) {
                $message = 'Could not reach Ollama at '.config('ai.ollama_base_url').'. Make sure Ollama is running and the model is pulled (ollama pull '.config('ai.ollama_model').').';
            }

            $assistantMessage = [
                'role' => 'assistant',
                'content' => $message,
                'error' => true,
            ];
            $messages[] = $assistantMessage;
            session(['ai_messages' => $messages]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $assistantMessage,
                    'messages' => $messages,
                ], 422);
            }

            return redirect()
                ->route('ai.assistant')
                ->with('ai_messages', $messages)
                ->withInput();
        }
    }

    public function clear(): RedirectResponse
    {
        session(['ai_messages' => []]);

        return redirect()->route('ai.assistant');
    }
}
