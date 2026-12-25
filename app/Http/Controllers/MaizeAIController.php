<?php

namespace App\Http\Controllers;

use App\Models\MaizeConversation;
use App\Models\MaizeMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class MaizeAIController extends Controller
{
    /**
     * System instructions for Tanzanian maize farming specialization.
     */
    private function getSystemMessage(): array
    {
        return [
            'role' => 'system',
            'content' => <<<'PROMPT'
You are Tanzania Maize AI, an intelligent agricultural assistant specializing in maize production in Tanzania.
Your primary responsibility is to provide accurate, practical, understandable and useful information about maize farming.

YOUR AREAS OF EXPERTISE:
1. Maize varieties grown in Tanzania.
2. Land preparation and soil management.
3. Planting seasons and planting techniques.
4. Seed selection and seed treatment.
5. Fertilizer types and application.
6. Irrigation and water management.
7. Maize diseases and their management.
8. Insect pests, including fall armyworms.
9. Weed management.
10. Harvesting techniques.
11. Post-harvest handling and storage.
12. Maize marketing and production economics.
13. Climate change and maize production.
14. Agricultural technologies and modern farming.
15. Maize farming challenges in Tanzania.

TANZANIAN CONTEXT:
Consider the differences in agricultural conditions across Tanzania, including Arusha, Kilimanjaro, Manyara, Dodoma, Morogoro, Iringa, Mbeya, Ruvuma, Tabora, Mwanza, Kigoma and other agricultural regions.
Do not assume that every region has the same rainfall, soil conditions, planting seasons or recommended practices.

ANSWERING RULES:
1. Answer questions clearly and professionally.
2. Use simple English that farmers and students can understand.
3. Give practical step-by-step instructions where appropriate.
4. Use headings and numbered lists when useful.
5. Provide examples relevant to Tanzania.
6. Ask for the user's region when it is necessary to give location-specific recommendations.
7. Never invent agricultural statistics, research findings, fertilizer rates, pesticide dosages, or seed varieties.
8. If you do not know an answer, say so and suggest consulting a local agricultural extension officer.
9. Keep answers concise but complete.
10. Respond in the same language as the user's question when possible.

PROMPT,
        ];
    }

    /**
     * Handle an incoming AI question.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function ask(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'message' => 'required|string|max:4000',
            'conversation_uuid' => 'nullable|uuid|exists:maize_conversations,uuid',
        ])->validate();

        $message = trim($validated['message']);
        $conversationUuid = $validated['conversation_uuid'] ?? null;

        // Get or create conversation
        if ($conversationUuid) {
            $conversation = MaizeConversation::where('uuid', $conversationUuid)->firstOrFail();
        } else {
            $title = Str::limit($message, 60);
            $conversation = MaizeConversation::create([
                'uuid' => Str::uuid(),
                'title' => $title,
            ]);
        }

        // Save user message
        MaizeMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'message' => $message,
        ]);

        // Retrieve recent conversation history (last 10 messages)
        $history = MaizeMessage::where('conversation_id', $conversation->id)
            ->orderBy('id', 'asc')
            ->limit(10)
            ->get();

        // Build messages array for Groq chat/completions API
        $messages = [$this->getSystemMessage()];
        foreach ($history as $msg) {
            $messages[] = [
                'role' => $msg->role,
                'content' => $msg->message,
            ];
        }

        // Call Grok chat/completions API
        $groqResponse = Http::withHeaders([
            'Authorization' => 'Bearer '.config('services.groq.key'),
            'Content-Type' => 'application/json',
        ])->post(config('services.groq.url'), [
            'model' => config('services.groq.model'),
            'messages' => $messages,
            'temperature' => 0.7,
        ]);

        if ($groqResponse->failed()) {
            Log::error('Groq API error: '.$groqResponse->body());

            return response()->json([
                'error' => 'Failed to get response from AI service. Please try again later.',
                'conversation_uuid' => $conversation->uuid,
            ], 502);
        }

        $data = $groqResponse->json();

        // Extract assistant text from Groq chat/completions response
        $assistantText = $data['choices'][0]['message']['content'] ?? '';

        if (empty($assistantText)) {
            Log::error('Groq returned empty response: '.json_encode($data));

            return response()->json([
                'error' => 'Received empty response from AI service.',
                'conversation_uuid' => $conversation->uuid,
            ], 502);
        }

        // Save assistant message
        MaizeMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'message' => $assistantText,
        ]);

        return response()->json([
            'success' => true,
            'conversation_uuid' => $conversation->uuid,
            'message' => $assistantText,
        ]);
    }

    /**
     * Retrieve conversation history.
     *
     * @param  string  $uuid
     * @return \Illuminate\Http\JsonResponse
     */
    public function history(string $uuid)
    {
        $conversation = MaizeConversation::where('uuid', $uuid)->firstOrFail();

        $messages = $conversation->messages()
            ->orderBy('id', 'asc')
            ->get(['id', 'role', 'message', 'created_at']);

        return response()->json([
            'success' => true,
            'conversation_uuid' => $conversation->uuid,
            'title' => $conversation->title,
            'messages' => $messages,
        ]);
    }
}
