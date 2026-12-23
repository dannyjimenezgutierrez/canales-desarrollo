<?php

namespace Tests\Unit;

use App\Services\Auth\MfaService;
use App\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MfaRecoveryTest extends TestCase
{
    public function test_phrases_match_ignoring_case_accents_and_punctuation()
    {
        $mfa = new MfaService();
        $words = ['rio', 'mesa', 'norte', 'casa', 'loma', 'puente'];
        $user = new User();
        $user->mfa_recovery_codes = encrypt(json_encode([
            'v' => 2,
            'hash' => Hash::make(implode(' ', $words)),
        ]));

        $this->assertTrue($mfa->recoveryMatches($user, 'RÍO, mesa  norte casa loma puente'));
        $this->assertFalse($mfa->recoveryMatches($user, 'mesa rio norte casa loma puente'));

        $generated = $mfa->generateRecoveryPhrases();
        $this->assertCount(6, $generated['words']);
        $this->assertCount(6, array_unique($generated['words']));

        $method = new \ReflectionMethod(MfaService::class, 'wordList');
        $method->setAccessible(true);
        $list = $method->invoke($mfa);
        $this->assertGreaterThanOrEqual(64, count($list));
        $this->assertCount(count($list), array_unique($list));
    }

    public function test_a_legacy_code_still_matches_at_the_desk_and_a_phrase_does_not_log_in()
    {
        $mfa = new MfaService();
        $user = new User();
        $user->mfa_recovery_codes = encrypt(json_encode([
            Hash::make('AB3K9PQ2'),
        ]));

        $this->assertTrue($mfa->recoveryMatches($user, 'ab3k-9pq2'));
        $this->assertFalse($mfa->recoveryMatches($user, 'mesa norte rio casa loma puente'));
        $this->assertFalse(method_exists($mfa, 'consumeRecoveryCode'));
    }
}
