<?php
/**
 * Voices and tones for Mr. GEE (dataJs/sl/voice.js, ajax/sl/voice_ajax.php, AI centre › Settings & voice).
 *
 * A voice is a preset: the natural (OpenAI) voice it uses, the accent it speaks with, and the gender the
 * browser's own voices are matched on when no natural voice is set up. A tone shapes how it speaks
 * (instructions for the natural voice; rate and pitch for the browser's voice). The site default is
 * saved in the AI settings (voice_name, voice_tone); each person can choose their own in any chat
 * (kept in their browser).
 */

if (!function_exists('sl_voicePresets')) {
    /** id => label, hint, natural voice, gender (f/m/n), accent ('gh' or '') */
    function sl_voicePresets(): array
    {
        return [
            'gh_woman' => ['label' => 'Ghanaian woman', 'hint' => 'Warm, Accra accent',     'voice' => 'coral',   'gender' => 'f', 'accent' => 'gh'],
            'gh_man'   => ['label' => 'Ghanaian man',   'hint' => 'Friendly, Accra accent', 'voice' => 'ash',     'gender' => 'm', 'accent' => 'gh'],
            'onyx'     => ['label' => 'Onyx',    'hint' => 'Deep, calm',   'voice' => 'onyx',    'gender' => 'm', 'accent' => ''],
            'ash'      => ['label' => 'Ash',     'hint' => 'Warm',         'voice' => 'ash',     'gender' => 'm', 'accent' => ''],
            'echo'     => ['label' => 'Echo',    'hint' => 'Clear',        'voice' => 'echo',    'gender' => 'm', 'accent' => ''],
            'verse'    => ['label' => 'Verse',   'hint' => 'Lively',       'voice' => 'verse',   'gender' => 'm', 'accent' => ''],
            'ballad'   => ['label' => 'Ballad',  'hint' => 'Expressive',   'voice' => 'ballad',  'gender' => 'm', 'accent' => ''],
            'fable'    => ['label' => 'Fable',   'hint' => 'Storyteller',  'voice' => 'fable',   'gender' => 'm', 'accent' => ''],
            'coral'    => ['label' => 'Coral',   'hint' => 'Bright',       'voice' => 'coral',   'gender' => 'f', 'accent' => ''],
            'nova'     => ['label' => 'Nova',    'hint' => 'Friendly',     'voice' => 'nova',    'gender' => 'f', 'accent' => ''],
            'shimmer'  => ['label' => 'Shimmer', 'hint' => 'Soft',         'voice' => 'shimmer', 'gender' => 'f', 'accent' => ''],
            'sage'     => ['label' => 'Sage',    'hint' => 'Gentle',       'voice' => 'sage',    'gender' => 'f', 'accent' => ''],
            'alloy'    => ['label' => 'Alloy',   'hint' => 'Neutral',      'voice' => 'alloy',   'gender' => 'n', 'accent' => ''],
        ];
    }

    /** id => label, hint, instructions (natural voice), rate and pitch (browser voice) */
    function sl_voiceTones(): array
    {
        return [
            'warm'         => ['label' => 'Warm',         'hint' => 'Kind and caring',     'rate' => 1.0,  'pitch' => 1.0,
                'say' => 'Sound warm, kind and caring, like a trusted colleague who is glad to help.'],
            'professional' => ['label' => 'Professional', 'hint' => 'Clear and composed',  'rate' => 1.0,  'pitch' => 0.95,
                'say' => 'Sound professional, composed and precise, like an experienced operations manager briefing a client.'],
            'cheerful'     => ['label' => 'Cheerful',     'hint' => 'Bright and upbeat',   'rate' => 1.06, 'pitch' => 1.1,
                'say' => 'Sound cheerful, bright and upbeat, with a smile in your voice.'],
            'calm'         => ['label' => 'Calm',         'hint' => 'Slow and reassuring', 'rate' => 0.93, 'pitch' => 0.95,
                'say' => 'Sound calm, gentle and reassuring, unhurried, as if settling a worried customer.'],
            'energetic'    => ['label' => 'Energetic',    'hint' => 'Quick and lively',    'rate' => 1.12, 'pitch' => 1.06,
                'say' => 'Sound energetic and lively, quick but always clear.'],
        ];
    }

    /** slower / normal / faster */
    function sl_voiceSpeeds(): array
    {
        return ['slow' => ['label' => 'Slower', 'rate' => 0.88, 'say' => 'Speak a little slower than usual.'],
                'normal' => ['label' => 'Normal', 'rate' => 1.0, 'say' => 'Speak at a relaxed, natural pace.'],
                'fast' => ['label' => 'Faster', 'rate' => 1.15, 'say' => 'Speak a little faster than usual.']];
    }

    /** The speaking instructions sent with the natural voice. */
    function sl_voiceInstructions(string $preset, string $tone, string $speed): string
    {
        $p = sl_voicePresets()[$preset] ?? sl_voicePresets()['gh_man'];
        $t = sl_voiceTones()[$tone] ?? sl_voiceTones()['warm'];
        $s = sl_voiceSpeeds()[$speed] ?? sl_voiceSpeeds()['normal'];
        $who = 'You are the voice of the customer care and operations assistant of a shipping company in Ghana.';
        if ($p['accent'] === 'gh') {
            $person = $p['gender'] === 'f' ? 'an educated professional Ghanaian woman from Accra' : 'an educated professional Ghanaian man from Accra';
            $who .= ' Speak English with a natural Ghanaian accent, rhythm and intonation, the way ' . $person . ' speaks.'
                . ' Pronounce Ghanaian names and places (Accra, Kumasi, Tema, Takoradi, Kotoka, Kwame, Ama, Kofi, Abena) and the word cedis the Ghanaian way.'
                . ' Keep the accent natural and respectful, never exaggerated.';
        }
        return $who . ' ' . $t['say'] . ' ' . $s['say'] . ' Read figures, dates and tracking numbers clearly.';
    }

    /** What the browser needs (labels and matching hints, no instructions). */
    function sl_voiceClientConfig(): array
    {
        $out = ['presets' => [], 'tones' => [], 'speeds' => []];
        foreach (sl_voicePresets() as $id => $p) {
            $out['presets'][] = ['id' => $id, 'label' => $p['label'], 'hint' => $p['hint'], 'gender' => $p['gender'], 'accent' => $p['accent']];
        }
        foreach (sl_voiceTones() as $id => $t) {
            $out['tones'][] = ['id' => $id, 'label' => $t['label'], 'hint' => $t['hint'], 'rate' => $t['rate'], 'pitch' => $t['pitch']];
        }
        foreach (sl_voiceSpeeds() as $id => $s) {
            $out['speeds'][] = ['id' => $id, 'label' => $s['label'], 'rate' => $s['rate']];
        }
        return $out;
    }
}
