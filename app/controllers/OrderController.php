<?php
/**
 * Booking flow for members: choose dates -> invoice -> payment -> confirmation.
 * Business rules live in BookingService, PaymentService and OrderStatusPolicy.
 */
class OrderController extends Controller
{
    private function gate(): void
    {
        Auth::requireRole('member');
    }

    /** The member's own order, or a 404 (we do not reveal whether other orders exist). */
    private function ownOrder(string $id): array
    {
        $order = (new Order())->findForUser((int) $id, Auth::id());
        if (!$order) {
            $this->abort(404, "We couldn't find that booking.");
        }
        return $order;
    }

    private function bookableCar(string $carId): array
    {
        $car = (new Car())->find((int) $carId);
        if (!$car || $car['availability_status'] !== 'available') {
            Session::flash('error', 'This car is not available for booking right now.');
            redirect('/cars');
        }
        return $car;
    }

    public function create(string $carId): void
    {
        $this->gate();
        $car = $this->bookableCar($carId);
        $old = [
            'start_date' => Request::query('start'),
            'end_date' => Request::query('end'),
        ];
        $this->renderCreate($car, [], $old);
    }

    public function store(string $carId): void
    {
        $this->gate();
        Csrf::requireValid();
        $car = $this->bookableCar($carId);

        $start = Request::input('start_date');
        $end = Request::input('end_date');
        $validator = (new Validator())->bookingDates($start, $end);
        if (!$validator->passes()) {
            $this->renderCreate($car, $validator->errors, ['start_date' => $start, 'end_date' => $end]);
            return;
        }

        try {
            $orderId = (new BookingService())->create(Auth::id(), (int) $car['id'], $start, $end);
        } catch (DomainException $e) {
            $this->renderCreate($car, ['dates' => $e->getMessage()], ['start_date' => $start, 'end_date' => $end]);
            return;
        }
        redirect('/orders/' . $orderId . '/invoice');
    }

    private function renderCreate(array $car, array $errors, array $old): void
    {
        if ($errors) {
            http_response_code(422);
        }
        $this->view('orders/create', [
            'title' => 'Book ' . $car['name'],
            'car' => $car,
            'errors' => $errors,
            'old' => $old,
            'bookedRanges' => (new Order())->bookedRanges((int) $car['id']),
            'scripts' => ['booking'],
        ]);
    }

    public function invoice(string $id): void
    {
        $this->gate();
        $order = $this->ownOrder($id);
        $this->view('orders/invoice', [
            'title' => 'Invoice #' . $order['id'],
            'order' => $order,
            'payments' => (new Payment())->forOrder((int) $order['id']),
        ]);
    }

    public function cancel(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        $order = $this->ownOrder($id);
        $orders = new Order();

        $cancelled = OrderStatusPolicy::canTransition($order['status'], OrderStatusPolicy::CANCELLED, false)
            && $order['status'] === OrderStatusPolicy::PENDING // members may only cancel unpaid orders
            && $orders->transition((int) $order['id'], OrderStatusPolicy::PENDING, OrderStatusPolicy::CANCELLED);

        if (!$cancelled) {
            $message = 'This booking can no longer be cancelled. Please contact us if you need help.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $message], 409);
            }
            Session::flash('error', $message);
            redirect('/orders/' . $order['id'] . '/invoice');
        }

        $orders->addHistory((int) $order['id'], OrderStatusPolicy::PENDING, OrderStatusPolicy::CANCELLED, Auth::id(), 'Cancelled by member');
        $message = 'Your booking was cancelled.';
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => $message, 'status' => OrderStatusPolicy::CANCELLED]);
        }
        Session::flash('success', $message);
        redirect('/profile#bookings');
    }

    public function payment(string $id): void
    {
        $this->gate();
        $order = $this->ownOrder($id);
        if ($order['status'] !== OrderStatusPolicy::PENDING) {
            Session::flash('error', 'This booking is not waiting for payment.');
            redirect('/orders/' . $order['id'] . '/invoice');
        }
        $this->view('orders/payment', ['title' => 'Payment', 'order' => $order, 'errors' => [], 'old' => [], 'scripts' => ['booking']]);
    }

    public function pay(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        $order = $this->ownOrder($id);

        $method = Request::input('payment_method');
        $transactionId = trim(Request::input('transaction_id'));
        $errors = PaymentService::validate($method, $transactionId);
        if ($errors) {
            http_response_code(422);
            $this->view('orders/payment', [
                'title' => 'Payment',
                'order' => $order,
                'errors' => $errors,
                'old' => ['payment_method' => $method, 'transaction_id' => $transactionId],
                'scripts' => ['booking'],
            ]);
            return;
        }

        try {
            (new PaymentService())->pay($order, Auth::id(), $method, $transactionId);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            redirect('/orders/' . $order['id'] . '/invoice');
        }
        redirect('/orders/' . $order['id'] . '/success');
    }

    public function success(string $id): void
    {
        $this->gate();
        $order = $this->ownOrder($id);
        $this->view('orders/success', ['title' => 'Booking confirmed', 'order' => $order]);
    }

    /** POST /api/orders/calculate: price quote for the booking forms (guests can use it too). */
    public function calculate(): void
    {
        Csrf::requireValid();
        $car = (new Car())->find((int) Request::input('car_id'));
        if (!$car) {
            $this->json(['success' => false, 'message' => 'Car not found.'], 404);
        }
        $start = Request::input('start_date');
        $end = Request::input('end_date');
        $validator = (new Validator())->bookingDates($start, $end);
        if (!$validator->passes()) {
            $this->json(['success' => false, 'message' => reset($validator->errors), 'errors' => $validator->errors], 422);
        }

        $quote = BookingService::quote($car, $start, $end);
        $available = (new BookingService())->isAvailable((int) $car['id'], $start, $end);
        $this->json([
            'success' => true,
            'days' => $quote['days'],
            'total' => $quote['total'],
            'formatted' => money($quote['total']),
            'available' => $available,
            'message' => $available ? null : 'This car is already booked for some of those dates.',
        ]);
    }
}
