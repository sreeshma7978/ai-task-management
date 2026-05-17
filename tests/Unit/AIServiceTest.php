<?php

namespace Tests\Unit;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Services\AIService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AIServiceTest extends TestCase
{
    public function test_openai_key_is_used_to_generate_description_and_summary(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4o-mini',
            'services.gemini.key' => null,
        ]);

        Http::fakeSequence()
            ->push([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'description' => 'Coordinate API delivery, validation, and stakeholder updates for the launch task.',
                    ])]],
                ],
            ])
            ->push([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'ai_summary' => 'API launch delivery is in progress with validation and stakeholder updates underway. The next action is to clear blockers and complete release readiness.',
                        'ai_priority' => 'high',
                    ])]],
                ],
            ]);

        $service = app(AIService::class);

        $description = $service->generateDescription([
            'title' => 'API Launch Delivery',
            'description' => null,
            'priority' => TaskPriority::High->value,
            'status' => TaskStatus::InProgress->value,
            'due_date' => '2026-06-01',
        ]);

        $summary = $service->generateSummary(new Task([
            'title' => 'API Launch Delivery',
            'description' => $description,
            'priority' => TaskPriority::High->value,
            'status' => TaskStatus::InProgress->value,
            'due_date' => '2026-06-01',
        ]));

        $this->assertStringContainsString('API delivery', $description);
        $this->assertSame('high', $summary['ai_priority']);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-openai-key'));
    }

    public function test_gemini_is_used_first_when_configured(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4o-mini',
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);

        Http::fakeSequence()
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode([
                                    'ai_summary' => 'Gemini generated a campaign launch summary with channel coordination, due-date risk, and the next action for the owner.',
                                    'ai_priority' => 'medium',
                                ])],
                            ],
                        ],
                    ],
                ],
            ]);

        $summary = app(AIService::class)->generateSummary(new Task([
            'title' => 'Campaign Launch',
            'description' => 'Coordinate campaign launch work.',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
            'due_date' => '2026-05-23',
        ]));

        $this->assertStringContainsString('Gemini generated', $summary['ai_summary']);
        $this->assertSame('medium', $summary['ai_priority']);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-gemini-key'));
    }

    public function test_summary_prompt_prevents_invented_project_details(): void
    {
        $prompt = app(AIService::class)->prompt(new Task([
            'title' => 'facebook',
            'description' => 'facebook',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
            'due_date' => '2026-05-27',
        ]));

        $this->assertStringContainsString('Treat the input as a task assigned to someone', $prompt);
        $this->assertStringContainsString('Do not invent APIs, integrations, teams', $prompt);
        $this->assertStringContainsString('Explain what the task is about', $prompt);
        $this->assertStringContainsString('If the title is short or vague', $prompt);
    }

    public function test_description_prompt_requests_user_facing_task_description_with_date(): void
    {
        $prompt = app(AIService::class)->descriptionPrompt([
            'title' => 'Facebook Campaign',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
            'due_date' => '2026-05-27',
        ]);

        $this->assertStringContainsString('description that a user would expect after creating this task', $prompt);
        $this->assertStringContainsString('Include the due date naturally', $prompt);
        $this->assertStringContainsString('expected outcome', $prompt);
        $this->assertStringContainsString('Facebook Campaign', $prompt);
        $this->assertStringContainsString('2026-05-27', $prompt);
    }
}
