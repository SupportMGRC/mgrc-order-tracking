<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PRFController extends Controller
{
    /**
     * Departments whose staff see only the orders they placed themselves.
     * Same rule as OrderController and HomeController.
     */
    private const OWN_ORDERS_ONLY_DEPARTMENTS = [
        'medical affairs',
        'business development',
    ];

    /**
     * Dates a bulk period can be based on. Same choices as the Order History
     * filter. The first one is the default: marking an order delivered sets
     * pickup_delivery_date to the actual delivery date.
     */
    public const BULK_DATE_FIELDS = [
        'pickup_delivery_date' => 'Reach Client Date',
        'order_date'           => 'Order Date',
        'collection_date'      => 'Collection Date',
    ];

    /**
     * Most PRFs on one bulk page. Every form carries a signature image, so a
     * very long period would make the page too heavy to print.
     */
    public const BULK_LIMIT = 500;

    /**
     * Display the PRF for printing based on order ID
     */
    public function show($id)
    {
        $order = Order::with(['customer', 'user', 'products'])->findOrFail($id);

        if (!$this->currentUserMaySeeOrder($order)) {
            $user = Auth::user();
            Log::warning('User attempted to open the PRF of an order they did not place', [
                'user_id' => $user->id,
                'username' => $user->username,
                'department' => $user->department,
                'order_id' => $order->id,
            ]);

            return redirect()->route('orderhistory')
                ->with('error', 'You can only view the PRF of orders that you have placed.');
        }

        return view('orders.prfprint', compact('order'));
    }

    /**
     * Print the PRF for a specific order
     */
    public function print($id)
    {
        return $this->show($id);
    }

    /**
     * Counts for the Bulk PRF popup, so gaps are visible before printing.
     */
    public function bulkSummary(Request $request)
    {
        $this->authorizeBulk();
        [$field, $from, $to] = $this->bulkPeriod($request);

        $unsigned = $this->ordersInPeriod($field, $from, $to, 'delivered')
            ->where(function ($q) {
                $q->whereNull('signature_data')->orWhere('signature_data', '');
            })
            ->orderBy($field)
            ->orderBy('id')
            ->pluck('id');

        // Ready orders whose date has already come: most likely sent out but
        // never marked delivered. Dates still ahead are not a gap.
        $readyTo = $to->copy()->min(Carbon::today());
        $readyCount = $this->ordersInPeriod($field, $from, $readyTo, 'ready')->count();

        return response()->json([
            'delivered'    => $this->ordersInPeriod($field, $from, $to, 'delivered')->count(),
            'limit'        => self::BULK_LIMIT,
            'unsigned'     => $unsigned->count(),
            'unsigned_ids' => $unsigned->take(10)->values(),
            'ready'        => $readyCount,
            'ready_url'    => route('orderhistory', [
                'status'     => 'ready',
                'date_field' => $field,
                'date_range' => 'custom',
                'date_from'  => $from->toDateString(),
                'date_to'    => $readyTo->toDateString(),
            ]),
        ]);
    }

    /**
     * Every delivered order in the period, one PRF per page, ready to print
     * or save as a single PDF.
     */
    public function bulk(Request $request)
    {
        $this->authorizeBulk();
        [$field, $from, $to] = $this->bulkPeriod($request);

        $total = $this->ordersInPeriod($field, $from, $to, 'delivered')->count();

        if ($total > self::BULK_LIMIT) {
            return redirect()->route('orderhistory')
                ->with('error', "This period has {$total} delivered orders. Please choose a shorter one, up to " . self::BULK_LIMIT . ' orders.');
        }

        $orders = $this->ordersInPeriod($field, $from, $to, 'delivered')
            ->with(['customer', 'user', 'products'])
            ->orderBy($field)
            ->orderBy('id')
            ->get();

        // Whole month: "November 2026". Anything else: the two dates.
        $wholeMonth = $from->isSameDay($from->copy()->startOfMonth())
            && $to->isSameDay($from->copy()->endOfMonth());

        return view('orders.prfbulk', [
            'orders'     => $orders,
            'fieldLabel' => self::BULK_DATE_FIELDS[$field],
            'period'     => $wholeMonth
                ? $from->format('F Y')
                : $from->format('d M Y') . ' - ' . $to->format('d M Y'),
            // Browsers suggest the page title as the PDF file name.
            'fileName'   => $wholeMonth
                ? 'PRF ' . $from->format('Y-m')
                : 'PRF ' . $from->toDateString() . ' to ' . $to->toDateString(),
        ]);
    }

    private function authorizeBulk(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_unless($user->canBulkPrintPrf(), 403, 'Unauthorized access');
    }

    /**
     * Read the period from the request: either month=YYYY-MM or both
     * date_from and date_to.
     *
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    private function bulkPeriod(Request $request): array
    {
        $data = $request->validate([
            'date_field' => 'nullable|in:' . implode(',', array_keys(self::BULK_DATE_FIELDS)),
            'month'      => 'nullable|date_format:Y-m',
            'date_from'  => 'required_without:month|nullable|date_format:Y-m-d',
            'date_to'    => 'required_without:month|nullable|date_format:Y-m-d|after_or_equal:date_from',
        ], [
            'date_from.required_without' => 'Please choose a start date.',
            'date_to.required_without'   => 'Please choose an end date.',
            'date_to.after_or_equal'     => 'The end date must be on or after the start date.',
        ]);

        $field = $data['date_field'] ?? array_key_first(self::BULK_DATE_FIELDS);

        if (!empty($data['month'])) {
            $from = Carbon::createFromFormat('!Y-m', $data['month']);

            return [$field, $from, $from->copy()->endOfMonth()->startOfDay()];
        }

        return [$field, Carbon::parse($data['date_from']), Carbon::parse($data['date_to'])];
    }

    /** $field is always one of BULK_DATE_FIELDS, validated in bulkPeriod(). */
    private function ordersInPeriod(string $field, Carbon $from, Carbon $to, string $status)
    {
        return Order::query()
            ->where('status', $status)
            ->whereDate($field, '>=', $from->toDateString())
            ->whereDate($field, '<=', $to->toDateString());
    }

    /**
     * Whether the logged-in user may open this order's PRF. Matches
     * OrderController: by user_id, or by the name in order_placed_by for
     * orders created before the user link existed.
     */
    private function currentUserMaySeeOrder(Order $order): bool
    {
        $user = Auth::user();

        if (in_array($user->role, ['admin', 'superadmin'], true)) {
            return true;
        }

        $department = strtolower(trim((string) $user->department));

        if (!in_array($department, self::OWN_ORDERS_ONLY_DEPARTMENTS, true)) {
            return true;
        }

        $fullName = strtolower(trim($user->first_name . ' ' . $user->last_name));
        $placedBy = strtolower(trim((string) $order->order_placed_by));

        return $order->user_id == $user->id
            || ($fullName !== '' && $placedBy === $fullName);
    }
}
