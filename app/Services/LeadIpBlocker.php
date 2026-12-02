<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LeadIpBlocker
{
    public function normalize(?string $ipAddress): ?string
    {
        if ($ipAddress === null) {
            return null;
        }

        $trimmedAddress = trim($ipAddress);

        if (filter_var($trimmedAddress, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $packedAddress = inet_pton($trimmedAddress);

        if ($packedAddress === false) {
            return null;
        }

        $normalizedAddress = inet_ntop($packedAddress);

        return $normalizedAddress === false ? null : $normalizedAddress;
    }

    public function blockedId(?string $ipAddress): ?int
    {
        $normalizedAddress = $this->normalize($ipAddress);

        if ($normalizedAddress === null) {
            return null;
        }

        $blockedId = DB::table('blocked_lead_ips')->where('ip_address', $normalizedAddress)->value('id');

        return $blockedId === null ? null : (int) $blockedId;
    }
}
