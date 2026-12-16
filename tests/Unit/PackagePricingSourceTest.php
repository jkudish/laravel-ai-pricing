<?php

declare(strict_types=1);

use Brick\Math\BigDecimal;
use Jkudish\LaravelAiPricing\CostCalculator;
use Jkudish\LaravelAiPricing\Enums\CostCompleteness;
use Jkudish\LaravelAiPricing\Enums\PricingSource;
use Jkudish\LaravelAiPricing\Facades\AiPricing;
use Jkudish\LaravelAiPricing\ResponseCostResolver;
use Jkudish\LaravelAiPricing\Sources\PackagePricingSource;
use Jkudish\LaravelAiPricing\ValueObjects\ModelIdentity;
use Jkudish\LaravelAiPricing\ValueObjects\Usage;

it('quotes newly reviewed families exactly and keeps undeclared units missing', function (string $provider, string $model, Usage $usage, string $expected): void {
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);

    $quote = (new CostCalculator)->calculate($usage, $definition, new DateTimeImmutable('2026-10-13T00:00:00Z'));
    $partial = (new CostCalculator)->calculate(new Usage([...$usage->toArray(), 'unknown_billed_unit' => 1]), $definition, new DateTimeImmutable('2026-10-13T00:00:00Z'));

    expect($quote->cost?->amount->isEqualTo($expected))->toBeTrue()
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['unknown_billed_unit'])
        ->and($partial->cost?->amount->isEqualTo($expected))->toBeTrue()
        ->and($definition->sourceReference)->toStartWith('https://');
})->with([
    'SubQ Snap' => ['subq', 'subq-snap-preview', new Usage(['input_tokens' => 12345, 'output_tokens' => 777]), '0.00061725'],
    'Clef' => ['cloudflare', '@cf/cloudflare/clef', new Usage(['input_tokens' => 12345, 'output_tokens' => 777]), '0.0029628'],
    'Clef Flash selector' => ['cloudflare', 'clef-flash', new Usage(['input_tokens' => 12345, 'output_tokens' => 777]), '0.00046911'],
    'Clef Omni selector' => ['cloudflare', 'clef-omni', new Usage(['input_tokens' => 12345, 'output_tokens' => 777]), '0.00185175'],
    'Cyber short' => ['openai', 'gpt-5.6-cyber-standard-short', new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'cache_write_input_tokens' => 4000, 'output_tokens' => 5000]), '0.46625'],
    'Cyber total prompt at the short boundary' => ['openai', 'gpt-5.6-cyber-standard-short', new Usage(['input_tokens' => 200000, 'cached_input_tokens' => 32000, 'cache_write_input_tokens' => 40000, 'output_tokens' => 1000]), '3.24'],
    'Cyber legacy' => ['openai', 'gpt-5.5-cyber-standard', new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 5000]), '0.40375'],
    'Rosalind research' => ['openai', 'gpt-rosalind-research-standard', new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 5000]), '0.1365'],
    'Rosalind discovery' => ['openai', 'gpt-rosalind-discovery-standard', new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 5000]), '0.1365'],
    'Sunburst Responses' => ['openai', 'gpt-image-2.5-sunburst-standard-responses', new Usage(['text_input_tokens' => 2000, 'cached_text_input_tokens' => 3000, 'image_input_tokens' => 4000, 'cached_image_input_tokens' => 5000, 'image_output_tokens' => 6000]), '0.23575'],
    'Flare Responses' => ['openai', 'gpt-image-2.5-flare-standard-responses', new Usage(['text_input_tokens' => 2000, 'cached_text_input_tokens' => 3000, 'image_input_tokens' => 4000, 'cached_image_input_tokens' => 5000, 'image_output_tokens' => 6000]), '0.23575'],
    'Sunburst Images' => ['openai', 'gpt-image-2.5-sunburst-standard-images', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 4000, 'image_output_tokens' => 6000]), '0.222'],
    'Flare Images' => ['openai', 'gpt-image-2.5-flare-standard-images', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 4000, 'image_output_tokens' => 6000]), '0.222'],
    'Live seconds without minute rounding' => ['openai', 'gpt-live-1-session', new Usage(['voice_session_seconds' => 63]), '0.0525'],
    'Realtime 2.1' => ['openai', 'gpt-realtime-2.1-standard', new Usage(['text_input_tokens' => 2000, 'text_output_tokens' => 3000, 'audio_input_tokens' => 4000, 'audio_output_tokens' => 5000, 'image_input_tokens' => 6000, 'cached_audio_input_tokens' => 7000, 'cached_text_input_tokens' => 11000, 'cached_image_input_tokens' => 13000]), '0.5717'],
    'Realtime 2.1 Mini' => ['openai', 'gpt-realtime-2.1-mini-standard', new Usage(['text_input_tokens' => 2000, 'text_output_tokens' => 3000, 'audio_input_tokens' => 4000, 'audio_output_tokens' => 5000, 'image_input_tokens' => 6000, 'cached_audio_input_tokens' => 7000, 'cached_text_input_tokens' => 11000, 'cached_image_input_tokens' => 13000]), '0.157'],
    'Realtime Translate duration' => ['openai', 'gpt-realtime-translate-standard', new Usage(['audio_seconds' => 63]), '0.0357'],
    '4o Transcribe tokens not minute estimates' => ['openai', 'gpt-4o-transcribe-standard', new Usage(['audio_input_tokens' => 2000, 'text_output_tokens' => 3000]), '0.035'],
    '4o Mini Transcribe' => ['openai', 'gpt-4o-mini-transcribe-standard', new Usage(['audio_input_tokens' => 2000, 'text_output_tokens' => 3000]), '0.0175'],
    '4o Transcribe Diarize' => ['openai', 'gpt-4o-transcribe-diarize-standard', new Usage(['audio_input_tokens' => 2000, 'text_output_tokens' => 3000]), '0.035'],
    'Gemini Live' => ['gemini', 'gemini-3.8-live-standard', new Usage(['text_input_tokens' => 2000, 'text_output_tokens' => 3000, 'audio_input_tokens' => 4000, 'audio_output_tokens' => 5000, 'image_input_tokens' => 6000, 'video_input_tokens' => 7000, 'billable_web_searches' => 2]), '0.128'],
    'Gemini Live extended thinking' => ['gemini', 'gemini-3.8-live-extended-thinking-standard', new Usage(['text_input_tokens' => 2000, 'text_output_tokens' => 3000, 'audio_input_tokens' => 4000, 'audio_output_tokens' => 5000, 'image_input_tokens' => 6000, 'video_input_tokens' => 7000]), '0.1'],
    'Nano Banana image tokens' => ['gemini', 'gemini-nano-banana-2.1-standard', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 3000, 'video_input_tokens' => 4000, 'text_output_tokens' => 3000, 'image_output_tokens' => 1120, 'billable_web_searches' => 2]), '0.0976'],
    'Embedding 2 modalities' => ['gemini', 'gemini-embedding-2-standard', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 3000, 'audio_input_tokens' => 4000, 'video_input_tokens' => 5000]), '0.08775'],
    'Audio 1.5 Chat Completions' => ['openai', 'gpt-audio-1.5-standard-chat', new Usage(['text_input_tokens' => 2000, 'audio_input_tokens' => 3000, 'text_output_tokens' => 4000, 'audio_output_tokens' => 5000]), '0.461'],
    'Omni 1.1 Flash video tokens' => ['gemini', 'gemini-omni-1.1-flash-standard', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 3000, 'audio_input_tokens' => 4000, 'video_input_tokens' => 5000, 'text_output_tokens' => 6000, 'video_output_tokens' => 7000]), '0.1975'],
    '3.5 Transcribe' => ['gemini', 'gemini-3.5-transcribe-standard', new Usage(['audio_input_tokens' => 2000, 'text_output_tokens' => 3000]), '0.04'],
    '3.5 Transcribe Live' => ['gemini', 'gemini-3.5-transcribe-live-standard', new Usage(['audio_input_tokens' => 2000, 'text_output_tokens' => 3000]), '0.07'],
    '3.5 Live Translate' => ['gemini', 'gemini-3.5-live-translate-preview-standard', new Usage(['audio_input_tokens' => 3000, 'audio_output_tokens' => 2000]), '0.0525'],
    'Veo 3.1 720p with audio' => ['gemini', 'veo-3.1-generate-preview-standard-720p-audio', new Usage(['billable_video_seconds' => 8]), '3.20'],
    'Veo 3.1 1080p with audio' => ['gemini', 'veo-3.1-generate-preview-standard-1080p-audio', new Usage(['billable_video_seconds' => 8]), '3.20'],
    'Veo 3.1 4K with audio' => ['gemini', 'veo-3.1-generate-preview-standard-4k-audio', new Usage(['billable_video_seconds' => 8]), '4.80'],
    'Veo 3.1 Fast 720p with audio' => ['gemini', 'veo-3.1-fast-generate-preview-standard-720p-audio', new Usage(['billable_video_seconds' => 8]), '0.80'],
    'Veo 3.1 Fast 1080p with audio' => ['gemini', 'veo-3.1-fast-generate-preview-standard-1080p-audio', new Usage(['billable_video_seconds' => 8]), '0.96'],
    'Veo 3.1 Fast 4K with audio' => ['gemini', 'veo-3.1-fast-generate-preview-standard-4k-audio', new Usage(['billable_video_seconds' => 8]), '2.40'],
    'Veo 3.1 Lite 720p with audio' => ['gemini', 'veo-3.1-lite-generate-preview-standard-720p-audio', new Usage(['billable_video_seconds' => 8]), '0.40'],
    'Veo 3.1 Lite 1080p with audio' => ['gemini', 'veo-3.1-lite-generate-preview-standard-1080p-audio', new Usage(['billable_video_seconds' => 8]), '0.64'],
    'Lyria 3.5 full songs not audio blocks' => ['gemini', 'lyria-3.5-standard-full-song', new Usage(['billable_songs' => 3]), '0.24'],
]);

it('does not guess rates for aggregate modality counts or duration estimates', function (string $provider, string $model, string $unit): void {
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);
    $quote = (new CostCalculator)->calculate(new Usage([$unit => 17]), $definition);

    expect($quote->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($quote->cost)->toBeNull()
        ->and($quote->missingUnits)->toBe([$unit]);
})->with([
    ['openai', 'gpt-realtime-2.1-standard', 'input_tokens'],
    ['openai', 'gpt-image-2.5-sunburst-standard-responses', 'images'],
    ['openai', 'gpt-image-2.5-flare-standard-images', 'cached_image_input_tokens'],
    ['openai', 'gpt-live-1-session', 'backend_input_tokens'],
    ['openai', 'gpt-4o-transcribe-standard', 'audio_seconds'],
    ['cloudflare', '@cf/cloudflare/clef-omni', 'audio_seconds'],
    ['gemini', 'gemini-3.8-live-standard', 'output_tokens'],
    ['gemini', 'gemini-nano-banana-2.1-standard', 'images'],
    ['gemini', 'gemini-embedding-2-standard', 'input_tokens'],
    ['openai', 'gpt-audio-1.5-standard-chat', 'cached_audio_input_tokens'],
    ['gemini', 'gemini-omni-1.1-flash-standard', 'video_seconds'],
    ['gemini', 'gemini-3.5-transcribe-standard', 'audio_seconds'],
    ['gemini', 'gemini-3.5-transcribe-live-standard', 'audio_seconds'],
    ['gemini', 'gemini-3.5-live-translate-preview-standard', 'audio_seconds'],
    ['gemini', 'gemini-3.5-live-translate-preview-standard', 'text_output_tokens'],
    ['gemini', 'veo-3.1-generate-preview-standard-4k-audio', 'video_output_tokens'],
    ['gemini', 'lyria-3.5-standard-full-song', 'audio_seconds'],
]);

it('prices announced native changes at both UTC boundaries and reserves the higher overlapping rate', function (string $provider, string $model, Usage $usage, string $before, string $after): void {
    $resolver = app(ResponseCostResolver::class);
    $lastSecond = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2026-12-31T23:59:59Z'));
    $firstInstant = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2027-01-01T00:00:00Z'));
    $reservation = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2026-12-31T23:59:59Z'), until: new DateTimeImmutable('2027-01-01T00:00:01Z'));

    expect($lastSecond->amount?->isEqualTo($before))->toBeTrue()
        ->and($firstInstant->amount?->isEqualTo($after))->toBeTrue()
        ->and($reservation->amount?->isEqualTo($after))->toBeTrue()
        ->and($reservation->completeness)->toBe(CostCompleteness::Complete)
        ->and($reservation->provenance?->toArray()['rate_windows'] ?? [])->toHaveCount(2);
})->with([
    'Flash TTS' => ['gemini', 'gemini-3.8-flash-tts-standard', new Usage(['text_input_tokens' => 2000, 'audio_output_tokens' => 3000]), '0.028', '0.056'],
    'Flash Lite TTS' => ['gemini', 'gemini-3.8-flash-lite-tts-standard', new Usage(['text_input_tokens' => 2000, 'audio_output_tokens' => 3000]), '0.019', '0.038'],
    'Robotics ER2 including storage not writes' => ['gemini', 'gemini-robotics-er-2-preview-standard', new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 4000, 'cache_storage_token_hours' => 5000, 'billable_web_searches' => 2]), '0.0528', '0.0776'],
    'Robotics ER2 streaming' => ['gemini', 'gemini-robotics-er-2-streaming-preview-standard', new Usage(['input_tokens' => 2000, 'output_tokens' => 4000, 'billable_web_searches' => 2]), '0.05', '0.072'],
]);

it('expires the reviewed OpenRouter basis instead of borrowing future native prices', function (): void {
    $usage = new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 4000]);
    $model = 'google/gemini-3.8-flash-standard';
    $resolver = app(ResponseCostResolver::class);
    $before = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2026-12-31T23:59:59Z'));
    $after = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2027-01-01T00:00:00Z'));
    $crossing = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2026-12-31T23:59:59Z'), until: new DateTimeImmutable('2027-01-01T00:00:01Z'));

    expect($before->amount?->isEqualTo('0.016725'))->toBeTrue()
        ->and($before->completeness)->toBe(CostCompleteness::Complete)
        ->and($after->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($crossing->completeness)->toBe(CostCompleteness::Unavailable);
});

