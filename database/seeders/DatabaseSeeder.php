<?php

namespace Database\Seeders;

use App\Actions\CreateOrder;
use App\Actions\IssueInvoice;
use App\Actions\RecordExpense;
use App\Actions\RecordPayment;
use App\Actions\SaveDraftInvoice;
use App\Enums\HotelApproval;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Enums\Team;
use App\Models\ActivityLog;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Service;
use App\Models\Task;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Twelve months of made-up but believable data, so every screen has something
 * to show. Names, phone numbers, suppliers and amounts are all invented.
 *
 * Mariam Al Suwaidi's villa birthday, fifteen days before today, reproduces
 * the worked example from the brief: 5,000 AED billed, 1,700 AED of direct
 * costs, 3,300 AED profit.
 */
class DatabaseSeeder extends Seeder
{
    private CarbonImmutable $today;

    private User $owner;

    /** @var array<string, Service> */
    private array $services = [];

    /** @var array<string, ExpenseCategory> */
    private array $categories = [];

    private const CUSTOMERS = [
        'Omar Haddad', 'Priya Nair', 'Khalid Al Mansoori', 'Sara Youssef', 'Daniel Moore',
        'Noura Al Ketbi', 'Hassan Farouk', 'Aisha Rahman', 'Lina Saab', 'Faisal Al Hammadi',
        'Rania Khoury', 'James Walker', 'Huda Al Marri', 'Yousef Barakat', 'Elena Petrova',
        'Ahmed Al Zaabi', 'Dina Mostafa', 'Rashid Al Nuaimi', 'Chloe Martin', 'Salma Idris',
        'Tariq Siddiqui', 'Latifa Al Shamsi', 'Nadia Karam', 'Majid Al Falasi',
    ];

    private const VENUES = [
        'Dubai' => ['Atlantis The Palm', 'Jumeirah Beach Hotel', 'Address Downtown', 'Private villa, Arabian Ranches', 'Private villa, Al Barsha', 'One&Only Royal Mirage', 'Bulgari Resort', 'Private villa, Emirates Hills'],
        'Sharjah' => ['Sheraton Sharjah Beach', 'Al Majaz Waterfront', 'Private villa, Al Khan', 'Hilton Sharjah', 'Family majlis, Al Nahda'],
    ];

    public function run(): void
    {
        mt_srand(2026);
        $this->today = CarbonImmutable::today();

        $this->seedUsers();
        $this->seedCatalog();
        $this->seedExpenseCategories();

        $this->seedPastOrders();
        $this->seedOverheads();
        $this->seedUpcomingOrders();
        $this->seedDraftInvoice();

        // Every action above wrote to the activity log with today's time.
        // Keep only the last few entries so the demo log reads naturally.
        ActivityLog::query()->where('id', '<=', ActivityLog::query()->max('id') - 12)->delete();
    }

    private function seedUsers(): void
    {
        $this->owner = User::create([
            'name' => 'Owner Demo', 'email' => 'owner@example.test', 'password' => 'password',
            'role' => Role::Owner,
        ]);

        User::create([
            'name' => 'Coordinator Demo', 'email' => 'coordinator@example.test', 'password' => 'password',
            'role' => Role::Coordinator,
        ]);

        User::create([
            'name' => 'Florist Demo', 'email' => 'florist@example.test', 'password' => 'password',
            'role' => Role::Staff, 'team' => Team::Florist,
        ]);

        User::create([
            'name' => 'Installer Demo', 'email' => 'installer@example.test', 'password' => 'password',
            'role' => Role::Staff, 'team' => Team::Installation,
        ]);
    }

