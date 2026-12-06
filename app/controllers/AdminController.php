<?php
class AdminController extends Controller
{
    private function gate(): void
    {
        Auth::requireRole('admin');
    }

    public function dashboard(): void
    {
        $this->gate();
        $orderModel = new Order();
        $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'stats' => [
                'cars' => (new Car())->count(),
                'members' => (new User())->countMembers(),
                'orders' => $orderModel->count(),
                'blogs' => (new Blog())->count(),
                'revenue' => $orderModel->totalRevenue(),
            ],
            'statusCounts' => $orderModel->statusCounts(),
            'recentOrders' => $orderModel->allWithDetails(null, null, null),
        ]);
    }

    // ----- Cars -------------------------------------------------------------

    public function cars(): void
    {
        $this->gate();
        $this->view('admin/cars/index', ['title' => 'Manage Cars', 'cars' => (new Car())->all()]);
    }

    public function createCar(): void
    {
        $this->gate();
        $this->view('admin/cars/form', ['title' => 'Add Car', 'car' => null, 'errors' => [], 'action' => url('/admin/cars/store')]);
    }

    public function storeCar(): void
    {
        $this->gate();
        Csrf::requireValid();
        [$data, $errors, $image] = $this->validateCar(true);
        if ($errors) {
            $this->view('admin/cars/form', ['title' => 'Add Car', 'car' => $data, 'errors' => $errors, 'action' => url('/admin/cars/store')]);
            return;
        }
        $data['image_path'] = Upload::store($image, 'cars');
        (new Car())->create($data);
        Session::flash('success', 'Car added.');
        redirect('/admin/cars');
    }

    public function editCar(string $id): void
    {
        $this->gate();
        $car = $this->findCarOr404($id);
        $this->view('admin/cars/form', ['title' => 'Edit Car', 'car' => $car, 'errors' => [], 'action' => url('/admin/cars/' . $car['id'] . '/update')]);
    }

    public function updateCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        $carModel = new Car();
        $current = $this->findCarOr404($id);

        [$data, $errors, $image] = $this->validateCar(false);
        if ($errors) {
            $this->view('admin/cars/form', ['title' => 'Edit Car', 'car' => array_merge($current, $data), 'errors' => $errors, 'action' => url('/admin/cars/' . $current['id'] . '/update')]);
            return;
        }

        // Save the new image only now that everything is valid, and remove the old one
        // only after the database points at the new file.
        if ($image) {
            $data['image_path'] = Upload::store($image, 'cars');
        }
        $carModel->update((int) $current['id'], $data);
        if ($image) {
            Upload::delete($current['image_path']);
        }
        Session::flash('success', 'Car updated.');
        redirect('/admin/cars');
    }

    public function deleteCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/cars');
        $carModel = new Car();
        $car = $this->findCarOr404($id);
        if ($carModel->hasOrders((int) $car['id'])) {
            Session::flash('error', 'This car has bookings, so it cannot be deleted. Mark it unavailable instead.');
            redirect('/admin/cars');
        }
        $carModel->delete((int) $car['id']);
        Upload::delete($car['image_path']);
        Session::flash('success', 'Car deleted.');
        redirect('/admin/cars');
    }

    private function findCarOr404(string $id): array
    {
        $car = (new Car())->find((int) $id);
        if (!$car) {
            $this->abort(404, 'That car does not exist.');
        }
        return $car;
    }

    /** @return array{0:array,1:array,2:?array} [data, errors, checked image] */
    private function validateCar(bool $imageRequired): array
    {
        $data = [
            'name' => trim(Request::input('name')),
            'model' => trim(Request::input('model')),
            'type' => Request::input('type'),
            'price_per_day' => trim(Request::input('price_per_day')),
            'availability_status' => Request::input('availability_status', 'available'),
            'description' => trim(Request::input('description')),
        ];
        $validator = (new Validator())
            ->required('name', $data['name'], 'Car name')->max('name', $data['name'], 150, 'Car name')
            ->required('model', $data['model'], 'Model')->max('model', $data['model'], 120, 'Model')
            ->in('type', $data['type'], Car::TYPES, 'Car type')
            ->positiveNumber('price_per_day', $data['price_per_day'], 'Price per day', Validator::MAX_PRICE_PER_DAY)
            ->in('availability_status', $data['availability_status'], Car::STATUSES, 'Availability')
            ->required('description', $data['description'], 'Description')->max('description', $data['description'], 2000, 'Description');

        $image = null;
        try {
            $image = Upload::validate($_FILES['image'] ?? [], $imageRequired);
        } catch (InvalidArgumentException $e) {
            $validator->errors['image'] = $e->getMessage();
        }
        return [$data, $validator->errors, $image];
    }

    // ----- Members ----------------------------------------------------------

    public function members(): void
    {
        $this->gate();
        $this->view('admin/members/index', ['title' => 'Manage Members', 'members' => (new User())->allMembers()]);
    }

    /** Members are deactivated, not deleted, so their orders and payments stay on record. */
    public function deactivateMember(string $id): void
    {
        $this->setMemberActive($id, false);
    }

    public function activateMember(string $id): void
    {
        $this->setMemberActive($id, true);
    }

    private function setMemberActive(string $id, bool $active): void
    {
        $this->gate();
        Csrf::requireValid();
        if (!$active) {
            Auth::denyInDemo('/admin/members');
        }
        $users = new User();
        $member = $users->find((int) $id);
        if (!$member || $member['role'] !== 'member') {
            $this->abort(404, 'Member not found.');
        }
        $changed = $users->setActive((int) $member['id'], $active);
        if ($changed && !$active) {
            $users->deleteAllRememberTokens((int) $member['id']);
        }
        $message = $active ? $member['name'] . ' can log in again.' : $member['name'] . ' was deactivated and can no longer log in.';
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => $message, 'active' => $active]);
        }
        Session::flash('success', $message);
        redirect('/admin/members');
    }

    // ----- Orders -----------------------------------------------------------

    public function orders(): void
    {
        $this->gate();
        $status = Request::query('status');
        $from = Request::query('from');
        $to = Request::query('to');
        if (!in_array($status, Order::STATUSES, true)) {
            $status = null;
        }
        $from = Validator::parseDate($from) ? $from : null;
        $to = Validator::parseDate($to) ? $to : null;

        $orders = (new Order())->allWithDetails($status, $from, $to);
        $payments = new Payment();
        foreach ($orders as &$order) {
            $order['next_statuses'] = OrderStatusPolicy::nextStatuses($order['status'], $payments->existsForOrder((int) $order['id']));
        }
        unset($order);

        $this->view('admin/orders/index', [
            'title' => 'Order History',
            'orders' => $orders,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function updateOrderStatus(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/orders');

        $orders = new Order();
        $order = $orders->find((int) $id);
        if (!$order) {
            $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }
        $to = Request::input('status');
        $hasPayment = (new Payment())->existsForOrder((int) $order['id']);

        if (!OrderStatusPolicy::canTransition($order['status'], $to, $hasPayment)) {
            $this->json(['success' => false, 'message' => sprintf(
                'An order that is "%s" cannot be changed to "%s".',
                OrderStatusPolicy::label($order['status']),
                OrderStatusPolicy::label($to)
            )], 422);
        }
        if (!$orders->transition((int) $order['id'], $order['status'], $to)) {
            $this->json(['success' => false, 'message' => 'Someone else changed this order a moment ago. Reload to see its current status.'], 409);
        }

        $orders->addHistory((int) $order['id'], $order['status'], $to, Auth::id(), 'Changed by admin');
        $this->json([
            'success' => true,
            'message' => 'Order #' . $order['id'] . ' is now ' . strtolower(OrderStatusPolicy::label($to)) . '.',
            'status' => $to,
            'next' => OrderStatusPolicy::nextStatuses($to, $hasPayment),
        ]);
    }
}
