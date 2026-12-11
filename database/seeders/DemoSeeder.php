<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageFlag;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\ChatGuard;
use App\Services\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data for a class project / portfolio. Every account uses the password "password".
 *
 *   admin@servora.test              (admin)
 *   aina@servora.test               (customer)
 *   faizal@servora.test             (provider)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Seed data sets timestamps explicitly (created_at is not mass-assignable normally).
        Model::unguard();

        // Placeholder licence document so "View licence" works in the demo.
        Storage::disk('local')->put('licenses/demo-license.txt', 'Demo licence document for Servora seed data.');

        User::create([
            'name' => 'Servora Admin', 'email' => 'admin@servora.test', 'password' => 'password',
            'role' => 'admin', 'phone' => '0123456789', 'state' => 'Kuala Lumpur',
        ]);

        $customers = collect([
            ['Aina Sofea',  'aina@servora.test',  'Johor'],
            ['Chong Hui Min', 'huimin@servora.test', 'Penang'],
            ['Priya Nair',  'priya@servora.test', 'Selangor'],
            ['Farah Dayang', 'farah@servora.test', 'Sarawak'],
        ])->map(fn ($c) => User::create([
            'name' => $c[0], 'email' => $c[1], 'password' => 'password',
            'role' => 'customer', 'phone' => '01' . random_int(10000000, 99999999), 'state' => $c[2],
        ]));

        // name, email, state, city, headline, years, licensed, response minutes, skills [name => price]
        $providerData = [
            ['Ahmad Faizal', 'faizal@servora.test', 'Johor', 'Segamat', 'Plumber for leaks, pipes and water heaters', 12, true, 8,
                ['Water pipe repair' => 150, 'Drain unclogging' => 90]],
            ['Lim Wei Jie', 'weijie@servora.test', 'Penang', 'George Town', 'Aircond service and electrical repair', 9, true, 15,
                ['Air conditioner repair' => 120, 'Electrical repair' => 130]],
            ['Nurul Aina', 'nurul@servora.test', 'Johor', 'Johor Bahru', 'Careful home cleaning and tidying', 4, false, 5,
                ['House cleaning' => 60, 'Tidying & organizing' => 70]],
            ['Rajesh Kumar', 'rajesh@servora.test', 'Selangor', 'Petaling Jaya', 'Licensed aircond and plumbing technician', 15, true, 25,
                ['Air conditioner repair' => 160, 'Water pipe repair' => 140]],
            ['Jenny Ripin', 'jenny@servora.test', 'Sarawak', 'Kuching', 'Cleaning, tidying and furniture assembly', 6, false, 12,
                ['House cleaning' => 55, 'Tidying & organizing' => 65, 'Furniture assembly' => 50]],
            ['Hafiz Rahman', 'hafiz@servora.test', 'Penang', 'Bayan Lepas', 'Handyman: pipes, drains and painting', 7, false, 40,
                ['Water pipe repair' => 85, 'Drain unclogging' => 70, 'Painting' => 80]],
            ['Tan Mei Ling', 'meiling@servora.test', 'Kuala Lumpur', 'Cheras', 'Certified electrician', 11, true, 30,
                ['Electrical repair' => 200, 'Air conditioner repair' => 180]],
            ['Zulkifli Ismail', 'zul@servora.test', 'Sarawak', 'Miri', 'Aircond and electrical help in Miri', 5, false, 55,
                ['Air conditioner repair' => 95, 'Electrical repair' => 90]],
        ];

        $skills    = Skill::pluck('id', 'name');
        $providers = collect();

        foreach ($providerData as [$name, $email, $state, $city, $headline, $years, $licensed, $response, $offered]) {
            $user = User::create([
                'name' => $name, 'email' => $email, 'password' => 'password',
                'role' => 'provider', 'phone' => '01' . random_int(10000000, 99999999), 'state' => $state,
                // Made-up demo bank details (stored encrypted, shown masked).
                'bank_name' => 'Maybank', 'bank_account_name' => $name, 'bank_account_number' => '1122' . random_int(100000, 999999),
            ]);

            $profile = ProviderProfile::create([
                'user_id'              => $user->id,
                'headline'             => $headline,
                'bio'                  => "{$years} years of experience helping homes in {$city}. I arrive on time, explain the problem clearly and quote a fair price before starting.",
                'state'                => $state,
                'city'                 => $city,
                'years_experience'     => $years,
                'license_path'         => $licensed ? 'licenses/demo-license.txt' : null,
                'license_number'       => $licensed ? 'LIC-' . random_int(10000, 99999) : null,
                'license_verified'     => $licensed,
                'work_days'            => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                'work_from'            => '08:00',
                'work_to'              => '18:00',
                'response_avg_minutes' => $response,
                'response_samples'     => random_int(5, 30),
            ]);

            foreach ($offered as $skillName => $price) {
                $profile->skills()->attach($skills[$skillName], [
                    'price' => $price,
                    'level' => $years >= 8 ? 'expert' : 'experienced',
                ]);
            }

            $providers->put($name, $user);
        }

        // customer index, provider name, skill, status, price, [rating, efficiency, comment]
        $jobs = [
            [0, 'Ahmad Faizal', 'Water pipe repair', 'completed', 150, [5, 5, 'Fixed the leaking pipe in under an hour and cleaned up after.']],
            [0, 'Nurul Aina', 'House cleaning', 'completed', 60, [5, 4, 'Very polite and thorough. I felt comfortable having her at home.']],
            [1, 'Lim Wei Jie', 'Air conditioner repair', 'completed', 120, [5, 5, 'Aircond is cold again. Explained what was wrong before touching anything.']],
            [1, 'Hafiz Rahman', 'Drain unclogging', 'completed', 70, [3, 3, 'Job done but arrived later than agreed.']],
            [2, 'Rajesh Kumar', 'Air conditioner repair', 'completed', 160, [4, 5, 'Professional and quick. A little pricey but worth it.']],
            [2, 'Tan Mei Ling', 'Electrical repair', 'completed', 200, [5, 5, 'Found the fault in my wiring right away. Very safe and tidy work.']],
            [3, 'Jenny Ripin', 'Tidying & organizing', 'completed', 65, [5, 5, 'My wardrobe has never looked better!']],
            [3, 'Zulkifli Ismail', 'Air conditioner repair', 'completed', 95, [4, 3, 'Good result, took a bit longer than expected.']],
            [0, 'Rajesh Kumar', 'Water pipe repair', 'deal', 140, null, 'held'],
            [1, 'Tan Mei Ling', 'Electrical repair', 'deal', 190, null],
            [2, 'Ahmad Faizal', 'Drain unclogging', 'negotiating', null, null],
            [3, 'Nurul Aina', 'House cleaning', 'negotiating', null, null],
            [0, 'Lim Wei Jie', 'Electrical repair', 'cancelled', null, null],
            [2, 'Jenny Ripin', 'Furniture assembly', 'completed', 50, [4, 4, 'Assembled my bookshelf neatly.']],
            [3, 'Hafiz Rahman', 'Painting', 'cancelled', 80, null, 'refunded'],
        ];

        foreach ($jobs as $i => $row) {
            // 7th value (optional): payment state for jobs that are not completed.
            [$ci, $providerName, $skillName, $status, $price, $review, $pay] = array_pad($row, 7, null);

            $customer = $customers[$ci];
            $provider = $providers[$providerName];
            $start    = now()->subDays(random_int(2, 40))->subMinutes($i * 7);

            // Demo payment state for this job.
            $hasDeal       = in_array($status, ['deal', 'completed'], true) || $pay === 'refunded';
            $paymentStatus = match (true) {
                $status === 'completed' => 'released',
                $pay === 'held'         => 'held',
                $pay === 'refunded'     => 'refunded',
                default                 => 'unpaid',
            };
            $commission = $paymentStatus === 'released'
                ? (int) round($price * (float) config('servora.commission_rate') / 100)
                : null;

            $conversation = Conversation::create([
                'customer_id'    => $customer->id,
                'provider_id'    => $provider->id,
                'skill_id'       => $skills[$skillName],
                'status'         => $status,
                'proposed_price' => $price,
                'proposed_time'  => $price ? $start->copy()->addDays(2) : null,
                'proposed_by'    => $price ? $provider->id : null,
                'agreed_price'   => $hasDeal ? $price : null,
                'scheduled_at'   => $hasDeal ? $start->copy()->addDays(2) : null,
                'completed_at'   => $status === 'completed' ? $start->copy()->addDays(2)->addHours(2) : null,
                'payment_status'    => $paymentStatus,
                'commission_amount' => $commission,
                'paid_at'           => $paymentStatus !== 'unpaid' ? $start->copy()->addHours(5) : null,
                'released_at'       => $paymentStatus === 'released' ? $start->copy()->addDays(2)->addHours(2) : null,
                'refunded_at'       => $paymentStatus === 'refunded' ? $start->copy()->addDays(1) : null,
                'created_at'     => $start,
                'updated_at'     => $start->copy()->addHours(3),
            ]);

            $lines = [
                [$customer, 'text', "Hi! I need help with {$skillName}. Are you free this week?"],
                [$provider, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?'],
                [$customer, 'text', 'It started two days ago. I live alone so I would like to fix it soon.'],
            ];

            if ($price) {
                $lines[] = [$provider, 'system', "{$provider->name} proposed RM {$price}."];
            }
            if ($hasDeal) {
                $lines[] = [$customer, 'system', "Deal agreed: RM {$price}."];
            }
            if ($paymentStatus !== 'unpaid') {
                $lines[] = [$customer, 'system', "Payment of RM {$price} is now held by Servora (demo). The provider can start the job."];
            }
            if ($status === 'completed') {
                $lines[] = [$customer, 'system', "Job completed. Servora released RM " . ($price - $commission) . " to the provider (RM {$commission} Servora commission, demo). The customer can now leave an anonymous review."];
            }
            if ($status === 'cancelled') {
                $lines[] = [$customer, 'system', $paymentStatus === 'refunded'
                    ? "This request was cancelled. Servora refunded RM {$price} to the customer (demo)."
                    : 'This request was cancelled.'];
            }

            foreach ($lines as $n => [$sender, $kind, $body]) {
                $message = new Message([
                    'conversation_id' => $conversation->id,
                    'sender_id'       => $sender->id,
                    'kind'            => $kind,
                    'body'            => $body,
                ]);
                $message->created_at = $start->copy()->addMinutes($n * 9);
                $message->updated_at = $message->created_at;
                $message->save();
            }

            if ($review) {
                $r = new Review([
                    'conversation_id'   => $conversation->id,
                    'customer_id'       => $customer->id,
                    'provider_id'       => $provider->id,
                    'rating'            => $review[0],
                    'efficiency_rating' => $review[1],
                    'comment'           => $review[2],
                ]);
                $r->created_at = $start->copy()->addDays(3);
                $r->updated_at = $r->created_at;
                $r->save();
            }

            // Wallet movements that match this job's payment state.
            if ($paymentStatus !== 'unpaid') {
                Wallet::credit($customer->id, $price, WalletTransaction::TOPUP, 'Top up via FPX (demo)', null, null, $start->copy()->addHours(4));
                Wallet::debit($customer->id, $price, WalletTransaction::PAYMENT, "Payment held for {$skillName} with {$provider->name}", $conversation->id, null, $start->copy()->addHours(5));
            }
            if ($paymentStatus === 'released') {
                Wallet::credit($provider->id, $price - $commission, WalletTransaction::EARNING, "Earning from {$skillName} (RM {$price} less RM {$commission} commission)", $conversation->id, null, $start->copy()->addDays(2)->addHours(2));
            }
            if ($paymentStatus === 'refunded') {
                Wallet::credit($customer->id, $price, WalletTransaction::REFUND, 'Refund: the request was cancelled', $conversation->id, null, $start->copy()->addDays(1));
            }
        }

        // Spare balance so every demo customer can try paying. Hui Min gets too little for her
        // RM 190 deal, so you can see the "top up first" message.
        foreach ([0 => 300, 1 => 100, 2 => 300, 3 => 300] as $customerIndex => $spare) {
            Wallet::credit($customers[$customerIndex]->id, $spare, WalletTransaction::TOPUP, 'Top up via FPX (demo)');
        }

        // Two demo withdrawals: one waiting for the admin, one already approved.
        $adminId = User::where('role', 'admin')->value('id');
        foreach ([['Ahmad Faizal', 100, 'pending'], ['Nurul Aina', 50, 'approved']] as [$who, $amount, $state]) {
            $person = $providers[$who]->fresh();

            $withdrawal = Withdrawal::create([
                'user_id'        => $person->id,
                'amount'         => $amount,
                'bank_name'      => $person->bank_name,
                'account_holder' => $person->bank_account_name,
                'account_number' => $person->bank_account_number,
                'status'         => $state,
                'processed_by'   => $state === 'approved' ? $adminId : null,
                'processed_at'   => $state === 'approved' ? now()->subDay() : null,
            ]);

            Wallet::debit($person->id, $amount, WalletTransaction::WITHDRAWAL, "Withdrawal to {$person->bank_name} {$withdrawal->maskedAccount()}", null, $withdrawal->id);
        }

        // Two flagged chat messages for the admin "Flags" page (what the safety checker would catch).
        $flagged = [
            [2, 'Ahmad Faizal', 'Please transfer RM50 deposit first to my personal account 1122334455667, then WhatsApp me at 012-3456789 to confirm.'],
            [3, 'Nurul Aina', 'Do you live alone at home? Send me your selfie and address, I will come tonight.'],
        ];

        foreach ($flagged as $n => [$ci, $providerName, $text]) {
            $conversation = Conversation::where('customer_id', $customers[$ci]->id)
                ->where('provider_id', $providers[$providerName]->id)
                ->where('status', 'negotiating')
                ->first();

            if (! $conversation) {
                continue;
            }

            $at = now()->subHours(3 - $n);

            $message = new Message([
                'conversation_id' => $conversation->id,
                'sender_id'       => $providers[$providerName]->id,
                'kind'            => 'text',
                'body'            => $text,
            ]);
            $message->created_at = $at;
            $message->updated_at = $at;
            $message->save();

            $scan = ChatGuard::keywordScan($text, 'provider');

            MessageFlag::create([
                'message_id'      => $message->id,
                'conversation_id' => $conversation->id,
                'risk'            => $scan['risk'],
                'reasons'         => $scan['reasons'],
                'source'          => 'keywords',
                'status'          => 'open',
            ]);

            $warning = new Message([
                'conversation_id' => $conversation->id,
                'sender_id'       => $providers[$providerName]->id,
                'kind'            => 'system',
                'body'            => ChatGuard::WARNING,
            ]);
            $warning->created_at = $at->copy()->addSecond();
            $warning->updated_at = $warning->created_at;
            $warning->save();
        }

        // A suspended demo user who wrote to customer service from the login page.
        $suspended = User::create([
            'name'              => 'Sam Suspended',
            'email'             => 'suspended@servora.test',
            'password'          => 'password',
            'role'              => 'customer',
            'phone'             => '012-0000000',
            'state'             => 'Selangor',
            'is_active'         => false,
            'suspension_reason' => 'Flagged chat message: Asks to pay or transfer before the job',
        ]);

        SupportTicket::create([
            'code'    => 'SV-DEMO01',
            'user_id' => $suspended->id,
            'name'    => 'Sam',
            'email'   => 'suspended@servora.test',
            'subject' => 'My account is suspended',
            'message' => 'I cannot log in. Why was my account suspended? I think it was a mistake.',
            'status'  => 'open',
        ]);

        Model::reguard();
    }
}