    private function seedCatalog(): void
    {
        $rows = [
            ['room', 'Hotel room romantic setup', 'Room decorations', '1200', Team::Preparation, 'Prepare petals, candles and room kit'],
            ['dinner', 'Romantic dinner setup', 'Event bookings', '2800', Team::Installation, 'Install dinner setup on site'],
            ['birthday', 'Birthday decor package', 'Event bookings', '1900', Team::Preparation, 'Prepare birthday decor kit'],
            ['villa', 'Luxury villa birthday setup', 'Event bookings', '5000', Team::Installation, 'Install villa setup'],
            ['majlis', 'Condolence majlis setup', 'Event bookings', '3500', Team::Installation, 'Set up majlis seating and lighting'],
            ['wedding', 'Wedding kosha and stage', 'Wedding packages', '18000', Team::Production, 'Build kosha and stage'],
            ['corporate', 'Corporate event styling', 'Corporate events', '7500', Team::Production, 'Produce branded styling pieces'],
            ['flowers', 'Fresh flower arrangements', 'Add-on services', '450', Team::Florist, 'Prepare fresh flower arrangements'],
            ['cake', 'Custom cake', 'Add-on services', '380', Team::Procurement, 'Order and collect custom cake'],
            ['balloons', 'Helium balloon bundle', 'Add-on services', '260', Team::Preparation, 'Inflate and bundle helium balloons'],
            ['backdrop', 'Acrylic name backdrop', 'Add-on services', '650', Team::Production, 'Cut and print acrylic backdrop'],
            ['furniture', 'Furniture setup', 'Add-on services', '900', Team::Installation, 'Deliver and arrange furniture'],
        ];

        foreach ($rows as [$key, $name, $category, $price, $team, $task]) {
            $this->services[$key] = Service::create([
                'name' => $name, 'revenue_category' => $category, 'unit_price' => $price,
                'vat_treatment' => 'standard', 'task_team' => $team, 'task_title' => $task,
            ]);
        }

        Service::create([
            'name' => 'Extra setup hour', 'revenue_category' => 'Other income', 'unit_price' => '150',
            'vat_treatment' => 'standard',
        ]);
    }

    private function seedExpenseCategories(): void
    {
        foreach ([
            'Flowers and materials', 'Cakes and balloons', 'Furniture rental', 'Equipment',
            'Transport and fuel', 'Staff salaries', 'Freelancers and subcontractors',
            'Marketing', 'Rent and operating costs', 'Other',
        ] as $name) {
            $this->categories[$name] = ExpenseCategory::create(['name' => $name]);
        }
    }

    private function seedPastOrders(): void
    {
        $example = $this->today->subDays(15);
        $day = $this->today->subMonths(12)->startOfMonth();

        // Walked day by day so invoice numbers follow the calendar.
        while ($day->lt($this->today->subDays(2))) {
            if ($day->equalTo($example)) {
                $this->briefExample($day);
            }

            // Busier in the cooler months.
            $busy = in_array($day->month, [2, 3, 4, 10, 11, 12], true);
            if (mt_rand(1, 100) <= ($busy ? 58 : 38)) {
                $this->pastOrder($day);
            }
            $day = $day->addDay();
        }
    }

    private function briefExample(CarbonImmutable $date): void
    {
        $order = $this->order($date, ['villa' => 1], 'Mariam Al Suwaidi', 'Dubai', 'Private villa, Emirates Hills', 'Birthday');
        $order->forceFill(['instructions' => 'Pink and gold theme, about 40 guests. Gate code is with villa security.'])->save();

        $invoice = $this->invoice($order, $date->subDays(10));
        $this->pay($invoice, $invoice->total, $date->subDays(9), PaymentMethod::BankTransfer);

        foreach ([
            ['Flowers and materials', 'Roses, hydrangea and floral foam', '600', 'Al Aweer Flower Market'],
            ['Cakes and balloons', 'Three-tier custom cake', '250', 'Sugar Studio Bakery'],
            ['Furniture rental', 'Lounge sofas and side tables', '500', 'Gulf Event Rentals'],
            ['Transport and fuel', 'Van and fuel, two trips', '150', null],
            ['Other', 'Candles, ribbons and small items', '200', 'Dragon Mart'],
        ] as [$category, $description, $amount, $supplier]) {
            $this->expense($category, $description, $amount, $date->subDays(2), $order, $supplier);
        }
    }

