<?php

namespace App\Domain\Account\Contract;

interface AcceptedAccountReportDataProviderContract
{
    // ===== AI GENERATED: getAcceptedAccounts =====
    // Purpose: Expose accepted account report data.
    // Inputs: none.
    // Returns: normalized account records.
    // Flow: Delegate retrieval to the account domain.
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAcceptedAccounts(): array;
}