it('does not infer free research billing before the Rosalind start date', function (): void {
    $usage = new Usage(['input_tokens' => 2000, 'output_tokens' => 3000]);
    $resolver = app(ResponseCostResolver::class);
    $before = $resolver->quote('openai', 'gpt-rosalind-research-standard', $usage, at: new DateTimeImmutable('2026-10-04T23:59:59Z'));
    $at = $resolver->quote('openai', 'gpt-rosalind-research-standard', $usage, at: new DateTimeImmutable('2026-10-05T00:00:00Z'));

    expect($before->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($at->amount?->isEqualTo('0.085'))->toBeTrue()
        ->and($at->completeness)->toBe(CostCompleteness::Complete);
});

it('retains short Clef selectors in public quotes and prices documented free output', function (string $selector, string $expected): void {
    $resolver = app(ResponseCostResolver::class);
    $quote = $resolver->quote('cloudflare', $selector, new Usage(['input_tokens' => 12345, 'output_tokens' => 777]));
    $outputOnly = $resolver->quote('cloudflare', $selector, new Usage(['output_tokens' => 777]));

    expect($quote->amount?->isEqualTo($expected))->toBeTrue()
        ->and($quote->snapshot?->definition->identity->model)->toBe($selector)
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($outputOnly->amount?->isZero())->toBeTrue()
        ->and($outputOnly->completeness)->toBe(CostCompleteness::Complete);
})->with([
    ['clef', '0.0029628'],
    ['clef-flash', '0.00046911'],
    ['clef-omni', '0.00185175'],
]);

it('leaves unsafe new generic identities fallback blocked', function (string $provider, string $model): void {
    $identity = new ModelIdentity($provider, $model);
    $quote = app(ResponseCostResolver::class)->quote($provider, $model, new Usage(['input_tokens' => 273000, 'output_tokens' => 1000]));

    expect(packagePricingSource()->find($identity))->toBeNull()
        ->and(packagePricingSource()->allowsFallback($identity))->toBeFalse()
        ->and($quote->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($quote->amount)->toBeNull();
})->with([
    ['subq', 'subq-preview'],
    ['openai', 'gpt-5.6-cyber'],
    ['openai', 'gpt-5.5-cyber'],
    ['openai', 'gpt-transcribe'],
    ['openai', 'gpt-live-transcribe'],
    ['openai', 'gpt-realtime-whisper'],
    ['openai', 'gpt-image-2.5-sunburst'],
    ['openai', 'gpt-realtime-2.1-mini'],
    ['gemini', 'gemini-3.8-flash-tts'],
    ['gemini', 'gemini-nano-banana-2.1'],
    ['gemini', 'gemini-embedding-2'],
    ['gemini', 'gemini-robotics-er-2-preview'],
    ['openai', 'gpt-audio-1.5'],
    ['gemini', 'gemini-omni-1.1-flash'],
    ['gemini', 'gemini-3.5-transcribe'],
    ['gemini', 'gemini-3.5-transcribe-live'],
    ['gemini', 'gemini-3.5-live-translate-preview'],
    ['gemini', 'veo-3.1-generate-preview'],
    ['gemini', 'veo-3.1-fast-generate-preview'],
    ['gemini', 'veo-3.1-lite-generate-preview'],
    ['gemini', 'lyria-3.5'],
    ['openrouter', 'google/gemini-3.8-flash'],
    ['openrouter', 'google/gemini-nano-banana-2.1'],
    ['gemini', 'gemini-4-argon'],
    ['openrouter', 'google/gemini-4-argon'],
    ['openrouter', 'meta/muse-wonder'],
    ['anthropic', 'claude-fable-5-2'],
    ['anthropic', 'claude-mythos-5-2'],
    ['openai', 'gpt-6.2-astra'],
    ['openai', 'gpt-6.2-sol'],
    ['openai', 'gpt-6.1-terra'],
    ['openai', 'gpt-5.4-nano'],
    ['openai', 'gpt-5.1'],
    ['openai', 'gpt-5'],
    ['openai', 'gpt-5-mini'],
    ['openai', 'gpt-5-nano'],
    ['openai', 'gpt-5-pro'],
    ['openai', 'o3'],
    ['openai', 'o3-pro'],
    ['openai', 'gpt-5.1-2025-11-13'],
    ['openai', 'o3-pro-2025-06-10'],
    ['gemini', 'gemini-4-carbon'],
    ['gemini', 'gemini-4-neon'],
    ['gemini', 'gemini-4-hydrogen'],
    ['openrouter', 'openai/gpt-6.1-terra'],
    ['openrouter', 'google/gemini-4-neon'],
]);

it('does not double charge inclusive totals when exclusive modalities are priced', function (string $model, Usage $usage, string $expected): void {
    $quote = app(ResponseCostResolver::class)->quote('gemini', $model, $usage);

    expect($quote->amount?->isEqualTo($expected))->toBeTrue()
        ->and($quote->completeness)->toBe(CostCompleteness::Partial)
        ->and($quote->missingUnits)->toBe(['input_tokens', 'output_tokens']);
})->with([
    ['gemini-nano-banana-2.1-standard', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 3000, 'image_output_tokens' => 1120, 'input_tokens' => 5000, 'output_tokens' => 1120]), '0.0411'],
    ['gemini-omni-1.1-flash-standard', new Usage(['text_input_tokens' => 2000, 'image_input_tokens' => 3000, 'audio_input_tokens' => 4000, 'video_input_tokens' => 5000, 'text_output_tokens' => 6000, 'video_output_tokens' => 7000, 'input_tokens' => 14000, 'output_tokens' => 13000]), '0.1975'],
]);

it('does not infer a charge for unsupported Veo Lite 4K or zero billable seconds', function (): void {
    expect(packagePricingSource()->find(new ModelIdentity('gemini', 'veo-3.1-lite-generate-preview-standard-4k-audio')))->toBeNull();

    $quote = app(ResponseCostResolver::class)->quote('gemini', 'veo-3.1-lite-generate-preview-standard-1080p-audio', new Usage(['billable_video_seconds' => 0]));

    // Preserve the existing all-zero Usage contract; the caller owns the
    // provider's failed-generation waiver, not the snapshot or calculator.
    expect($quote->amount)->toBeNull()
        ->and($quote->completeness)->toBe(CostCompleteness::Unavailable);
});

function packagePricingSource(): PackagePricingSource
{
    /** @var array{version: int, retrieved_at: string, effective_at: string|null, currency: string, fallback_blocked?: list<string>, aliases?: array<string, string>, prices: array<string, array{source: string, notes?: string, rates: array<string, array{amount: string|int, per: string|int}>}>} $snapshot */
    $snapshot = require __DIR__.'/../../resources/pricing/provider-skus.php';

    return new PackagePricingSource($snapshot);
}

/** @return array{version: int, retrieved_at: string, effective_at: string|null, currency: string, fallback_blocked?: list<string>, aliases?: array<string, string>, prices: array<string, array{source: string, notes?: string, rates: array<string, array{amount: string|int, per: string|int}>}>} */
function packagePricingSnapshot(): array
{
    return require __DIR__.'/../../resources/pricing/provider-skus.php';
}

it('provides reviewed package pricing for stable provider SKUs', function (string $provider, string $sku, string $unit, string $amount, string $per): void {
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $sku));

    expect($definition)->not->toBeNull()
        ->and($definition?->source)->toBe(PricingSource::ProviderNative)
        ->and($definition?->identity->toArray())->toBe(['provider' => $provider, 'model' => $sku])
        ->and((string) $definition?->rates[$unit]->amount)->toBe($amount)
        ->and((string) $definition?->rates[$unit]->per)->toBe($per)
        ->and($definition?->retrievedAt?->format('Y-m-d'))->toBe('2026-12-16')
        ->and($definition?->effectiveAt)->toBeNull()
        ->and($definition?->sourceReference)->toStartWith('https://');
})->with([
    'Claude Sonnet 5 global routing' => ['anthropic', 'claude-sonnet-5-global', 'input_tokens', '2', '1000000'],
    'Brave Answers' => ['brave', 'answers', 'queries', '4', '1000'],
    'Brave Search' => ['brave', 'search', 'requests', '5', '1000'],
    'Keenable Search' => ['keenable', 'search', 'requests', '4', '1000'],
    'Exa Search' => ['exa', 'search', 'additional_results', '1', '1000'],
    'Exa Research' => ['exa', 'research', 'agent_compute_units', '0.1', '1'],
    'Kagi FastGPT' => ['kagi', 'fastgpt', 'uncached_queries', '15', '1000'],
    'OpenRouter GPT-5.6 Terra long-context bound basis' => ['openrouter', 'openai/gpt-5.6-terra-272k', 'input_tokens', '4', '1000000'],
    'OpenRouter Gemini 3.1 Flash Lite worst-case routing basis' => ['openrouter', 'google/gemini-3.1-flash-lite-standard-max', 'input_tokens', '0.275', '1000000'],
    'You Answer' => ['you', 'answer', 'requests', '5', '1000'],
    'You Research Lite' => ['you', 'research-lite', 'requests', '12', '1000'],
    'You Research Standard' => ['you', 'research-standard', 'requests', '50', '1000'],
    'You Research Deep' => ['you', 'research-deep', 'requests', '100', '1000'],
    'You Research Exhaustive' => ['you', 'research-exhaustive', 'requests', '450', '1000'],
    'Perplexity Agent Low' => ['perplexity', 'agent-low', 'web_searches', '0.0025', '1'],
    'Perplexity Agent Medium' => ['perplexity', 'agent-medium', 'web_searches', '0.0025', '1'],
    'Perplexity Agent High' => ['perplexity', 'agent-high', 'sandbox_sessions', '0.03', '1'],
    'Perplexity Search' => ['perplexity', 'search', 'requests', '5', '1000'],
    'Parallel Turbo' => ['parallel', 'turbo', 'additional_results', '1', '1000'],
    'Parallel Research Pro' => ['parallel', 'research-pro', 'processor_requests', '100', '1000'],
    'Valyu Research Standard' => ['valyu', 'research-standard', 'research_requests', '0.5', '1'],
    'Parallel Research lite' => ['parallel', 'research-lite', 'processor_requests', '5', '1000'],
    'Parallel Research base' => ['parallel', 'research-base', 'processor_requests', '10', '1000'],
    'Parallel Research core' => ['parallel', 'research-core', 'processor_requests', '25', '1000'],
    'Parallel Research core2x' => ['parallel', 'research-core2x', 'processor_requests', '50', '1000'],
    'Parallel Research ultra' => ['parallel', 'research-ultra', 'processor_requests', '300', '1000'],
    'Parallel Research ultra2x' => ['parallel', 'research-ultra2x', 'processor_requests', '600', '1000'],
    'Parallel Research ultra4x' => ['parallel', 'research-ultra4x', 'processor_requests', '1200', '1000'],
    'Parallel Research ultra8x' => ['parallel', 'research-ultra8x', 'processor_requests', '2400', '1000'],
    'Parallel Decisions fast' => ['parallel', 'decisions-fast', 'requests', '1', '1000'],
    'Valyu Research fast' => ['valyu', 'research-fast', 'research_requests', '0.1', '1'],
    'Valyu Research heavy' => ['valyu', 'research-heavy', 'research_requests', '2.5', '1'],
    'Valyu Research max' => ['valyu', 'research-max', 'research_requests', '15', '1'],
    'SpecStream Search' => ['specstream', 'search', 'requests', '5', '1000'],
    'SpecStream Search fast' => ['specstream', 'search-fast', 'requests', '1', '1000'],
    'SpecStream Research quick' => ['specstream', 'research-quick', 'research_requests', '0.1', '1'],
    'SpecStream Research standard' => ['specstream', 'research-standard', 'research_requests', '0.3', '1'],
    'SpecStream Research deep' => ['specstream', 'research-deep', 'research_requests', '1', '1'],
    'TypeSafe Jev 1.13 input' => ['typesafe', 'jev-1.13.0', 'input_tokens', '0.042', '1000000'],
    'TypeSafe Jev 1.13 free output' => ['typesafe', 'jev-1.13.0', 'output_tokens', '0', '1000000'],
    'xAI Grok 4.6' => ['xai', 'grok-4.6', 'searches', '5', '1000'],
    'xAI Grok 4.6 X Search posts' => ['xai', 'grok-4.6', 'x_search_posts', '5', '1000'],
    'xAI Grok 4.6 X Search profiles' => ['xai', 'grok-4.6', 'x_search_profiles', '10', '1000'],
    'xAI Grok 4.7' => ['xai', 'grok-4.7', 'searches', '5', '1000'],
    'xAI Grok 4.7 X Search posts' => ['xai', 'grok-4.7', 'x_search_posts', '5', '1000'],
    'xAI Grok 4.7 X Search profiles' => ['xai', 'grok-4.7', 'x_search_profiles', '10', '1000'],
]);

it('prices web search on the Claude Sonnet 5.5, GPT-6.1 Sol and GPT-6 Luna direct bases', function (string $key, string $source, array $tokenRates, array $usage, string $expectedCost): void {
    [$provider, $model] = explode(':', $key, 2);
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);

    expect(array_keys($definition->rates))->toBe([...array_keys($tokenRates), 'web_searches'])
        ->and((string) $definition->rates['web_searches']->amount)->toBe('10')
        ->and((string) $definition->rates['web_searches']->per)->toBe('1000')
        ->and(packagePricingSnapshot()['prices'][$key]['notes'] ?? '')->toStartWith('Checked 2026-10-11.');

    foreach ($tokenRates as $unit => $amount) {
        expect((string) $definition->rates[$unit]->amount)->toBe($amount)
            ->and((string) $definition->rates[$unit]->per)->toBe('1000000');
    }

    $quote = (new CostCalculator)->calculate(new Usage($usage), $definition);

    expect((string) $quote->cost?->amount)->toBe($expectedCost)
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->provenance?->reference)->toBe($source);
})->with([
    // 100k x 2/M = 0.2 input, 100k x 10/M = 1 output, 100 x 10/1000 = 1 search.
    'Claude Sonnet 5.5' => ['anthropic:claude-sonnet-5-5-global-standard', 'https://platform.claude.com/docs/en/about-claude/pricing', ['input_tokens' => '2', 'output_tokens' => '10', 'cached_input_tokens' => '0.10', 'cache_write_input_tokens_5m' => '2.50', 'cache_write_input_tokens_1h' => '4'], ['input_tokens' => 100_000, 'output_tokens' => 100_000, 'web_searches' => 100], '2.2'],
    'GPT-6.1 Sol short' => ['openai:gpt-6.1-sol-standard-short', 'https://developers.openai.com/api/docs/pricing', ['input_tokens' => '2', 'output_tokens' => '10', 'cached_input_tokens' => '0.10', 'cache_write_input_tokens' => '2.50'], ['input_tokens' => 100_000, 'output_tokens' => 100_000, 'web_searches' => 100], '2.2'],
    // 300k x 4/M = 1.2 input, 100k x 15/M = 1.5 output, 3 x 10/1000 = 0.03 searches.
    'GPT-6.1 Sol long' => ['openai:gpt-6.1-sol-standard-long', 'https://developers.openai.com/api/docs/pricing', ['input_tokens' => '4', 'output_tokens' => '15', 'cached_input_tokens' => '0.20', 'cache_write_input_tokens' => '5'], ['input_tokens' => 300_000, 'output_tokens' => 100_000, 'web_searches' => 3], '2.73'],
    // The PHP canary's openai-chat run: 53,562 uncached input x 0.10/M = 0.0053562,
    // 4,513 cache-write x 0.125/M = 0.000564125, 2,871 output x 0.50/M = 0.0014355,
    // 5 searches x 10/1000 = 0.05.
    'GPT-6 Luna short' => ['openai:gpt-6-luna-standard-short', 'https://developers.openai.com/api/docs/pricing', ['input_tokens' => '0.10', 'output_tokens' => '0.50', 'cached_input_tokens' => '0.01', 'cache_write_input_tokens' => '0.125'], ['input_tokens' => 53_562, 'cache_write_input_tokens' => 4_513, 'output_tokens' => 2_871, 'web_searches' => 5], '0.057355825'],
    // 300k x 0.20/M = 0.06 input, 100k x 0.75/M = 0.075 output, 3 x 10/1000 = 0.03 searches.
    'GPT-6 Luna long' => ['openai:gpt-6-luna-standard-long', 'https://developers.openai.com/api/docs/pricing', ['input_tokens' => '0.20', 'output_tokens' => '0.75', 'cached_input_tokens' => '0.02', 'cache_write_input_tokens' => '0.25'], ['input_tokens' => 300_000, 'output_tokens' => 100_000, 'web_searches' => 3], '0.165'],
]);