    private function pastOrder(CarbonImmutable $date): void
    {
        $roll = mt_rand(1, 100);
        $items = match (true) {
            $roll <= 30 => ['room' => 1] + $this->addOns(1),
            $roll <= 50 => ['birthday' => 1] + $this->addOns(2),
            $roll <= 64 => ['dinner' => 1] + $this->addOns(1),
            $roll <= 74 => ['villa' => 1] + $this->addOns(2),
            $roll <= 84 => ['majlis' => 1, 'furniture' => 1],
            $roll <= 92 => ['corporate' => 1] + $this->addOns(1),
            default => ['wedding' => 1, 'flowers' => mt_rand(4, 10), 'furniture' => 2, 'backdrop' => 1],
        };

        $type = match (array_key_first($items)) {
            'room' => 'Hotel room',
            'dinner' => 'Romantic setup',
            'majlis' => 'Condolence majlis',
            'corporate' => 'Corporate',
            'wedding' => 'Wedding',
            'villa' => 'Private villa',
            default => 'Birthday',
        };

        $emirate = mt_rand(1, 100) <= 72 ? 'Dubai' : 'Sharjah';
        $venues = self::VENUES[$emirate];
        $order = $this->order($date, $items, self::CUSTOMERS[array_rand(self::CUSTOMERS)], $emirate, $venues[array_rand($venues)], $type);

        $issued = $date->subDays(mt_rand(2, 12));
        $invoice = $this->invoice($order, $issued, mt_rand(1, 100) <= 12 ? '10' : null);

        // Most pay in full or deposit-then-balance. A few recent ones still owe.
        $ageDays = $date->diffInDays($this->today);
        $plan = mt_rand(1, 100);
        if ($ageDays < 75 && $plan <= 14) {
            $this->pay($invoice, Money::percent($invoice->total, '50'), $issued->addDay(), PaymentMethod::Card);
        } elseif ($ageDays < 60 && $plan <= 20) {
            // Left unpaid on purpose, so it shows as overdue.
        } elseif ($plan <= 60) {
            $this->pay($invoice, $invoice->total, $issued->addDays(mt_rand(0, 6)), $this->method());
        } else {
            $deposit = Money::percent($invoice->total, '50');
            $this->pay($invoice, $deposit, $issued->addDay(), $this->method());
            $this->pay($invoice, Money::sub($invoice->total, $deposit), $date->addDays(mt_rand(0, 8)), $this->method());
        }

        $this->directCosts($order, $items, $date);
    }

    /** @return array<string, int> */
    private function addOns(int $max): array
    {
        $picked = [];
        foreach ((array) array_rand(array_flip(['flowers', 'cake', 'balloons', 'backdrop', 'furniture']), mt_rand(1, $max + 1)) as $key) {
            if (mt_rand(1, 100) <= 70) {
                $picked[$key] = $key === 'flowers' ? mt_rand(1, 3) : 1;
            }
        }

        return $picked;
    }

    /** Rough cost shares per service, so margins vary the way they would in practice. */
    private function directCosts(Order $order, array $items, CarbonImmutable $date): void
    {
        $shares = [
            'room' => ['Flowers and materials', 24], 'birthday' => ['Flowers and materials', 22],
            'dinner' => ['Flowers and materials', 20], 'villa' => ['Flowers and materials', 14],
            'majlis' => ['Furniture rental', 26], 'corporate' => ['Freelancers and subcontractors', 30],
            'wedding' => ['Freelancers and subcontractors', 28], 'flowers' => ['Flowers and materials', 38],
            'cake' => ['Cakes and balloons', 62], 'balloons' => ['Cakes and balloons', 45],
            'backdrop' => ['Equipment', 35], 'furniture' => ['Furniture rental', 48],
        ];

        $byCategory = [];
        foreach ($items as $key => $quantity) {
            [$category, $share] = $shares[$key];
            $revenue = Money::mul($this->services[$key]->unit_price, (string) $quantity);
            $cost = Money::percent($revenue, (string) ($share + mt_rand(-5, 6)));
            $byCategory[$category] = Money::add($byCategory[$category] ?? '0', $cost);
        }

        foreach ($byCategory as $category => $amount) {
            $this->expense($category, "Materials for {$order->reference}", $amount, $date->subDays(mt_rand(1, 3)), $order);
        }

        $this->expense('Transport and fuel', "Delivery for {$order->reference}", (string) mt_rand(60, 220), $date, $order);
    }

