<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();

        parent::tearDown();
    }

    public function test_ai_assistant_page_is_displayed_for_authorized_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $this->actingAs($user)
            ->get(route('ai.assistant'))
            ->assertOk()
            ->assertSee('AI Assistant')
            ->assertSee('How can I help with your books?')
            ->assertSee('smollm:135m');
    }

    public function test_ai_assistant_page_is_forbidden_without_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('ai.assistant'))
            ->assertForbidden();
    }

    public function test_ai_assistant_can_ask_question_and_show_answer(): void
    {
        Http::fake([
            '*/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Your net profit this month is 0.00 based on the snapshot.',
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $response = $this->actingAs($user)->post(route('ai.assistant.ask'), [
            'question' => 'What is my net profit this month?',
        ]);

        $response
            ->assertRedirect(route('ai.assistant'))
            ->assertSessionHas('ai_messages');

        $this->actingAs($user)
            ->get(route('ai.assistant'))
            ->assertOk()
            ->assertSee('What is my net profit this month?')
            ->assertSee('Your net profit this month is 0.00 based on the snapshot.');

        Http::assertSent(function ($request) {
            return $request->url() === rtrim((string) config('ai.ollama_base_url'), '/').'/api/chat'
                && $request['model'] === config('ai.ollama_model')
                && $request['stream'] === false;
        });
    }

    public function test_ai_assistant_clear_chat_resets_messages(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $this->actingAs($user)
            ->withSession(['ai_messages' => [['role' => 'user', 'content' => 'Hello']]])
            ->post(route('ai.assistant.clear'))
            ->assertRedirect(route('ai.assistant'))
            ->assertSessionHas('ai_messages', []);
    }

    public function test_sidebar_shows_ai_assistant_for_admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('AI Assistant');
    }
}
