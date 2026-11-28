<?php

declare(strict_types=1);

namespace app\support;

final class IpMatcher
{
    /**
     * Supports exact IPs, '*' / '?' wildcards, CIDR and semicolon-separated rules.
     */
    public function matches(string $rules, string $ip): bool
    {
        if ($rules === '' || $ip === '') {
            return false;
        }

        foreach (preg_split('/[;,\s]+/', $rules) ?: [] as $rule) {
            $rule = trim($rule);
            if ($rule === '') {
                continue;
            }
            if (str_contains($rule, '/') && $this->matchesCidr($rule, $ip)) {
                return true;
            }
            if ($this->matchesWildcard($rule, $ip)) {
                return true;
            }
        }

        return false;
    }

    private function matchesWildcard(string $rule, string $ip): bool
    {
        if (!str_contains($rule, '*') && !str_contains($rule, '?')) {
            return strcasecmp($rule, $ip) === 0;
        }

        $pattern = '/^' . str_replace(
            ['\*', '\?'],
            ['.*', '.'],
            preg_quote($rule, '/'),
        ) . '$/i';

        return preg_match($pattern, $ip) === 1;
    }

    private function matchesCidr(string $rule, string $ip): bool
    {
        [$network, $prefix] = array_pad(explode('/', $rule, 2), 2, null);
        if ($network === null || $prefix === null || !ctype_digit($prefix)) {
            return false;
        }

        $networkBinary = @inet_pton($network);
        $ipBinary = @inet_pton($ip);
        if ($networkBinary === false || $ipBinary === false || strlen($networkBinary) !== strlen($ipBinary)) {
            return false;
        }

        $maxBits = strlen($networkBinary) * 8;
        $prefixLength = (int) $prefix;
        if ($prefixLength < 0 || $prefixLength > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($prefixLength, 8);
        $remainingBits = $prefixLength % 8;
        if (substr($networkBinary, 0, $fullBytes) !== substr($ipBinary, 0, $fullBytes)) {
            return false;
        }
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($networkBinary[$fullBytes]) & $mask) === (ord($ipBinary[$fullBytes]) & $mask);
    }
}