it('quotes Claude Sonnet 5 global routing exactly and leaves undeclared billed units missing', function (): void {
    $definition = packagePricingSource()->find(new ModelIdentity('anthropic', 'claude-sonnet-5-global'));
    $complete = (new CostCalculator)->calculate(
        new Usage([
            'input_tokens' => 1_000_000,
            'output_tokens' => 64_000,
            'cached_input_tokens' => 500_000,
            'cache_write_input_tokens' => 300_000,
            'cache_write_input_tokens_5m' => 200_000,
            'cache_write_input_tokens_1h' => 100_000,
            'web_searches' => 1,
        ]),
        $definition,
    );
    $partial = (new CostCalculator)->calculate(
        new Usage(['input_tokens' => 1_000_000, 'output_tokens' => 64_000, 'cache_write_input_tokens' => 300_000]),
        $definition,
    );

    // Sonnet 5 standard price: 2/M input, 10/M output, cache reads at 0.1x
    // input (0.20/M), 5-minute writes at 1.25x (2.50/M), 1-hour writes at 2x
    // (4/M) and USD 10 per 1,000 searches:
    // 2 + 0.64 + 0.1 + 0.5 + 0.4 + 0.01 = 3.65.
    expect((string) $complete->cost?->amount)->toBe('3.65')
        ->and($complete->completeness)->toBe(CostCompleteness::Complete)
        ->and($complete->source)->toBe(PricingSource::ProviderNative)
        ->and($complete->provenance?->reference)->toBe('https://platform.claude.com/docs/en/about-claude/pricing')
        // A cache-write aggregate with no TTL split cannot choose a rate:
        // 2 + 0.64 = 2.64 with the write missing.
        ->and((string) $partial->cost?->amount)->toBe('2.64')
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['cache_write_input_tokens']);
});

it('quotes the OpenRouter bounded basis exactly and keeps generic or native-search units fail-closed', function (): void {
    $identity = new ModelIdentity('openrouter', 'openai/gpt-5.6-terra-272k');
    $definition = packagePricingSource()->find($identity);

    $budget = 30;
    $completions = $budget + 1;
    $bound = (new CostCalculator)->calculate(new Usage([
        'input_tokens' => $completions * 1_050_000,
        'output_tokens' => $completions * 128_000,
        'exa_search_requests' => $budget,
    ]), $definition);

    // 31 x 1_050_000 x 0.000004 = 130.2; 31 x 128_000 x 0.000018 = 71.424; 30 x 0.007 = 0.21.
    expect((string) $bound->cost?->amount)->toBe('201.834')
        ->and($bound->completeness)->toBe(CostCompleteness::Complete)
        ->and($bound->source)->toBe(PricingSource::ProviderNative)
        ->and($bound->provenance?->reference)->toBe('https://openrouter.ai/api/v1/models/openai/gpt-5.6-terra-20260709/endpoints');

    $nativeSearch = (new CostCalculator)->calculate(new Usage([
        'input_tokens' => 1_000_000,
        'output_tokens' => 1_000,
        'exa_search_requests' => 1,
        'web_searches' => 1,
    ]), $definition);
    $reasoning = (new CostCalculator)->calculate(new Usage([
        'input_tokens' => 1_000_000,
        'output_tokens' => 1_000,
        'exa_search_requests' => 1,
        'reasoning_tokens' => 500,
    ]), $definition);
    $cacheWrite = (new CostCalculator)->calculate(new Usage([
        'cache_write_input_tokens' => 1_000_000,
        'cached_input_tokens' => 1_000_000,
    ]), $definition);

    expect($nativeSearch->completeness)->toBe(CostCompleteness::Partial)
        ->and($nativeSearch->missingUnits)->toBe(['web_searches'])
        ->and($reasoning->completeness)->toBe(CostCompleteness::Complete)
        ->and($reasoning->missingUnits)->toBe([])
        ->and((string) $cacheWrite->cost?->amount)->toBe('5.4')
        ->and($cacheWrite->completeness)->toBe(CostCompleteness::Complete)
        ->and(packagePricingSource()->find(new ModelIdentity('openrouter', 'openai/gpt-5.6-terra')))->toBeNull()
        ->and(packagePricingSource()->allowsFallback($identity))->toBeFalse();
});

it('quotes the Luna max canary using its own long-context basis without repricing Terra', function (): void {
    $identity = new ModelIdentity('openrouter', 'openai/gpt-6-luna-272k');
    $definition = packagePricingSource()->find($identity);
    $usage = new Usage([
        'cache_write_input_tokens' => 6_300_000,
        'output_tokens' => 768_000,
        'exa_search_requests' => 5,
    ]);
    $quote = (new CostCalculator)->calculate($usage, $definition);
    $terra = (new CostCalculator)->calculate(
        $usage,
        packagePricingSource()->find(new ModelIdentity('openrouter', 'openai/gpt-5.6-terra-272k')),
    );

    // 6.3M cache writes x $0.25/M + 0.768M output x $0.75/M + 5 x $0.007.
    expect((string) $quote->cost?->amount)->toBe('2.186')
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->provenance?->reference)->toBe('https://openrouter.ai/api/v1/models/openai/gpt-6-luna-20260922/endpoints')
        ->and((string) $terra->cost?->amount)->toBe('45.359')
        ->and(packagePricingSource()->allowsFallback($identity))->toBeFalse()
        ->and(packagePricingSource()->find(new ModelIdentity('openrouter', 'openai/gpt-6-luna')))->toBeNull()
        ->and(packagePricingSource()->find(new ModelIdentity('openrouter', 'openai/gpt-6-luna-pro-272k')))->toBeNull();
});

it('prices exclusive Luna token partitions and refuses to invent separate reasoning or native search fees', function (): void {
    $definition = packagePricingSource()->find(new ModelIdentity('openrouter', 'openai/gpt-6-luna-272k'));
    $usage = [
        'input_tokens' => 2_000_000,
        'cached_input_tokens' => 3_000_000,
        'cache_write_input_tokens' => 1_000_000,
        'output_tokens' => 4_000_000,
        'exa_search_requests' => 2,
    ];
    $complete = (new CostCalculator)->calculate(new Usage($usage), $definition);
    $partial = (new CostCalculator)->calculate(new Usage([
        ...$usage,
        'reasoning_tokens' => 17,
        'web_searches' => 1,
    ]), $definition);

    // $0.4 uncached + $0.06 cache read + $0.25 cache write + $3 output + $0.014 Exa.
    // The 17 reasoning tokens ride inside the inclusive 4M output count at the
    // output rate because the Luna catalog publishes no separate reasoning rate,
    // so they add no line and no missing unit of their own.
    expect((string) $complete->cost?->amount)->toBe('3.724')
        ->and($complete->completeness)->toBe(CostCompleteness::Complete)
        ->and((string) $partial->cost?->amount)->toBe('3.724')
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['web_searches']);
});

it('does not apply the global Claude rate to generic or US-only identities', function (string $sku): void {
    expect(packagePricingSource()->find(new ModelIdentity('anthropic', $sku)))->toBeNull()
        ->and(packagePricingSource()->allowsFallback(new ModelIdentity('anthropic', $sku)))->toBeFalse();
})->with([
    'generic model identity' => 'claude-sonnet-5',
    'US-only routing identity' => 'claude-sonnet-5-us',
]);

it('calculates compound rates exactly and reports unknown required units', function (): void {
    $definition = packagePricingSource()->find(new ModelIdentity('brave', 'answers'));
    $quote = (new CostCalculator)->calculate(
        new Usage(['queries' => 2, 'input_tokens' => 1234, 'output_tokens' => 300, 'unknown_component' => 1]),
        $definition,
    );

    expect((string) $quote->cost?->amount)->toBe('0.01567')
        ->and($quote->completeness)->toBe(CostCompleteness::Partial)
        ->and($quote->missingUnits)->toBe(['unknown_component']);
});

it('does not invent a Perplexity Agent total when only routed model usage is known', function (): void {
    $definition = packagePricingSource()->find(new ModelIdentity('perplexity', 'agent-low'));
    $unavailable = (new CostCalculator)->calculate(Usage::tokens(2000, 1000), $definition);
    $partial = (new CostCalculator)->calculate(
        new Usage(['input_tokens' => 2000, 'output_tokens' => 1000, 'web_searches' => 1, 'fetch_url_requests' => 1]),
        $definition,
    );

    expect($unavailable->cost)->toBeNull()
        ->and($unavailable->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($partial->cost?->amount->isEqualTo('0.003'))->toBeTrue()
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['input_tokens', 'output_tokens']);
});

it('quotes every DataForSEO task SKU with exact decimal pricing and provenance', function (string $sku, string $amount, string $multipleAmount, string $source): void {
    $identity = new ModelIdentity('dataforseo', $sku);
    $definition = packagePricingSource()->find($identity);
    $single = (new CostCalculator)->calculate(new Usage(['requests' => 1]), $definition);
    $multiple = (new CostCalculator)->calculate(new Usage(['requests' => 7]), $definition);

    expect($definition)->not->toBeNull()
        ->and($definition?->identity->toArray())->toBe(['provider' => 'dataforseo', 'model' => $sku])
        ->and((string) $definition?->rates['requests']->amount)->toBe($amount)
        ->and((string) $definition?->rates['requests']->per)->toBe('1')
        ->and($definition?->sourceReference)->toBe($source)
        ->and($definition?->retrievedAt?->format(DATE_ATOM))->toBe('2026-12-16T03:06:23+00:00')
        ->and($definition?->effectiveAt)->toBeNull()
        ->and((string) $single->cost?->amount)->toBe($amount)
        ->and($single->completeness)->toBe(CostCompleteness::Complete)
        ->and($single->source)->toBe(PricingSource::ProviderNative)
        ->and($single->provenance?->reference)->toBe($source)
        ->and($single->provenance?->retrievedAt?->format(DATE_ATOM))->toBe('2026-12-16T03:06:23+00:00')
        ->and((string) $multiple->cost?->amount)->toBe($multipleAmount)
        ->and($multiple->completeness)->toBe(CostCompleteness::Complete);
})->with([
    'ChatGPT LLM Scraper Standard' => ['chatgpt-llm-scraper-standard', '0.0012', '0.0084', 'https://dataforseo.com/pricing/ai-optimization/llm-scraper'],
    'ChatGPT LLM Scraper Live' => ['chatgpt-llm-scraper-live', '0.004', '0.028', 'https://dataforseo.com/pricing/ai-optimization/llm-scraper'],
    'Gemini LLM Scraper Standard' => ['gemini-llm-scraper-standard', '0.0012', '0.0084', 'https://dataforseo.com/pricing/ai-optimization/llm-scraper'],
    'Gemini LLM Scraper Live' => ['gemini-llm-scraper-live', '0.004', '0.028', 'https://dataforseo.com/pricing/ai-optimization/llm-scraper'],
    'Google AI Mode Standard' => ['google-ai-mode-standard', '0.0012', '0.0084', 'https://dataforseo.com/pricing/serp/google-ai-mode-serp-api'],
    'Google AI Mode Live' => ['google-ai-mode-live', '0.004', '0.028', 'https://dataforseo.com/pricing/serp/google-ai-mode-serp-api'],
]);

it('keeps the six DataForSEO identities distinct and records their actual review date', function (): void {
    $snapshot = packagePricingSnapshot();
    $prices = array_filter(
        $snapshot['prices'],
        static fn (string $key): bool => str_starts_with($key, 'dataforseo:'),
        ARRAY_FILTER_USE_KEY,
    );

    expect($snapshot['version'])->toBe(22)
        ->and($snapshot['retrieved_at'])->toBe('2026-12-16T03:06:23+00:00')
        ->and(array_keys($prices))->toBe([
            'dataforseo:chatgpt-llm-scraper-standard',
            'dataforseo:chatgpt-llm-scraper-live',
            'dataforseo:gemini-llm-scraper-standard',
            'dataforseo:gemini-llm-scraper-live',
            'dataforseo:google-ai-mode-standard',
            'dataforseo:google-ai-mode-live',
        ]);

    foreach ($prices as $price) {
        expect($price['notes'] ?? null)->toContain('Checked 2026-09-06');
    }
});

it('retains a per-SKU source review date when assembling a newer snapshot', function (): void {
    $snapshot = packagePricingSnapshot();

    foreach ($snapshot['prices'] as $price) {
        expect($price['notes'] ?? null)->toMatch('/Checked 2026-(?:09-(?:03|06|10|17|18|23|26|28)|10-(?:09|10|11|13|14|19|30)|11-28|12-16)\./');
    }
});

it('quotes reviewed eval billing bases with exact decimals and provenance without hiding unknown units', function (string $key, string $source, array $amounts, string $expectedCost): void {
    [$provider, $model] = explode(':', $key, 2);
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);

    expect(array_keys($definition->rates))->toBe(array_keys($amounts));
    foreach ($amounts as $unit => $amount) {
        expect(packagePricingSnapshot()['prices'][$key]['rates'][$unit]['amount'])->toBeString()
            ->and(packagePricingSnapshot()['prices'][$key]['rates'][$unit]['per'])->toBeString()
            ->and((string) $definition->rates[$unit]->amount)->toBe($amount)
            ->and((string) $definition->rates[$unit]->per)->toBe('1000000')
            ->and($definition->rates[$unit]->currency)->toBe('USD');
    }

    $usage = ['input_tokens' => 2000];
    if (array_key_exists('output_tokens', $amounts)) {
        $usage['output_tokens'] = 3000;
    }
    $complete = (new CostCalculator)->calculate(new Usage($usage), $definition);
    $partial = (new CostCalculator)->calculate(new Usage([...$usage, 'unknown_billed_unit' => 1]), $definition);
    $unknown = (new CostCalculator)->calculate(new Usage(['unknown_billed_unit' => 1]), $definition);

    expect($complete->cost?->amount->isEqualTo($expectedCost))->toBeTrue()
        ->and($complete->completeness)->toBe(CostCompleteness::Complete)
        ->and($complete->source)->toBe(PricingSource::ProviderNative)
        ->and($complete->provenance?->reference)->toBe($source)
        ->and($definition->retrievedAt?->format(DATE_ATOM))->toBe('2026-12-16T03:06:23+00:00')
        ->and($definition->effectiveAt)->toBeNull()
        ->and(packagePricingSnapshot()['prices'][$key]['notes'] ?? '')->toContain(str_starts_with($key, 'cloudflare:') ? 'Checked 2026-10-13.' : 'Checked 2026-10-09.')
        ->and($partial->cost?->amount->isEqualTo($expectedCost))->toBeTrue()
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['unknown_billed_unit'])
        ->and($unknown->cost)->toBeNull()
        ->and($unknown->completeness)->toBe(CostCompleteness::Unavailable);
})->with([
    ['anthropic:claude-opus-5-5-global-standard', 'https://platform.claude.com/docs/en/about-claude/pricing', ['input_tokens' => '4', 'output_tokens' => '20', 'cached_input_tokens' => '0.20', 'cache_write_input_tokens_5m' => '5', 'cache_write_input_tokens_1h' => '8'], '0.068'],
    ['anthropic:claude-haiku-5-5-global-short', 'https://platform.claude.com/docs/en/about-claude/pricing', ['input_tokens' => '0.10', 'output_tokens' => '0.50', 'cached_input_tokens' => '0.01', 'cache_write_input_tokens_5m' => '0.125', 'cache_write_input_tokens_1h' => '0.20'], '0.0017'],
    ['anthropic:claude-haiku-5-5-global-long', 'https://platform.claude.com/docs/en/about-claude/pricing', ['input_tokens' => '0.50', 'output_tokens' => '2.50', 'cached_input_tokens' => '0.05', 'cache_write_input_tokens_5m' => '0.625', 'cache_write_input_tokens_1h' => '1'], '0.0085'],
    ['openai:decisions-gpt-6-luna-short', 'https://developers.openai.com/api/docs/guides/decisions', ['input_tokens' => '0.10', 'output_tokens' => '0', 'cached_input_tokens' => '0', 'cache_write_input_tokens' => '0'], '0.0002'],
    ['openai:decisions-gpt-6-luna-long', 'https://developers.openai.com/api/docs/guides/decisions', ['input_tokens' => '0.20', 'output_tokens' => '0', 'cached_input_tokens' => '0', 'cache_write_input_tokens' => '0'], '0.0004'],
    ['zai:glm-5.3', 'https://docs.z.ai/guides/overview/pricing', ['input_tokens' => '1.4', 'cached_input_tokens' => '0.26', 'output_tokens' => '4.4'], '0.016'],
    ['zai:glm-5.3-flash', 'https://docs.z.ai/guides/overview/pricing', ['input_tokens' => '0.15', 'cached_input_tokens' => '0.03', 'output_tokens' => '0.50'], '0.0018'],
    ['deepseek:deepseek-v4-pro-peak', 'https://api-docs.deepseek.com/quick_start/pricing', ['input_tokens' => '1.32', 'cached_input_tokens' => '0.044', 'output_tokens' => '3.96'], '0.01452'],
    ['cloudflare:@cf/cloudflare/clef', 'https://developers.cloudflare.com/workers-ai/platform/pricing/', ['input_tokens' => '0.24', 'output_tokens' => '0'], '0.00048'],
    ['cloudflare:@cf/cloudflare/clef-flash', 'https://developers.cloudflare.com/workers-ai/platform/pricing/', ['input_tokens' => '0.038', 'output_tokens' => '0'], '0.000076'],
]);