    private function seedOverheads(): void
    {
        $month = $this->today->subMonths(12)->startOfMonth();

        while ($month->lte($this->today)) {
            $this->expense('Rent and operating costs', 'Warehouse and studio rent', '6500', $month, null, 'Al Quoz Properties');
            $this->expense('Rent and operating costs', 'Electricity, water and internet', (string) mt_rand(900, 1400), $month->addDays(4), null, 'Utilities');
            $this->expense('Marketing', 'Instagram and Google ads', (string) mt_rand(800, 1900), $month->addDays(9), null, 'Online ads');
            $this->expense('Staff salaries', 'Monthly salaries', '14000', $month->addDays(27), vat: false);

            if (mt_rand(1, 100) <= 30) {
                $this->expense('Equipment', 'LED uplights and stands', (string) mt_rand(1200, 3800), $month->addDays(mt_rand(5, 20)), null, 'Light House Trading');
            }

            $month = $month->addMonth();
        }
    }

    private function seedUpcomingOrders(): void
    {
        $plan = [
            [1, ['room' => 1, 'flowers' => 1, 'balloons' => 1], 'Atlantis The Palm', 'Dubai', 'Hotel room', HotelApproval::Approved],
            [2, ['birthday' => 1, 'cake' => 1, 'balloons' => 1], 'Private villa, Al Khan', 'Sharjah', 'Birthday', HotelApproval::NotRequired],
            [3, ['dinner' => 1, 'flowers' => 2], 'Bulgari Resort', 'Dubai', 'Romantic setup', HotelApproval::Pending],
            [5, ['majlis' => 1, 'furniture' => 2], 'Family majlis, Al Nahda', 'Sharjah', 'Condolence majlis', HotelApproval::NotRequired],
            [7, ['corporate' => 1, 'backdrop' => 1, 'flowers' => 3], 'Address Downtown', 'Dubai', 'Corporate', HotelApproval::Pending],
            [9, ['villa' => 1, 'cake' => 1, 'furniture' => 1], 'Private villa, Arabian Ranches', 'Dubai', 'Private villa', HotelApproval::NotRequired],
            [12, ['wedding' => 1, 'flowers' => 8, 'furniture' => 2, 'backdrop' => 1], 'One&Only Royal Mirage', 'Dubai', 'Wedding', HotelApproval::Pending],
        ];

        foreach ($plan as $i => [$days, $items, $venue, $emirate, $type, $approval]) {
            $date = $this->today->addDays($days);
            $order = $this->order($date, $items, self::CUSTOMERS[($i * 7) % count(self::CUSTOMERS)], $emirate, $venue, $type, $approval);

            $issued = $this->today->subDays(mt_rand(2, 10));
            $invoice = $this->invoice($order, $issued);
            $this->pay($invoice, Money::percent($invoice->total, '50'), $issued->addDay(), PaymentMethod::Card);

            // The sooner the event, the further along its tasks are.
            $order->tasks->each(function (Task $task, int $n) use ($days) {
                $status = match (true) {
                    $days <= 2 && $n % 3 !== 2 => TaskStatus::Ready,
                    $days <= 5 && $n % 2 === 0 => TaskStatus::InProgress,
                    default => TaskStatus::Pending,
                };
                $task->forceFill(['status' => $status, 'completed_at' => $status->isFinished() ? now() : null])->save();
            });
            $order->forceFill(['status' => $days <= 3 ? OrderStatus::InPreparation : OrderStatus::Confirmed])->save();
        }
    }

    private function seedDraftInvoice(): void
    {
        app(SaveDraftInvoice::class)->handle($this->owner, [
            'customer_name' => 'Huda Al Marri',
            'customer_phone' => '+971 50 555 0147',
            'issue_date' => $this->today->toDateString(),
            'due_date' => $this->today->addDays(14)->toDateString(),
            'terms' => 'Payment due within 14 days.',
            'lines' => [
                ['description' => 'Engagement dinner styling', 'revenue_category' => 'Event bookings', 'quantity' => '1', 'unit_price' => '4200', 'discount' => '200', 'vat_treatment' => 'standard'],
                ['description' => 'Fresh flower arrangements', 'revenue_category' => 'Add-on services', 'quantity' => '4', 'unit_price' => '450', 'vat_treatment' => 'standard'],
                ['description' => 'Decor pieces shipped to client abroad', 'revenue_category' => 'Other income', 'quantity' => '1', 'unit_price' => '600', 'vat_treatment' => 'zero_rated'],
            ],
        ]);
    }

