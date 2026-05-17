<?php

namespace App\Services;

use App\Enums\TaskPriority;
use App\Exceptions\AIProviderException;
use App\Models\Task;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AIService
{
    public function generateDescription(array $data): string
    {
        if (filled($data['description'] ?? null)) {
            return str($data['description'])->squish()->toString();
        }

        $messages = [
            ['role' => 'system', 'content' => 'You are a concise project manager. Return only JSON.'],
            ['role' => 'user', 'content' => $this->descriptionPrompt($data)],
        ];

        if ($this->hasGeminiKey()) {
            try {
                $response = $this->geminiGenerateJson($messages);

                return $this->parseDescription($response);
            } catch (Throwable $exception) {
                Log::warning('Gemini description generation failed.', [
                    'title' => $data['title'] ?? null,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($this->hasOpenAiKey()) {
            try {
                $response = $this->openAiChatJson($messages);
                $description = $this->parseDescription($response);

                return $description;
            } catch (Throwable $exception) {
                Log::warning('OpenAI description generation failed.', [
                    'title' => $data['title'] ?? null,
                    'message' => $exception->getMessage(),
                ]);

                throw AIProviderException::fromThrowable($exception);
            }
        }

        return $this->fallbackDescription($data);
    }

    public function generateSummary(Task $task): array
    {
        $messages = [
            ['role' => 'system', 'content' => 'You are a concise project manager. Return only JSON.'],
            ['role' => 'user', 'content' => $this->prompt($task)],
        ];

        if ($this->hasGeminiKey()) {
            try {
                $response = $this->geminiGenerateJson($messages);

                return $this->parseResponse($response, $task);
            } catch (Throwable $exception) {
                Log::warning('Gemini summary generation failed.', [
                    'task_id' => $task->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($this->hasOpenAiKey()) {
            try {
                $response = $this->openAiChatJson($messages);

                return $this->parseResponse($response, $task);
            } catch (Throwable $exception) {
                Log::warning('OpenAI summary generation failed.', [
                    'task_id' => $task->id,
                    'message' => $exception->getMessage(),
                ]);

                throw AIProviderException::fromThrowable($exception);
            }
        }

        return $this->extractiveSummary($task);
    }

    public function prompt(Task $task): string
    {
        return <<<PROMPT
                Create a summary for a task management item after it has been created or updated.
                Return only JSON with keys "ai_summary" and "ai_priority".
                Allowed ai_priority values: low, medium, high.
                The summary must be 2 concise sentences.
                Treat the input as a task assigned to someone, not as a software project, unless the title or description explicitly says it is a project.
                Use only the provided title, description, status, priority, and due date.
                Do not invent APIs, integrations, teams, research steps, technologies, permissions, marketing channels, stakeholders, or implementation details that are not written in the title or description.
                Explain what the task is about, what outcome is expected, the current status, the due date, and one practical next action.
                If the title is short or vague, infer only a safe task meaning from the title words and keep the summary general.
                Do not use generic phrases like "focus on the task" or repeat only the title.

                Title: {$task->title}
                Description: {$task->description}
                Human priority: {$task->priority->value}
                Status: {$task->status->value}
                Due date: {$task->due_date?->toDateString()}
                PROMPT;
    }

    public function descriptionPrompt(array $data): string
    {
        $dueDate = $data['due_date'] ?? 'No due date';

        return <<<PROMPT
                Write the description that a user would expect after creating this task in a task management system.
                Return only JSON with key "description".
                The description must be 2 concise, professional sentences.
                Explain the work related to the title, the expected outcome, and the immediate next action.
                Include the due date naturally when one is provided.
                Reflect the current status and priority without sounding robotic.
                Treat the title as a task title assigned to someone, not as a software project, unless the title explicitly says it is a project.
                Use only the provided title, priority, status, and due date.
                Do not invent APIs, integrations, teams, research steps, technologies, permissions, marketing channels, stakeholders, or implementation details.
                If the title is short or vague, infer only a safe task meaning from the title words and keep the description general.
                Good style example for title "Facebook Campaign" with due date "2026-05-27": "Prepare and track the Facebook Campaign so the planned activity is ready for completion by 2026-05-27. Confirm the required content, owner, and next action before moving the task forward."
                Do not use generic filler and do not mention that AI generated it.

                Title: {$data['title']}
                Human priority: {$data['priority']}
                Status: {$data['status']}
                Due date: {$dueDate}
                PROMPT;
    }

    private function openAiChatJson(array $messages): ?string
    {
        return Http::withToken(config('services.openai.key'))
            ->timeout(12)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model', 'gpt-4o-mini'),
                'messages' => $messages,
                'response_format' => ['type' => 'json_object'],
            ])
            ->throw()
            ->json('choices.0.message.content');
    }

    private function geminiGenerateJson(array $messages): ?string
    {
        $model = config('services.gemini.model', 'gemini-2.5-flash');
        $prompt = collect($messages)
            ->map(fn (array $message): string => str($message['role'] ?? 'user')->title().": {$message['content']}")
            ->implode("\n\n");

        return Http::withHeaders([
            'x-goog-api-key' => config('services.gemini.key'),
        ])
            ->timeout(12)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ])
            ->throw()
            ->json('candidates.0.content.parts.0.text');
    }

    private function hasOpenAiKey(): bool
    {
        return filled(config('services.openai.key'));
    }

    private function hasGeminiKey(): bool
    {
        return filled(config('services.gemini.key'));
    }

    private function parseDescription(?string $content): string
    {
        $decoded = json_decode($content ?? '', true);
        $description = str($decoded['description'] ?? '')->squish()->limit(1000)->toString();

        if (blank($description)) {
            throw new AIProviderException('AI provider returned an empty task description.');
        }

        return $description;
    }

    private function parseResponse(?string $content, Task $task): array
    {
        $decoded = json_decode($content ?? '', true);

        if (! is_array($decoded)) {
            throw new AIProviderException('AI provider returned an invalid JSON response.');
        }

        $priority = $decoded['ai_priority'] ?? $task->priority->value;
        $allowed = array_column(TaskPriority::cases(), 'value');
        $summary = str($decoded['ai_summary'] ?? '')->squish()->limit(500)->toString();

        if (blank($summary) || str($summary)->lower()->contains(['focus on'])) {
            throw new AIProviderException('AI provider returned an empty or generic summary.');
        }

        return [
            'ai_summary' => $summary,
            'ai_priority' => in_array($priority, $allowed, true) ? $priority : $task->priority->value,
        ];
    }

    /**
     * Local fallback used only when no provider key can produce a response.
     * This is not a remote AI call; it extracts useful task context deterministically.
     */
    private function extractiveSummary(Task $task): array
    {
        $description = str($task->description)->squish()->toString();
        $keywords = str($description)
            ->lower()
            ->replaceMatches('/[^a-z0-9\s]/', ' ')
            ->explode(' ')
            ->filter(fn (string $word): bool => strlen($word) > 4)
            ->reject(fn (string $word): bool => in_array($word, ['task', 'about', 'there', 'their', 'should', 'would', 'could'], true))
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(4)
            ->implode(', ');

        $priority = $this->inferPriority($task, $description);
        $status = $task->status->label();
        $dueDate = $task->due_date?->toFormattedDateString();
        $scope = str($description)->limit(180)->toString();
        $timeline = $dueDate ? "It is due on {$dueDate}" : 'No due date is set';
        $keywordText = filled($keywords) ? " Key focus areas: {$keywords}." : '';

        $summary = "{$task->title} is currently {$status} with scope covering {$scope}. ";
        $summary .= "{$timeline}; next action is to confirm ownership, remove blockers, and progress the work according to the {$priority} priority level.";
        $summary .= $keywordText;

        return [
            'ai_summary' => $summary,
            'ai_priority' => $priority,
        ];
    }

    private function inferPriority(Task $task, string $description): string
    {
        if ($task->priority === TaskPriority::High || str($description)->contains(['urgent', 'blocker', 'critical', 'immediate', 'risk'], true)) {
            return TaskPriority::High->value;
        }

        if ($task->due_date && $task->due_date->isPast()) {
            return TaskPriority::High->value;
        }

        if ($task->due_date && $task->due_date->diffInDays(now(), false) >= -3) {
            return TaskPriority::Medium->value;
        }

        return $task->priority->value;
    }

    private function fallbackDescription(array $data): string
    {
        $title = str($data['title'] ?? 'Task')->squish()->toString();
        $priority = str($data['priority'] ?? TaskPriority::Medium->value)->replace('_', ' ')->title();
        $status = str($data['status'] ?? 'pending')->replace('_', ' ')->title();
        $dueDate = filled($data['due_date'] ?? null) ? " with a due date of {$data['due_date']}" : '';

        return "{$title} requires coordinated planning and execution to move the work from {$status} toward completion{$dueDate}. The next action is to confirm ownership, identify blockers, and deliver the highest-impact items first based on its {$priority} priority.";
    }
}
