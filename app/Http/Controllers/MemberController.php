<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $members = Member::when($request->filled('q'), function ($query) use ($request) {
            $v = trim((string) $request->q);
            $query->where(function ($sub) use ($v) {
                $sub->where('name', 'like', "%{$v}%")
                    ->orWhere('phone', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%");
            });
        })
            ->when($request->tier === 'platinum', fn($q) => $q->where('points', '>=', 1000))
            ->when($request->tier === 'gold', fn($q) => $q->whereBetween('points', [500, 999]))
            ->when($request->tier === 'silver', fn($q) => $q->whereBetween('points', [100, 499]))
            ->when($request->tier === 'regular', fn($q) => $q->where('points', '<', 100))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members'));
    }

    public function create()
    {
        return view('members.form', ['member' => new Member(['points' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30|unique:members,phone',
            'email' => 'nullable|email|max:120',
            'points' => 'nullable|integer|min:0',
        ]);
        $data['points'] = (int) ($data['points'] ?? 0);

        Member::create($data);

        return redirect()->route('members.index')->with('success', 'Member berhasil ditambahkan.');
    }

    public function edit(Member $member)
    {
        return view('members.form', compact('member'));
    }

    public function show(Member $member)
    {
        $sales = $member->sales()
            ->with(['user', 'promo'])
            ->latest()
            ->paginate(10);

        $totalSpent = (float) $member->sales()->completed()->sum('total');
        $completedCount = $member->sales()->completed()->count();
        $tierProgress = $member->nextTierProgress();

        return view('members.show', compact('member', 'sales', 'totalSpent', 'completedCount', 'tierProgress'));
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30|unique:members,phone,' . $member->id,
            'email' => 'nullable|email|max:120',
            'points' => 'nullable|integer|min:0',
        ]);
        $data['points'] = (int) ($data['points'] ?? 0);

        $member->update($data);

        return redirect()->route('members.index')->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        $member->delete();

        return back()->with('success', 'Member berhasil dihapus.');
    }
}
