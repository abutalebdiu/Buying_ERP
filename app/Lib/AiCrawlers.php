<?php

namespace App\Lib;

/**
 * The crawlers of AI companies, by what they do with a page. The names are the
 * robots.txt tokens each company publishes; check them again now and then.
 */
class AiCrawlers
{
    public const GROUPS = [
        'ai_search' => [
            'label'  => 'AI search and answers',
            'hint'   => 'ChatGPT, Claude and Perplexity reading the site to answer a question and link to it.',
            'agents' => ['OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User'],
        ],
        'ai_training' => [
            'label'  => 'AI model training',
            'hint'   => 'Collecting pages to train models. Blocking this does not remove the site from Google search.',
            'agents' => ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent'],
        ],
    ];
}
