<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AiProvider;

class AiProviderSeeder extends Seeder
{
    public function run(): void
    {
        AiProvider::firstOrCreate(['name' => 'claude'], [
            'model_id' => 'claude-opus-5-5, claude-sonnet-5-5, claude-sonnet-4-6',
            'base_url' => 'https://api.anthropic.com/v1',
            'api_key' => '',
            'priority' => 1,
            'status' => 'down',
            'total_tokens_used' => 0,
        ]);

        AiProvider::firstOrCreate(['name' => 'openai'], [
            'model_id' => 'gpt-6.2-sol, gpt-6-astra, gpt-5.6-sol, gpt-5.4',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => '',
            'priority' => 2,
            'status' => 'down',
            'total_tokens_used' => 0,
        ]);

        AiProvider::firstOrCreate(['name' => 'gemini'], [
            'model_id' => 'gemini-3.8-flash, gemini-4-hydrogen, gemini-2.5-flash',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => '',
            'priority' => 3,
            'status' => 'down',
            'total_tokens_used' => 0,
        ]);

        AiProvider::firstOrCreate(['name' => 'deepseek'], [
            'model_id' => 'deepseek-v4-pro, deepseek-flash, deepseek-chat',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => '',
            'priority' => 4,
            'status' => 'down',
            'total_tokens_used' => 0,
        ]);
    }
}
