<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinancialAccountController extends Controller
{
    private const ACCOUNT_TYPES = [
        'cash' => ['parent' => '1110', 'type' => 'asset', 'subtype' => 'current_asset', 'normal' => 'debit'],
        'mpesa' => ['parent' => '1120', 'type' => 'asset', 'subtype' => 'current_asset', 'normal' => 'debit'],
        'bank' => ['parent' => '1130', 'type' => 'asset', 'subtype' => 'current_asset', 'normal' => 'debit'],
        'other' => ['parent' => '1170', 'type' => 'asset', 'subtype' => 'current_asset', 'normal' => 'debit'],
    ];

    private const MOBILE_PROVIDERS = [
        'Safaricom M-Pesa',
        'Airtel Money',
    ];

    public function index()
    {
        $accounts = DB::table('financial_accounts as fa')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'fa.account_id')
            ->leftJoin('chart_of_accounts as overdraft', 'overdraft.id', '=', 'fa.overdraft_account_id')
            ->select(
                'fa.id',
                'fa.account_id',
                'fa.account_type',
                'fa.name',
                'fa.institution',
                'fa.account_reference',
                'fa.currency_code',
                'fa.opening_balance',
                'fa.allow_overdraft',
                'fa.overdraft_limit',
                'fa.overdraft_account_id',
                'fa.is_active',
                'coa.code as ledger_code',
                'coa.name as ledger_name',
                'overdraft.code as overdraft_code',
                'overdraft.name as overdraft_name',
                'fa.created_at',
                'fa.updated_at'
            )
            ->orderBy('fa.account_type')
            ->orderBy('fa.name')
            ->get();

        return response()->json(['data' => $accounts]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_type' => ['required', Rule::in(array_keys(self::ACCOUNT_TYPES))],
            'name' => ['required', 'string', 'max:255'],
            'institution' => ['nullable', 'string', 'max:255'],
            'account_reference' => ['nullable', 'string', 'max:255'],
            'currency_code' => ['sometimes', 'required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'opening_balance' => ['sometimes', 'numeric', 'min:0', 'max:999999999999'],
            'allow_overdraft' => ['sometimes', 'boolean'],
            'overdraft_limit' => ['sometimes', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        $type = $validated['account_type'];
        $institution = $validated['institution'] ?? null;

        if ($type === 'mpesa' && !in_array($institution, self::MOBILE_PROVIDERS, true)) {
            throw ValidationException::withMessages([
                'institution' => 'Select Safaricom M-Pesa or Airtel Money.',
            ]);
        }

        $allowOverdraft = (bool) ($validated['allow_overdraft'] ?? false);
        $overdraftLimit = (float) ($validated['overdraft_limit'] ?? 0);
        $openingBalance = (float) ($validated['opening_balance'] ?? 0);

        if ($type !== 'bank' && ($allowOverdraft || $overdraftLimit > 0)) {
            throw ValidationException::withMessages([
                'allow_overdraft' => 'Overdrafts are only available for bank accounts.',
            ]);
        }

        if (!$allowOverdraft && $overdraftLimit > 0) {
            throw ValidationException::withMessages([
                'overdraft_limit' => 'Enable overdraft before setting an overdraft limit.',
            ]);
        }

        if ($openingBalance > 0) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Opening balance posting is not enabled yet. Use zero until the balanced opening journal workflow is connected.',
            ]);
        }

        $created = DB::transaction(function () use (
            $validated,
            $allowOverdraft,
            $overdraftLimit
        ) {
            $config = self::ACCOUNT_TYPES[$validated['account_type']];

            $parent = DB::table('chart_of_accounts')
                ->where('code', $config['parent'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$parent) {
                throw ValidationException::withMessages([
                    'account_type' => 'The required parent ledger account is missing or inactive. Run the chart of accounts seeder.',
                ]);
            }

            $ledgerCode = $this->nextCode($config['parent']);

            $ledgerId = DB::table('chart_of_accounts')->insertGetId([
                'parent_id' => $parent->id,
                'code' => $ledgerCode,
                'name' => $validated['name'],
                'type' => $config['type'],
                'subtype' => $config['subtype'],
                'normal_balance' => $config['normal'],
                'is_system' => false,
                'is_control' => false,
                'is_active' => true,
                'description' => 'Financial account ledger',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $overdraftAccountId = null;

            if ($allowOverdraft) {
                $overdraftParent = DB::table('chart_of_accounts')
                    ->where('code', '2120')
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$overdraftParent) {
                    throw ValidationException::withMessages([
                        'allow_overdraft' => 'The Bank Overdrafts ledger account is missing.',
                    ]);
                }

                $overdraftCode = $this->nextCode('2120');

                $overdraftAccountId = DB::table('chart_of_accounts')->insertGetId([
                    'parent_id' => $overdraftParent->id,
                    'code' => $overdraftCode,
                    'name' => $validated['name'] . ' - Overdraft',
                    'type' => 'liability',
                    'subtype' => 'current_liability',
                    'normal_balance' => 'credit',
                    'is_system' => false,
                    'is_control' => false,
                    'is_active' => true,
                    'description' => 'Bank overdraft liability ledger',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('financial_accounts')->insertGetId([
                'account_id' => $ledgerId,
                'account_type' => $validated['account_type'],
                'name' => $validated['name'],
                'institution' => $validated['institution'] ?? null,
                'account_reference' => $validated['account_reference'] ?? null,
                'currency_code' => $validated['currency_code'] ?? 'KES',
                'opening_balance' => 0,
                'allow_overdraft' => $allowOverdraft,
                'overdraft_limit' => $overdraftLimit,
                'overdraft_account_id' => $overdraftAccountId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Financial account created successfully.',
            'data' => DB::table('financial_accounts')
                ->where('id', $created)
                ->first(),
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'institution' => ['sometimes', 'nullable', 'string', 'max:255'],
            'account_reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'currency_code' => ['sometimes', 'required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'allow_overdraft' => ['sometimes', 'boolean'],
            'overdraft_limit' => ['sometimes', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        DB::transaction(function () use ($validated, $id) {
            $account = DB::table('financial_accounts')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                abort(404, 'Financial account not found.');
            }

            if (
                $account->account_type === 'mpesa' &&
                array_key_exists('institution', $validated) &&
                !in_array($validated['institution'], self::MOBILE_PROVIDERS, true)
            ) {
                throw ValidationException::withMessages([
                    'institution' => 'Select Safaricom M-Pesa or Airtel Money.',
                ]);
            }

            $allowOverdraft = (bool) ($validated['allow_overdraft'] ?? $account->allow_overdraft);
            $limit = (float) ($validated['overdraft_limit'] ?? $account->overdraft_limit);

            if ($account->account_type !== 'bank' && ($allowOverdraft || $limit > 0)) {
                throw ValidationException::withMessages([
                    'allow_overdraft' => 'Overdrafts are only available for bank accounts.',
                ]);
            }

            if (!$allowOverdraft && $limit > 0) {
                throw ValidationException::withMessages([
                    'overdraft_limit' => 'Disable the overdraft limit before disabling overdraft.',
                ]);
            }

            $overdraftId = $account->overdraft_account_id;

            if ($allowOverdraft && !$overdraftId) {
                $parent = DB::table('chart_of_accounts')
                    ->where('code', '2120')
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$parent) {
                    throw ValidationException::withMessages([
                        'allow_overdraft' => 'The Bank Overdrafts ledger account is missing.',
                    ]);
                }

                $overdraftId = DB::table('chart_of_accounts')->insertGetId([
                    'parent_id' => $parent->id,
                    'code' => $this->nextCode('2120'),
                    'name' => ($validated['name'] ?? $account->name) . ' - Overdraft',
                    'type' => 'liability',
                    'subtype' => 'current_liability',
                    'normal_balance' => 'credit',
                    'is_system' => false,
                    'is_control' => false,
                    'is_active' => true,
                    'description' => 'Bank overdraft liability ledger',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $changes = array_intersect_key($validated, array_flip([
                'name',
                'institution',
                'account_reference',
                'currency_code',
            ]));

            $changes['allow_overdraft'] = $allowOverdraft;
            $changes['overdraft_limit'] = $limit;
            $changes['overdraft_account_id'] = $overdraftId;
            $changes['updated_at'] = now();

            DB::table('financial_accounts')->where('id', $id)->update($changes);

            if ($overdraftId && isset($validated['name'])) {
                DB::table('chart_of_accounts')
                    ->where('id', $overdraftId)
                    ->update([
                        'name' => $validated['name'] . ' - Overdraft',
                        'updated_at' => now(),
                    ]);
            }

            if (isset($validated['name'])) {
                DB::table('chart_of_accounts')
                    ->where('id', $account->account_id)
                    ->update([
                        'name' => $validated['name'],
                        'updated_at' => now(),
                    ]);
            }
        });

        return response()->json([
            'message' => 'Financial account updated successfully.',
        ]);
    }

    public function destroy(int $id)
    {
        DB::transaction(function () use ($id) {
            $account = DB::table('financial_accounts')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                abort(404, 'Financial account not found.');
            }

            $hasEntries = DB::table('journal_entry_lines')
                ->whereIn('account_id', array_filter([
                    $account->account_id,
                    $account->overdraft_account_id,
                ]))
                ->exists();

            if ($hasEntries) {
                throw ValidationException::withMessages([
                    'account' => 'This account has journal history. Deactivate it instead of deleting it.',
                ]);
            }

            DB::table('financial_accounts')->where('id', $id)->delete();

            DB::table('chart_of_accounts')
                ->whereIn('id', array_filter([
                    $account->account_id,
                    $account->overdraft_account_id,
                ]))
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);
        });

        return response()->json([
            'message' => 'Financial account deleted successfully.',
        ]);
    }

    public function deactivate(int $id)
    {
        $account = DB::table('financial_accounts')->where('id', $id)->first();

        if (!$account) {
            abort(404, 'Financial account not found.');
        }

        DB::transaction(function () use ($account) {
            DB::table('financial_accounts')
                ->where('id', $account->id)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            DB::table('chart_of_accounts')
                ->whereIn('id', array_filter([
                    $account->account_id,
                    $account->overdraft_account_id,
                ]))
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);
        });

        return response()->json([
            'message' => 'Financial account deactivated successfully.',
        ]);
    }

    private function nextCode(string $parentCode): string
    {
        $prefix = $parentCode . '-';

        $codes = DB::table('chart_of_accounts')
            ->where('code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('code');

        $next = 1;

        foreach ($codes as $code) {
            $suffix = substr($code, strlen($prefix));

            if (ctype_digit($suffix)) {
                $next = max($next, ((int) $suffix) + 1);
            }
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
