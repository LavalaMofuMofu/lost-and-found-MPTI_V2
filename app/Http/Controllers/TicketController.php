<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\LostReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    /** Tiket yang sudah dibuka diingat di sesi, jadi token tidak pernah muncul di URL. */
    public static function remember(Request $request, string $code): void
    {
        $codes = $request->session()->get('tickets', []);
        $request->session()->put('tickets', array_values(array_unique([...$codes, $code])));
    }

    public function form(Request $request): View
    {
        return view('public.ticket-form', ['recent' => $request->session()->get('tickets', [])]);
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['code' => ['required', 'string', 'max:16'], 'token' => ['required', 'string', 'max:16']],
            [], ['code' => 'nomor tiket', 'token' => 'token'],
        );
        $code = strtoupper(trim($data['code']));
        $ticket = $this->find($code);
        if (! $ticket?->tokenMatches($data['token'])) {
            throw ValidationException::withMessages(['code' => 'Nomor tiket atau token tidak cocok.']);
        }
        self::remember($request, $code);

        return redirect()->route('ticket.show', $code);
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        if (! in_array($code, $request->session()->get('tickets', []), true)) {
            return redirect()->route('ticket');
        }
        $ticket = $this->find($code) ?? abort(404);
        if ($ticket instanceof Claim) {
            return view('public.ticket-claim', ['claim' => $ticket->load(['foundItem.dropPoint', 'foundItem.photos'])]);
        }

        return view('public.ticket-lost', [
            'report' => $ticket->load(['category', 'location.faculty']),
            'matches' => $ticket->matches()->whereIn('status', ['SUGGESTED', 'CONFIRMED'])
                ->with(['foundItem.photos', 'foundItem.location.faculty', 'foundItem.category'])->orderByDesc('score')->get(),
        ]);
    }

    private function find(string $code): LostReport|Claim|null
    {
        return str_starts_with($code, 'CLM-')
            ? Claim::where('code', $code)->first()
            : LostReport::where('code', $code)->first();
    }
}
