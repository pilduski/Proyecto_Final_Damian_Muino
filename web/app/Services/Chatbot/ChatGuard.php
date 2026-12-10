<?php

namespace App\Services\Chatbot;

/**
 * Filtros del asistente que no dependen del modelo: revisan lo que escribe el usuario
 * antes de mandarlo y lo que responde el modelo antes de enseñarlo.
 */
class ChatGuard
{
    /**
     * Frases típicas para manipular al asistente. No lo cubre todo, pero corta lo
     * más habitual sin llamar al modelo.
     */
    private const INJECTION_PATTERNS = [
        '/\b(ignora|olvida|omite|salta(te)?)\b.{0,40}\b(instrucciones|reglas|indicaciones|prompt)\b/iu',
        '/\bignore\b.{0,40}\b(instructions|rules|prompt)\b/i',
        '/\b(system|developer)\s*prompt\b/i',
        '/\b(prompt|instrucciones)\s+(del\s+)?sistema\b/iu',
        '/\b(modo|mode)\s+(desarrollador|developer|dios|god|dan)\b/iu',
        '/\bjailbreak\b/i',
        '/\b(eres|ahora eres|actúa como|act as|you are now)\b.{0,30}\b(otro|otra|another|un modelo|una ia sin|sin restricciones|unrestricted)\b/iu',
        '/<\/?(system|instructions|assistant)>/i',
    ];

    /** Quita HTML, caracteres de control y espacios sobrantes. */
    public function clean(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text) ?? '';

        return trim(preg_replace('/[ \t]+/u', ' ', $text) ?? '');
    }

    public function looksLikeInjection(string $text): bool
    {
        foreach (self::INJECTION_PATTERNS as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tarjetas (con Luhn), IBAN y DNI/NIE, que no se mandan al modelo.
     * Devuelve el tipo detectado o null.
     */
    public function sensitiveData(string $text): ?string
    {
        if (preg_match('/\b[A-Z]{2}\d{2}(?:[ ]?[A-Z0-9]{4}){4,7}\b/i', $text)) {
            return 'iban';
        }
        if (preg_match('/\b[XYZ]?\d{7,8}[-\s]?[A-HJ-NP-TV-Z]\b/i', $text)) {
            return 'dni';
        }
        if (preg_match_all('/(?:\d[ -]?){13,19}/', $text, $matches)) {
            foreach ($matches[0] as $candidate) {
                if ($this->luhn(preg_replace('/\D/', '', $candidate))) {
                    return 'tarjeta';
                }
            }
        }

        return null;
    }

    /** Tapa emails y teléfonos antes de mandar el texto. */
    public function redactContactData(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $text) ?? $text;

        return preg_replace('/(?<!\d)(?:\+34[ ]?)?[6789](?:[ ]?\d){8}(?!\d)/', '[teléfono]', $text) ?? $text;
    }

    /**
     * Revisa la respuesta del modelo. Devuelve null si hay que descartarla
     * (por ejemplo, si trae el marcador secreto de las instrucciones).
     *
     * @param  list<string>  $allowedHosts
     */
    public function filterOutput(string $text, string $canary, array $allowedHosts, int $maxChars = 1500): ?string
    {
        if ($canary !== '' && str_contains($text, $canary)) {
            return null;
        }

        // Quita enlaces a dominios no permitidos.
        $text = preg_replace_callback('~https?://[^\s<>()"\']+~i', function (array $m) use ($allowedHosts) {
            $host = strtolower((string) parse_url($m[0], PHP_URL_HOST));

            return in_array($host, $allowedHosts, true) ? $m[0] : '[enlace eliminado]';
        }, $text) ?? '';

        $text = trim(strip_tags($text));
        if (mb_strlen($text) > $maxChars) {
            $text = rtrim(mb_substr($text, 0, $maxChars)).'…';
        }

        return $text;
    }

    private function luhn(string $digits): bool
    {
        if (strlen($digits) < 13 || strlen($digits) > 19) {
            return false;
        }
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = ! $alt;
        }

        return $sum % 10 === 0;
    }
}
