<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ollama connection
    |--------------------------------------------------------------------------
    |
    | The accounting AI assistant uses a local Ollama model. The default model
    | is smollm:135m (a ~92 MB download) so it can run on modest hardware.
    |
    */
    'ollama_base_url' => env('OLLAMA_BASE_URL', 'http://ollama:11434'),
    'ollama_model' => env('OLLAMA_MODEL', 'smollm:135m'),
    'timeout' => (int) env('OLLAMA_TIMEOUT', 60),
];
