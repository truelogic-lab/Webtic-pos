<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JournalEntryController extends Controller
{
    public function index(Request $request)
    {
        $entries = DB::table('journal_entries')
            ->leftJoin('users', 'users.id', '=', 'journal_entries.created_by')
            ->select(
                'journal_entries.*',
                'users.name as created_by_name'
            )
            ->orderByDesc('journal_entries.entry_date')
            ->orderByDesc('journal_entries.id')
            ->paginate($request->integer('per_page', 20));

        return response()->json($entries);
    }

    public function show(int $id)
    {
        $entry = DB::table('journal_entries')
            ->where('id', $id)
            ->first();

        if (!$entry) {
            return response()->json([
                'message' => 'Journal entry not found.'
            ], 404);
        }

        $entry->lines = DB::table('journal_entry_lines')
            ->join(
                'chart_of_accounts',
                'chart_of_accounts.id',
                '=',
                'journal_entry_lines.account_id'
            )
            ->where('journal_entry_lines.journal_entry_id', $id)
            ->select(
                'journal_entry_lines.*',
                'chart_of_accounts.code as account_code',
                'chart_of_accounts.name as account_name',
                'chart_of_accounts.type as account_type'
            )
            ->get();

        return response()->json($entry);
    }

    public function store(Request $request, JournalService $journalService)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'source_type' => ['nullable', 'string', 'max:100'],
            'source_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required',
                'integer',
                'distinct',
                'exists:chart_of_accounts,id'
            ],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $entry = $journalService->post(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'message' => 'Journal entry posted successfully.',
            'data' => $entry
        ], 201);
    }


    public function reverse(Request $request, int $id)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $reversal = DB::transaction(function () use ($request, $id, $validated) {
            $original = DB::table('journal_entries')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$original) {
                abort(404, 'Journal entry not found.');
            }

            if ($original->status !== 'posted') {
                abort(422, 'Only posted journal entries can be reversed.');
            }

            $lines = DB::table('journal_entry_lines')
                ->where('journal_entry_id', $id)
                ->get();

            if ($lines->count() < 2) {
                abort(422, 'Journal entry has no valid lines to reverse.');
            }

            $reversalId = DB::table('journal_entries')->insertGetId([
                'reference' => 'REV-' . strtoupper(Str::random(12)),
                'entry_date' => $validated['entry_date'],
                'description' => 'Reversal of ' . $original->reference,
                'source_type' => 'journal_reversal',
                'source_id' => $original->id,
                'status' => 'posted',
                'created_by' => $request->user()->id,
                'posted_at' => now(),
                'notes' => $validated['reason'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                DB::table('journal_entry_lines')->insert([
                    'journal_entry_id' => $reversalId,
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => 'Reversal: ' . ($line->description ?? ''),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('journal_entries')
                ->where('id', $id)
                ->update([
                    'status' => 'reversed',
                    'reversed_entry_id' => $reversalId,
                    'updated_at' => now(),
                ]);

            return DB::table('journal_entries')
                ->where('id', $reversalId)
                ->first();
        });

        return response()->json([
            'message' => 'Journal entry reversed successfully.',
            'data' => $reversal,
        ]);
    }



    public function openingBalance(Request $request, JournalService $journalService)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required', 'integer', 'distinct', 'exists:chart_of_accounts,id'
            ],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $alreadyExists = DB::table('journal_entries')
            ->where('source_type', 'opening_balance')
            ->where('status', 'posted')
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'message' => 'Opening balances have already been posted. Reverse the existing entry before posting a replacement.'
            ], 422);
        }

        $entry = $journalService->post([
            'entry_date' => $validated['entry_date'],
            'description' => $validated['description'] ?? 'Opening balances',
            'source_type' => 'opening_balance',
            'source_id' => null,
            'notes' => $validated['notes'] ?? null,
            'lines' => $validated['lines'],
        ], $request->user()->id);

        return response()->json([
            'message' => 'Opening balances posted successfully.',
            'data' => $entry,
        ], 201);
    }

}