it('keeps unspecified routing and retired eval identities unavailable instead of choosing a cheap tier', function (string $provider, string $sku): void {
    $identity = new ModelIdentity($provider, $sku);

    expect(packagePricingSource()->find($identity))->toBeNull()
        ->and(packagePricingSource()->allowsFallback($identity))->toBeFalse();
})->with([
    ['anthropic', 'claude-opus-5-5'],
    ['anthropic', 'claude-sonnet-5-5'],
    ['anthropic', 'claude-haiku-5-5'],
    ['openai', 'gpt-6.1-sol'],
    ['openai', 'gpt-6-luna'],
    ['openai', 'decisions'],
    ['deepseek', 'deepseek-v4'],
    ['deepseek', 'deepseek-v4-pro'],
    ['deepseek', 'deepseek-v4-flash'],
    ['deepseek', 'deepseek-v4-flash-vision-exp'],
    ['openrouter', 'google/gemini-3.1-flash-lite'],
    ['anthropic', 'claude-fable-5-1'],
    ['anthropic', 'claude-opus-4-8'],
    ['gemini', 'gemini-3.8-flash'],
    ['gemini', 'gemini-2.5-pro'],
    ['gemini', 'gemini-flash-latest'],
    ['openai', 'gpt-4o'],
    ['openai', 'gpt-4.1'],
    ['openai', 'gpt-4o-2024-08-06'],
    ['openai', 'gpt-5.6-cyber'],
    ['openai', 'gpt-5-search-api'],
    ['deepseek', 'deepseek-flash'],
    ['dashscope', 'qwen3.7-plus'],
    ['dashscope', 'qwen-plus-2025-12-01'],
    ['openrouter', 'anthropic/claude-opus-5.5'],
    ['openrouter', 'google/gemini-3.1-pro-preview'],
    ['openrouter', 'google/gemini-2.5-pro'],
    ['openrouter', 'openai/gpt-5.6-terra'],
    ['openrouter', 'openai/gpt-6-luna'],
    ['openrouter', 'openai/gpt-oss-120b'],
    ['openrouter', 'deepseek/deepseek-v4-pro-0813'],
    ['openrouter', 'deepseek/deepseek-v4.1-flash-1017'],
    ['openrouter', 'qwen/qwen3.7-plus'],
    ['openrouter', 'moonshotai/kimi-k3'],
    ['openrouter', 'z-ai/glm-5.3'],
]);

it('does not turn missing or unknown DataForSEO usage into a complete or zero quote', function (string $sku): void {
    $definition = packagePricingSource()->find(new ModelIdentity('dataforseo', $sku));
    $missing = (new CostCalculator)->calculate(new Usage([]), $definition);
    $zero = (new CostCalculator)->calculate(new Usage(['requests' => 0]), $definition);
    $unknown = (new CostCalculator)->calculate(new Usage(['retrieval_gets' => 1]), $definition);

    expect($missing->cost)->toBeNull()
        ->and($missing->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($zero->cost)->toBeNull()
        ->and($zero->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($unknown->cost)->toBeNull()
        ->and($unknown->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($unknown->missingUnits)->toBe(['retrieval_gets']);
})->with([
    'chatgpt-llm-scraper-standard',
    'chatgpt-llm-scraper-live',
    'gemini-llm-scraper-standard',
    'gemini-llm-scraper-live',
    'google-ai-mode-standard',
    'google-ai-mode-live',
]);

it('keeps frontier research and unknown SKUs unavailable', function (string $provider, string $sku): void {
    expect(packagePricingSource()->find(new ModelIdentity($provider, $sku)))->toBeNull();
})->with([
    ['you', 'research-frontier'],
    ['perplexity', 'agent-auto'],
    ['searchapi', 'search'],
    ['searchapi', 'google'],
    ['tavily', 'search'],
    ['jina', 'search'],
    ['serpapi', 'search'],
    ['serpbase', 'search'],
    ['serpbase', 'news'],
    ['serply', 'search'],
    ['serpbase', 'google-ai-mode'],
    ['cloro', 'chatgpt'],
    ['cloro', 'gemini'],
    ['cloro', 'google-ai-mode'],
    ['cloro', 'google-ai-overview'],
    ['cloro', 'bing-ai-mode'],
    ['cloro', 'meta-ai'],
    ['cloro', 'bing-search'],
    ['cloro', 'google-search'],
    ['cloro', 'google-news'],
    ['gemini', 'deep-research'],
    ['parallel', 'search'],
    ['valyu', 'search'],
    ['firecrawl', 'search'],
    ['dataforseo', 'llm-responses'],
    ['dataforseo', 'google-ai-mode-high-priority'],
]);

it('blocks remote fallback only for identities explicitly declared unavailable', function (string $provider, string $sku): void {
    expect(packagePricingSource()->allowsFallback(new ModelIdentity($provider, $sku)))->toBeFalse();
})->with([
    ['you', 'research-frontier'],
    ['searchapi', 'search'],
    ['tavily', 'search'],
    ['jina', 'search'],
    ['serpapi', 'search'],
    ['serpbase', 'search'],
    ['serpbase', 'news'],
    ['serply', 'search'],
    ['serpbase', 'google-ai-mode'],
    ['cloro', 'chatgpt'],
    ['cloro', 'gemini'],
    ['cloro', 'google-ai-mode'],
    ['cloro', 'google-ai-overview'],
    ['cloro', 'bing-ai-mode'],
    ['cloro', 'meta-ai'],
    ['cloro', 'bing-search'],
    ['cloro', 'google-search'],
    ['cloro', 'google-news'],
    ['gemini', 'deep-research'],
    ['parallel', 'search'],
    ['valyu', 'search'],
    ['firecrawl', 'search'],
]);

it('allows remote fallback for an undeclared identity', function (): void {
    expect(packagePricingSource()->allowsFallback(new ModelIdentity('other', 'search')))->toBeTrue();
});

it('covers every PHP parity profile with its pricing identity and disposition', function (string $provider, string $sku, bool $hasBuiltInRate): void {
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $sku));

    expect($definition !== null)->toBe($hasBuiltInRate);
})->with([
    'brave-search/search' => ['brave', 'search', true],
    'tavily/search' => ['tavily', 'search', false],
    'perplexity-search/search' => ['perplexity', 'search', true],
    'perplexity-deep-research/research medium' => ['perplexity', 'agent-medium', true],
    'jina-search/search' => ['jina', 'search', false],
    'serpapi/search' => ['serpapi', 'search', false],
    'serpbase/search' => ['serpbase', 'search', false],
    'serpbase/news' => ['serpbase', 'news', false],
    'serply-search/search' => ['serply', 'search', false],
    'serpbase-google-ai-mode/surface' => ['serpbase', 'google-ai-mode', false],
    'cloro-chatgpt/cloro' => ['cloro', 'chatgpt', false],
    'cloro-gemini/cloro' => ['cloro', 'gemini', false],
    'cloro-google-ai-mode/cloro' => ['cloro', 'google-ai-mode', false],
    'cloro-google-ai-overview/cloro' => ['cloro', 'google-ai-overview', false],
    'cloro-bing-ai-mode/cloro' => ['cloro', 'bing-ai-mode', false],
    'cloro-meta-ai/cloro' => ['cloro', 'meta-ai', false],
    'cloro-bing-search/cloro' => ['cloro', 'bing-search', false],
    'cloro-google-search/cloro' => ['cloro', 'google-search', false],
    'cloro-google-news/cloro' => ['cloro', 'google-news', false],
    'exa/research' => ['exa', 'research', true],
    'gemini-deep/research' => ['gemini', 'deep-research', false],
    'grok-x-only/x' => ['xai', 'grok-4.6', true],
    'grok-combined/combined' => ['xai', 'grok-4.6', true],
    'grok-x-only/x on Grok 4.7' => ['xai', 'grok-4.7', true],
    'parallel/search' => ['parallel', 'search', false],
    'parallel/turbo' => ['parallel', 'turbo', true],
    'parallel/research pro' => ['parallel', 'research-pro', true],
    'valyu/search' => ['valyu', 'search', false],
    'valyu/research standard' => ['valyu', 'research-standard', true],
    'parallel/research lite' => ['parallel', 'research-lite', true],
    'parallel/research base' => ['parallel', 'research-base', true],
    'parallel/research core' => ['parallel', 'research-core', true],
    'parallel/research core2x' => ['parallel', 'research-core2x', true],
    'parallel/research ultra' => ['parallel', 'research-ultra', true],
    'parallel/research ultra2x' => ['parallel', 'research-ultra2x', true],
    'parallel/research ultra4x' => ['parallel', 'research-ultra4x', true],
    'parallel/research ultra8x' => ['parallel', 'research-ultra8x', true],
    'valyu/research fast' => ['valyu', 'research-fast', true],
    'valyu/research heavy' => ['valyu', 'research-heavy', true],
    'valyu/research max' => ['valyu', 'research-max', true],
    'firecrawl-search/search' => ['firecrawl', 'search', false],
]);

it('keeps variable components partial and missing or zero usage unavailable', function (): void {
    $xai = packagePricingSource()->find(new ModelIdentity('xai', 'grok-4.6'));
    $partial = (new CostCalculator)->calculate(
        new Usage(['input_tokens' => 250_000, 'output_tokens' => 1_000, 'searches' => 2]),
        $xai,
    );
    $missing = (new CostCalculator)->calculate(new Usage([]), $xai);
    $zero = (new CostCalculator)->calculate(new Usage(['searches' => 0]), $xai);

    expect((string) $partial->cost?->amount)->toBe('0.01')
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toBe(['input_tokens', 'output_tokens'])
        ->and($missing->cost)->toBeNull()
        ->and($missing->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($zero->cost)->toBeNull()
        ->and($zero->completeness)->toBe(CostCompleteness::Unavailable);
});

it('bills X Search per fetched post and profile after the 2026-09-21 xAI change', function (string $model): void {
    $xai = packagePricingSource()->find(new ModelIdentity('xai', $model));

    $mixed = (new CostCalculator)->calculate(
        new Usage([
            'input_tokens' => 250_000,
            'output_tokens' => 1_000,
            'searches' => 4,
            'x_search_posts' => 3_000,
            'x_search_profiles' => 500,
        ]),
        $xai,
    );

    // Hand-computed: 4 x 5/1000 = 0.02 web search calls, 3_000 x 5/1000 = 15
    // fetched posts, 500 x 10/1000 = 5 fetched profiles; 0.02 + 15 + 5 = 20.02.
    // The token counts stay unpriced because both models have context tiers.
    expect((string) $mixed->cost?->amount)->toBe('20.02')
        ->and($mixed->completeness)->toBe(CostCompleteness::Partial)
        ->and($mixed->missingUnits)->toBe(['input_tokens', 'output_tokens'])
        ->and((string) $mixed->provenance?->reference)->toBe('https://docs.x.ai/developers/pricing');

    $toolsOnly = (new CostCalculator)->calculate(
        new Usage(['x_search_posts' => 1_000, 'x_search_profiles' => 250]),
        $xai,
    );

    // 1_000 x 5/1000 = 5 posts plus 250 x 10/1000 = 2.5 profiles = 7.5.
    expect((string) $toolsOnly->cost?->amount)->toBe('7.5')
        ->and($toolsOnly->completeness)->toBe(CostCompleteness::Complete)
        ->and($toolsOnly->missingUnits)->toBe([]);
})->with(['grok-4.6', 'grok-4.7']);

it('bills TypeSafe Jev input tokens only and keeps its published free output complete', function (): void {
    $jev = packagePricingSource()->find(new ModelIdentity('typesafe', 'jev-1.13.0'));

    // The laravel/ai TypeSafe fixture reports 312 input and 48 output tokens.
    // Hand-computed: 312 x 0.042 / 1_000_000 = 0.000013104; output is free.
    $quote = (new CostCalculator)->calculate(new Usage(['input_tokens' => 312, 'output_tokens' => 48]), $jev);

    expect((string) $quote->cost?->amount)->toBe('0.000013104')
        ->and($quote->cost?->currency)->toBe('USD')
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->missingUnits)->toBe([])
        ->and($quote->source)->toBe(PricingSource::ProviderNative)
        ->and((string) $quote->provenance?->reference)->toBe('https://docs.typesafe.ai/models');

    // A billion input tokens is the provider's headline USD 42 rate.
    $headline = (new CostCalculator)->calculate(new Usage(['input_tokens' => 1_000_000_000]), $jev);

    expect((string) $headline->cost?->amount)->toBe('42');
});

it('prices documented Jev aliases at their target rate without rewriting the requested identity', function (string $alias): void {
    $definition = packagePricingSource()->find(new ModelIdentity('typesafe', $alias));
    $target = packagePricingSource()->find(new ModelIdentity('typesafe', 'jev-1.13.0'));

    expect($definition)->not->toBeNull()
        ->and($definition?->identity->toArray())->toBe(['provider' => 'typesafe', 'model' => $alias])
        ->and(array_map(static fn ($rate): array => $rate->toArray(), $definition?->rates ?? []))
        ->toBe(array_map(static fn ($rate): array => $rate->toArray(), $target?->rates ?? []))
        ->and($definition?->sourceReference)->toBe('https://docs.typesafe.ai/models');
})->with(['jev-latest', 'jev-preview', 'JEV-Latest']);

it('points every snapshot alias at a priced identity and never at another alias', function (): void {
    $snapshot = packagePricingSnapshot();

    expect($snapshot['aliases'] ?? [])->not->toBeEmpty();

    foreach ($snapshot['aliases'] ?? [] as $alias => $target) {
        expect($snapshot['prices'])->not->toHaveKey($alias)
            ->and($snapshot['prices'])->toHaveKey($target)
            ->and($snapshot['aliases'] ?? [])->not->toHaveKey($target);
    }
});

it('quotes the Gemini 3.1 Flash Lite routing basis at regional worst-case rates and keeps unreviewed units missing', function (): void {
    $identity = new ModelIdentity('openrouter', 'google/gemini-3.1-flash-lite-standard-max');
    $definition = packagePricingSource()->find($identity);
    assert($definition !== null);

    $quote = (new CostCalculator)->calculate(new Usage([
        'input_tokens' => 1_000_000,
        'cached_input_tokens' => 200_000,
        'output_tokens' => 100_000,
        'reasoning_tokens' => 40_000,
        'web_searches' => 3,
    ]), $definition);

    // 1M x 0.275/M + 0.2M x 0.0275/M + 0.1M x 1.65/M (reasoning is inside the
    // output count and has no separate rate) + 3 x 0.014 = 0.275 + 0.0055 +
    // 0.165 + 0.042 = 0.4875.
    expect((string) $quote->cost?->amount)->toBe('0.4875')
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->missingUnits)->toBe([])
        ->and($quote->source)->toBe(PricingSource::ProviderNative)
        ->and($quote->provenance?->reference)->toBe('https://openrouter.ai/api/v1/models/google/gemini-3.1-flash-lite-20260507/endpoints')
        ->and(packagePricingSnapshot()['prices'][$identity->key()]['notes'] ?? '')->toContain('Checked 2026-10-09.');

    $cacheWrite = (new CostCalculator)->calculate(new Usage(['input_tokens' => 1_000, 'cache_write_input_tokens' => 1_000]), $definition);
    $exa = (new CostCalculator)->calculate(new Usage(['input_tokens' => 1_000, 'exa_search_requests' => 1]), $definition);

    expect($cacheWrite->completeness)->toBe(CostCompleteness::Partial)
        ->and($cacheWrite->missingUnits)->toBe(['cache_write_input_tokens'])
        ->and($exa->completeness)->toBe(CostCompleteness::Partial)
        ->and($exa->missingUnits)->toBe(['exa_search_requests'])
        ->and(packagePricingSource()->allowsFallback($identity))->toBeFalse();
});

