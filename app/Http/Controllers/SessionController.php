<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberCreditBalance;
use App\Models\Session;
use App\Models\SessionCreditAdjustment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('role:admin,staff', except: ['trainerIndex']),
            new Middleware('role:admin', only: ['adjustCredit']),
        ];
    }

    // -------------------------------------------------------------------------
    // Manage Bookings / Sessions list (main page matching the screenshot)
    // -------------------------------------------------------------------------
    public function index(Request $request)
    {
        $query = Session::with(['member', 'trainer', 'packageSale.sessionPackage'])
            ->orderByDesc('session_date')
            ->orderBy('session_time');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('trainer_id')) {
            $query->where('trainer_id', $request->trainer_id);
        }
        if ($request->filled('program')) {
            $query->where('program', $request->program);
        }
        if ($request->filled('date')) {
            $query->whereDate('session_date', $request->date);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('member', fn($q) => $q->where('first_name', 'like', "%$search%")
                ->orWhere('last_name', 'like', "%$search%"));
        }

        $sessions  = $query->paginate(10)->withQueryString();
        $trainers  = User::where('role', 'trainer')->orderBy('name')->get();
        $totalCount = Session::count();

        return view('sessions.index', compact('sessions', 'trainers', 'totalCount'));
    }

    // -------------------------------------------------------------------------
    // Create new session booking
    // -------------------------------------------------------------------------
    public function create()
    {
        $members  = Member::where('status', 'active')->orderBy('last_name')->get();
        $trainers = User::where('role', 'trainer')->orderBy('name')->get();
        return view('sessions.create', compact('members', 'trainers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id'    => 'required|exists:members,id',
            'trainer_id'   => 'required|exists:users,id',
            'program'      => 'required|in:pilates,personal_training,general_gym',
            'level'        => 'nullable|in:fundamentals,beginner,mid_level,advanced',
            'session_date' => 'required|date|after_or_equal:today',
            'session_time' => 'required',
            'remarks'      => 'nullable|string|max:500',
        ]);

        // Check that member has credits (REQ-SI-02)
        $balance = MemberCreditBalance::where('member_id', $validated['member_id'])->first();
        if (!$balance || !$balance->hasCredits()) {
            return back()->withErrors(['member_id' => 'This member has no remaining session credits. Please record a package sale first.'])->withInput();
        }

        // Check trainer availability — prevent double-booking (REQ-OB-11)
        $conflict = Session::where('trainer_id', $validated['trainer_id'])
            ->whereDate('session_date', $validated['session_date'])
            ->where('session_time', $validated['session_time'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists();

        if ($conflict) {
            return back()->withErrors(['trainer_id' => 'This trainer already has a session booked at that date and time.'])->withInput();
        }

        Session::create(array_merge($validated, ['status' => 'confirmed']));

        return redirect()->route('sessions.index')->with('success', 'Session booked successfully.');
    }

    // -------------------------------------------------------------------------
    // Session detail view
    // -------------------------------------------------------------------------
    public function show(Session $session)
    {
        $session->load(['member', 'trainer', 'backupTrainer', 'packageSale.sessionPackage', 'conductedBy', 'cancelledBy']);
        return view('sessions.show', compact('session'));
    }

    // -------------------------------------------------------------------------
    // Mark session as Conducted (REQ-SI-02)
    // -------------------------------------------------------------------------
    public function markConducted(Session $session)
    {
        if (!in_array($session->status, ['confirmed', 'pending'])) {
            return back()->withErrors(['error' => 'Only confirmed or pending sessions can be marked as conducted.']);
        }

        DB::transaction(function () use ($session) {
            $balance = MemberCreditBalance::where('member_id', $session->member_id)->firstOrFail();
            $balance->deductCredit();

            $session->update([
                'status'       => 'conducted',
                'conducted_at' => now(),
                'conducted_by' => Auth::id(),
            ]);
        });

        return back()->with('success', 'Session marked as conducted and credit deducted.');
    }

    // -------------------------------------------------------------------------
    // Cancel session
    // -------------------------------------------------------------------------
    public function cancel(Request $request, Session $session)
    {
        if ($session->status === 'cancelled') {
            return back()->withErrors(['error' => 'Session is already cancelled.']);
        }

        $session->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => Auth::id(),
            'remarks'      => $request->input('reason', $session->remarks),
        ]);

        return back()->with('success', 'Session cancelled.');
    }

    // -------------------------------------------------------------------------
    // Restore a cancelled session (credit returned, session set back to confirmed)
    // -------------------------------------------------------------------------
    public function restore(Session $session)
    {
        if ($session->status !== 'cancelled') {
            return back()->withErrors(['error' => 'Only cancelled sessions can be restored.']);
        }

        DB::transaction(function () use ($session) {
            if ($session->status === 'conducted' || !$session->credit_restored) {
                $balance = MemberCreditBalance::where('member_id', $session->member_id)->firstOrFail();
                $balance->restoreCredit();
            }

            $session->update([
                'status'          => 'confirmed',
                'cancelled_at'    => null,
                'cancelled_by'    => null,
                'credit_restored' => false,
            ]);
        });

        return back()->with('success', 'Session restored and credit returned.');
    }

    // -------------------------------------------------------------------------
    // Session Inventory — per-member credit overview (REQ-SI-03, REQ-SI-07)
    // -------------------------------------------------------------------------
    public function inventory(Request $request)
    {
        $query = MemberCreditBalance::with('member')
            ->join('members', 'member_credit_balances.member_id', '=', 'members.id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('members.first_name', 'like', "%$s%")
                  ->orWhere('members.last_name', 'like', "%$s%");
            });
        }

        $balances = $query->select('member_credit_balances.*')
            ->paginate(15)
            ->withQueryString();

        return view('sessions.inventory', compact('balances'));
    }

    // -------------------------------------------------------------------------
    // Manual credit adjustment — admin only (REQ-SI-05)
    // -------------------------------------------------------------------------
    public function adjustCredit(Request $request, Member $member)
    {
        $validated = $request->validate([
            'adjustment_amount' => 'required|integer|not_in:0',
            'reason'            => 'required|string|min:5|max:255',
        ]);

        DB::transaction(function () use ($validated, $member) {
            $balance = MemberCreditBalance::firstOrCreate(
                ['member_id' => $member->id],
                ['credits_purchased' => 0, 'credits_conducted' => 0, 'credits_remaining' => 0, 'credits_forfeited' => 0]
            );

            $before = $balance->credits_remaining;
            $after  = max(0, $before + $validated['adjustment_amount']);

            $balance->update(['credits_remaining' => $after]);

            SessionCreditAdjustment::create([
                'member_id'         => $member->id,
                'adjustment_amount' => $validated['adjustment_amount'],
                'credits_before'    => $before,
                'credits_after'     => $after,
                'reason'            => $validated['reason'],
                'adjusted_by'       => Auth::id(),
                'adjusted_at'       => now(),
            ]);
        });

        return back()->with('success', 'Credit balance adjusted and logged.');
    }

    // -------------------------------------------------------------------------
    // Trainer-facing session list (read-only, their sessions only)
    // -------------------------------------------------------------------------
    public function trainerIndex(Request $request)
    {
        $sessions = Session::with(['member'])
            ->where('trainer_id', Auth::id())
            ->orderByDesc('session_date')
            ->paginate(10);

        return view('sessions.trainer-index', compact('sessions'));
    }
}