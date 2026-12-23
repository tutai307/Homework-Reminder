<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenAI API Key and Organization
    |--------------------------------------------------------------------------
    |
    | Here you may specify your OpenAI API Key and organization. This will be
    | used to authenticate with the OpenAI API - you can find your API key
    | and organization on your OpenAI dashboard, at https://openai.com.
    */

    'api_key' => env('OPENAI_API_KEY'),
    'organization' => env('OPENAI_ORGANIZATION'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | The timeout may be used to specify the maximum number of seconds to wait
    | for a response. By default, the client will time out after 30 seconds.
    */

    'request_timeout' => env('OPENAI_REQUEST_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Quét đề tạo bài tập trực tuyến
    |--------------------------------------------------------------------------
    |
    | Model đọc ảnh + tự giải đề (qua OpenRouter). Model có suy luận (reasoning)
    | cho đáp án chính xác hơn nhưng chậm và đắt hơn. reasoning: none|low|medium|high.
    */
    'exercise_model' => env('AI_EXERCISE_MODEL', 'google/gemini-3.8-flash'),
    'exercise_reasoning' => env('AI_EXERCISE_REASONING', 'medium'),
    'exercise_timeout' => (int) env('AI_EXERCISE_TIMEOUT', 280),
];