it('leaves the generic and variant Gemini 3.1 Flash Lite identities unpriced by the snapshot', function (string $model): void {
    expect(packagePricingSource()->find(new ModelIdentity('openrouter', $model)))->toBeNull();
})->with([
    'google/gemini-3.1-flash-lite',
    'google/gemini-3.1-flash-lite-preview',
    'google/gemini-3.1-flash-lite:batch',
    'google/gemini-3.1-flash-lite-image',
]);

it('keeps every fallback-blocked identity unpriced unless it is an allowlisted bound basis, and never aliased', function (): void {
    $snapshot = packagePricingSnapshot();
    $blocked = $snapshot['fallback_blocked'] ?? [];

    // Rule: a fallback-blocked identity is either unpriced (a generic identity
    // that cannot select a billing tier, or a configured-only/unavailable SKU)
    // or a deliberately bound basis named on this allowlist. The bounded
    // OpenRouter -272k bases (since 0.2.0), the -standard-max worst-case
    // routing bases and the Gemini 3.1 Pro -standard-short/-long bases are
    // priced and fallback-blocked so that only this reviewed snapshot or an
    // explicit configured override can price them. The overlap must equal
    // this list exactly, in fallback_blocked order, so any new
    // priced-and-blocked identity fails until it is added here on purpose.
    $boundBasesAllowlist = [
        'openrouter:google/gemini-3.8-flash-standard',
        'openrouter:google/gemini-4-argon-standard',
        'openrouter:google/gemini-4-neon-standard',
        'openrouter:openai/gpt-5.6-terra-272k',
        'openrouter:openai/gpt-6-luna-272k',
        'openrouter:google/gemini-3.1-flash-lite-standard-max',
        'openrouter:anthropic/claude-fable-5-standard-max',
        'openrouter:anthropic/claude-opus-5.5-standard-max',
        'openrouter:anthropic/claude-opus-5-standard-max',
        'openrouter:anthropic/claude-opus-4.8-standard-max',
        'openrouter:anthropic/claude-opus-4.7-standard-max',
        'openrouter:anthropic/claude-opus-4.6-standard-max',
        'openrouter:anthropic/claude-opus-4.5-standard-max',
        'openrouter:anthropic/claude-sonnet-5.5-standard-max',
        'openrouter:anthropic/claude-sonnet-5-standard-max',
        'openrouter:anthropic/claude-sonnet-4.6-standard-max',
        'openrouter:anthropic/claude-haiku-4.5-standard-max',
        'openrouter:anthropic/claude-haiku-5.5-standard-short-max',
        'openrouter:anthropic/claude-haiku-5.5-standard-long-max',
        'openrouter:google/gemini-3.6-flash-standard-max-2026',
        'openrouter:google/gemini-3.5-flash-lite-standard-max',
        'openrouter:google/gemini-3.1-pro-preview-standard-short',
        'openrouter:google/gemini-3.1-pro-preview-standard-long',
        'openrouter:google/gemini-3.1-pro-preview-customtools-standard-short',
        'openrouter:google/gemini-3.1-pro-preview-customtools-standard-long',
        'openrouter:openai/gpt-6.1-terra-standard-max-short',
        'openrouter:openai/gpt-6.1-terra-standard-max-long',
        'openrouter:openai/gpt-6.1-sol-standard-max-short',
        'openrouter:openai/gpt-6.1-sol-standard-max-long',
        'openrouter:openai/gpt-6.1-sol-pro-standard-max-short',
        'openrouter:openai/gpt-6.1-sol-pro-standard-max-long',
        'openrouter:openai/gpt-6-astra-standard-max-short',
        'openrouter:openai/gpt-6-astra-standard-max-long',
        'openrouter:openai/gpt-6-astra-pro-standard-max-short',
        'openrouter:openai/gpt-6-astra-pro-standard-max-long',
        'openrouter:openai/gpt-6-sol-standard-max-short',
        'openrouter:openai/gpt-6-sol-standard-max-long',
        'openrouter:openai/gpt-6-sol-pro-standard-max-short',
        'openrouter:openai/gpt-6-sol-pro-standard-max-long',
        'openrouter:openai/gpt-6-luna-standard-max-short',
        'openrouter:openai/gpt-6-luna-standard-max-long',
        'openrouter:openai/gpt-6-luna-pro-standard-max-short',
        'openrouter:openai/gpt-6-luna-pro-standard-max-long',
        'openrouter:openai/gpt-5.6-sol-standard-max-short',
        'openrouter:openai/gpt-5.6-sol-standard-max-long',
        'openrouter:openai/gpt-5.6-sol-pro-standard-max-short',
        'openrouter:openai/gpt-5.6-sol-pro-standard-max-long',
        'openrouter:openai/gpt-5.6-terra-standard-max-short',
        'openrouter:openai/gpt-5.6-terra-standard-max-long',
        'openrouter:openai/gpt-5.6-terra-pro-standard-max-short',
        'openrouter:openai/gpt-5.6-terra-pro-standard-max-long',
        'openrouter:openai/gpt-5.6-luna-standard-max-short',
        'openrouter:openai/gpt-5.6-luna-standard-max-long',
        'openrouter:openai/gpt-5.6-luna-pro-standard-max-short',
        'openrouter:openai/gpt-5.6-luna-pro-standard-max-long',
        'openrouter:openai/gpt-5.5-standard-max-short',
        'openrouter:openai/gpt-5.5-standard-max-long',
        'openrouter:openai/gpt-5.4-standard-max-short',
        'openrouter:openai/gpt-5.4-standard-max-long',
        'openrouter:openai/gpt-5.4-mini-standard-max',
        'openrouter:openai/gpt-4.1-standard-max',
        'openrouter:openai/gpt-4.1-mini-standard-max',
        'openrouter:openai/gpt-4o-mini-standard-max',
        'openrouter:deepseek/deepseek-v4.1-flash-standard-max',
        'openrouter:deepseek/deepseek-v4.1-flash-1017-standard-max',
        'openrouter:deepseek/deepseek-v4-pro-0813-standard-max',
        'openrouter:deepseek/deepseek-v4-pro-standard-max',
        'openrouter:deepseek/deepseek-v4-flash-standard-max',
        'openrouter:deepseek/deepseek-v4-flash-0731-standard-max',
        'openrouter:deepseek/deepseek-v3.2-standard-max',
        'openrouter:qwen/qwen3.7-plus-standard-max',
        'openrouter:qwen/qwen3.7-max-standard-max',
        'openrouter:qwen/qwen3.7-flash-standard-max',
        'openrouter:qwen/qwen3.8-2.4t-a95b-standard-max',
        'openrouter:qwen/qwen3.8-27b-standard-max',
        'openrouter:qwen/qwen3-coder-flash-standard-max',
        'openrouter:qwen/qwen3-coder-standard-max',
        'openrouter:qwen/qwen-plus-standard-max',
        'openrouter:moonshotai/kimi-k3-standard-max',
        'openrouter:moonshotai/kimi-k2.7-code-standard-max',
        'openrouter:moonshotai/kimi-k2.6-standard-max',
        'openrouter:z-ai/glm-5.3-standard-max',
        'openrouter:z-ai/glm-5.3-flash-standard-max',
        'openrouter:z-ai/glm-5.2-standard-max',
        'openrouter:z-ai/glm-5.1-standard-max',
        'openrouter:z-ai/glm-5-standard-max',
        'openrouter:z-ai/glm-4.7-standard-max',
        'openrouter:z-ai/glm-4.6-standard-max',
        'openrouter:z-ai/glm-4.5-air-standard-max',
        'openrouter:meta/muse-wonder-standard',
    ];

    expect($blocked)->not->toBeEmpty()
        ->and(array_values(array_intersect($blocked, array_keys($snapshot['prices']))))->toBe($boundBasesAllowlist);

    foreach ($snapshot['aliases'] ?? [] as $alias => $target) {
        expect(in_array($target, $blocked, true))->toBeFalse("Alias [{$alias}] targets the fallback-blocked identity [{$target}].");
    }
});

it('keeps unreviewed Jev versions and bare model names unpriced', function (string $model): void {
    expect(packagePricingSource()->find(new ModelIdentity('typesafe', $model)))->toBeNull();
})->with(['jev-1.14.0', 'jev-2.0.0', 'jev', 'jev-1.13']);

it('resolves an alias whose target is not priced to nothing instead of a guess', function (): void {
    $snapshot = packagePricingSnapshot();
    $snapshot['aliases'] = ['typesafe:jev-latest' => 'typesafe:jev-9.0.0'];

    expect((new PackagePricingSource($snapshot))->find(new ModelIdentity('typesafe', 'jev-latest')))->toBeNull();
});

/**
 * Read a snapshot basis as USD per million tokens, or USD per search for web_searches.
 *
 * @return array<string, BigDecimal>
 */
function basisPrices(string $key): array
{
    [$provider, $model] = explode(':', $key, 2);
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull("[{$key}] is not priced.");
    assert($definition !== null);

    $prices = [];
    foreach ($definition->rates as $unit => $rate) {
        $prices[$unit] = $rate->cost(BigDecimal::of($unit === 'web_searches' ? 1 : 1_000_000))->amount;
    }

    return $prices;
}

/** @param array<string, string|BigDecimal> $expected */
function expectBasisPrices(string $key, array $expected, string $reviewDate = '2026-10-10'): void
{
    $actual = basisPrices($key);
    $rates = packagePricingSnapshot()['prices'][$key]['rates'];

    expect(array_keys($actual))->toEqualCanonicalizing(array_keys($expected), "[{$key}] publishes other units.")
        ->and(packagePricingSnapshot()['prices'][$key]['notes'] ?? '')->toStartWith("Checked {$reviewDate}.")
        ->and(packagePricingSnapshot()['prices'][$key]['source'])->toStartWith('https://');

    foreach ($expected as $unit => $price) {
        expect($rates[$unit]['amount'])->toBeString()
            ->and($rates[$unit]['per'])->toBeString()
            ->and($actual[$unit]->isEqualTo($price))->toBeTrue("[{$key}] {$unit}: expected {$price}, got {$actual[$unit]}.");
    }
}

/**
 * Scale every token rate of a basis, keeping per-search prices as published.
 *
 * @return array<string, BigDecimal>
 */
function scaledTokenPrices(string $key, string $factor): array
{
    $prices = basisPrices($key);
    unset($prices['web_searches']);

    return array_map(static fn (BigDecimal $price): BigDecimal => $price->multipliedBy($factor), $prices);
}

it('prices each native Claude basis at its list rate with 1.25x and 2x TTL cache writes', function (string $key, string $input, string $output, string $cacheRead, string $reviewDate = '2026-10-10'): void {
    expectBasisPrices($key, [
        'input_tokens' => $input,
        'output_tokens' => $output,
        'cached_input_tokens' => $cacheRead,
        'cache_write_input_tokens_5m' => BigDecimal::of($input)->multipliedBy('1.25'),
        'cache_write_input_tokens_1h' => BigDecimal::of($input)->multipliedBy(2),
        'web_searches' => '0.01',
    ], $reviewDate);
})->with([
    ['anthropic:claude-fable-5-2-global', '8', '40', '0.2', '2026-11-28'],
    ['anthropic:claude-mythos-5-2-global', '8', '40', '0.2', '2026-11-28'],
    ['anthropic:claude-sonnet-4-5-20250929', '3', '15', '0.3', '2026-11-28'],
    ['anthropic:claude-fable-5-1-global', '10', '50', '0.25'],
    ['anthropic:claude-mythos-5-1-global', '10', '50', '0.25'],
    ['anthropic:claude-fable-5-global', '10', '50', '1'],
    ['anthropic:claude-mythos-5-global', '10', '50', '1'],
    ['anthropic:claude-opus-5-global-standard', '5', '25', '0.5'],
    ['anthropic:claude-opus-4-8-global-standard', '5', '25', '0.5'],
    ['anthropic:claude-opus-4-7-global', '5', '25', '0.5'],
    ['anthropic:claude-opus-4-6-global', '5', '25', '0.5'],
    ['anthropic:claude-opus-4-5-20251101', '5', '25', '0.5'],
    ['anthropic:claude-sonnet-5-global', '2', '10', '0.2'],
    ['anthropic:claude-sonnet-4-6-global', '3', '15', '0.3'],
    ['anthropic:claude-haiku-4-5-20251001', '1', '5', '0.1'],
]);

