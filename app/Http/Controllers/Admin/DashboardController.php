<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\MessageFlag;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'customers'        => User::where('role', 'customer')->count(),
            'providers'        => User::where('role', 'provider')->count(),
            'conversations'    => Conversation::count(),
            'deals'            => Conversation::whereIn('status', ['deal', 'completed'])->count(),
            'avg_rating'       => ($r = Review::avg('rating')) ? number_format((float) $r, 2) : null,
            'completed'        => Conversation::where('status', 'completed')->count(),
            'pending_licenses' => ProviderProfile::whereNotNull('license_path')->where('license_verified', false)->count(),
            'held'             => (int) Conversation::where('payment_status', 'held')->sum('agreed_price'),
            'commission'       => (int) Conversation::where('payment_status', 'released')->sum('commission_amount'),
            'wallet_total'     => (int) User::sum('wallet_balance'),
            'pending_withdrawals' => Withdrawal::where('status', 'pending')->count(),
            'refund_requests'  => Conversation::where('refund_status', Conversation::REFUND_REQUESTED)->where('payment_status', Conversation::PAY_HELD)->count(),
            'open_flags'       => MessageFlag::where('status', MessageFlag::OPEN)->count(),
            'open_tickets'     => SupportTicket::where('status', SupportTicket::OPEN)->count(),
        ];

        // Top providers: weighted rating so one 5-star review does not beat 40 good ones.
        $globalAvg = (float) (Review::avg('rating') ?: 0);
        $weight    = 3; // "confidence" in number of reviews

        $topProviders = ProviderProfile::with('user')
            ->withAvg('reviews', 'rating')
            ->withAvg('reviews', 'efficiency_rating')
            ->withCount(['reviews', 'completedJobs'])
            ->whereHas('reviews')
            ->get()
            ->each(function ($p) use ($globalAvg, $weight) {
                $v = $p->reviews_count;
                $p->score = round((($v / ($v + $weight)) * $p->reviews_avg_rating) + (($weight / ($v + $weight)) * $globalAvg), 2);
            })
            ->sortByDesc('score')
            ->take(10)
            ->values();

        // Demand = where customers are asking for help (by customer's state).
        $demandByState = DB::table('conversations')
            ->join('users as c', 'c.id', '=', 'conversations.customer_id')
            ->whereNotNull('c.state')
            ->select('c.state', DB::raw('COUNT(*) as total'))
            ->groupBy('c.state')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $supplyByState = ProviderProfile::whereNotNull('state')
            ->select('state', DB::raw('COUNT(*) as total'))
            ->groupBy('state')
            ->pluck('total', 'state');

        $demandBySkill = DB::table('conversations')
            ->join('skills', 'skills.id', '=', 'conversations.skill_id')
            ->select('skills.name', DB::raw('COUNT(*) as total'))
            ->groupBy('skills.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $recent = Conversation::with(['customer', 'provider', 'skill'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'stats', 'topProviders', 'demandByState', 'supplyByState', 'demandBySkill', 'recent'
        ));
    }
}