    private function order(CarbonImmutable $date, array $items, string $customer, string $emirate, string $venue, string $type, HotelApproval $approval = HotelApproval::NotRequired): Order
    {
        $isHotel = ! str_starts_with($venue, 'Private') && ! str_starts_with($venue, 'Family');

        $order = app(CreateOrder::class)->handle($this->owner, [
            'customer_name' => $customer,
            'customer_phone' => sprintf('+971 5%d %03d %04d', mt_rand(0, 8), mt_rand(100, 999), mt_rand(0, 9999)),
            'event_type' => $type,
            'event_date' => $date->toDateString(),
            'setup_time' => sprintf('%02d:%s', mt_rand(10, 18), ['00', '30'][mt_rand(0, 1)]),
            'emirate' => $emirate,
            'venue' => $venue,
            'maps_url' => 'https://maps.google.com/?q='.urlencode($venue.', '.$emirate),
            'hotel_approval' => $isHotel && $date->lt($this->today) ? HotelApproval::Approved : $approval,
            'instructions' => null,
            'items' => collect($items)->map(fn ($qty, $key) => ['service_id' => $this->services[$key]->id, 'quantity' => $qty])->values()->all(),
        ]);

        if ($date->lt($this->today)) {
            $order->forceFill(['status' => OrderStatus::Completed])->save();
            $order->tasks()->update(['status' => TaskStatus::Done->value, 'completed_at' => $date->toDateTimeString()]);
        }

        return $order;
    }

    private function invoice(Order $order, CarbonImmutable $issued, ?string $discountPercent = null): Invoice
    {
        $order->load('items.service');

        $draft = app(SaveDraftInvoice::class)->handle($this->owner, [
            'order_id' => $order->id,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'issue_date' => $issued->toDateString(),
            'due_date' => $issued->addDays(14)->toDateString(),
            'terms' => 'Payment due within 14 days.',
            'lines' => $order->items->map(fn ($item) => [
                'service_id' => $item->service_id,
                'description' => $item->description,
                'revenue_category' => $item->service->revenue_category,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'discount' => $discountPercent ? Money::percent(Money::mul($item->quantity, $item->unit_price), $discountPercent) : '0',
                'vat_treatment' => 'standard',
            ])->all(),
        ]);

        return app(IssueInvoice::class)->handle($this->owner, $draft);
    }

    private function pay(Invoice $invoice, string $amount, CarbonImmutable $on, PaymentMethod $method): void
    {
        app(RecordPayment::class)->handle($this->owner, $invoice, [
            'amount' => $amount,
            'method' => $method->value,
            'paid_on' => $on->min($this->today)->toDateString(),
            'reference' => $method === PaymentMethod::BankTransfer ? 'TRF'.mt_rand(100000, 999999) : null,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $invoice->refresh();
    }

    private function expense(string $category, string $description, string $net, CarbonImmutable $on, ?Order $order = null, ?string $supplier = null, bool $vat = true): void
    {
        if ($on->gt($this->today)) {
            return;
        }

        app(RecordExpense::class)->handle($this->owner, [
            'expense_category_id' => $this->categories[$category]->id,
            'order_id' => $order?->id,
            'supplier' => $supplier,
            'description' => $description,
            'spent_on' => $on->toDateString(),
            'net_amount' => $net,
            'vat_amount' => $vat ? Money::percent(Money::of($net), '5') : '0',
            'method' => $this->method()->value,
        ]);
    }

    private function method(): PaymentMethod
    {
        return [PaymentMethod::BankTransfer, PaymentMethod::Card, PaymentMethod::Card, PaymentMethod::Cash][mt_rand(0, 3)];
    }
}