it('prices each OpenRouter Claude bound basis at 1.1x the global list rate', function (string $basis, string $native): void {
    expectBasisPrices($basis, [...scaledTokenPrices($native, '1.1'), 'web_searches' => '0.01']);

    expect(packagePricingSource()->allowsFallback(new ModelIdentity('openrouter', substr($basis, 11))))->toBeFalse();
})->with([
    ['openrouter:anthropic/claude-fable-5-standard-max', 'anthropic:claude-fable-5-global'],
    ['openrouter:anthropic/claude-opus-5.5-standard-max', 'anthropic:claude-opus-5-5-global-standard'],
    ['openrouter:anthropic/claude-opus-5-standard-max', 'anthropic:claude-opus-5-global-standard'],
    ['openrouter:anthropic/claude-opus-4.8-standard-max', 'anthropic:claude-opus-4-8-global-standard'],
    ['openrouter:anthropic/claude-opus-4.7-standard-max', 'anthropic:claude-opus-4-7-global'],
    ['openrouter:anthropic/claude-opus-4.6-standard-max', 'anthropic:claude-opus-4-6-global'],
    ['openrouter:anthropic/claude-opus-4.5-standard-max', 'anthropic:claude-opus-4-5-20251101'],
    ['openrouter:anthropic/claude-sonnet-5.5-standard-max', 'anthropic:claude-sonnet-5-5-global-standard'],
    ['openrouter:anthropic/claude-sonnet-5-standard-max', 'anthropic:claude-sonnet-5-global'],
    ['openrouter:anthropic/claude-sonnet-4.6-standard-max', 'anthropic:claude-sonnet-4-6-global'],
    ['openrouter:anthropic/claude-haiku-4.5-standard-max', 'anthropic:claude-haiku-4-5-20251001'],
    ['openrouter:anthropic/claude-haiku-5.5-standard-short-max', 'anthropic:claude-haiku-5-5-global-short'],
    ['openrouter:anthropic/claude-haiku-5.5-standard-long-max', 'anthropic:claude-haiku-5-5-global-long'],
]);

it('prices each native Gemini basis with its cache-read multiplier and per-query search only from Gemini 3', function (string $key, string $input, string $output, bool $search, string $cacheRead = '0.1', string $reviewDate = '2026-10-10'): void {
    $expected = [
        'input_tokens' => $input,
        'output_tokens' => $output,
        'cached_input_tokens' => BigDecimal::of($input)->multipliedBy($cacheRead),
    ];

    if ($search) {
        $expected['web_searches'] = '0.014';
    }

    expectBasisPrices($key, $expected, $reviewDate);
})->with([
    ['gemini:gemini-4-neon-standard', '3', '15', true, '0.05', '2026-11-28'],
    ['gemini:gemini-4-hydrogen-standard', '1.50', '7.50', true, '0.05', '2026-11-28'],
    ['gemini:gemini-3.8-flash-standard-2026', '0.75', '3.75', true],
    ['gemini:gemini-3.8-flash-standard-2027', '1.50', '7.50', true],
    ['gemini:gemini-3.6-flash-standard-2026', '0.75', '3.75', true],
    ['gemini:gemini-3.6-flash-standard-2027', '1.50', '7.50', true],
    ['gemini:gemini-3.5-flash-lite-standard', '0.30', '2.50', true],
    ['gemini:gemini-3.1-flash-lite-standard', '0.25', '1.50', true],
    ['gemini:gemini-3.1-pro-preview-standard-short', '2', '12', true],
    ['gemini:gemini-3.1-pro-preview-standard-long', '4', '18', true],
    ['gemini:gemini-3.1-pro-preview-customtools-standard-short', '2', '12', true],
    ['gemini:gemini-3.1-pro-preview-customtools-standard-long', '4', '18', true],
    ['gemini:gemini-3-flash-preview-standard', '0.50', '3', true],
    ['gemini:gemini-2.5-flash-standard', '0.30', '2.50', false, '0.1', '2026-11-28'],
    ['gemini:gemini-2.5-flash-lite-standard', '0.10', '0.40', false],
]);

it('prices 3.8 and 3.6 Flash from dated windows that double every token rate at 2027-01-01T00:00Z', function (string $model): void {
    $key = "gemini:{$model}-standard";
    $definition = packagePricingSource()->find(new ModelIdentity('gemini', "{$model}-standard"));
    expect($definition)->not->toBeNull();
    assert($definition !== null);
    $entry = packagePricingSnapshot()['prices'][$key];
    $expected = [
        [null, '2027-01-01T00:00:00+00:00', ['input_tokens' => '0.75', 'output_tokens' => '3.75', 'cached_input_tokens' => '0.075', 'web_searches' => '0.014']],
        ['2027-01-01T00:00:00+00:00', null, ['input_tokens' => '1.50', 'output_tokens' => '7.50', 'cached_input_tokens' => '0.15', 'web_searches' => '0.014']],
    ];

    expect($definition->rates)->toBe([])
        ->and($definition->rateWindows)->toHaveCount(2)
        ->and($entry['notes'] ?? '')->toStartWith('Checked 2026-10-11.');

    foreach ($expected as $index => [$from, $until, $amounts]) {
        $window = $definition->rateWindows[$index];

        expect($window->bounds())->toBe(['effective_from' => $from, 'effective_until' => $until])
            ->and(array_keys($window->rates))->toBe(array_keys($amounts));

        foreach ($amounts as $unit => $amount) {
            expect($entry['rate_windows'][$index]['rates'][$unit]['amount'])->toBe($amount)
                ->and($entry['rate_windows'][$index]['rates'][$unit]['per'])->toBeString()
                ->and($window->rates[$unit]->currency)->toBe('USD');
        }
    }

    // The windowed basis agrees with the dated bases it replaces.
    $usage = new Usage(['input_tokens' => 2_000_000, 'output_tokens' => 300_000, 'cached_input_tokens' => 50_000, 'web_searches' => 2]);
    $dated = static fn (string $year): string => (string) AiPricing::quote('gemini', "{$model}-standard-{$year}", $usage)->amount;
    $lastSecond = AiPricing::quote('gemini', "{$model}-standard", $usage, at: new DateTimeImmutable('2026-12-31T23:59:59Z'));
    $firstInstant = AiPricing::quote('gemini', "{$model}-standard", $usage, at: new DateTimeImmutable('2027-01-01T00:00:00Z'));
    $runAcrossNewYear = AiPricing::quote(
        'gemini',
        "{$model}-standard",
        $usage,
        at: new DateTimeImmutable('2026-12-31T23:00:00Z'),
        until: new DateTimeImmutable('2027-01-01T01:00:00Z'),
    );

    expect((string) $lastSecond->amount)->toBe('2.65675')
        ->and($dated('2026'))->toBe('2.65675')
        ->and((string) $firstInstant->amount)->toBe('5.2855')
        ->and($dated('2027'))->toBe('5.2855')
        ->and((string) $runAcrossNewYear->amount)->toBe('5.2855')
        ->and($runAcrossNewYear->completeness)->toBe(CostCompleteness::Complete)
        ->and($runAcrossNewYear->provenance?->toArray()['rate_windows'] ?? null)->toHaveCount(2)
        ->and($lastSecond->provenance?->toArray()['rate_windows'] ?? null)->toBe([['effective_from' => null, 'effective_until' => '2027-01-01T00:00:00+00:00']]);
})->with(['gemini-3.8-flash', 'gemini-3.6-flash']);

it('prices each OpenRouter Gemini bound basis from the direct rate and its routing uplift', function (string $basis, string $native, string $uplift, string $reviewDate = '2026-10-10'): void {
    expectBasisPrices($basis, [...scaledTokenPrices($native, $uplift), 'web_searches' => '0.014'], $reviewDate);
})->with([
    'Neon, global only' => ['openrouter:google/gemini-4-neon-standard', 'gemini:gemini-4-neon-standard', '1', '2026-11-28'],
    'regional Vertex 1.1x' => ['openrouter:google/gemini-3.6-flash-standard-max-2026', 'gemini:gemini-3.6-flash-standard-2026', '1.1'],
    'regional Vertex 1.1x lite' => ['openrouter:google/gemini-3.5-flash-lite-standard-max', 'gemini:gemini-3.5-flash-lite-standard', '1.1'],
    'global only, short' => ['openrouter:google/gemini-3.1-pro-preview-standard-short', 'gemini:gemini-3.1-pro-preview-standard-short', '1'],
    'global only, long' => ['openrouter:google/gemini-3.1-pro-preview-standard-long', 'gemini:gemini-3.1-pro-preview-standard-long', '1'],
    'customtools, short' => ['openrouter:google/gemini-3.1-pro-preview-customtools-standard-short', 'gemini:gemini-3.1-pro-preview-customtools-standard-short', '1'],
    'customtools, long' => ['openrouter:google/gemini-3.1-pro-preview-customtools-standard-long', 'gemini:gemini-3.1-pro-preview-customtools-standard-long', '1'],
]);

it('prices each native OpenAI basis from its input and output rates and published cache multipliers', function (string $key, string $input, string $output, ?string $cacheRead, ?string $cacheWrite, bool $search, string $reviewDate = '2026-10-10'): void {
    $expected = ['input_tokens' => $input, 'output_tokens' => $output];

    if ($cacheRead !== null) {
        $expected['cached_input_tokens'] = BigDecimal::of($input)->multipliedBy($cacheRead);
    }

    // GPT-5.6 and later bill cache writes at 1.25x input; earlier models have
    // no write surcharge, so a written token bills once at the input rate.
    if ($cacheWrite !== null) {
        $expected['cache_write_input_tokens'] = BigDecimal::of($input)->multipliedBy($cacheWrite);
    }

    if ($search) {
        $expected['web_searches'] = '0.01';
    }

    expectBasisPrices($key, $expected, $reviewDate);
})->with([
    ['openai:gpt-6.2-astra-standard-short', '8', '40', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6.2-astra-standard-long', '16', '60', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6.2-sol-standard-short', '2', '10', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6.2-sol-standard-long', '4', '15', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6.1-terra-standard-short', '1', '5', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6.1-terra-standard-long', '2', '7.50', '0.05', '1.25', true, '2026-11-28'],
    ['openai:gpt-6-astra-standard-short', '10', '50', '0.1', '1.25', true],
    ['openai:gpt-6-astra-standard-long', '20', '75', '0.1', '1.25', true],
    ['openai:gpt-6-sol-standard-short', '2', '10', '0.1', '1.25', true],
    ['openai:gpt-6-sol-standard-long', '4', '15', '0.1', '1.25', true],
    ['openai:gpt-5.6-terra-standard-short', '2', '12', '0.1', '1.25', true],
    ['openai:gpt-5.6-terra-standard-long', '4', '18', '0.1', '1.25', true],
    ['openai:gpt-5.6-luna-standard-short', '0.20', '1.20', '0.1', '1.25', true],
    ['openai:gpt-5.6-luna-standard-long', '0.40', '1.80', '0.1', '1.25', true],
    ['openai:gpt-5.5-standard-short', '5', '30', '0.1', '1', true],
    ['openai:gpt-5.5-standard-long', '10', '45', '0.1', '1', true],
    ['openai:gpt-5.5-pro-standard-short', '30', '180', null, null, true],
    ['openai:gpt-5.5-pro-standard-long', '60', '270', null, null, true],
    ['openai:gpt-5.4-standard-short', '2.50', '15', '0.1', '1', true],
    ['openai:gpt-5.4-standard-long', '5', '22.50', '0.1', '1', true],
    ['openai:gpt-5.4-pro-standard-short', '30', '180', null, null, true],
    ['openai:gpt-5.4-pro-standard-long', '60', '270', null, null, true],
    ['openai:gpt-5.4-mini-standard', '0.75', '4.50', '0.1', '1', true],
    ['openai:gpt-5.2-standard', '1.75', '14', '0.1', '1', true],
    ['openai:gpt-5.2-pro-standard', '21', '168', null, null, true],
    ['openai:gpt-5.4-nano-standard', '0.20', '1.25', '0.1', '1', true, '2026-11-28'],
    ['openai:gpt-5.1-standard', '1.25', '10', '0.1', '1', true, '2026-11-28'],
    ['openai:gpt-5-standard', '1.25', '10', '0.1', '1', true, '2026-11-28'],
    ['openai:gpt-5-mini-standard', '0.25', '2', '0.1', '1', true, '2026-11-28'],
    ['openai:gpt-5-nano-standard', '0.05', '0.40', '0.1', '1', true, '2026-11-28'],
    ['openai:gpt-5-pro-standard', '15', '120', null, null, true, '2026-11-28'],
    ['openai:o3-standard', '2', '8', '0.25', '1', true, '2026-11-28'],
    ['openai:o3-pro-standard', '20', '80', null, null, true, '2026-11-28'],
    ['openai:gpt-4.1-standard', '2', '8', '0.25', '1', false],
    ['openai:gpt-4.1-mini-standard', '0.40', '1.60', '0.25', '1', false],
    ['openai:gpt-4o-standard', '2.50', '10', '0.5', '1', false],
    ['openai:gpt-4o-mini-standard', '0.15', '0.60', '0.5', '1', false],
    ['openai:chat-latest-standard', '5', '30', '0.1', '1', false],
]);

it('prices each OpenRouter OpenAI bound basis at its routing uplift over the direct standard rate', function (string $basis, string $native, bool $cacheWrite, bool $search, string $uplift = '1.1', string $reviewDate = '2026-10-10'): void {
    $expected = scaledTokenPrices($native, $uplift);

    // OpenRouter bills pre-GPT-5.6 cache writes at no cost while OpenAI bills
    // them at the input rate, so those bases leave the write unpriced.
    if (! $cacheWrite) {
        unset($expected['cache_write_input_tokens']);
    }

    if ($search) {
        $expected['web_searches'] = '0.01';
    }

    expectBasisPrices($basis, $expected, $reviewDate);
})->with(function (): array {
    // GPT-6.1 Terra has no regional endpoint, so its worst case is the direct rate.
    $rows = [
        ['openrouter:openai/gpt-6.1-terra-standard-max-short', 'openai:gpt-6.1-terra-standard-short', true, true, '1', '2026-11-28'],
        ['openrouter:openai/gpt-6.1-terra-standard-max-long', 'openai:gpt-6.1-terra-standard-long', true, true, '1', '2026-11-28'],
    ];

    // GPT-5.6 Sol bases are date-windowed; see the promotional-expiry test.
    foreach (['gpt-6.1-sol', 'gpt-6-astra', 'gpt-6-sol', 'gpt-6-luna', 'gpt-5.6-terra', 'gpt-5.6-luna'] as $model) {
        foreach (['', '-pro'] as $variant) {
            foreach (['short', 'long'] as $tier) {
                $rows[] = ["openrouter:openai/{$model}{$variant}-standard-max-{$tier}", "openai:{$model}-standard-{$tier}", true, true];
            }
        }
    }

    foreach (['gpt-5.5', 'gpt-5.4'] as $model) {
        foreach (['short', 'long'] as $tier) {
            $rows[] = ["openrouter:openai/{$model}-standard-max-{$tier}", "openai:{$model}-standard-{$tier}", false, true];
        }
    }

    $rows[] = ['openrouter:openai/gpt-5.4-mini-standard-max', 'openai:gpt-5.4-mini-standard', false, true];
    $rows[] = ['openrouter:openai/gpt-4.1-standard-max', 'openai:gpt-4.1-standard', false, false];
    $rows[] = ['openrouter:openai/gpt-4.1-mini-standard-max', 'openai:gpt-4.1-mini-standard', false, false];
    $rows[] = ['openrouter:openai/gpt-4o-mini-standard-max', 'openai:gpt-4o-mini-standard', false, false];

    return $rows;
});

it('prices DeepSeek off-peak bases at half the peak rate', function (string $offPeak, string $peak): void {
    expectBasisPrices($offPeak, scaledTokenPrices($peak, '0.5'));
})->with([
    ['deepseek:deepseek-flash-off-peak', 'deepseek:deepseek-flash-peak'],
    ['deepseek:deepseek-v4-pro-off-peak', 'deepseek:deepseek-v4-pro-peak'],
]);

it('prices each direct DeepSeek, Z.ai and Kimi basis at its list rates', function (string $key, array $expected): void {
    expectBasisPrices($key, $expected);
})->with([
    ['deepseek:deepseek-flash-peak', ['input_tokens' => '0.3', 'cached_input_tokens' => '0.006', 'output_tokens' => '1.2']],
    ['zai:glm-5.3-flashx', ['input_tokens' => '0.37', 'cached_input_tokens' => '0.075', 'output_tokens' => '1.25']],
    ['zai:glm-5.2', ['input_tokens' => '1.4', 'cached_input_tokens' => '0.26', 'output_tokens' => '4.4']],
    ['zai:glm-5.1', ['input_tokens' => '1.4', 'cached_input_tokens' => '0.26', 'output_tokens' => '4.4']],
    ['zai:glm-5', ['input_tokens' => '1', 'cached_input_tokens' => '0.2', 'output_tokens' => '3.2']],
    ['zai:glm-4.7', ['input_tokens' => '0.6', 'cached_input_tokens' => '0.11', 'output_tokens' => '2.2']],
    ['zai:glm-4.6', ['input_tokens' => '0.6', 'cached_input_tokens' => '0.11', 'output_tokens' => '2.2']],
    ['zai:glm-4.5-air', ['input_tokens' => '0.2', 'cached_input_tokens' => '0.03', 'output_tokens' => '1.1']],
    ['moonshot:kimi-k3', ['input_tokens' => '3', 'cached_input_tokens' => '0.3', 'cache_write_input_tokens_5m' => '3', 'cache_write_input_tokens_1h' => '6', 'output_tokens' => '15']],
    ['moonshot:kimi-k2.7-code', ['input_tokens' => '0.95', 'cached_input_tokens' => '0.19', 'output_tokens' => '4']],
    ['moonshot:kimi-k2.7-code-highspeed', ['input_tokens' => '1.9', 'cached_input_tokens' => '0.38', 'output_tokens' => '8']],
    ['moonshot:kimi-k2.6', ['input_tokens' => '0.95', 'cached_input_tokens' => '0.16', 'output_tokens' => '4']],
]);

it('prices each Qwen basis with 20% implicit cache hits and 125% explicit cache creation', function (string $key, string $input, string $output): void {
    $expected = [
        'input_tokens' => $input,
        'output_tokens' => $output,
        'cache_write_input_tokens' => BigDecimal::of($input)->multipliedBy('1.25'),
    ];

    // Alibaba publishes the qwen3.8 cache-hit rate only in its console.
    if (! str_starts_with($key, 'dashscope:qwen3.8-')) {
        $expected['cached_input_tokens'] = BigDecimal::of($input)->multipliedBy('0.2');
    }

    expectBasisPrices($key, $expected);
})->with([
    ['dashscope:qwen3.8-max-intl', '2', '6'],
    ['dashscope:qwen3.8-flash-intl', '0.15', '0.47'],
    ['dashscope:qwen3.7-max-intl', '2.5', '7.5'],
    ['dashscope:qwen3.7-plus-intl-256k', '0.4', '1.6'],
    ['dashscope:qwen3.7-plus-intl-1m', '1.2', '4.8'],
    ['dashscope:qwen3.7-flash-intl-32k', '0.03', '0.13'],
    ['dashscope:qwen3.7-flash-intl-256k', '0.1', '0.4'],
    ['dashscope:qwen3.7-flash-intl-1m', '0.2', '0.8'],
    ['dashscope:qwen3-max-intl-32k', '1.2', '6'],
    ['dashscope:qwen3-max-intl-128k', '2.4', '12'],
    ['dashscope:qwen3-max-intl-256k', '3', '15'],
    ['dashscope:qwen-plus-intl-nonthinking-256k', '0.4', '1.2'],
    ['dashscope:qwen-plus-intl-thinking-256k', '0.4', '4'],
    ['dashscope:qwen-plus-intl-nonthinking-1m', '1.2', '3.6'],
    ['dashscope:qwen-plus-intl-thinking-1m', '1.2', '12'],
    ['dashscope:qwen-flash-intl-256k', '0.05', '0.4'],
    ['dashscope:qwen-flash-intl-1m', '0.25', '2'],
    ['dashscope:qwen3-coder-plus-intl-32k', '1', '5'],
    ['dashscope:qwen3-coder-plus-intl-128k', '1.8', '9'],
    ['dashscope:qwen3-coder-plus-intl-256k', '3', '15'],
    ['dashscope:qwen3-coder-plus-intl-1m', '6', '60'],
    ['dashscope:qwen3-coder-flash-intl-32k', '0.3', '1.5'],
    ['dashscope:qwen3-coder-flash-intl-128k', '0.5', '2.5'],
    ['dashscope:qwen3-coder-flash-intl-256k', '0.8', '4'],
    ['dashscope:qwen3-coder-flash-intl-1m', '1.6', '9.6'],
]);

it('prices each open-lab OpenRouter bound basis at its worst default-routed endpoint', function (string $model, string $input, string $cacheRead, ?string $cacheWrite, string $output, string $reviewDate = '2026-10-10'): void {
    $expected = ['input_tokens' => $input, 'cached_input_tokens' => $cacheRead, 'output_tokens' => $output];

    if ($cacheWrite !== null) {
        $expected['cache_write_input_tokens'] = $cacheWrite;
    }

    expectBasisPrices("openrouter:{$model}-standard-max", $expected, $reviewDate);

    expect(packagePricingSnapshot()['prices']["openrouter:{$model}-standard-max"]['notes'])->toContain('Worst-case default-routed endpoint, re-review on endpoint churn')
        ->and(packagePricingSource()->allowsFallback(new ModelIdentity('openrouter', $model)))->toBeFalse();
})->with([
    ['deepseek/deepseek-v4.1-flash', '0.45', '0.049', null, '1.8'],
    ['deepseek/deepseek-v4.1-flash-1017', '0.3', '0.008', null, '1.2', '2026-10-19'],
    ['deepseek/deepseek-v4-pro-0813', '1.65', '0.219', null, '5'],
    ['deepseek/deepseek-v4-pro', '1.91', '0.33', null, '10.5'],
    ['deepseek/deepseek-v4-flash', '0.44', '0.07', null, '1.536'],
    ['deepseek/deepseek-v4-flash-0731', '0.44', '0.07', null, '1.536'],
    ['deepseek/deepseek-v3.2', '3', '0.5', null, '4.5'],
    ['qwen/qwen3.7-plus', '0.96', '0.192', '1.2', '3.84'],
    ['qwen/qwen3.7-max', '2', '0.4', '1.84375', '6'],
    ['qwen/qwen3.7-flash', '0.23', '0.046', '0.25', '0.92'],
    ['qwen/qwen3.8-2.4t-a95b', '2', '0.25', '2.5', '6'],
    ['qwen/qwen3.8-27b', '0.99', '0.99', '0.53125', '4.7'],
    ['qwen/qwen3-coder-flash', '0.52', '0.104', '0.65', '2.6'],
    ['qwen/qwen3-coder', '0.35', '0.1', null, '1.8'],
    ['qwen/qwen-plus', '0.78', '0.156', '0.975', '2.34'],
    ['moonshotai/kimi-k3', '4.5', '1.2', '3.75', '22.5'],
    ['moonshotai/kimi-k2.7-code', '1.9', '0.38', null, '8'],
    ['moonshotai/kimi-k2.6', '1.09', '0.37', null, '4.6'],
    ['z-ai/glm-5.3', '1.54', '0.26', null, '6'],
    ['z-ai/glm-5.3-flash', '0.225', '0.099', null, '1.6'],
    ['z-ai/glm-5.2', '1.54', '0.26', null, '10'],
    ['z-ai/glm-5.1', '1.4014', '0.6', null, '4.4044'],
    ['z-ai/glm-5', '1', '0.2', null, '3.2'],
    ['z-ai/glm-4.7', '0.7', '0.11', null, '2.5'],
    ['z-ai/glm-4.6', '0.6', '0.11', null, '2.2'],
    ['z-ai/glm-4.5-air', '0.2', '0.03', null, '1.1'],
]);

it('quotes DeepSeek V4.1 Flash 1017 with reviewed provenance without hiding unpriced cache writes or tools', function (): void {
    config()->set('ai-pricing.offline', true);
    $model = 'deepseek/deepseek-v4.1-flash-1017-standard-max';
    $usage = ['input_tokens' => 1_000_000, 'cached_input_tokens' => 200_000, 'output_tokens' => 100_000];
    $quote = AiPricing::quote('openrouter', $model, new Usage($usage));
    $partial = AiPricing::quote('openrouter', $model, new Usage([
        ...$usage, 'cache_write_input_tokens' => 1_000, 'openrouter_web_searches' => 1,
    ]));

    // 1M x 0.3/M + 200,000 x 0.008/M + 100,000 x 1.2/M = 0.4216.
    expect($quote->amount?->isEqualTo('0.4216'))->toBeTrue()
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->source)->toBe(PricingSource::ProviderNative)
        ->and($quote->provenance?->reference)->toBe('https://openrouter.ai/api/v1/models/deepseek/deepseek-v4.1-flash-1017/endpoints')
        ->and($partial->amount?->isEqualTo('0.4216'))->toBeTrue()
        ->and($partial->completeness)->toBe(CostCompleteness::Partial)
        ->and($partial->missingUnits)->toEqualCanonicalizing(['cache_write_input_tokens', 'openrouter_web_searches']);
});

it('quotes one model per new family against a hand-calculated total', function (string $provider, string $model, array $usage, string $expected, ?string $at = null): void {
    $quote = AiPricing::quote($provider, $model, new Usage($usage), at: $at === null ? null : new DateTimeImmutable($at));

    expect($quote->amount?->isEqualTo($expected))->toBeTrue("Expected {$expected}, got {$quote->amount}.")
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->source)->toBe(PricingSource::ProviderNative);
})->with([
    // 1,000 x (10 + 50 + 0.25 + 12.50 + 20)/M + 2 x 0.01 = 0.09275 + 0.02.
    'Claude Fable 5.1, every unit' => ['anthropic', 'claude-fable-5-1-global', [
        'input_tokens' => 1_000, 'output_tokens' => 1_000, 'cached_input_tokens' => 1_000,
        'cache_write_input_tokens_5m' => 1_000, 'cache_write_input_tokens_1h' => 1_000, 'web_searches' => 2,
    ], '0.11275'],
    // Alias to claude-haiku-4-5-20251001: 1M x 1/M + 1M x 5/M.
    'Claude Haiku 4.5 alias' => ['anthropic', 'claude-haiku-4-5', ['input_tokens' => 1_000_000, 'output_tokens' => 1_000_000], '6'],
    // 300,000 x 4/M + 10,000 x 0.40/M + 1,000 x 18/M + 2 x 0.014 = 1.2 + 0.004 + 0.018 + 0.028.
    'Gemini 3.1 Pro long prompt' => ['gemini', 'gemini-3.1-pro-preview-standard-long', [
        'input_tokens' => 300_000, 'cached_input_tokens' => 10_000, 'output_tokens' => 1_000, 'web_searches' => 2,
    ], '1.25'],
    // 400,000 x 8/M + 100,000 x 0.80/M + 50,000 x 10/M + 20,000 x 30/M + 3 x 0.01 = 3.2 + 0.08 + 0.5 + 0.6 + 0.03.
    'GPT-5.6 Sol long prompt' => ['openai', 'gpt-5.6-sol-standard-long', [
        'input_tokens' => 400_000, 'cached_input_tokens' => 100_000, 'cache_write_input_tokens' => 50_000,
        'output_tokens' => 20_000, 'web_searches' => 3,
    ], '4.41', '2026-11-28T00:00:00Z'],
    // Alias to claude-sonnet-4-5-20250929: 1M x 3/M + 100,000 x 0.30/M + 100,000 x 15/M = 3 + 0.03 + 1.5.
    'Claude Sonnet 4.5 alias' => ['anthropic', 'claude-sonnet-4-5', ['input_tokens' => 1_000_000, 'cached_input_tokens' => 100_000, 'output_tokens' => 100_000], '4.53'],
    // 300,000 x 16/M + 10,000 x 0.80/M + 1,000 x 60/M + 2 x 0.01 = 4.8 + 0.008 + 0.06 + 0.02.
    'GPT-6.2 Astra long prompt' => ['openai', 'gpt-6.2-astra-standard-long', [
        'input_tokens' => 300_000, 'cached_input_tokens' => 10_000, 'output_tokens' => 1_000, 'web_searches' => 2,
    ], '4.888'],
    // 1M x 1.65/M + 200,000 x 0.219/M + 100,000 x 5/M = 1.65 + 0.0438 + 0.5.
    'DeepSeek V4 Pro on OpenRouter' => ['openrouter', 'deepseek/deepseek-v4-pro-0813-standard-max', [
        'input_tokens' => 1_000_000, 'cached_input_tokens' => 200_000, 'output_tokens' => 100_000,
    ], '2.1938'],
    // 500,000 x 1.2/M + 100,000 x 0.24/M + 20,000 x 1.5/M + 10,000 x 4.8/M = 0.6 + 0.024 + 0.03 + 0.048.
    'Qwen 3.7 Plus 1M tier' => ['dashscope', 'qwen3.7-plus-intl-1m', [
        'input_tokens' => 500_000, 'cached_input_tokens' => 100_000, 'cache_write_input_tokens' => 20_000, 'output_tokens' => 10_000,
    ], '0.702'],
    // 1M x 1.4/M + 1M x 0.26/M + 1M x 4.4/M.
    'GLM 5.2 direct' => ['zai', 'glm-5.2', ['input_tokens' => 1_000_000, 'cached_input_tokens' => 1_000_000, 'output_tokens' => 1_000_000], '6.06'],
    // 1M x 3/M + 100,000 x 6/M + 100,000 x 15/M = 3 + 0.6 + 1.5.
    'Kimi K3 1-hour cache write' => ['moonshot', 'kimi-k3', ['input_tokens' => 1_000_000, 'cache_write_input_tokens_1h' => 100_000, 'output_tokens' => 100_000], '5.1'],
]);

it('quotes every Parallel processor and Valyu DeepResearch mode per run', function (string $key, array $usage, string $expected): void {
    [$provider, $model] = explode(':', $key, 2);
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);

    $quote = (new CostCalculator)->calculate(new Usage($usage), $definition);

    expect($quote->cost?->amount->isEqualTo($expected))->toBeTrue()
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and(packagePricingSnapshot()['prices'][$key]['notes'] ?? '')->toStartWith('Checked 2026-10-11.');
})->with([
    // One successful run at the documented USD per 1,000 runs.
    'Parallel lite' => ['parallel:research-lite', ['processor_requests' => 1], '0.005'],
    'Parallel base' => ['parallel:research-base', ['processor_requests' => 1], '0.01'],
    'Parallel core' => ['parallel:research-core', ['processor_requests' => 1], '0.025'],
    'Parallel core2x' => ['parallel:research-core2x', ['processor_requests' => 1], '0.05'],
    'Parallel ultra' => ['parallel:research-ultra', ['processor_requests' => 1], '0.3'],
    'Parallel ultra2x' => ['parallel:research-ultra2x', ['processor_requests' => 1], '0.6'],
    'Parallel ultra4x' => ['parallel:research-ultra4x', ['processor_requests' => 1], '1.2'],
    'Parallel ultra8x' => ['parallel:research-ultra8x', ['processor_requests' => 1], '2.4'],
    'Valyu fast' => ['valyu:research-fast', ['research_requests' => 1], '0.1'],
    // 2.50 task + 3 x 0.05 screenshots + 1 x 0.10 code run + 2 x 0.10 extra deliverables = 2.95.
    'Valyu heavy with tools' => ['valyu:research-heavy', ['research_requests' => 1, 'screenshot_urls' => 3, 'code_executions' => 1, 'additional_deliverables' => 2], '2.95'],
    'Valyu max' => ['valyu:research-max', ['research_requests' => 1], '15'],
]);

it('prices SpecStream searches above 10 results per started block of 10', function (string $sku, array $usage, string $expected): void {
    $definition = packagePricingSource()->find(new ModelIdentity('specstream', $sku));
    expect($definition)->not->toBeNull();
    assert($definition !== null);

    $quote = (new CostCalculator)->calculate(new Usage($usage), $definition);

    expect($quote->cost?->amount->isEqualTo($expected))->toBeTrue()
        ->and($quote->completeness)->toBe(CostCompleteness::Complete);
})->with([
    // SpecStream's own worked example: 100 fast results = USD 0.001 + 9 blocks x 0.0012 = 0.0118.
    'fast, 100 results' => ['search-fast', ['requests' => 1, 'additional_result_blocks' => 9], '0.0118'],
    // num 11 starts one block on the default tier: 0.005 + 0.006.
    'default, 11 results' => ['search', ['requests' => 1, 'additional_result_blocks' => 1], '0.011'],
    'standard report' => ['research-standard', ['research_requests' => 1], '0.3'],
]);

it('prices Parallel Decisions per request, not per question or token', function (): void {
    $definition = packagePricingSource()->find(new ModelIdentity('parallel', 'decisions-fast'));
    expect($definition)->not->toBeNull();
    assert($definition !== null);
    $calculator = new CostCalculator;

    // USD 1 per 1,000 requests; one request may carry up to 100 questions.
    $one = $calculator->calculate(new Usage(['requests' => 1]), $definition);
    $many = $calculator->calculate(new Usage(['requests' => 250]), $definition);
    // Parallel publishes no token rate, so reported tokens stay unpriced instead of free.
    $tokens = $calculator->calculate(new Usage(['requests' => 1, 'input_tokens' => 4212]), $definition);

    expect($one->cost?->amount->isEqualTo('0.001'))->toBeTrue()
        ->and($one->completeness)->toBe(CostCompleteness::Complete)
        ->and($many->cost?->amount->isEqualTo('0.25'))->toBeTrue()
        ->and($tokens->completeness)->not->toBe(CostCompleteness::Complete)
        ->and(packagePricingSnapshot()['prices']['parallel:decisions-fast']['notes'])->toStartWith('Checked 2026-10-30.');
});

it('prices Gemini 4 Argon and Carbon from dated windows that double every token rate at 2026-12-01T00:00Z', function (string $model, string $reviewDate): void {
    $key = "gemini:{$model}";
    $definition = packagePricingSource()->find(new ModelIdentity('gemini', $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);
    $entry = packagePricingSnapshot()['prices'][$key];
    $expected = [
        [null, '2026-12-01T00:00:00+00:00', ['input_tokens' => '2', 'output_tokens' => '10', 'cached_input_tokens' => '0.10', 'web_searches' => '0.014']],
        ['2026-12-01T00:00:00+00:00', null, ['input_tokens' => '4', 'output_tokens' => '20', 'cached_input_tokens' => '0.20', 'web_searches' => '0.014']],
    ];

    expect($definition->rates)->toBe([])
        ->and($definition->rateWindows)->toHaveCount(2)
        ->and($entry['source'])->toBe('https://ai.google.dev/gemini-api/docs/pricing')
        ->and($entry['notes'] ?? '')->toStartWith("Checked {$reviewDate}.");

    foreach ($expected as $index => [$from, $until, $amounts]) {
        $window = $definition->rateWindows[$index];

        expect($window->bounds())->toBe(['effective_from' => $from, 'effective_until' => $until])
            ->and(array_keys($window->rates))->toBe(array_keys($amounts));

        foreach ($amounts as $unit => $amount) {
            expect($entry['rate_windows'][$index]['rates'][$unit]['amount'])->toBe($amount)
                ->and($entry['rate_windows'][$index]['rates'][$unit]['per'])->toBeString()
                ->and($window->rates[$unit]->currency)->toBe('USD');
        }
    }

    // 2M x 2/M + 300,000 x 10/M + 50,000 x 0.10/M + 2 x 0.014 = 7.033, doubled tokens = 14.038.
    $usage = new Usage(['input_tokens' => 2_000_000, 'output_tokens' => 300_000, 'cached_input_tokens' => 50_000, 'web_searches' => 2]);
    $lastSecond = AiPricing::quote('gemini', $model, $usage, at: new DateTimeImmutable('2026-11-30T23:59:59Z'));
    $firstInstant = AiPricing::quote('gemini', $model, $usage, at: new DateTimeImmutable('2026-12-01T00:00:00Z'));
    $runAcrossBoundary = AiPricing::quote('gemini', $model, $usage, at: new DateTimeImmutable('2026-11-30T23:00:00Z'), until: new DateTimeImmutable('2026-12-01T01:00:00Z'));
    $cacheWrite = AiPricing::quote('gemini', $model, new Usage([...$usage->toArray(), 'cache_write_input_tokens' => 1000]), at: new DateTimeImmutable('2026-10-14T00:00:00Z'));

    expect((string) $lastSecond->amount)->toBe('7.033')
        ->and($lastSecond->completeness)->toBe(CostCompleteness::Complete)
        ->and((string) $firstInstant->amount)->toBe('14.038')
        ->and((string) $runAcrossBoundary->amount)->toBe('14.038')
        ->and($runAcrossBoundary->completeness)->toBe(CostCompleteness::Complete)
        ->and($runAcrossBoundary->provenance?->toArray()['rate_windows'] ?? null)->toHaveCount(2)
        ->and($cacheWrite->completeness)->toBe(CostCompleteness::Partial)
        ->and($cacheWrite->missingUnits)->toBe(['cache_write_input_tokens']);
})->with([
    'Argon' => ['gemini-4-argon-standard', '2026-10-14'],
    'Carbon' => ['gemini-4-carbon-standard', '2026-11-28'],
]);

it('expires the reviewed OpenRouter Gemini 4 Argon basis when Google doubles its rates', function (): void {
    $usage = new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'output_tokens' => 4000, 'web_searches' => 1]);
    $model = 'google/gemini-4-argon-standard';
    $resolver = app(ResponseCostResolver::class);
    $before = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2026-11-30T23:59:59Z'));
    $after = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2026-12-01T00:00:00Z'));
    $crossing = $resolver->quote('openrouter', $model, $usage, at: new DateTimeImmutable('2026-11-30T23:59:59Z'), until: new DateTimeImmutable('2026-12-01T00:00:01Z'));
    $cacheWrite = $resolver->quote('openrouter', $model, new Usage([...$usage->toArray(), 'cache_write_input_tokens' => 1000]), at: new DateTimeImmutable('2026-10-14T00:00:00Z'));

    // 2,000 x 2/M + 3,000 x 0.10/M + 4,000 x 10/M + 1 x 0.014 = 0.0583.
    expect((string) $before->amount)->toBe('0.0583')
        ->and($before->completeness)->toBe(CostCompleteness::Complete)
        ->and(packagePricingSnapshot()['prices']['openrouter:'.$model]['notes'] ?? '')->toStartWith('Checked 2026-10-14.')
        ->and($after->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($crossing->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($cacheWrite->completeness)->toBe(CostCompleteness::Partial)
        ->and($cacheWrite->missingUnits)->toBe(['cache_write_input_tokens']);
});

it('expires the reviewed GPT-5.6 Sol promotional bases when OpenAI ends the promotion', function (string $provider, string $model, string $expected): void {
    $usage = new Usage(['input_tokens' => 2000, 'cached_input_tokens' => 3000, 'cache_write_input_tokens' => 1000, 'output_tokens' => 4000, 'web_searches' => 1]);
    $resolver = app(ResponseCostResolver::class);
    $definition = packagePricingSource()->find(new ModelIdentity($provider, $model));
    $before = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2026-11-30T23:59:59Z'));
    $after = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2026-12-01T00:00:00Z'));
    $crossing = $resolver->quote($provider, $model, $usage, at: new DateTimeImmutable('2026-11-30T23:59:59Z'), until: new DateTimeImmutable('2026-12-01T00:00:01Z'));

    expect($definition?->rates)->toBe([])
        ->and($definition?->rateWindows)->toHaveCount(1)
        ->and($definition?->rateWindows[0]->bounds())->toBe(['effective_from' => null, 'effective_until' => '2026-12-01T00:00:00+00:00'])
        ->and((string) $before->amount)->toBe($expected)
        ->and($before->completeness)->toBe(CostCompleteness::Complete)
        ->and($after->completeness)->toBe(CostCompleteness::Unavailable)
        ->and($crossing->completeness)->toBe(CostCompleteness::Unavailable);
})->with([
    // 2,000 x 4/M + 3,000 x 0.40/M + 1,000 x 5/M + 4,000 x 20/M + 1 x 0.01 = 0.008 + 0.0012 + 0.005 + 0.08 + 0.01.
    'direct short' => ['openai', 'gpt-5.6-sol-standard-short', '0.1042'],
    // 2,000 x 8/M + 3,000 x 0.80/M + 1,000 x 10/M + 4,000 x 30/M + 1 x 0.01.
    'direct long' => ['openai', 'gpt-5.6-sol-standard-long', '0.1584'],
    // 2,000 x 4.4/M + 3,000 x 0.44/M + 1,000 x 5.5/M + 4,000 x 22/M + 1 x 0.01.
    'OpenRouter short' => ['openrouter', 'openai/gpt-5.6-sol-standard-max-short', '0.11362'],
    'OpenRouter long' => ['openrouter', 'openai/gpt-5.6-sol-standard-max-long', '0.17324'],
    'OpenRouter Pro short' => ['openrouter', 'openai/gpt-5.6-sol-pro-standard-max-short', '0.11362'],
    'OpenRouter Pro long' => ['openrouter', 'openai/gpt-5.6-sol-pro-standard-max-long', '0.17324'],
]);

it('prices Gemini 2.5 Pro at its own rates until Google routes it to 3.8 Flash, then at 3.8 Flash rates for both tiers', function (string $tier, array $before): void {
    $model = "gemini-2.5-pro-standard-{$tier}";
    $definition = packagePricingSource()->find(new ModelIdentity('gemini', $model));
    expect($definition)->not->toBeNull();
    assert($definition !== null);
    $entry = packagePricingSnapshot()['prices']["gemini:{$model}"];
    $expected = [
        [null, '2026-12-01T00:00:00+00:00', $before],
        ['2026-12-01T00:00:00+00:00', '2027-01-01T00:00:00+00:00', ['input_tokens' => '0.75', 'output_tokens' => '3.75', 'cached_input_tokens' => '0.075']],
        ['2027-01-01T00:00:00+00:00', null, ['input_tokens' => '1.50', 'output_tokens' => '7.50', 'cached_input_tokens' => '0.15']],
    ];

    expect($definition->rates)->toBe([])
        ->and($definition->rateWindows)->toHaveCount(3)
        ->and($entry['notes'] ?? '')->toStartWith('Checked 2026-11-28.')
        ->and($entry['notes'] ?? '')->toContain('routes to Gemini 3.8 Flash');

    foreach ($expected as $index => [$from, $until, $amounts]) {
        $window = $definition->rateWindows[$index];

        expect($window->bounds())->toBe(['effective_from' => $from, 'effective_until' => $until])
            ->and(array_keys($window->rates))->toBe(array_keys($amounts));

        foreach ($amounts as $unit => $amount) {
            expect($entry['rate_windows'][$index]['rates'][$unit]['amount'])->toBe($amount)
                ->and($entry['rate_windows'][$index]['rates'][$unit]['per'])->toBeString()
                ->and($window->rates[$unit]->currency)->toBe('USD');
        }
    }

    // 1M input + 100,000 output + 100,000 cached at each window's rates.
    $usage = new Usage(['input_tokens' => 1_000_000, 'output_tokens' => 100_000, 'cached_input_tokens' => 100_000]);
    $at = static fn (string $instant): string => (string) AiPricing::quote('gemini', $model, $usage, at: new DateTimeImmutable($instant))->amount;
    $search = AiPricing::quote('gemini', $model, new Usage([...$usage->toArray(), 'web_searches' => 1]), at: new DateTimeImmutable('2026-12-15T00:00:00Z'));

    expect($at('2026-11-30T23:59:59Z'))->toBe($tier === 'short' ? '2.2625' : '4.025')
        ->and($at('2026-12-01T00:00:00Z'))->toBe('1.1325')
        ->and($at('2027-01-01T00:00:00Z'))->toBe('2.265')
        ->and($search->completeness)->toBe(CostCompleteness::Partial)
        ->and($search->missingUnits)->toBe(['web_searches']);
})->with([
    'short' => ['short', ['input_tokens' => '1.25', 'output_tokens' => '10', 'cached_input_tokens' => '0.125']],
    'long' => ['long', ['input_tokens' => '2.50', 'output_tokens' => '15', 'cached_input_tokens' => '0.25']],
]);

it('prices Muse Wonder on Meta Model API and its only OpenRouter endpoint at the same list rates', function (string $provider, string $model, string $source): void {
    $expected = ['input_tokens' => '4', 'cached_input_tokens' => '0.20', 'output_tokens' => '20', 'web_searches' => '0.0025'];
    $entry = packagePricingSnapshot()['prices']["{$provider}:{$model}"];

    expect(array_keys($entry['rates']))->toBe(array_keys($expected))
        ->and($entry['source'])->toBe($source)
        ->and($entry['notes'] ?? '')->toStartWith('Checked 2026-10-14.');

    foreach ($expected as $unit => $amount) {
        expect($entry['rates'][$unit]['amount'])->toBe($amount)
            ->and($entry['rates'][$unit]['per'])->toBeString();
    }

    // 2M x 4/M + 50,000 x 0.20/M + 300,000 x 20/M + 2 x 0.0025 = 14.015. Reasoning is a
    // subset of output billed at the output rate, so reporting it changes nothing.
    $usage = new Usage(['input_tokens' => 2_000_000, 'cached_input_tokens' => 50_000, 'output_tokens' => 300_000, 'reasoning_tokens' => 120_000, 'web_searches' => 2]);
    $quote = AiPricing::quote($provider, $model, $usage);
    $cacheWrite = AiPricing::quote($provider, $model, new Usage([...$usage->toArray(), 'cache_write_input_tokens' => 1000]));

    expect((string) $quote->amount)->toBe('14.015')
        ->and($quote->completeness)->toBe(CostCompleteness::Complete)
        ->and($quote->source)->toBe(PricingSource::ProviderNative)
        ->and($cacheWrite->completeness)->toBe(CostCompleteness::Partial)
        ->and($cacheWrite->missingUnits)->toBe(['cache_write_input_tokens']);
})->with([
    'Meta Model API' => ['meta', 'muse-wonder-1.0', 'https://dev.meta.ai/docs/pricing-rate-limits'],
    'OpenRouter bound basis' => ['openrouter', 'meta/muse-wonder-standard', 'https://openrouter.ai/api/v1/models/meta/muse-wonder-20261012/endpoints'],
]);
